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
 * Rsbuild configuration for Pimcore Studio plugins of bundles built on CoreShop.
 *
 * A bundle's Studio plugin does not bundle any CoreShop code. Every `@coreshop/*` package is
 * consumed from the Module Federation share scope with `import: false`: the CoreShop Studio
 * plugins provide them at runtime, exactly like Pimcore Studio provides
 * `@pimcore/studio-ui-bundle` as a remote. The build therefore needs no CoreShop sources (no
 * `vendor/`, no `composer install`); the `@coreshop/*` npm packages only carry type
 * declarations for the type check.
 *
 * Usage, in `rsbuild.config.ts` next to the plugin's package.json:
 *
 *   import { createCoreShopPluginConfig } from '@coreshop/studio-build'
 *
 *   export default createCoreShopPluginConfig({ name: 'deposit', root: __dirname })
 *
 * and in package.json:
 *
 *   "build": "rsbuild build && studio-package-build --build-dir ../../public/studio --out-dir ../../build-dist"
 */

import crypto from 'crypto'
import fs from 'fs'
import path from 'path'
import type { RsbuildConfig, RsbuildPlugins } from '@rsbuild/core'
import { pluginReact } from '@rsbuild/plugin-react'
import { pluginSvgr } from '@rsbuild/plugin-svgr'
import { pluginModuleFederation } from '@module-federation/rsbuild-plugin'
import { pluginGenerateEntrypoints } from '@pimcore/studio-ui-bundle/rsbuild/plugins'

export interface SharedModuleConfig {
  singleton?: boolean
  eager?: boolean
  import?: false | string
  requiredVersion?: false | string
  strictVersion?: boolean
  [key: string]: unknown
}

export interface CoreShopPluginOptions {
  /**
   * Short name of the plugin, e.g. `deposit`. Used for the Module Federation container name and,
   * unless `bundlePrefix` is given, for the public directory (`coreshop<name>`).
   */
  name: string

  /**
   * Directory of the plugin's npm project (the directory of rsbuild.config.ts). Pass `__dirname`.
   */
  root: string

  /**
   * Public directory name of the Symfony bundle under /bundles/, i.e. the bundle name without the
   * `Bundle` suffix in lower case (`CoreShopDepositBundle` -> `coreshopdeposit`).
   * Default: `coreshop<name>`.
   */
  bundlePrefix?: string

  /**
   * The bundle's `Resources` directory. The build is written to `<resourcesDir>/public/studio/<id>`.
   * Default: two levels above `root` (`src/Resources/assets/pimcore-studio` -> `src/Resources`).
   */
  resourcesDir?: string

  /** Plugin entry, relative to `root`. Default: `./src/main.ts`. */
  entry?: string

  /** Additional resolve aliases (e.g. the plugin's own `@CoreShopDeposit` alias). */
  aliases?: Record<string, string>

  /**
   * Additional shared modules. Entries override the defaults, so a plugin can e.g. share one more
   * CoreShop package or another library of the host.
   */
  shared?: Record<string, SharedModuleConfig>

  /** Additional files or directories whose content goes into the build id. */
  buildIdInputs?: string[]

  /** Port of the dev server. Default: 3050. */
  devPort?: number
}

/**
 * CoreShop Studio packages a plugin may import. They are consumed from the share scope only
 * (`import: false`), so the plugin always uses the instance of the installed CoreShop and never
 * ships a copy of its own. Deep imports (`@coreshop/resource/src/...`) are not shared and must not
 * be used: everything a plugin needs is exported from the package entry.
 */
export const coreshopSharedPackages: readonly string[] = [
  '@coreshop/address',
  '@coreshop/core',
  '@coreshop/currency',
  '@coreshop/customer',
  '@coreshop/menu',
  '@coreshop/order',
  '@coreshop/payment',
  '@coreshop/pimcore',
  '@coreshop/product',
  '@coreshop/resource',
  '@coreshop/rule',
  '@coreshop/shipping',
  '@coreshop/store',
  '@coreshop/studio-form',
  '@coreshop/taxation'
]

