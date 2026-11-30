<?php

declare(strict_types=1);

/*
 * CoreShop
 *
 * This source file is available under the terms of the
 * CoreShop Commercial License (CCL)
 * Full copyright and license information is available in
 * LICENSE.md which is distributed with this source code.
 *
 * @copyright  Copyright (c) CoreShop GmbH (https://www.coreshop.com)
 * @license    CoreShop Commercial License (CCL)
 *
 */

namespace CoreShop\Bundle\TestBundle\Context\Ui\Frontend;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use CoreShop\Bundle\TestBundle\Context\ObjectIdPlaceholderTrait;
use CoreShop\Bundle\TestBundle\Context\Ui\Studio\StepArgumentTrait;
use CoreShop\Bundle\TestBundle\Element\Frontend\FlashMessagesElementInterface;
use CoreShop\Bundle\TestBundle\Element\Frontend\PaginationElementInterface;
use CoreShop\Bundle\TestBundle\Page\Frontend\StorefrontPageInterface;
use CoreShop\Bundle\TestBundle\Service\SharedStorageInterface;
use Pimcore\Model\DataObject\Concrete;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Webmozart\Assert\Assert;

/**
 * Generic steps for any page of the storefront: opening routes and pages, where the visitor
 * ended up (status, route, the page's main element), flash messages, the pagination, browser
 * sessions and requests sent without the page (CSRF checks).
 *
 * Names and values are captured with their quotes (see {@see StepArgumentTrait}).
 *
 * Shop-specific placeholders of route parameters and form data (`{cart_item:T-Shirt}`, ...) are
 * added by subclasses through {@see self::replacePlaceholders()}; CoreShop's storefront context
 * (`coreshop.behat.context.ui.storefront`) extends this one with them and with steps for its
 * customers, carts and wishlists. Use either this context or a subclass in a suite, not both.
 */
class StorefrontContext implements Context
{
    use StepArgumentTrait;
    use ObjectIdPlaceholderTrait;

    /**
     * The response of the last request sent with "I send a ... request" / "I post the storefront form ... directly".
     *
     * @var array{status: int, url: string, redirected: bool, headers: array<string, string>}|null
     */
    private ?array $lastRequest = null;

    public function __construct(
        protected SharedStorageInterface $sharedStorage,
        protected StorefrontPageInterface $storefrontPage,
        protected FlashMessagesElementInterface $flashMessages,
        protected PaginationElementInterface $pagination,
    ) {
    }

    #[BeforeScenario]
    public function forgetTheRequestsAndBrowserSessions(): void
    {
        $this->lastRequest = null;
        $this->storefrontPage->resetBrowserSessions();
    }

    /**
     * Opens a route of the storefront. Parameters are a query string
     * (`address={address.id}&name={address.street}`, `coreshop[text]=Shirt`); `{key.path}` is
     * replaced by a property of an entity of the shared storage (`{order.token}`), `{category:Shoes}`
     * by the id of the data object with that key. Instead of a
     * route name, `link of "<key>"` opens the link (slug) of a data object of the shared storage
     * (`link of "product"`).
     */
    #[Given('/^I opened the storefront route ("[^"]+")(?: with ("[^"]*"))?$/')]
    #[When('/^I open the storefront route ("[^"]+")(?: with ("[^"]*"))?$/')]
    public function iOpenTheStorefrontRoute(string $route, ?string $parameters = null): void
    {
        $this->storefrontPage->openPath($this->resolveStorefrontPath($route, $parameters));
    }

