# Tasks: instance-loopback-self-calls

- [x] **T1**: `lib/Service/InstanceLoopback.php`: configured address, absolute URL, one loopback retry with the original Host on a connect-phase failure, per-request memory, info and warning logs, upload streams rewound for the retry
  - `lib/Service/InternalBaseUrl.php` reads, validates and stores the address; `InstanceLoopback` uses only its validated value
  - PHPUnit `InstanceLoopbackTest` (15 tests), `InternalBaseUrlTest` (4 tests)
  - Mutation: 31 mutants of `InstanceLoopback`, `InternalBaseUrl` and the settings controller, all killed (configured branch, Host header, retry on and off, response check, connect_time, context and message errno, cache, every validation rule, store without validation, rewind, both logs, allow_local_address, web root, origin, query, method mapping, admin-only display, refusal flag)
- [x] **T2**: `PortalTaskGateway`, `PortalActionForwarder` and `AvailabilityProbe` pass a path to `InstanceLoopback` instead of calling the client with the absolute URL
  - PHPUnit `PortalTaskGatewayTest::testAnUnreachablePublicAddressFallsBackToTheLoopback`, `PortalActionForwarderTest::testTheForwardGoesThroughTheInstanceLoopback`, `::testAForwardThatReachesNoAddressDegradesToNull`, `AvailabilityProbeTest::testAnUnreachablePublicAddressStillProbesThroughTheLoopback`
  - Mutation: a fixed method, a full URL instead of the path, the old absolute route, and no retry each fail a call-site test
- [x] **T3**: admin settings: `SettingsController` shows the address to administrators and stores it through `InternalBaseUrl` (the write is admin-only), `AdminRoot.vue` section "Calls to this server", nl strings
  - PHPUnit `InternalBaseUrlTest::testTheAdminSettingsStoreAndShowTheAddress`
- [x] **T4**: docs: `docs/operations/calls-to-this-server.md`
- [x] **T5**: live: on :8090 remove the Apache `Listen 8090` workaround and check `/portal/api/tasks` answers 200 (coordinator, after merge) — not run: needs a live instance (coordinator, after merge)
  - 2 Dec 2026 (pq-live, local instance on PHP's built-in server at localhost:8098): `GET /portal/api/tasks?portal=zuiddrecht` with Sanne's portal session answers 200 with her tasks. The :8090 part (remove Apache `Listen 8090`) belongs to the workspace-demo session and was not touched, so the box stays open for it.
  - Laptop demo host, 7 Dec 2026 (localhost-1; Ruben's 7 Dec decision: the laptop counts as the demo host, in place of :8090): NC 34.0.0 in docker, Apache inside the container has only `Listen 80` (no extra Listen for the published port 8096, so no workaround), portaliq development 529cf774. `GET /apps/portaliq/portal/api/tasks?portal=zuiddrecht` with Sanne de Vries' portal session (dev-login, subject sanne.devries) answers 200 with her tasks (first: 'Stuur een kopie van uw ID-bewijs', parkeervergunning).
