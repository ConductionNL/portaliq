## ADDED Requirements

### Requirement: The page carries what the shell reads on every page

The app page SHALL carry the signed-in user's stored preferences as `user_preferences` and, for an administrator, the setup status as `setup_status`, so the shell does not ask `GET /api/preferences/{key}` or `GET /api/setup/status` for them.

#### Scenario: an administrator opens the Dashboard
- **WHEN** an administrator opens `/index.php/apps/portaliq/`
- **THEN** the page SHALL carry `user_preferences` and `setup_status`
- **AND** the page SHALL NOT request `/api/preferences/cn_saved_view_menu` or `/api/setup/status`

#### Scenario: a staff member who is not an administrator
- **WHEN** a staff member who is not an administrator opens the app
- **THEN** the page SHALL carry `user_preferences` and no `setup_status`