    /**
     * Whether Pimcore's full page cache serves a page to the current visitor (with the cookies of the browser):
     * the browser requests the page twice (a fresh browser opens it first), and the second answer must (not) be a
     * cache hit (header `X-Pimcore-Output-Cache-Tag`). With "because", the reason Pimcore gives for not caching the
     * first answer (`X-Pimcore-Output-Cache-Disable-Reason`) must contain the text: open a page without forms first
     * to see the reason of a visitor without session (the route), afterwards the session holds the page's CSRF
     * tokens. Routes and parameters like "I open the
     * storefront route" (`"link of product"` for the slug of a data object). Only meaningful in an environment with
     * the full page cache enabled (profile `ui_cache`).
     */
    #[Then('/^the storefront route ("[^"]+")(?: with ("[^"]*"))? should (not )?be served from the full page cache(?: because ("[^"]+"))?$/')]
    public function theStorefrontRouteShouldBeServedFromTheFullPageCache(string $route, ?string $parameters = null, string $not = '', ?string $reason = null): void
    {
        $path = $this->resolveStorefrontPath($route, $parameters);

        if (!$this->storefrontPage->showsAPage()) {
            $this->storefrontPage->openPath($path);
        }

        $first = $this->storefrontPage->sendRequest('GET', $path);
        $response = $this->storefrontPage->sendRequest('GET', $path);
        $hit = isset($response['headers']['x-pimcore-output-cache-tag']);
        $disableReason = $first['headers']['x-pimcore-output-cache-disable-reason'] ?? $response['headers']['x-pimcore-output-cache-disable-reason'] ?? '';
        // the messages go through sprintf() of the assertions again (paths contain %5B)
        $shown = str_replace('%', '%%', rawurldecode($path));

        Assert::same($response['status'], 200, sprintf('%s answered with status %d.', $shown, $response['status']));
        Assert::same($hit, '' === $not, sprintf(
            '%s should %sbe served from the full page cache, but it was %s (reason for not caching: "%s").',
            $shown,
            $not,
            $hit ? 'a cache hit' : 'rendered',
            str_replace('%', '%%', $disableReason),
        ));

        if (null !== $reason) {
            Assert::contains($disableReason, $this->unquote($reason), sprintf('Pimcore gave the reason "%%s" for not caching %s.', $shown));
        }
    }

    /**
     * The path of a route (or of `link of <key>`) with parameters as "I open the storefront route" takes them.
     */
    protected function resolveStorefrontPath(string $route, ?string $parameters = null): string
    {
        $route = $this->unquote($route);
        $parameters = $this->resolveParameters($this->unquote((string) $parameters));

        if (1 === preg_match('/^link of "?([a-z_]+)"?$/', $route, $match)) {
            $object = $this->sharedStorage->get($match[1]);
            Assert::isInstanceOf($object, Concrete::class);

            $query = http_build_query($parameters);

            return (string) $object->getClass()->getLinkGenerator()->generate($object, ['_locale' => 'en']) . ('' !== $query ? '?' . $query : '');
        }

        return $this->storefrontPage->generatePath($route, $parameters);
    }

    /**
     * Another browser session, like a second browser: the cookies of the current session are kept
     * under its name ("main" at the start of a scenario) and those of the named one restored (none
     * for a new one: a new visitor without session, cart or login). Switching back continues the
     * first session where it was.
     */
    #[Given('/^I (?:switch|switched) to the browser session ("[^"]+")$/')]
    public function iSwitchToTheBrowserSession(string $name): void
    {
        $this->storefrontPage->switchBrowserSession($this->unquote($name));
    }

    /**
     * A request sent by the browser without the page's links or forms, as another site (or a crafted
     * link) would send it: same origin, with the session cookie, redirects followed. Route parameters
     * like "I open the storefront route" (CoreShop's subclass adds `{cart_item:T-Shirt}`,
     * `{wishlist_item:T-Shirt}`, `{cart_of:jane@example.com}`, `{named_cart:Project A}`); the form data is a query string,
     * `{form_token:coreshop}` is the CSRF token of that Symfony form of the current page (a valid token,
     * but of another form), `{csrf_token:coreshop_cart_remove}` the token the page renders for an action
     * (`data-test-csrf-token`).
     */
    #[When('/^I send a (GET|POST) request to the storefront route ("[^"]+")(?: with ("[^"]*"))?(?: and the form data ("[^"]*"))?$/')]
    public function iSendARequestToTheStorefrontRoute(string $method, string $route, ?string $parameters = null, ?string $formData = null): void
    {
        $formData = (string) preg_replace_callback(
            '/\{(form_token|csrf_token):([^}]+)\}/',
            fn (array $match): string => rawurlencode((string) ('form_token' === $match[1] ? $this->storefrontPage->getFormToken($match[2]) : $this->storefrontPage->getCsrfToken($match[2]))),
            $this->unquote((string) $formData),
        );

        $this->lastRequest = $this->storefrontPage->sendRequest(
            $method,
            $this->storefrontPage->generatePath($this->unquote($route), $this->resolveParameters($this->unquote((string) $parameters))),
            $this->resolveParameters($formData),
        );
    }

