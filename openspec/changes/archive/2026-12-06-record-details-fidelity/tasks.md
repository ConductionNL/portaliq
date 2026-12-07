# Tasks: record-details-fidelity

- [x] **T1**: `LinkedRecord::dataOf` moment fallback (`@self.updated`, `created`, text) — PHPUnit `LinkedRecordTest`
- [x] **T2**: mijn-kvk `detailsRecord` reads declared properties — node `tests/details-from-linked-record.spec.mjs`
- [x] **T3**: outlined button on the account ground `!important`; first note of a card opens with its rule
- [x] **T4**: dossiq declares the company fields; workspace-demo seed writes them; measured on kvk-PtCompany: dossiq kvkCompany 1.10.0 declares them and seed.sh writes them (record read back: tradeNames, incorporatedOn, registeredOn, lastChangedAt, registrationChannel, contactDetails, pendingChange, establishment postalAddress/addressShielding); kvk-PtCompany 16/17 paired, 2 flagged (structure only); the pending-change notice now takes the set's warning ground (#fff3e0, was a 12% mix); compdiff flag gone
- [x] **T5**: the meta line reads the record's declared `lastChangedAt` (dossiq kvkCompany 1.10.0) instead of `_updated`, which the live page did not get (kvk 20261206-1224: no meta line, title y 215 vs 242) — node `tests/details-from-linked-record.spec.mjs` 8/8
- [x] **T6**: done badge and organisation button read the account task-badge success and greeting organisation tokens, defaults unchanged (kvk 20261206-1224: Nevenactiviteit #39870c vs #1e6b34 on #e7f4ea; organisation ink #000 vs #343434)
