@ui_studio @messenger
Feature: Watching the message queues in Pimcore Studio
    In order to know whether my shop's background work gets done
    As an administrator
    I want to see the queues, their pending and failed messages, and retry or remove failed ones

    # The notifications of CoreShop are sent through the doctrine transport "coreshop_notification",
    # failed ones end up in "coreshop_notification_failed". No worker runs in the tests.

    Background:
        Given I am logged in to Pimcore Studio as an administrator

    Scenario: Seeing the queues and their pending messages
        Given there is a notification message for "john@example.com" waiting in the messenger
        And there is a notification message for "jane@example.com" waiting in the messenger
        When I open the CoreShop messenger panel
        Then the messenger should show the queues "coreshop_notification, coreshop_notification_failed, coreshop_index_failed, coreshop_variant_failed"
        And the messenger should show the queue "coreshop_notification" with 2 messages
        And the messenger should show the queue "coreshop_notification_failed" with 0 messages
        When I show the pending messages of "coreshop_notification"
        Then the messenger should list these messages:
            | class               |
            | NotificationMessage |
            | NotificationMessage |
        When I show the details of message 2
        Then the message dialog should contain "NotificationMessage"
        And the message dialog should contain "jane@example.com"
        When I close the message dialog
        Then the queue "coreshop_notification" should hold 2 messages

    Scenario: Clicking a queue shows its pending messages
        Given there is a notification message for "john@example.com" waiting in the messenger
        When I open the CoreShop messenger panel
        And I click the queue "coreshop_notification" in the messenger
        Then the messenger should show the pending messages of "coreshop_notification"
        And the messenger should list 1 message

    Scenario: Reloading the queues and messages
        When I open the CoreShop messenger panel
        And I show the pending messages of "coreshop_notification"
        Then the messenger should show the queue "coreshop_notification" with 0 messages
        And the messenger should list no messages
        Given there is a notification message for "john@example.com" waiting in the messenger
        When I reload the messenger
        Then the messenger should show the queue "coreshop_notification" with 1 message
        When I reload the messages
        Then the messenger should list 1 message

    Scenario: Seeing why a message failed
        Given a notification message for "john@example.com" has failed with "SMTP server not reachable"
        When I open the CoreShop messenger panel
        And I show the failed messages of "coreshop_notification"
        Then the messenger should offer the failed messages of "coreshop_notification"
        And the messenger should list these messages:
            | class               | error                     |
            | NotificationMessage | SMTP server not reachable |
        When I show the error of message 1
        Then the message dialog should contain "SMTP server not reachable"
        When I close the message dialog
        And I show the details of message 1
        Then the message dialog should contain "john@example.com"

    Scenario: Removing a failed message
        Given a notification message for "john@example.com" has failed with "SMTP server not reachable"
        And a notification message for "jane@example.com" has failed with "Mailbox full"
        When I open the CoreShop messenger panel
        And I show the failed messages of "coreshop_notification"
        Then the messenger should list 2 messages
        When I delete message 1
        Then the messenger should list these messages:
            | error        |
            | Mailbox full |
        And the queue "coreshop_notification_failed" should hold 1 message
        And the queue "coreshop_notification" should hold no messages

    Scenario: Retrying a failed message
        Given a notification message for "john@example.com" has failed with "SMTP server not reachable"
        When I open the CoreShop messenger panel
        And I show the failed messages of "coreshop_notification"
        And I retry message 1
        Then the messenger should list no messages
        And the queue "coreshop_notification_failed" should hold no messages
        And the queue "coreshop_notification" should hold 1 message
        When I show the pending messages of "coreshop_notification"
        Then the messenger should list 1 message
