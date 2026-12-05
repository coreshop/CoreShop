#!/usr/bin/env node

/**
 * CoreShop
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 */

/**
 * Builds the type-only npm packages of the CoreShop Studio libraries.
 *
 * Plugins of other bundles consume @coreshop/* at runtime from the Module Federation share scope
 * (see packages/studio-build), so the published packages carry nothing but declarations — the
 * same model as @pimcore/studio-ui-bundle on npm. For every Studio package with a library entry
 * (src/index.ts) this writes dist/studio-types/packages/<name>/ with
 *
 *   package.json   name, version, `types: src/index.d.ts`, peer and @coreshop/* dependencies
 *   src/**.d.ts    the declarations, in the source layout (declarations of one package refer to
 *                  others as `@coreshop/<x>/src/...`, so the layout has to be kept)
 *   LICENSE.md
 *
 * Usage: tsx packages/studio-types/build-types.ts [--version <version>] [--skip-tsc] [--check]
 *
 * --check compiles consumer-check.ts against the staged packages only (no CoreShop sources), the
 * way a plugin of another bundle sees them.
 *
 * The version defaults to STUDIO_PACKAGE_VERSION, then to 0.0.0-dev.
 */

import { execSync } from 'child_process'
import fs from 'fs'
import path from 'path'
import { fileURLToPath } from 'url'

const __dirname = path.dirname(fileURLToPath(import.meta.url))
const repoRoot = path.resolve(__dirname, '../..')
const bundleRoot = path.join(repoRoot, 'src/CoreShop/Bundle')
const declarationsRoot = path.join(repoRoot, 'dist/studio-types/declarations')
const packagesRoot = path.join(repoRoot, 'dist/studio-types/packages')

const args = process.argv.slice(2)
const versionIndex = args.indexOf('--version')
const version = (versionIndex >= 0 ? args[versionIndex + 1] : undefined) ?? process.env.STUDIO_PACKAGE_VERSION ?? '0.0.0-dev'
const skipTsc = args.includes('--skip-tsc')
const check = args.includes('--check')

if (!/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/.test(version)) {
  throw new Error(`Invalid version "${version}"`)
}

/**
 * Bare imports the declarations may contain besides @coreshop/*. Everything else would be
 * unresolvable for a consumer and fails the build. Required peers are what every Studio plugin
 * has anyway; the optional ones are only referenced by a few declarations.
 */
const requiredPeers = ['@pimcore/studio-ui-bundle', 'react', 'antd']
const optionalPeers = ['antd-style', 'i18next', 'dayjs', 'react-i18next', '@reduxjs/toolkit', 'react-redux']

interface StudioPackage {
  name: string
  bundle: string
  dir: string
  manifest: Record<string, any>
}

function discoverPackages (): StudioPackage[] {
  const packages: StudioPackage[] = []

  for (const bundle of fs.readdirSync(bundleRoot).sort()) {
    const dir = path.join(bundleRoot, bundle, 'Resources/assets/pimcore-studio')
    if (!fs.existsSync(path.join(dir, 'package.json')) || !fs.existsSync(path.join(dir, 'src/index.ts'))) {
      continue
    }

    const manifest = JSON.parse(fs.readFileSync(path.join(dir, 'package.json'), 'utf8'))
    packages.push({ name: manifest.name, bundle, dir, manifest })
  }

  return packages
}

function collectDeclarations (dir: string, files: string[] = []): string[] {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name)
    if (entry.isDirectory()) {
      collectDeclarations(full, files)
    } else if (entry.name.endsWith('.d.ts')) {
      files.push(full)
    }
  }

  return files
}

