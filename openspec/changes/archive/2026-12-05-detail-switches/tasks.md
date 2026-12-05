# Tasks: detail-switches

- [x] **T1**: `switches` kept on a detail block as well-formed names, at most eight — PHPUnit `BoardKeysTest::testADetailBlockKeepsItsSwitches`
- [x] **T2**: a field `hint` kept trimmed within the limit — PHPUnit `CollectionFieldConfigNormaliserTest::testAHintIsKeptTrimmedAndOnlyWhenItIsText`
- [x] **T3**: switches resolve only to update actions that set the field; the card draws `role="switch"` and the page runs the action; a hint reads under the label — node `tests/detail-switches.spec.mjs`
- [x] **T4**: live on Nextcloud 34 + PostgreSQL 16 as Wilma: both consents read with their lines, the photo switch turns on (PATCH 200, still on after a reload) and off again, her other details untouched
