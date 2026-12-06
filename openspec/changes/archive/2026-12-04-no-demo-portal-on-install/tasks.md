# Tasks: no-demo-portal-on-install

- [x] **T1**: the repair step refuses unless `demo_portal=yes`, before counting portals — PHPUnit `InitializeDemoPortalTest::testAFreshInstallCreatesNoPortal`, golden scenario `fresh install, switch unset` (and `other switch value` now refuses)
- [x] **T2**: the evaluation compose stack opts in; the demo-environment doc names the switch
