# Tasks: report-block-offers-the-report-case-types

- [x] **T01**: `ReportCaseTypesNormaliser` keeps well-formed `reportCaseTypes`; `AnonymousContributions` attaches them and counts them as anonymous content; contract documented on `IPortalContributionProvider` (PHPUnit `ReportCaseTypesNormaliserTest`)
- [x] **T02**: Page designer: `reportCaseTypesFrom` / `reportCaseTypeChoice`, the `reportCaseType` field kind on the report block, the picker in `PageGridEditor`, one contributions read shared with the record lists (node `tests/report-case-types.spec.mjs`)
- [x] **T03**: Requirement REQ-RWA-008 in `openspec/specs/report-without-an-account/spec.md`
