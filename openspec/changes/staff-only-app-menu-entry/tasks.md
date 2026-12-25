# Tasks

- [x] Remove the static `<navigation>` from `appinfo/info.xml`
- [x] `StaffNavigation` adds the entry for signed-in staff only, called from `Application::boot()`
- [x] Unit test: staff sees the entry, a signed-in non-staff user does not, nobody signed in adds nothing
- [ ] Live check on the demo: `noor` no longer sees Portaliq in the app menu, an administrator still does
