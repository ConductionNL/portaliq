# Tasks: operator provisions a portal account

- [x] 1. `verifiedEmail` on the provisioner and its interface, default false (REQ-NCL-009). Verify: `tests/Unit/Service/Identity/NextcloudAccountProvisionerTest.php`.
- [x] 2. `occ portaliq:account:provision`, registered in `appinfo/info.xml` (REQ-NCL-009). Verify: `tests/Unit/Command/AccountProvisionTest.php`.
- [x] 3. The conduction demo seed provisions fatima.elidrissi and bram.koster on mijn-conduction and sanne.devries.nw on mijn-commonground (ConductionNL/workspace-demo).
- [ ] 4. Live check on the conduction demo: the client signs in through the password form and sees the portal with their tickets. Then merge the requirement into `openspec/specs/portal-nextcloud-account-login` and archive the change.
