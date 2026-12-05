# Tasks: a-detail-field-names-an-account-and-its-holder

- [x] 1. `CollectionFieldConfigNormaliser` keeps `format: iban`
  - PHPUnit `CollectionFieldConfigNormaliserTest`
- [x] 2. `cells.js`: the `iban` render (groups of four) and `templated()` fills `{field}` places from the record; `DetailCard.vue` passes the record
  - `node --test tests/detail-field-account.spec.mjs`
- [x] 3. Live: shillinq's `myBilling` on Mijn Zuidwaard reads "NL98 BANK 0000 1234 56 · W. Brands" (shillinq change refund-account-reads-as-the-board)