/**
 * Libraries that must resolve to the host's instances. Rendering with a second React or antd
 * instance breaks hooks and puts components outside Pimcore's ConfigProvider/antd-style theme.
 */
export const hostSharedLibraries: readonly string[] = [
  'react',
  'react-dom',
  'react/jsx-runtime',
  'react/jsx-dev-runtime',
  'react-i18next',
  'i18next',
  '@emotion/react',
  '@emotion/styled',
  'antd',
  'antd-style',
  '@ant-design/colors',
  '@ant-design/icons',
  'classnames',
  'dayjs',
  '@reduxjs/toolkit',
  'react-redux',
  'immer',
  'zustand'
]

/**
 * Module Federation remote for `@pimcore/studio-ui-bundle`: reuses the remote entry Pimcore Studio
 * already loaded, or loads it from `window.StudioUIBundleRemoteUrl`.
 */
export const studioUiBundleRemote = `promise new Promise(resolve => {
  const studioUIBundleRemoteUrl = window.StudioUIBundleRemoteUrl
  const script = document.createElement('script')

  let hasScript = false;

  document.querySelectorAll('script').forEach((el) => {
    const elPathname = el.src.replace(/https?:\\/\\/[^/]+/, '')
    const studioUIBundleRemoteUrlPathname = studioUIBundleRemoteUrl.replace(/https?:\\/\\/[^/]+/, '')

    if (elPathname === studioUIBundleRemoteUrlPathname) {
      hasScript = true;
      return;
    }
  })

  const proxy = {
    get: (request) => window['pimcore_studio_ui_bundle'].get(request),
    init: (...arg) => {
      try {
        return window['pimcore_studio_ui_bundle'].init(...arg)
      } catch(e) {
        console.log('remote container already initialized')
      }
    }
  }

  if (hasScript) {
    resolve(proxy)
    return
  }

  script.src = studioUIBundleRemoteUrl
  script.onload = () => resolve(proxy)
  document.head.appendChild(script);
})
`

const IGNORED_DIRECTORIES = new Set(['node_modules', 'dist', '.rsbuild', '.turbo', '@mf-types'])

function collectFiles (entry: string, files: string[]): void {
  if (!fs.existsSync(entry)) {
    return
  }

  const stat = fs.statSync(entry)
  if (stat.isFile()) {
    files.push(entry)
    return
  }

  if (!stat.isDirectory()) {
    return
  }

  for (const child of fs.readdirSync(entry, { withFileTypes: true })) {
    if (child.isDirectory() && IGNORED_DIRECTORIES.has(child.name)) {
      continue
    }
    collectFiles(path.join(entry, child.name), files)
  }
}

/**
 * Build id derived from the sources: a sha256 over the relative path and content of every file of
 * the plugin's npm project (sources, package.json, package-lock.json, rsbuild.config.ts, tsconfig)
 * and of `extraInputs`. The id is the output directory, the asset prefix and the archive name
 * (build-dist/build-<id>.zip), so it changes whenever the emitted assets can change — and only
 * then. The version of @coreshop/studio-build is pinned in package-lock.json and thus included.
 */
export function computeBuildId (root: string, extraInputs: string[] = []): string {
  const files: string[] = []
  for (const input of [root, ...extraInputs]) {
    collectFiles(path.resolve(root, input), files)
  }

  const unique = [...new Set(files)]
    .map((file) => ({ file, key: path.relative(root, file).split(path.sep).join('/') }))
    .sort((a, b) => (a.key < b.key ? -1 : a.key > b.key ? 1 : 0))

  const hash = crypto.createHash('sha256')
  for (const { file, key } of unique) {
    hash.update(`${key}\0`)
    hash.update(fs.readFileSync(file))
  }

  return hash.digest('hex').slice(0, 32)
}

