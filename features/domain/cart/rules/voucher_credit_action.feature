@domain @cart
Feature: A credit voucher pays the cart
  In order to let customers spend gift cards
  As a shop owner
  I want a credit voucher to pay the cart like a payment: the prices and taxes stay, the amount to pay shrinks

  # A credit voucher is a multi-purpose voucher (EU VAT): a means of payment, not a discount. It pays the gross
  # total up to its remaining credit (a neutral "voucher_credit" adjustment), the rest is paid with the payment
  # provider. Shoe: 100.00 net, 20% tax, 120.00 gross.

  Background:
    Given the site operates on a store in "Austria"
    And the site has a currency "Euro" with iso "EUR"
    And I am in country "Austria"
    And the site has a tax rate "AT" with "20%" rate
    And the site has a tax rule group "AT"
    And the tax rule group has a tax rule for country "Austria" with tax rate "AT"
    And the site has a product "Shoe" priced at 10000
    And the product has the tax rule group "AT"
    And I add the product "Shoe" to my cart
    And adding a cart price rule named "credit"
    And the cart rule is active
    And the cart rule is a voucher rule with code "asdf"
    And the cart rule has a action voucher credit

  Scenario: A credit of 20 euro pays a part of the cart, the prices and taxes stay
    Given the voucher code "asdf" is a credit voucher with credit "2000" in currency "EUR"
    When I apply the voucher code "asdf" to my cart
    Then the cart discount should be "0" including tax
    And the cart total should be "10000" excluding tax
    And the cart total should be "12000" including tax
    And the cart total tax should be "2000"
    And the voucher "asdf" should pay "2000" of the cart
    And the cart amount to pay should be "10000"

  Scenario: A credit of 200 euro pays the whole cart and keeps the rest
    Given the voucher code "asdf" is a credit voucher with credit "20000" in currency "EUR"
    When I apply the voucher code "asdf" to my cart
    Then the cart discount should be "0" including tax
    And the cart total should be "12000" including tax
    And the cart total tax should be "2000"
    And the voucher "asdf" should pay "12000" of the cart
    And the cart amount to pay should be "0"
    And the voucher code "asdf" should have used the credit "0"

  Scenario: A credit spent in part before pays with what is left
    Given the voucher code "asdf" is a credit voucher with credit "20000" in currency "EUR" and credit used "10000"
    When I apply the voucher code "asdf" to my cart
    Then the cart total should be "12000" including tax
    And the voucher "asdf" should pay "10000" of the cart
    And the cart amount to pay should be "2000"

  Scenario: A credit in another currency pays its value in the currency of the store
    Given the site has a currency "Dollar" with iso "USD"
    And the currency "EUR" has a exchange-rate to currency "USD" of "2"
    And the voucher code "asdf" is a credit voucher with credit "10000" in currency "USD"
    When I apply the voucher code "asdf" to my cart
    Then the cart total should be "12000" including tax
    And the voucher "asdf" should pay "5000" of the cart
    And the cart amount to pay should be "7000"

  Scenario: Two credit vouchers pay one after the other
    Given the voucher code "asdf" is a credit voucher with credit "5000" in currency "EUR"
    And adding a cart price rule named "credit 2"
    And the cart rule is active
    And the cart rule is a voucher rule with code "qwer"
    And the cart rule has a action voucher credit
    And the voucher code "qwer" is a credit voucher with credit "10000" in currency "EUR"
    When I apply the voucher code "asdf" to my cart
    And I apply the voucher code "qwer" to my cart
    Then the cart total should be "12000" including tax
    And the voucher "asdf" should pay "5000" of the cart
    And the voucher "qwer" should pay "7000" of the cart
    And the cart amount to pay should be "0"
