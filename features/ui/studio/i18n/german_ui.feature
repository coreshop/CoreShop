@ui_studio @i18n
Feature: The CoreShop UI in German
    In order to work in my language
    As an administrator who uses Studio in German
    I want every CoreShop text to be German

    # "translated to de" fails for a text that looks like a translation key (coreshop_…, dotted
    # or snake_case keys, {{placeholders}}) and for the English text of a key that has a German
    # translation (TranslationContext).

    Background:
        Given the site operates on a store in "Austria"
        And the store "Austria" is the default store
        And the site operates on locale "en"
        And the site has a zone "Europe"
        And the site has a product "Shoe" with key "shoe"
        And the product is priced at 2000 for store "Austria"
        And adding a cart price rule named "Summer Sale"
        And the cart rule has a condition amount with value "100" to "500"
        And the site has a customer "john@example.com" with password "secret" and name "John" "Doe"
        And the customer "john@example.com" has an address with country "Austria", "4600", "Wels", "Freiung", "9-11/N3"
        And I add the product "Shoe" x 2 to my cart
        And the cart belongs to customer "john@example.com"
        And the cart ships to customer "john@example.com" address with postcode "4600"
        And the cart invoices to customer "john@example.com" address with postcode "4600"
        And I create an order from my cart
        And there is a Pimcore Studio user "verwalter"
        And the Pimcore Studio user "verwalter" is an administrator
        And the Pimcore Studio user "verwalter" uses the language "de"
        And I am logged in to Pimcore Studio as "verwalter"

    Scenario: The CoreShop navigation is German
        Then the "CoreShop" navigation entry should lead to exactly "Bestellung nach Nummer, Einstellungen, Preisregeln > Warenkorb Preisregeln, Preisregeln > Produkt Preisregel, Lokalisierung > Länder, Lokalisierung > Staaten, Lokalisierung > Währungen, Lokalisierung > Wechselkurse, Lokalisierung > Zonen, Lokalisierung > Steuern, Lokalisierung > Steuerregeln, Bestellung > Bestellungen, Bestellung > Neue Bestellung, Bestellung > Angebote, Bestellung > Neues Angebot, Bestellung > Warenkörbe, Bestellung > Warenkorb erstellen, Versand > Versanddienste, Versand > Versandregeln, Notification Regeln, Produkt > Indizes, Produkt > Filter, Produkt > Produkteinheiten, Kunde > Kunden, Kunde > Kundengruppen, Kunde > Kunde dem Unternehmen zuweisen, Kunde > Kunde einer existierenden Firma zuweisen, Zahlungsanbieter > Zahlungsanbieter, Zahlungsanbieter > Zahlungsanbieterregel, Stores, Berichte, Messenger, Über CoreShop"
        And the "CoreShop" navigation entry should be translated to "de"

    Scenario: A master data panel is German
        When I open "CoreShop > Lokalisierung > Länder" in the main navigation
        And I open "Austria" in the CoreShop countries panel
        Then the active tab should be translated to "de"

    Scenario: A rule editor is German
        When I open "CoreShop > Preisregeln > Warenkorb Preisregeln" in the main navigation
        And I open "Summer Sale" in the CoreShop cart price rules panel
        Then the active tab should be translated to "de"
        When I open the "conditions" tab of the form
        Then the active tab should be translated to "de"
        When I open the "actions" tab of the form
        Then the active tab should be translated to "de"

    Scenario: The CoreShop fields of the object editor are German
        When I open the product "Shoe" in the object editor
        And I open the "Preis & Einheiten" layout tab of the object editor
        Then the active tab should be translated to "de"
        When I open the "Preis Regeln" layout tab of the object editor
        Then the active tab should be translated to "de"

    Scenario: The detail of an order is German
        When I open the order "1" without the navigation
        Then the opened sale should be the order "1"
        And the active tab should be translated to "de"

    Scenario: The settings are German
        When I open "CoreShop > Einstellungen" in the main navigation
        Then the active tab should be translated to "de"

    Scenario: The reports are German
        When I open the CoreShop reports
        Then the active tab should be translated to "de"

    Scenario: The fields of a store are German
        When I open "CoreShop > Stores" in the main navigation
        And I open "Austria" in the CoreShop stores panel
        Then the "baseCountry" field should be labelled "Standard Land"
        And the active tab should be translated to "de"

    Scenario: The conditions of a notification rule and the states they offer are German
        Given the site has a notification rule "Zahlung" for "order"
        And the notification rule "Zahlung" has a condition "order.orderPaymentState" configured with:
            | orderPaymentState | awaiting_payment |
        When I open "CoreShop > Notification Regeln" in the main navigation
        And I open "Zahlung" in the CoreShop notification rules panel
        And I open the "conditions" tab of the form
        Then condition 1 should be titled "Bedingung: Bestellung Zahlungsstatus"
        And the "orderPaymentState" field of condition 1 should be "Warten auf Zahlung"
        And the active tab should be translated to "de"
