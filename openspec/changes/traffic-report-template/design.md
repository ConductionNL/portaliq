# Design: traffic-report-template

## Mapping of the old figures
| Old (`TrafficReportNumbers::fold`) | Template section | How |
|---|---|---|
| `days` | `days` | total, count of daily records |
| `pageViews`, `sessions`, `visitors`, `engagedSessions` | same keys | total, sum of the field |
| `bounceRate` | `bounceRate` | metric, `(SUM(sessions) - SUM(engagedSessions)) / SUM(sessions)`, 3 decimals, as `TrafficRollupSum` rounds it |
| `conversionRate` | `conversionRate` | metric, `SUMPRODUCT(conversionRate, sessions) / SUM(sessions)`, 3 decimals: the session-weighted mean `TrafficRollupSum` takes |
| `pages`, `sources`, `notFound`, `errors` (top 10) | not yet | needs grouping over a list of objects with a summed count, and top-N (openregister#17182) |
| `devices`, `browsers`, `languages`, `regions` | not yet | maps of value to count inside each record: the same engine extension |
| `goals`, `funnels`, `forms` | not yet | lists of objects: the same engine extension |

## Decisions
- **The portal is a run-time parameter.** `portal` is bound into the data source's filter with `{"$param": "portal"}` (openregister#17169), so one template serves every portal.
- **Segments.** The old code reads all-sessions records as those whose `segment` is empty or missing. The template does not filter on `segment` yet; the parity slice checks whether the engine's filters can express "empty or missing" and adds that filter, or names the difference here.
- **Roll-up portals** sum their members' records into their own daily record already (`rollupOf`), so the template reads a roll-up portal's own records like any other portal's.
