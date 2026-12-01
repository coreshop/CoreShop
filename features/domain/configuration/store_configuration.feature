@domain @configuration
Feature: The configuration of a store falls back to the configuration without a store
    In order to configure every store at once and only some stores differently
    As a store owner
    I want the values of a store to override the values without a store, without touching them

    Background:
        Given the site operates on a store in "Austria"
        And the site has a currency "Euro" with iso "EUR"
        And the site has a country "Germany" with currency "EUR"
        And the site has a store "Germany" with country "Germany" and currency "EUR"
        And the site has the configuration:
            | system.guest.checkout | false |
        And the store "Austria" has the configuration:
            | system.guest.checkout | true |

    Scenario: A store uses its own value, every other store the one without a store
        Then the store "Austria" should use the configuration:
            | system.guest.checkout | true |
        And the store "Germany" should use the configuration:
            | system.guest.checkout | false |

    Scenario: Setting the value of a store keeps the value without a store
        When the store "Germany" has the configuration:
            | system.guest.checkout | true |
        Then the stored configuration of the store "Germany" should be:
            | system.guest.checkout | true |
        And the stored configuration without a store should be:
            | system.guest.checkout | false |

    Scenario: Removing the value of a store keeps the value without a store
        When the configuration "system.guest.checkout" of the store "Austria" is removed
        Then the stored configuration of the store "Austria" should be empty
        And the stored configuration without a store should be:
            | system.guest.checkout | false |
        And the store "Austria" should use the configuration:
            | system.guest.checkout | false |

    Scenario: Removing the value of a store without one of its own removes nothing
        When the configuration "system.guest.checkout" of the store "Germany" is removed
        Then the stored configuration without a store should be:
            | system.guest.checkout | false |
        And the stored configuration of the store "Austria" should be:
            | system.guest.checkout | true |
