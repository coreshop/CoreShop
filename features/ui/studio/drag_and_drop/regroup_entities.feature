@ui_studio @drag_and_drop
Feature: Moving entries between groups by drag and drop
    In order to regroup master data quickly
    As an administrator
    I want to drag an entry of a grouped list onto another group

    # The drag is a real one of the browser (StudioInteractionTrait::dragAndDrop(): mouse press and
    # move through the DevTools protocol, the drop with Input.dispatchDragEvent).

    Background:
        Given the site has a currency "Euro" with iso "EUR"
        And the site has a zone "Europe"
        And the site has a zone "Asia"
        And the site has a country "Austria" with currency "EUR"
        And the country "Austria" is in zone "Europe"
        And the site has a country "Japan" with currency "EUR"
        And the country "Japan" is in zone "Asia"
        And I am logged in to Pimcore Studio as an administrator

    Scenario: Dragging a country onto another zone moves it there
        Given the countries "Austria" address format is "{{ street }}"
        When I open the CoreShop countries panel
        And I drag "Austria" onto the group "Asia" in the CoreShop countries panel
        Then the CoreShop countries panel should list "Austria" in the group "Asia"
        And the stored country "Austria" should have:
            | zone.name | Asia |

    Scenario: Dragging a state onto another country moves it there
        Given the site has a state "Vienna" in country "Austria"
        And the site has a state "Tokyo" in country "Japan"
        When I open the CoreShop states panel
        And I drag "Vienna" onto the group "Japan" in the CoreShop states panel
        Then the CoreShop states panel should list "Vienna" in the group "Japan"
        And the stored state "Vienna" should have:
            | country.name | Japan |

    Scenario: A move that cannot be saved says why
        When I open the CoreShop countries panel
        And I drag "Austria" onto the group "Asia" in the CoreShop countries panel
        Then Studio should show an error containing "addressFormat"
        And the CoreShop countries panel should list "Austria" in the group "Europe"
