# Tasks: client portal provisioned accounts

- [x] 1. `verifiedEmail` on `NextcloudAccountProvisioner::provision` (default false; the app event never sets it). Verify: PHPUnit `NextcloudAccountProvisionerTest::testAnOperatorVouchedAddressIsWrittenVerified`.
- [x] 2. `occ portaliq:account:provision` with `--audience`, `--email`, `--verified-email`; refuses the flag without `--email`; exit 0 for a new or existing active account, 1 for a refusal. Verify: PHPUnit `AccountProvisionTest`.
- [x] 2b. The HTTP twin of the command: `POST /api/accounts/provision-user` (NextcloudAccountAdminController, behind `portal.provision`) and the Accounts page header action "Give a Nextcloud user access" (ProvisionUserDialog). Verify: PHPUnit `NextcloudAccountAdminControllerTest`, `npm run check:provision-user`.
- [ ] 3. The conduction demo seed provisions its clients with the command (ConductionNL/workspace-demo `demos/conduction/snapshot/seed.sh`). Verify: `fatima.elidrissi` signs in on mijn-conduction and sees her organisation's tickets.
- [ ] 4. Archive the change. Verify: `openspec validate client-portal-provisioned-accounts --strict`.
