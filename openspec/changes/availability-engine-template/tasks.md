# Tasks: availability-engine-template

- [x] 1.1 Write the OpenSpec change for this report (proposal, spec delta with the scenarios, tasks)
- [x] 1.2 Define the template `availability` in `lib/Settings/register.d/`
- [x] 1.3 Name that the data already sits in the register schemas; the daily schema gains `month` and the repair step `BackfillAvailabilityMonth` stamps stored days
- [x] 1.4 Parity test: the month rows read from the engine document equal the old report's rows on a fixture (outage list still open, see the story)
- [x] 1.5 Point the screen, route, exports and schedules at the engine (AvailabilityReport reads its months through EngineAvailabilityDocument; schedules use the template with its parameters)
- [x] 1.6 Remove the old classes, routes and tests (AvailabilityReport no longer sums stored days, AvailabilityStore::dailyBetweenFor and its test are gone)
- [ ] 1.7 Archive this change into `openspec/specs/portal-availability/` after the merge
