# Tasks: array-field-sent-as-a-list

- [x] 1. `SchemaInputHintNormaliser`: hints through the `fieldMap` path, `valueType: array`, options from `items`; PHPUnit `SchemaInputHintMappedListTest`.
- [x] 2. `forms.js` `valueTypeOf()` / `formBody()`: a list as a list, an empty list and an empty date left out; `tests/site-action-forms.spec.mjs`, golden `formBody` pins re-recorded.
- [x] 3. Live: send the Zuiddrecht Woo request with and without a kind of document; the case is created. — RUN LIVE 29 Nov 2026 (own sandbox NC 34.0.6 + MariaDB, OR main, dossiq/buildiq/opencatalogi/thematiq development, example set and site zuiddrecht, Sanne by example-resident sign-in): before, 422 `wooRequest` invalid with no field named; after, nothing chosen created case 2026-4890 and "Besluiten en vergunningen" created 2026-4893 with `wooRequest.documentSoorten: ["besluiten"]`.
