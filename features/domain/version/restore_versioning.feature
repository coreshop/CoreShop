@domain @version
Feature: Restore the versioning after a closure
  In order to keep the versioning of Pimcore as it was
  VersionHelper::useVersioning() switches it only while its closure runs,
  also when the closure fails

  Scenario: The versioning is restored when the closure throws an exception
    Given Pimcore versioning is enabled
    When "VersionHelper::useVersioning" runs a closure that throws an exception with Pimcore versioning disabled
    Then the closure should have run with Pimcore versioning disabled
    And the helper should have passed on the exception of the closure
    And Pimcore versioning should be enabled
