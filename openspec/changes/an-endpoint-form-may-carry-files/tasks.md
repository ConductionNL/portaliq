# Tasks: an-endpoint-form-may-carry-files

- [x] **T1**: `RowActionInputs::normaliseAction` keeps `files` on an `endpoint-forward` action that is no row action (`endpointFormFiles()`), `RowActionFiles` keeps an optional `label`; `ContributionController::action()` reads the uploads (422 before the audit) and forwards them. PHPUnit `EndpointFormFilesTest`, `ContributionControllerTest::testAnEndpointFormForwardsItsFileMultipart`, `testAnEndpointFormRefusesTooManyFilesBeforeTheForward`.
- [x] **T2**: `SchemaForm.vue` offers the file input on a one-page endpoint form (`endpointFileSlot()`, `fileSlotRefusal()` in `forms.js`) and hands the files to its sender; `portalApi.forwardAction` and `residentActions.postAction` send them multipart. Node test `tests/endpoint-form-carries-files.spec.mjs`.
- [ ] **T3**: live check with learniq's day form once it declares `files` (learniq `bpv-hours-per-day` T4).
