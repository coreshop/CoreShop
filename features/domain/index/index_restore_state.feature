@domain @index
Feature: Restore the state of Pimcore after indexing an object
  In order to keep the admin mode and the hiding of unpublished objects as they were
  the index worker switches them only while it collects the values of an object,
  also when a column of the object fails

  Background:
    Given there is a pimcore class "StateTest"
    And the definition has a checkbox field "enabled"
    And the definition has a localized input field "name"
    And the definitions parent class is set to "\CoreShop\Behat\Model\Index\TestFailingIndex"
    And the site has a index "state_index" for behat-class "StateTest" with type "mysql"
    And the index has following fields:
      | key          | name         | type   | getter | columnType |
      | failingValue | failingValue | object |        | STRING     |
    And there is an instance of behat-class "StateTest" with key "test1"

  Scenario: The worker restores the admin mode and the hiding of unpublished objects when the getter of a column throws an exception
    Given Pimcore runs in admin mode with unpublished objects hidden
    When the worker of the index indexes the object-instance and the getter of a column throws an exception
    Then the getter should have run outside of the admin mode with unpublished objects shown
    And the worker should have passed on the exception of the getter
    And Pimcore should run in admin mode with unpublished objects hidden
