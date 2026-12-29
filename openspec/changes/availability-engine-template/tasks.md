# Tasks: availability-engine-template

- [x] 1.1 Write the OpenSpec change for this report (proposal, spec delta with the scenarios, tasks)
- [x] 1.2 Define the template `availability` in `lib/Settings/register.d/`
- [x] 1.3 Name that the data already sits in the register schemas; the daily schema gains `month` and the repair step `BackfillAvailabilityMonth` stamps stored days
- [x] 1.4 Parity test: the month rows read from the engine document equal the old report's rows on a fixture (outage list still open, see the story)
- [ ] 1.5 Point the screen, route, exports and schedules at the engine (adapter `EngineAvailabilityReport` and its source port are done; the OpenRegister-backed source and the container alias are open)
- [ ] 1.6 Remove the old classes, routes and tests
- [ ] 1.7 Archive this change into `openspec/specs/portal-availability/` after the merge