/**
 * Remove every previous build next to the current one. This also drops the marker Pimcore's
 * BuildArchiveExtractor leaves next to a build it extracted from the committed archive: without
 * the marker the extractor treats the local build as a manual one and does not replace it.
 */
function prepareOutputDirectory (studioPath: string, buildPath: string, buildId: string): void {
  if (fs.existsSync(studioPath)) {
    for (const entry of fs.readdirSync(studioPath, { withFileTypes: true })) {
      if (entry.name === buildId) {
        continue
      }
      fs.rmSync(path.join(studioPath, entry.name), { recursive: true, force: true })
    }
  }

  fs.mkdirSync(buildPath, { recursive: true })
}

export function createCoreShopPluginConfig (options: CoreShopPluginOptions): RsbuildConfig {
  const root = path.resolve(options.root)
  const name = options.name
  const bundlePrefix = options.bundlePrefix ?? `coreshop${name.toLowerCase().replace(/[^a-z0-9]/g, '')}`
  const resourcesDir = path.resolve(options.resourcesDir ?? path.resolve(root, '../..'))
  const entry = options.entry ?? './src/main.ts'
  const devPort = options.devPort ?? 3050

  const isDevServer = process.env.NODE_ENV === 'dev-server'
  const mode: 'development' | 'production' = process.env.NODE_ENV === 'production' || process.env.NODE_ENV === undefined
    ? 'production'
    : 'development'

  const buildId = process.env.PIMCORE_BUILD_ID ?? (isDevServer ? 'dev' : computeBuildId(root, options.buildIdInputs))
  const studioPath = path.join(resourcesDir, 'public/studio')
  const buildPath = path.join(studioPath, buildId)
  const assetPrefix = `/bundles/${bundlePrefix}/studio/${buildId}`

  prepareOutputDirectory(studioPath, buildPath, buildId)
  // studio-package-build reads the id of the build it packages from this file
  fs.writeFileSync(path.join(buildPath, '.build-id'), `${buildId}\n`)

  const shared: Record<string, SharedModuleConfig> = {}
  for (const library of hostSharedLibraries) {
    shared[library] = { singleton: true, eager: false, requiredVersion: false, strictVersion: false }
  }
  for (const pkg of coreshopSharedPackages) {
    shared[pkg] = { import: false, singleton: true, eager: false, requiredVersion: false, strictVersion: false }
  }
  Object.assign(shared, options.shared ?? {})

  const tsconfigPath = path.join(root, 'tsconfig.json')

  const plugins: RsbuildPlugins = [
    pluginModuleFederation({
      name: bundlePrefix,
      filename: 'static/js/remoteEntry.js',
      exposes: { '.': entry },
      // The promise-based remote cannot be resolved at build time
      dts: false,
      remotes: { '@pimcore/studio-ui-bundle': studioUiBundleRemote },
      shared
    } as any),
    pluginGenerateEntrypoints(),
    pluginReact(),
    pluginSvgr({ svgrOptions: { icon: true, typescript: true } })
  ]

  return {
    mode,
    root,
    server: {
      port: devPort,
      publicDir: { copyOnBuild: false }
    },
    dev: {
      ...(!isDevServer ? { assetPrefix } : {}),
      client: { host: 'localhost', port: devPort, protocol: 'ws' },
      hmr: true
    },
    source: {
      entry: { main: entry },
      decorators: { version: 'legacy' },
      ...(fs.existsSync(tsconfigPath) ? { tsconfigPath } : {})
    },
    resolve: {
      alias: options.aliases ?? {}
    },
    output: {
      manifest: true,
      assetPrefix,
      distPath: { root: buildPath }
    },
    tools: {
      bundlerChain: (chain) => {
        chain.output.uniqueName(bundlePrefix)
      }
    },
    plugins
  }
}