    /**
     * Posts a form of the current page with its values (CSRF token included) and some fields
     * replaced, like a crafted request: `"list={cart_of:jane@example.com}&deleteList="`.
     */
    #[When('/^I post the storefront form ("[^"]*") directly with ("[^"]*")$/')]
    public function iPostTheStorefrontFormDirectlyWith(string $form, string $values): void
    {
        $this->lastRequest = $this->storefrontPage->postFormDirectly($this->unquote($form), $this->resolveParameters($this->unquote($values)));
    }

    #[Then('/^the storefront should have answered the request with status (\d{3})$/')]
    public function theStorefrontShouldHaveAnsweredTheRequestWithStatus(string $status): void
    {
        Assert::notNull($this->lastRequest, 'No request has been sent.');
        Assert::same($this->lastRequest['status'], (int) $status, sprintf('The request was answered with status %d (%s), expected %s.', $this->lastRequest['status'], $this->lastRequest['url'], $status));
    }

    /**
     * Where the request ended up after its redirects (status 200 there); route parameters as a query string.
     */
    #[Then('/^the storefront should have redirected the request to the storefront route ("[^"]+")(?: with ("[^"]*"))?$/')]
    public function theStorefrontShouldHaveRedirectedTheRequestTo(string $route, ?string $parameters = null): void
    {
        Assert::notNull($this->lastRequest, 'No request has been sent.');

        $path = static fn (string $url): string => (string) preg_replace('#^/index(_test|_test_precision|_test_cache)?\.php#', '', (string) parse_url($url, \PHP_URL_PATH));
        $expected = $path($this->storefrontPage->generatePath($this->unquote($route), $this->resolveParameters($this->unquote((string) $parameters))));
        $actual = $path($this->lastRequest['url']);

        Assert::true($this->lastRequest['redirected'], sprintf('The request was not redirected, it was answered with status %d at %s.', $this->lastRequest['status'], $actual));
        Assert::same($actual, $expected, sprintf('The request was redirected to %s, expected %s.', $actual, $expected));
        Assert::same($this->lastRequest['status'], 200, sprintf('The redirect target %s answered with status %d.', $actual, $this->lastRequest['status']));
    }

    /**
     * Deletes one cookie, e.g. the session cookie (`MOCKSESSID` in the test environment), like a browser that
     * was closed and kept only its persistent cookies (remember me).
     */
    #[Given('/^the browser (?:dropped|drops) the storefront cookie ("[^"]+")$/')]
    public function theBrowserDropsTheStorefrontCookie(string $name): void
    {
        $name = $this->unquote($name);
        Assert::inArray($name, $this->storefrontPage->getCookieNames(), sprintf('The browser has no cookie "%s", it has %s.', $name, implode(', ', $this->storefrontPage->getCookieNames())));

        $this->storefrontPage->deleteCookie($name);
    }

    /**
     * Sets a cookie of the storefront for the following requests (path "/").
     */
    #[Given('/^the browser has the storefront cookie ("[^"]+") with the value ("[^"]*")$/')]
    public function theBrowserHasTheStorefrontCookie(string $name, string $value): void
    {
        $this->storefrontPage->setCookie($this->unquote($name), $this->unquote($value));
    }