const importPattern = /(?:from\s+|import\s*\(\s*|import\s+)['"]([^'"]+)['"]/g

function packageOf (specifier: string): string {
  const parts = specifier.split('/')
  return specifier.startsWith('@') ? parts.slice(0, 2).join('/') : parts[0]
}

/** Version range of a peer, taken from what the CoreShop Studio build itself uses. */
function peerRange (name: string, studioPackage: StudioPackage, rootManifest: Record<string, any>): string {
  for (const source of [studioPackage.manifest.peerDependencies, rootManifest.dependencies, rootManifest.devDependencies]) {
    if (source?.[name] !== undefined) {
      return source[name]
    }
  }

  const installed = path.join(repoRoot, 'node_modules', name, 'package.json')
  if (fs.existsSync(installed)) {
    const major = JSON.parse(fs.readFileSync(installed, 'utf8')).version.split('.')[0]
    return `>=${major}`
  }

  return '*'
}

function main (): void {
  if (!skipTsc) {
    fs.rmSync(declarationsRoot, { recursive: true, force: true })
    console.log('Emitting declarations (tsconfig.studio.build.json)...')
    execSync('npx tsc -p tsconfig.studio.build.json', { cwd: repoRoot, stdio: 'inherit' })
  }

  fs.rmSync(packagesRoot, { recursive: true, force: true })

  const rootManifest = JSON.parse(fs.readFileSync(path.join(repoRoot, 'package.json'), 'utf8'))
  const packages = discoverPackages()
  const packageNames = new Set(packages.map((p) => p.name))
  const problems: string[] = []

  for (const studioPackage of packages) {
    const source = path.join(declarationsRoot, studioPackage.bundle, 'Resources/assets/pimcore-studio/src')
    if (!fs.existsSync(path.join(source, 'index.d.ts'))) {
      problems.push(`${studioPackage.name}: no declarations emitted at ${path.relative(repoRoot, source)}`)
      continue
    }

    const target = path.join(packagesRoot, studioPackage.name.replace(/^@coreshop\//, ''))
    fs.mkdirSync(target, { recursive: true })
    fs.cpSync(source, path.join(target, 'src'), { recursive: true })
    fs.copyFileSync(path.join(repoRoot, 'LICENSE.md'), path.join(target, 'LICENSE.md'))

    const dependencies = new Set<string>()
    const peers = new Set<string>(requiredPeers)

    for (const file of collectDeclarations(path.join(target, 'src'))) {
      const content = fs.readFileSync(file, 'utf8')
      for (const match of content.matchAll(importPattern)) {
        const specifier = match[1]
        if (specifier.startsWith('.')) {
          continue
        }

        const name = packageOf(specifier)
        if (name === studioPackage.name) {
          continue
        }

        if (packageNames.has(name)) {
          dependencies.add(name)
        } else if (requiredPeers.includes(name) || optionalPeers.includes(name)) {
          peers.add(name)
        } else {
          problems.push(`${studioPackage.name}: ${path.relative(target, file)} imports "${specifier}", which no published package provides`)
        }
      }
    }

    const peerDependencies = Object.fromEntries(
      [...peers].sort().map((name) => [name, peerRange(name, studioPackage, rootManifest)])
    )
    const peerDependenciesMeta = Object.fromEntries(
      [...peers].filter((name) => !requiredPeers.includes(name)).sort().map((name) => [name, { optional: true }])
    )

    const manifest: Record<string, any> = {
      name: studioPackage.name,
      version,
      description: `Type declarations of ${studioPackage.manifest.description ?? studioPackage.name}. The code is provided at runtime by the CoreShop Studio plugin (Module Federation share scope).`,
      license: 'SEE LICENSE IN LICENSE.md',
      types: 'src/index.d.ts',
      files: ['src', 'LICENSE.md'],
      repository: {
        type: 'git',
        url: 'git+https://github.com/coreshop/CoreShop.git',
        directory: path.relative(repoRoot, studioPackage.dir).split(path.sep).join('/')
      },
      dependencies: Object.fromEntries([...dependencies].sort().map((name) => [name, version])),
      peerDependencies
    }
    if (Object.keys(peerDependenciesMeta).length > 0) {
      manifest.peerDependenciesMeta = peerDependenciesMeta
    }
    if (dependencies.size === 0) {
      delete manifest.dependencies
    }

    fs.writeFileSync(path.join(target, 'package.json'), `${JSON.stringify(manifest, null, 2)}\n`)
    console.log(`${studioPackage.name}@${version} -> ${path.relative(repoRoot, target)}`)
  }

  problems.push(...findShareCycles(packages))

  if (problems.length > 0) {
    console.error(problems.map((problem) => `  ${problem}`).join('\n'))
    throw new Error(`${problems.length} problem(s) building the Studio type packages`)
  }

  if (check) {
    checkConsumer(packages)
  }
}

function collectSources (dir: string, files: string[] = []): string[] {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name)
    if (entry.isDirectory()) {
      collectSources(full, files)
    } else if (/\.tsx?$/.test(entry.name) && !entry.name.endsWith('.d.ts')) {
      files.push(full)
    }
  }

  return files
}

/**
 * Every package is provided to the share scope by its owner, and a shared module is only ready once
 * the shared modules it imports are. Two packages importing each other therefore wait for each
 * other forever at runtime and Studio never starts. The check reads the sources (not the
 * declarations, which can drop value-only imports); main.ts is the plugin entry and not part of the
 * shared module.
 */
function findShareCycles (packages: StudioPackage[]): string[] {
  const names = new Set(packages.map((p) => p.name))
  const edges = new Map<string, Set<string>>()

  for (const studioPackage of packages) {
    const targets = new Set<string>()
    for (const file of collectSources(path.join(studioPackage.dir, 'src'))) {
      if (path.basename(file) === 'main.ts') {
        continue
      }
      for (const match of fs.readFileSync(file, 'utf8').matchAll(importPattern)) {
        const name = packageOf(match[1])
        if (name !== studioPackage.name && names.has(name)) {
          targets.add(name)
        }
      }
    }
    edges.set(studioPackage.name, targets)
  }

  const cycles = new Set<string>()
  const visit = (node: string, trail: string[]): void => {
    for (const next of edges.get(node) ?? []) {
      const index = trail.indexOf(next)
      if (index >= 0) {
        const cycle = [...trail.slice(index), next]
        const key = [...new Set(cycle)].sort().join(',')
        if (![...cycles].some((c) => c.startsWith(`${key}|`))) {
          cycles.add(`${key}|${cycle.join(' -> ')}`)
        }
      } else {
        visit(next, [...trail, next])
      }
    }
  }
  for (const name of edges.keys()) {
    visit(name, [name])
  }

  return [...cycles].map((c) => `import cycle between shared packages (deadlocks at runtime): ${c.split('|')[1]}`)
}

/**
 * Compile consumer-check.ts with `@coreshop/*` resolving to the staged packages only. React, antd
 * and @pimcore/studio-ui-bundle come from the repository's node_modules, as they would from the
 * consumer's.
 */
function checkConsumer (packages: StudioPackage[]): void {
  const checkRoot = path.join(repoRoot, 'dist/studio-types/check')
  fs.rmSync(checkRoot, { recursive: true, force: true })
  fs.mkdirSync(checkRoot, { recursive: true })
  fs.copyFileSync(path.join(__dirname, 'consumer-check.ts'), path.join(checkRoot, 'consumer-check.ts'))

  const paths: Record<string, string[]> = {}
  for (const studioPackage of packages) {
    const dir = path.relative(checkRoot, path.join(packagesRoot, studioPackage.name.replace(/^@coreshop\//, '')))
    paths[studioPackage.name] = [`${dir}/src/index.d.ts`]
    paths[`${studioPackage.name}/*`] = [`${dir}/*`]
  }

  const tsconfig = {
    compilerOptions: {
      module: 'ESNext',
      target: 'es2017',
      moduleResolution: 'bundler',
      jsx: 'react',
      strictNullChecks: true,
      esModuleInterop: true,
      allowSyntheticDefaultImports: true,
      experimentalDecorators: true,
      // Third-party declarations (antd, rc-picker) do not pass a full check; unresolvable imports
      // in our declarations are caught above, missing exports in consumer-check.ts below.
      skipLibCheck: true,
      noEmit: true,
      baseUrl: '.',
      paths
    },
    files: ['consumer-check.ts']
  }
  fs.writeFileSync(path.join(checkRoot, 'tsconfig.json'), `${JSON.stringify(tsconfig, null, 2)}\n`)

  console.log('Type-checking consumer-check.ts against the staged packages...')
  execSync('npx tsc -p dist/studio-types/check/tsconfig.json', { cwd: repoRoot, stdio: 'inherit' })
}

main()
