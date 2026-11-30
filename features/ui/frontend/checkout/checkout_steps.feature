@ui @checkout
Feature: The steps of the checkout guard each other
  In order to place only complete orders
  As a customer
  I can go back to every step, but never skip one that is not done

  Background:
    Given the site operates on a store in "Austria"
    And the store "Austria" is the default store
    And the site operates on locale "en"
    And the site has a product "T-Shirt" priced at 10000
    And the product is active and published and available for store "Austria"
    And the site has a product "Hat" priced at 2000
    And the product is active and published and available for store "Austria"
    And the site has a carrier "Post" and ships for 10 in currency "EUR"
    And the site has a carrier "DHL" and ships for 15 in currency "EUR"
    And the site has a payment provider "Bankwire" using factory "offline"
    And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
    And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11"
    And I am logged in as "john@example.com"
    And I add product "T-Shirt" to the cart

  Scenario: The customer step is done for a logged in customer and forwards to the address step
    When I open the checkout step "customer"
    Then I should be on the checkout step "address"
    And the checkout progress should show:
      | step     | state   |
      | cart     | done    |
      | customer | done    |
      | address  | current |
      | shipping | open    |
      | payment  | open    |
      | summary  | open    |

  Scenario Outline: A later step opened through its address leads to the first step that is not done
    When I open the checkout step "<step>"
    Then I should be on the checkout step "address"

    Examples:
      | step     |
      | shipping |
      | payment  |
      | summary  |

  Scenario: The summary after all steps marks every earlier step as done
    When I check out up to the summary with the carrier "DHL" and the payment provider "Bankwire"
    Then the checkout progress should show:
      | step     | state   |
      | cart     | done    |
      | customer | done    |
      | address  | done    |
      | shipping | done    |
      | payment  | done    |
      | summary  | current |
    And the latest stored cart should have these values:
      | carrier.identifier         | DHL      |
      | paymentProvider.identifier | Bankwire |

  Scenario: Going back through the progress bar keeps what the later steps chose
    Given I check out up to the summary with the carrier "DHL" and the payment provider "Bankwire"
    When I go back to the checkout step "shipping" through the progress bar
    Then I should be on the checkout step "shipping"
    And the shipping step should have the carrier "DHL" chosen
    # the progress bar marks the steps before the current one as done, the later ones as open
    When I go back to the checkout step "address" through the progress bar
    Then I should be on the checkout step "address"
    And the checkout progress should show:
      | step     | state   |
      | cart     | done    |
      | customer | done    |
      | address  | current |
      | shipping | open    |
      | payment  | open    |
      | summary  | open    |
    And the latest stored cart should have these values:
      | carrier.identifier         | DHL      |
      | paymentProvider.identifier | Bankwire |

  Scenario: An unknown step leads to the homepage
    When I open the checkout step "delivery"
    Then I should be on the storefront route "coreshop_index"

  Scenario: The thank-you page of an unknown order leads to the homepage
    When I open the storefront route "coreshop_checkout_thank_you" with "token=this-token-does-not-exist"
    Then I should be on the storefront route "coreshop_index"

  Scenario: A cart changed during the checkout shows its new totals on the summary
    Given I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I add product "Hat" to the cart
    And I open the checkout step "summary"
    Then I should be on the checkout step "summary"
    And the page should show the order items:
      | name    | total   |
      | T-Shirt | €100.00 |
      | Hat     | €20.00  |
    And the page should show the order totals "subtotal €120.00; shipping €10.00; total €130.00"

  Scenario: Removing an item on the summary changes the cart and leads to it
    Given I add product "Hat" to the cart
    And I check out up to the summary with the carrier "Post" and the payment provider "Bankwire"
    When I remove "Hat" on the summary step
    Then I should be on the cart summary page
    And the latest stored cart should have the items:
      | product |
      | T-Shirt |

  Scenario: A carrier that no longer ships the changed cart is replaced by the default carrier
    Given the site has a carrier "Express"
    And the carrier "Express" ships with a rule that has these conditions and actions:
      | kind      | type   | configuration                                            |
      | condition | amount | {"minAmount": 0, "maxAmount": 150, "gross": true}        |
      | action    | price  | {"price": 25, "currency": "{currency:EUR}"}              |
    And I check out up to the summary with the carrier "Express" and the payment provider "Bankwire"
    When I add product "T-Shirt" to the cart
    And I open the checkout step "summary"
    Then I should be on the checkout step "summary"
    And the page should show the order totals "subtotal €200.00; shipping €10.00; total €210.00"
    And the latest stored cart should have these values:
      | carrier.identifier | Post |
    When I go back to the checkout step "shipping" through the progress bar
    Then the shipping step should offer the carriers "Post, DHL"
    And the shipping step should have the carrier "Post" chosen