    #[Then('/^the browser should (not )?have the storefront cookie ("[^"]+")$/')]
    public function theBrowserShouldHaveTheStorefrontCookie(string $not, string $name): void
    {
        $names = $this->storefrontPage->getCookieNames();
        $has = in_array($this->unquote($name), $names, true);

        Assert::same($has, '' === $not, sprintf('The browser should %shave the cookie %s, it has %s.', $not, $name, implode(', ', $names)));
    }

    #[When('/^I open the storefront path ("[^"]+")$/')]
    public function iOpenTheStorefrontPath(string $path): void
    {
        $this->storefrontPage->openPath($this->unquote($path));
    }

    #[When('/^I open the storefront path ("[^"]+") on the host ("[^"]+")$/')]
    public function iOpenTheStorefrontPathOnTheHost(string $path, string $host): void
    {
        $this->storefrontPage->openPathOnHost($this->unquote($path), $this->unquote($host));
    }

    #[Then('/^the storefront should answer with status (\d{3})$/')]
    public function theStorefrontShouldAnswerWithStatus(string $status): void
    {
        $actual = $this->storefrontPage->getResponseStatus();

        if ($actual !== (int) $status) {
            throw new \RuntimeException(sprintf('Expected status %s, got %s: %s', $status, $actual ?? 'none', $this->storefrontPage->describe()));
        }
    }

    /**
     * The route printed by the layout; `"/regex/"` for the dynamic routes of slugs
     * (`data_object_<id>_0_/en/t-shirt`).
     */
    #[Then('/^I should be on the storefront route ("[^"]+")$/')]
    public function iShouldBeOnTheStorefrontRoute(string $route): void
    {
        $actual = $this->storefrontPage->getCurrentRoute();
        $expected = $this->unquote($route);
        $matches = strlen($expected) > 2 && str_starts_with($expected, '/') && str_ends_with($expected, '/')
            ? 1 === preg_match($expected, (string) $actual)
            : $actual === $expected;

        if (!$matches) {
            throw new \RuntimeException(sprintf('Expected the route %s, got "%s": %s', $route, $actual ?? 'none', $this->storefrontPage->describe()));
        }
    }

    /**
     * The query parameters of the current address, in any order (`sku[]=SKU-1&sort=name_desc`, lists too;
     * `{category:Boots}` is the id of that category); `""` for none.
     */
    #[Then('/^the storefront address should have the query ("[^"]*")$/')]
    public function theStorefrontAddressShouldHaveTheQuery(string $query): void
    {
        $actual = [];
        $expected = [];
        parse_str((string) parse_url($this->storefrontPage->getCurrentPath(), \PHP_URL_QUERY), $actual);
        parse_str($this->replaceObjectIdPlaceholders($this->unquote($query)), $expected);

        // Keys in any order, the values of a list (`sku[]=a&sku[]=b`) as well.
        $normalize = static function (array $parameters) use (&$normalize): array {
            $parameters = array_map(static fn ($value) => is_array($value) ? $normalize($value) : (string) $value, $parameters);
            array_is_list($parameters) ? sort($parameters) : ksort($parameters);

            return $parameters;
        };

        if ($normalize($actual) !== $normalize($expected)) {
            throw new \RuntimeException(sprintf('Expected the query %s, got "%s": %s', $query, urldecode((string) parse_url($this->storefrontPage->getCurrentPath(), \PHP_URL_QUERY)), $this->storefrontPage->describe()));
        }
    }

    #[Then('/^I should be on the storefront path ("[^"]+")$/')]
    public function iShouldBeOnTheStorefrontPath(string $path): void
    {
        Assert::same($this->storefrontPage->getCurrentPath(), $this->unquote($path));
    }

    /**
     * An element of the page by its test attribute: `"cart-empty"` (`data-test-cart-empty`),
     * `"checkout-step-content=address"` (`data-test-checkout-step-content="address"`).
     */
    #[Then('/^the storefront page should show ("[^"]+")$/')]
    public function theStorefrontPageShouldShow(string $element): void
    {
        [$name, $value] = $this->testElement($element);

        if (!$this->storefrontPage->hasTestElement($name, $value)) {
            throw new \RuntimeException(sprintf('The page does not show %s: %s', $element, $this->storefrontPage->describe()));
        }
    }

