## ADDED Requirements

### Requirement: The app menu must offer portaliq only to users who may open it

Nextcloud's app menu and top bar MUST show the Portaliq entry only to a signed-in user
the dashboard lets in: a Nextcloud administrator, a member of the staff group, a page
editor, or a user granted any staff action. Every other account MUST NOT see the entry,
so it can never open a page that answers "access forbidden" from the menu. With nobody
signed in no entry is added.

#### Scenario: A staff member sees the entry
- GIVEN a member of the staff group
- WHEN they open any Nextcloud page
- THEN the app menu shows Portaliq, linking to the dashboard
- @e2e exclude covered by StaffNavigationTest::testAStaffMemberSeesTheEntry (phpunit)

#### Scenario: A colleague who is not staff sees no entry
- GIVEN `noor`, signed in, no administrator, not in the staff group, no editor group or action grant
- WHEN she opens any Nextcloud page
- THEN the app menu and the top bar show no Portaliq entry
- @e2e exclude covered by StaffNavigationTest::testAUserWhoIsNotStaffSeesNoEntry (phpunit)
