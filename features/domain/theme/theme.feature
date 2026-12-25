@domain @theme
Feature: In order to allow multishop with different designs
  we allow each store a different template

  Background:
    Given the site operates on a store in "Austria"

  Scenario: Default Store theme
    Then the current theme name should be "standard"

  Scenario: Store Theme
    Given the site has a country "Germany" with currency "EUR"
    And the country "Germany" is active
    And the site has a store "Germany" with country "Germany" and currency "EUR"
    And the store "Germany" uses theme "germany"
    And I am in store "Germany"
    Then the current theme name should be "germany"

  Scenario: Multiple Stores with one active
    Given the site has a country "Germany" with currency "EUR"
    And the country "Germany" is active
    And the site has a store "Germany" with country "Germany" and currency "EUR"
    And the store "Germany" uses theme "germany"
    Then the current theme name should be "standard"


  Scenario: The theme helper restores the theme when the closure throws an exception
    Given the site has a theme "coreshop/behat-store-theme"
    And the site has a theme "coreshop/behat-mail-theme"
    And the theme "coreshop/behat-store-theme" is the current theme
    When the theme helper runs a closure that throws an exception with the theme "coreshop/behat-mail-theme"
    Then the closure should have run with the theme "coreshop/behat-mail-theme"
    And the theme helper should have passed on the exception of the closure
    And the theme context should hold the theme "coreshop/behat-store-theme"
