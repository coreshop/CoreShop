@domain @pimcore
Feature: Restore the flags of the data objects after a closure
  In order to keep the global flags of the Pimcore data objects as they were
  the helpers of CoreShop switch them only while their closure runs,
  also when the closure fails

  Scenario: The inherited values are restored when the closure throws an exception
    Given inherited values are disabled
    When "InheritanceHelper::useInheritedValues" runs a closure that throws an exception with inherited values enabled
    Then the closure should have run with inherited values enabled
    And the helper should have passed on the exception of the closure
    And inherited values should be disabled

  Scenario: The hiding of unpublished objects is restored when the closure throws an exception
    Given hiding of unpublished objects is enabled
    When "UnpublishedHelper::hideUnpublished" runs a closure that throws an exception with hiding of unpublished objects disabled
    Then the closure should have run with hiding of unpublished objects disabled
    And the helper should have passed on the exception of the closure
    And hiding of unpublished objects should be enabled

  Scenario: The localized fallback values are restored when the closure of LocaleFallbackHelper throws an exception
    Given localized fallback values are disabled
    When "LocaleFallbackHelper::useFallbackValues" runs a closure that throws an exception with localized fallback values enabled
    Then the closure should have run with localized fallback values enabled
    And the helper should have passed on the exception of the closure
    And localized fallback values should be disabled

  Scenario: The localized fallback values are restored when the closure of LocalizedFallbackHelper throws an exception
    Given localized fallback values are enabled
    When "LocalizedFallbackHelper::useFallback" runs a closure that throws an exception with localized fallback values disabled
    Then the closure should have run with localized fallback values disabled
    And the helper should have passed on the exception of the closure
    And localized fallback values should be enabled
