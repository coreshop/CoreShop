@ui_studio @localization
Feature: Managing exchange rates in Pimcore Studio
    In order to convert prices between currencies
    As an administrator
    I want to maintain exchange rates in Pimcore Studio

    Background:
        Given the site has a currency "Euro" with iso "EUR"
        And the site has a currency "US Dollar" with iso "USD"
        And the site has a currency "Swiss Franc" with iso "CHF"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Adding an exchange rate
        When I open the CoreShop exchange rates panel
        And I add an exchange rate of "1.25" from "Euro" to "US Dollar"
        Then the exchange rates panel should list a rate of "1.25" from "Euro" to "US Dollar"
        And there should be a stored exchange rate of "1.25" from "Euro" to "US Dollar"

    Scenario: Seeing an existing exchange rate
        Given the currency "EUR" has a exchange-rate to currency "USD" of "1.1"
        When I open the CoreShop exchange rates panel
        Then the exchange rates panel should list a rate of "1.1" from "Euro" to "US Dollar"
        And the exchange rates panel should not list a rate from "Euro" to "Swiss Franc"

    Scenario: Changing an exchange rate
        Given the currency "EUR" has a exchange-rate to currency "USD" of "1.1"
        When I open the CoreShop exchange rates panel
        And I change the exchange rate from "Euro" to "US Dollar" to "1.5"
        Then the exchange rates panel should list a rate of "1.5" from "Euro" to "US Dollar"
        And there should be a stored exchange rate of "1.5" from "Euro" to "US Dollar"

    Scenario: An exchange rate needs both currencies
        When I open the CoreShop exchange rates panel
        And I try to add an exchange rate of "1.25" from "Euro" to ""
        Then the exchange rate should have been rejected with "Please fill in all fields"
        And there should be no stored exchange rate from "Euro" to "US Dollar"

    Scenario: Deleting an exchange rate
        Given the currency "EUR" has a exchange-rate to currency "USD" of "1.1"
        And the currency "EUR" has a exchange-rate to currency "CHF" of "0.95"
        When I open the CoreShop exchange rates panel
        And I delete the exchange rate from "Euro" to "US Dollar"
        Then the exchange rates panel should not list a rate from "Euro" to "US Dollar"
        And the exchange rates panel should list a rate of "0.95" from "Euro" to "Swiss Franc"
        And there should be no stored exchange rate from "Euro" to "US Dollar"
        And there should be a stored exchange rate of "0.95" from "Euro" to "Swiss Franc"
