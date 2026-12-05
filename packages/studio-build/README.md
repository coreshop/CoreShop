# @coreshop/studio-build

Rsbuild configuration for Pimcore Studio plugins of bundles built on CoreShop.

The plugin bundles no CoreShop code: `@coreshop/*` is consumed from the Module Federation share
scope with `import: false` and provided at runtime by the CoreShop Studio plugins. The
`@coreshop/*` npm packages contain only type declarations.

```typescript
// rsbuild.config.ts
import { createCoreShopPluginConfig } from '@coreshop/studio-build'

export default createCoreShopPluginConfig({ name: 'deposit', root: __dirname })
```

```json
"build": "rsbuild build && studio-package-build --build-dir ../../public/studio --out-dir ../../build-dist"
```

See `docs/03_Development/14_Studio/08_External_Plugins.md` in coreshop/CoreShop.