    #[Then('/^the storefront page should not show ("[^"]+")$/')]
    public function theStorefrontPageShouldNotShow(string $element): void
    {
        [$name, $value] = $this->testElement($element);

        if ($this->storefrontPage->hasTestElement($name, $value)) {
            throw new \RuntimeException(sprintf('The page shows %s: %s', $element, $this->storefrontPage->describe()));
        }
    }

    /**
     * A text the visitor sees on the page (labels, headings, buttons: the language of the page); `/regex/` is matched
     * as a regular expression.
     */
    #[Then('/^the storefront page should (not )?show the text ("[^"]+")$/')]
    public function theStorefrontPageShouldShowTheText(string $not, string $text): void
    {
        $text = $this->unquote($text);
        $visible = $this->storefrontPage->getVisibleText();
        $found = strlen($text) > 2 && str_starts_with($text, '/') && str_ends_with($text, '/') ? 1 === preg_match($text . 'u', $visible) : str_contains($visible, $text);

        if ($found !== ('' === $not)) {
            throw new \RuntimeException(sprintf('The page %s the text "%s": %s', '' === $not ? 'does not show' : 'shows', $text, $this->storefrontPage->describe()));
        }
    }

    /**
     * No message key of a missing translation (`coreshop.ui.cart`, `app.form.name`): a key without translation in any
     * language is shown as it is.
     */
    #[Then('/^the storefront page should show no translation keys$/')]
    public function theStorefrontPageShouldShowNoTranslationKeys(): void
    {
        if (preg_match_all('/\b[a-z][a-z0-9_]*(?:\.[a-z0-9_]+){2,}\b/', $this->storefrontPage->getVisibleText(), $matches)) {
            $keys = array_values(array_filter(array_unique($matches[0]), static fn (string $key): bool => !str_contains($key, '@') && !preg_match('/\.(com|org|net|at|de|php|html)$/', $key)));

            if ([] !== $keys) {
                throw new \RuntimeException(sprintf('The page shows the translation keys %s: %s', implode(', ', $keys), $this->storefrontPage->describe()));
            }
        }
    }

    #[Then('/^the storefront page title should be ("[^"]*")$/')]
    public function theStorefrontPageTitleShouldBe(string $title): void
    {
        Assert::same($this->storefrontPage->getTitle(), $this->unquote($title), sprintf('The page title is %%s, expected %%s (%s).', str_replace('%', '%%', $this->storefrontPage->describe())));
    }

    /**
     * A `<meta>` tag by its name or property (`description`, `og:title`); "" for none.
     */
    #[Then('/^the storefront page should have the meta ("[^"]+") ("[^"]*")$/')]
    public function theStorefrontPageShouldHaveTheMeta(string $name, string $content): void
    {
        $actual = (string) $this->storefrontPage->getMeta($this->unquote($name));
        $expected = $this->unquote($content);

        // "/regex/" for values that depend on the environment (the host of og:image, thumbnail paths)
        if (strlen($expected) > 1 && str_starts_with($expected, '/') && str_ends_with($expected, '/')) {
            Assert::regex($actual, $expected, sprintf('The meta %s is %%s, expected it to match %s.', $name, str_replace('%', '%%', $expected)));

            return;
        }

        Assert::same($actual, $expected, sprintf('The meta %s is %%s, expected %%s.', $name));
    }

    #[Then('/^the storefront page should show ("[^"]+") (\d+) times?$/')]
    public function theStorefrontPageShouldShowTimes(string $element, string $count): void
    {
        [$name, $value] = $this->testElement($element);
        $actual = $this->storefrontPage->countTestElements($name, $value);

        if ($actual !== (int) $count) {
            throw new \RuntimeException(sprintf('The page shows %s %d times, expected %d: %s', $element, $actual, (int) $count, $this->storefrontPage->describe()));
        }
    }

    #[Then('/^I should see the (success|error|info|warning) message ("[^"]+")$/')]
    public function iShouldSeeTheMessage(string $type, string $text): void
    {
        $this->flashMessages->waitForMessage('error' === $type ? 'danger' : $type, $this->unquote($text));
    }

