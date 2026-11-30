# Notification Rules

In CoreShop, Notification Rules are pivotal for managing various types of notifications triggered within the system.
These rules cater to a range of scenarios, ensuring that the right notifications are dispatched under specific
conditions.

## Overview of Notification Types

CoreShop handles notifications for the following types:

- **Order**
- **Quote**
- **Invoice**
- **Shipment**
- **User**
- **Payment**

Let's explore each notification type and their respective conditions and actions:

### Order Notifications

#### Allowed Conditions

| Name                | Description                                                                        |
|---------------------|------------------------------------------------------------------------------------|
| Invoice State       | Triggered if a specific Invoice State is active.                                   |
| Invoice Transition  | Triggered if a specific Invoice Transition has been applied.                       |
| Payment State       | Triggered if a specific Payment State is active.                                   |
| Payment Transition  | Triggered if a specific Payment Transition has been applied.                       |
| Shipping State      | Triggered if a specific Shipping State is active.                                  |
| Shipping Transition | Triggered if a specific Shipping Transition has been applied.                      |
| Order State         | Triggered if a specific Order State is active.                                     |
| Order Transition    | Triggered if a specific Order Transition has been applied.                         |
| Carriers            | Triggered if a specific Carrier has been selected in the Order.                    |
| Comment             | Triggered if a Comment Action has been applied. Available Types: `create comment`. |

#### Allowed Actions

| Name        | Description                                      |
|-------------|--------------------------------------------------|
| Order Email | Email notification with Order Object.            |
| Email       | General Email notification without Order Object. |

#### Available Placeholder Keys for Email Templates

| Key         | Value                                     |
|-------------|-------------------------------------------|
| object      | Object of type `OrderInterface`.          |
| fromState   | State identifier transitioning away from. |
| toState     | State identifier transitioning to.        |
| transition  | Used transition.                          |
| _locale     | Used locale.                              |
| recipient   | Customer Email Address.                   |
| firstname   | Customer Firstname.                       |
| lastname    | Customer Lastname.                        |
| orderNumber | Order Number.                             |

### (And similar sections for Shipment, Invoice, Payment, User, and Quote)

The notifications of payments, invoices and shipments carry the parameters of their order as well: `_locale` (the
language of the order: the mail document of that language is sent), `recipient`, `firstname`, `lastname` (the
customer), `orderNumber` and `store_id` (store mail actions). The notification of an order edited in the backend
carries them too.

## When the rules run

The rules of a notification are processed by a messenger handler (transport `coreshop_notification`), usually a
worker after the request that triggered it. The conditions on states (order state, payment state, shipping state,
invoice state, sale state, quote state, the state of a payment, invoice or shipment) compare the state the subject
had **when the event happened**: the listeners pass it as the parameter `states` (field => state). Without it, every
notification of a checkout would see the final state of the order ("confirmed"), and a rule "order state is new"
would never fire. Custom listeners that call `RulesProcessorInterface::applyRules()` should pass `states` the same way
(`AbstractNotificationRuleListener::states()`); without it the conditions read the current state as before.

A mail action sends the document of the notification's language; a language without document sends nothing. The
document's own recipients (to, cc, bcc) get the mail too; "do not send to the designated recipient" leaves the
customer out. The order mail actions attach the completed invoices and the shipped shipments as PDF when asked to; a
document that cannot be rendered is left out (logged), the mail is sent.

## Custom Implementation

For bespoke notification scenarios, custom implementation of notification rules is possible. Learn more about this
in [Custom Notification Types](./03_Custom_Types.md).

## Extending CoreShop Notification Rules

CoreShop also allows for the extension and customization of notification rules:

- **[Custom Actions](./01_Custom_Actions.md)**: Learn how to create custom actions for your notifications.
- **[Custom Conditions](./02_Custom_Conditions.md)**: Discover how to implement custom conditions for more tailored
  notifications.
- **[Custom Types](./03_Custom_Types.md)**: Explore how to set up custom notification types for specialized scenarios.
- **[Triggering Notifications](./04_Triggering.md)**: Understand the mechanisms behind triggering notifications in
  CoreShop.
