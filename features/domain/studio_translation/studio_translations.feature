@domain @studio_translation
Feature: Studio names every rule type and workflow state
    In order to understand the rules and the states of my sales
    As an administrator who uses Studio in English or German
    I want every condition, action, state and transition to have a name instead of its identifier

    # Studio shows a condition as coreshop_condition_<type>, an action as coreshop_action_<type>,
    # a state as coreshop_workflow_state_<workflow>_<state> and a transition as
    # coreshop_workflow_transition_<workflow>_<transition> of the "studio" domain.

    Scenario: Every condition and action of the rule engines has a name
        Then every condition and action type of the rule engines should have a Studio translation in "en, de"

    Scenario: Every state and transition of the CoreShop workflows has a name
        Then every state and transition of the CoreShop workflows should have a Studio translation in "en, de"
