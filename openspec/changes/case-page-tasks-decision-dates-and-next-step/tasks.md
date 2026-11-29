# Tasks: case-page-tasks-decision-dates-and-next-step

- [x] **T01**: `lib/Settings/portaliq_register.json`: add `plannedDecisionDate` and `legalDecisionDate` (format date, title and description) to `portalCase` (0.2.0) and `portalStatusActions` (object of `{label, kind, target}`) to `portalCaseType` (0.3.0); import on a dev instance and grep the log for `PARTIAL IMPORT` (REQ-CPT-002, REQ-CPT-003) — the import on a dev instance is not run: needs a live instance; the register is checked by `check:register` and `PortaliqRegisterConfigTest`
- [x] **T02**: Contribution normaliser accepts `caseField` on a tasks collection and drops it when it does not name a schema property; PHPUnit for keep and drop (REQ-CPT-001)
- [x] **T03**: `src/site/components/e/CitizenCase.vue`: the task banner above `case-status`, reading the scoped tasks collections filtered on `caseField`; error state text; strings in Dutch and English (REQ-CPT-001)
- [x] **T04**: `CitizenCase.vue`: the button at the current step and the greyed next step from `portalStatusActions`; hide the button when the target is not available (REQ-CPT-003)
- [x] **T05**: `CitizenCase.vue` Gegevens rows "Verwacht besluit" and "Uiterlijk klaar op"; `src/site/components/mijn/CaseCard.vue` takes `legalDecisionDate` for its due day (REQ-CPT-002)
- [x] **T06**: node test `tests/case-page-next-step.spec.mjs` for the banner, the other-case exclusion, the failed read, both date rows and the button rules
- [x] **T07**: Ask dossiq, in its issue tracker, to write the two dates and declare `caseField` and `portalStatusActions` for its case types — filed as ConductionNL/dossiq#6886
- [ ] **T08**: Live check against the Zaak board on the Zuiddrecht example site; screenshots in the build PR
  - RUN LIVE 29 Nov 2026 (b-portaliq, own sandbox: NC 34.0.6 + MariaDB, OR main with openregister#11425, dossiq/buildiq/opencatalogi/thematiq development, example set and site zuiddrecht, Sanne by example-resident sign-in). Without openregister#11425 the set writes its cases into the Default Organisation, and Sanne's Mijn zaken lists none of them. With it, case 2026-5044 "Verlichting fietspad Lindelaan" opens. Left unticked, because what portaliq draws from this change depends on dossiq declarations that have not landed (ConductionNL/dossiq#6886).
    - Matches the board: the five steps with the current step "In behandeling" and the greyed "Volgende stap: besluit", the Gegevens block, Stukken with "Document toevoegen", and "Wat er is gebeurd".
    - Missing against the board, waiting on dossiq#6886: the task banner ("Wij hebben nog stukken van u nodig…"), the "Stuur de ontbrekende stukken" button at the current step, "Uw taken bij deze zaak", and the rows "Verwacht besluit op" and "Uiterlijk klaar op". dossiq declares no `caseField`, no `portalStatusActions`, and neither of the two dates.
    - Also seen, not this change's: "Er staan nog geen stukken bij deze zaak" although the set ships eight Woo documents for this case. The case, which is still "In behandeling" with no decision, says "De termijn voor bezwaar is voorbij"; the board offers "Bezwaar maken".

## Build notes

- The server adds `action` and `next` to the writable set's `status` (`CitizenWritableSetResolver`), so the screen reads the case type's `portalStatusActions` without a new endpoint. The next step is the status listed after the current one in `portalStatusLabels`.
- An `action` button shows when the screen offers that action: `withdraw` while withdrawal is open, any other id while the change window is open.
- A task counts as open unless its collection names a `closedField` that holds a value on the row.
