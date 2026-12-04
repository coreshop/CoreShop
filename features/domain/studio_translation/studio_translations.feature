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

    # The index and filter editors show an interpreter as coreshop_index_interpreter_type_<type>, a getter as
    # coreshop_index_getter_type_<type>, a worker as coreshop_index_worker_type_<type> and a condition or
    # pre-condition of a filter as coreshop_filter_condition_type_<type>.
    Scenario: Every interpreter, getter, worker and filter condition of the indices has a name
        Then every interpreter, getter, worker and filter condition type of the indices should have a Studio translation in "en, de"

    Scenario: Every state and transition of the CoreShop workflows has a name
        Then every state and transition of the CoreShop workflows should have a Studio translation in "en, de"
