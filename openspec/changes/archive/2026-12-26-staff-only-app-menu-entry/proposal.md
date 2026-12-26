# Proposal: staff-only app menu entry

## Why

Ruben's review of the Conduction demo (13 Dec 2026): staff user `noor`, who is not
staff in portaliq's sense, sees "Portaliq" in the top bar and the app menu, and opening
it answers "Toegang verboden". The entry came from a static `<navigation>` in
`appinfo/info.xml`, which Nextcloud shows to every signed-in account, while
`DashboardController::page()` lets in only staff (`AdminMenuAccess::isStaff()`). An app
must never offer a menu entry its user cannot open.

## What changes

- The static `<navigation>` leaves `appinfo/info.xml`.
- `StaffNavigation` adds the entry through `INavigationManager` at boot, only for a
  signed-in user who passes the dashboard's own check. Nobody signed in builds nothing.
- Because the entry is no longer in Nextcloud's navigation for that user, it is gone from
  the app menu, the top bar and thematiq's pins alike.
