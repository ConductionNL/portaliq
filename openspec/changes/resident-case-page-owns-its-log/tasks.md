## 1. Download record and refusal

- [x] 1.1 The audit hook carries the document id and the result
- [x] 1.2 A document the provider marks `public: false` is hidden, refused with 403 and recorded `refused`
- [x] 1.3 Unit tests for the record and the refusal

## 2. Case page

- [x] 2.1a Deadline notice: time left, warning five days before, overdue with "Ask for an explanation"
- [x] 2.1b The explanation action opens the messages ask form with the request filled in; the timeline steps and the empty case list were already drawn and tested
- [x] 2.2 Tests per scenario (tests/case-page-deadline.spec.mjs, tests/mijn-cases.spec.mjs, the unit tests of CitizenCaseDocuments)
