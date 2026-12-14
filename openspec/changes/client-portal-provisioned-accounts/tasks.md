# Tasks: client portal provisioned accounts

- [x] 1. `verifiedEmail` on `NextcloudAccountProvisioner::provision` (default false; the app event never sets it). Verify: PHPUnit `NextcloudAccountProvisionerTest::testAnOperatorVouchedAddressIsWrittenVerified`.
- [x] 2. `occ portaliq:account:provision` with `--audience`, `--email`, `--verified-email`; refuses the flag without `--email`; exit 0 for a new or existing active account, 1 for a refusal. Verify: PHPUnit `AccountProvisionTest`.
- [ ] 3. The conduction demo seed provisions its clients with the command (ConductionNL/workspace-demo `demos/conduction/snapshot/seed.sh`). Verify: `fatima.elidrissi` signs in on mijn-conduction and sees her organisation's tickets.
- [ ] 4. Archive the change. Verify: `openspec validate client-portal-provisioned-accounts --strict`.
