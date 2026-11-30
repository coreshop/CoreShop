# eCommerce Tracking

CoreShop implements e-commerce tracking for Google Analytics 4, Google Tag Manager and the older Google Analytics
(Universal Analytics, gtag/analytics.js enhanced e-commerce) trackers. By default, all ecommerce trackers are disabled
and need to be activated in the configuration.

## What ends up in the page

The trackers collect calls during the request: `gtag(...)` (GA4, gtag), `ga(...)` (analytics.js) and
`dataLayer.push(...)` (Tag Manager, GA4 for Tag Manager). The listener `GtmDataLayerBlockListener` puts them into one
`<script>` before `</head>` of the HTML page:

- Since Pimcore 2026.1 there are no Google Analytics settings in Pimcore any more: CoreShop does not load gtag.js,
  analytics.js or the Tag Manager container. Load them in your layout with your own ids (measurement id, container
  id). The calls of the trackers are queued with the stubs of Google's snippets (`window.dataLayer`, `window.gtag`,
  `window.ga.q`), so they work whether your loader comes before or after them.
- Adding to and removing from the cart are POST requests that redirect: their calls are kept in the session's flash
  bag (`coreshop_tracking_code`) and put into the next page.
- `google-gtag-enhanced-ecommerce` only tracks in "gtag mode" and `google-analytics-enhanced-ecommerce` only outside
  of it: the mode is the `gtagcode` setting of the Google configuration of the site
  (`CoreShop\Bundle\TrackingBundle\Resolver\ConfigResolverInterface::getGoogleConfig()`); decorate the resolver to
  set it.

| Tracker | Product view | Impressions (category) | Cart add / remove | Checkout step | Checkout complete |
|---------|--------------|------------------------|-------------------|---------------|-------------------|
| `google-analytics-4` | `gtag('event', 'view_item')` | `view_item_list` | `add_to_cart` / `remove_from_cart` | `begin_checkout` / `checkout_progress` | `purchase` |
| `google-analytics-4-tag-manager` | `dataLayer` event `view_item` | `view_item_list` | `add_to_cart` / `remove_from_cart` | `begin_checkout` / `checkout_progress` | `purchase` |
| `google-gtag-enhanced-ecommerce` | `gtag('event', 'view_item')` | `view_item_list` | `add_to_cart` / `remove_from_cart` | `begin_checkout` / `checkout_progress` | `purchase` |
| `google-analytics-enhanced-ecommerce` | `ga('ec:setAction', 'detail')` | `ec:addImpression` | `ec:setAction` `add` / `remove` | `ec:setAction` `checkout` | `ec:setAction` `purchase` |
| `google-analytics-universal-ecommerce` | – | – | – | – | `ecommerce:addTransaction`, `addItem`, `send` |
| `google-gtm-enhanced-ecommerce` | `dataLayer` event `csProductDetailImpressions` | `csProductImpressions` | `csAddToCart` / `csRemoveFromCart` | `csCheckout` | `csPurchase` |
| `google-gtm-classic-ecommerce` | – | – | – | – | `dataLayer` push of the transaction |

The storefront scenarios cover this table (`features/ui/frontend/crosscutting/tracking.feature`).

## Available Trackers

CoreShop supports a variety of trackers, including:

- google-analytics-4
- google-analytics-4-tag-manager
- google-analytics-enhanced-ecommerce
- google-analytics-universal-ecommerce
- google-gtag-enhanced-ecommerce
- google-gtm-classic-ecommerce
- google-gtm-enhanced-ecommerce

The configuration also knows `matomo`, but there is no Matomo tracker (template only): enabling it does nothing.

## Enabling Trackers

To enable a specific tracker, modify the configuration as follows:

```yml
core_shop_tracking:
   trackers:
      google-analytics-enhanced-ecommerce:
        enabled: false
      google-analytics-4:
        enabled: false
      google-gtag-enhanced-ecommerce:
        enabled: false
      google-gtm-classic-ecommerce:
        enabled: false
      google-gtm-enhanced-ecommerce:
        enabled: false
      matomo:
        enabled: true
```

### External Resources

For more information on these tracking methods:

- [Google Enhanced E-Commerce](https://developers.google.com/analytics/devguides/collection/analyticsjs/enhanced-ecommerce)
- [Google Enhanced E-Commerce with gtag.js](https://developers.google.com/analytics/devguides/collection/gtagjs/enhanced-ecommerce)
- [Google Tag Manager Enhanced E-Commerce](https://developers.google.com/tag-manager/enhanced-ecommerce)
- [Google Tag Manager Classic E-Commerce](https://support.google.com/tagmanager/answer/6107169?hl=en)
- [Matomo (Piwik) E-Commerce](https://matomo.org/docs/ecommerce-analytics/)

#### Actions

##### Product Impression

```php
$this->get('coreshop.tracking.manager')->trackProductImpression($product);
```

##### Product View

```php
$this->get('coreshop.tracking.manager')->trackProduct($product);
```

##### Product Action Add from Cart

```php
$this->get('coreshop.tracking.manager')->trackCartAdd($cart, $product);
```

##### Product Action Remove from Cart

```php
$this->get('coreshop.tracking.manager')->trackCartRemove($cart, $product);
```

##### Checkout Step

```php
$this->get('coreshop.tracking.manager')->trackCheckoutStep($cart, $stepIdentifier, $isFirstStep, $checkoutOption)
```

##### Checkout Complete

```php
$this->get('coreshop.tracking.manager')->trackCheckoutComplete($order)
```

## Adding a Custom Tracker

To add a custom tracker:

1. Implement the interface `CoreShop\Component\Tracking\Tracker\TrackerInterface`.

2. Register the tracker as a service:

```yaml
App\CoreShop\Tracker\CustomTracker:
  parent: coreshop.tracking.tracker.ecommerce_tracker
  tags:
    - { name: coreshop.tracking.tracker, type: app-custom-tracker }
```

## Google Tag Manager

CoreShop sends data to a `dataLayer` object for Google Tag Manager, which then submits the object to GTM.

### GTM Classic eCommerce

In classic mode, only the order gets submitted when the user reaches the "thank-you" page.

### GTM Enhanced eCommerce

For Google Tag Manager Enhanced eCommerce, there are six Impressions/Events:

- Product Impression
- Product Detail View
- Checkout Step
- Checkout Complete (Purchase)
- Remove Item from Cart
- Add Item to Cart

Each impression/event has specific configurations for GTM tagging, as outlined in the detailed tag config examples
provided.