# Storefront Assets (JavaScript and CSS)

The storefront scripts and styles are built with Webpack Encore. The sources live in
`src/CoreShop/Bundle/FrontendBundle/Resources/assets/`, the built files are committed in
`src/CoreShop/Bundle/FrontendBundle/Resources/public/build/` (`app.js`, `app.css`, fonts, images, flags,
`manifest.json`, `entrypoints.json`) and are served as `/bundles/coreshopfrontend/build/`. A change to a source
file does nothing in the shop until the build is regenerated and committed with it.

| Source | What it does |
|--------|--------------|
| `js/app.ts` | Entry point: styles, Bootstrap, the plugins and scripts below, the product carousel |
| `js/plugin/coreshop.plugin.quantity.js` | Quantity fields (`input.cs-unit-input`) with a -/+ spinner; step and precision follow the unit (see below) |
| `js/plugin/coreshop.plugin.variant.js` | Variant selector of the product page (`.product-info__attributes`) |
| `js/scripts/shop.js` | Sort and page size selects of listings, address selects of the checkout, payment provider settings, shipping calculator, copy-to-clipboard |
| `js/scripts/variant.js` | Starts the variant selector and disables the add-to-cart button while a choice names no variant |
| `scss/*.scss` | Styles |

## Building

The build is reproducible: building the unchanged sources reproduces the committed files byte for byte. Use exactly
this toolchain:

- Node.js **22.14.0** (npm 10.9.2),
- the committed `package-lock.json` (`@symfony/webpack-encore` 4.7.0, webpack 5.105.0, Babel 7.25, Sass 1.79.4),
  installed with `npm ci`.

```bash
cd src/CoreShop/Bundle/FrontendBundle/Resources/assets
nvm use 22.14.0        # or any way to run Node 22.14.0
npm ci                 # installs the lock file exactly; node_modules/ is ignored by git
npm run build          # encore production: cleans and writes ../public/build/
git status ../public/build
```

Before you change a source file, run the build once on the unchanged sources: `git status` must show no change in
`public/build/`. Then the diff of `public/build/app.js` (and `app.css`) after your change contains only your change.
A different Node, npm or package version produces a completely different minified file; do not commit such a build.

`npm run watch` (`encore dev --watch`) builds an unminified development version with source maps into the same
directory, for local work only: run `npm run build` before committing.

Upgrading the toolchain (for example `@symfony/webpack-encore` 5+, which needs an ESM `webpack.config.mjs`, Babel 8
without `useBuiltIns`/`corejs` in favour of `babel-plugin-polyfill-corejs3`, `sass-loader` 16 and Node >= 22.18) is a
change of its own: it rewrites the whole built output, so do it in a separate commit together with the rebuilt files
and update the versions above.

## Behaviour of the scripts

- **Quantity fields** (`coreshop.plugin.quantity.js`): the server renders `step`, `min` and `data-cs-unit-precision`
  for the unit of the cart item, or for the default unit of the product while a new item has none
  (`CoreBundle/Form/Extension/CartItemTypeExtension`, `QuantityTypeExtension`). A unit select
  (`select.cs-unit-selector`, every one on the page) with the same `data-cs-unit-identifier` as the field sets the
  field's `step` (`1`, `0.1`, `0.01`, ...) and `data-cs-unit-precision` from the `data-cs-unit-precision` of the chosen
  option. The spinner counts in steps of the field and does not go below `min`. Typed values are not rewritten; the
  browser checks them against `step`/`min`, and the server rejects quantities of 0 and below and quantities with more
  decimal places than the unit allows (none without units) with an error message.
- **Variant selector** (`coreshop.plugin.variant.js`): the first attribute group can always be chosen, every further
  group once the group before it has a choice; choosing the last group opens the matching variant. On the page of a
  master product (no selection) the values of the first group are offered.
- **Listings** (`shop.js`, `.site-reload` selects): choosing another sort order or page size reloads the page with the
  new value and without `page`, i.e. on the first page.
- **Checkout address step** (`shop.js`): the address selects are optional; guests (address form instead of selects)
  and customers without addresses no longer break the remaining scripts of the page. The checkbox "Invoice Address is
  Shipping Address" shows and hides the shipping address select and its "add new shipping address" link (customers)
  or the shipping address fields (guests).
- **Payment settings** (`shop.js` `initPaymentSettings`, payment step and revise page): the templates render one
  prototype per gateway factory with a settings form (`<div id="<select id>_<factory>" data-prototype>`), the options
  of the provider select carry `data-factory`; choosing a provider puts the prototype of its factory into
  `.paymentSettings` (empty for a gateway without settings). The settings the server rendered for the provider of
  the cart stay until another provider is chosen.