    #[Then('/^I should see no storefront messages$/')]
    public function iShouldSeeNoMessages(): void
    {
        if ([] !== $this->flashMessages->getMessages()) {
            throw new \RuntimeException(sprintf('The page shows the messages %s.', json_encode($this->flashMessages->getMessages(), \JSON_UNESCAPED_UNICODE)));
        }
    }

    #[Then('/^the pagination should offer the pages ("[^"]+")$/')]
    public function thePaginationShouldOfferThePages(string $pages): void
    {
        Assert::same(implode(', ', $this->pagination->getPages()), $this->unquote($pages));
    }

    #[Then('/^the pagination should show page ("\d+") as the current one$/')]
    public function thePaginationShouldShowTheCurrentPage(string $page): void
    {
        Assert::same($this->pagination->getCurrentPage(), (int) $this->unquote($page));
    }

    #[Then('/^the pagination should (not )?offer a previous page$/')]
    public function thePaginationShouldOfferAPreviousPage(?string $not = null): void
    {
        Assert::same($this->pagination->hasPrevious(), '' === (string) $not);
    }

    #[Then('/^the pagination should (not )?offer a next page$/')]
    public function thePaginationShouldOfferANextPage(?string $not = null): void
    {
        Assert::same($this->pagination->hasNext(), '' === (string) $not);
    }

    #[Then('/^there should be no pagination$/')]
    public function thereShouldBeNoPagination(): void
    {
        Assert::false($this->pagination->isShown(), 'The page shows a pagination.');
    }

    #[When('/^I go to page ("\d+") of the pagination$/')]
    public function iGoToPageOfThePagination(string $page): void
    {
        $this->pagination->goToPage((int) $this->unquote($page));
    }

    #[When('/^I go to the next page of the pagination$/')]
    public function iGoToTheNextPage(): void
    {
        $this->pagination->goToNext();
    }

    #[When('/^I go to the previous page of the pagination$/')]
    public function iGoToThePreviousPage(): void
    {
        $this->pagination->goToPrevious();
    }

    /**
     * Opens every route of the table (columns `route`, `parameters`, `landing`, `element` as in
     * the route outline) in turn, as the visitor of the scenario.
     */
    #[Then('/^these storefront routes should show:$/')]
    public function theseStorefrontRoutesShouldShow(TableNode $table): void
    {
        foreach ($table->getColumnsHash() as $row) {
            $this->iOpenTheStorefrontRoute('"' . $row['route'] . '"', '"' . ($row['parameters'] ?? '') . '"');
            $this->theStorefrontShouldAnswerWithStatus('200');
            $this->iShouldBeOnTheStorefrontRoute('"' . $row['landing'] . '"');
            $this->theStorefrontPageShouldShow('"' . $row['element'] . '"');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveParameters(string $parameters): array
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();

        $parameters = $this->replaceObjectIdPlaceholders($this->replacePlaceholders($parameters));

        $resolved = (string) preg_replace_callback(
            '/\{([a-z_]+)(?:\.([A-Za-z0-9_.]+))?\}/',
            function (array $match) use ($propertyAccessor): string {
                $value = $this->sharedStorage->get($match[1]);

                if (isset($match[2])) {
                    $value = $propertyAccessor->getValue($value, $match[2]);
                }

                return rawurlencode((string) $value);
            },
            $parameters,
        );

        $result = [];
        parse_str($resolved, $result);

        return $result;
    }

    /**
     * Replaces the placeholders of the shop in route parameters and form data, before `{category:Shoes}`
     * (object ids) and `{key.path}` (shared storage) are replaced. Nothing to replace by default.
     */
    protected function replacePlaceholders(string $value): string
    {
        return $value;
    }

    /**
     * @return array{string, ?string}
     */
    private function testElement(string $element): array
    {
        $parts = explode('=', $this->unquote($element), 2);

        return [$parts[0], $parts[1] ?? null];
    }
}
