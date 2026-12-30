# portal-my-cases Specification

## Purpose
A signed-in person sees all their cases in one list, open and closed, including
the cases of the organisations they act for, and can switch whom they act for.
Requested by the portaliq parity matrix rows `cas-mycases-unified`,
`cas-mandate-org-cases`, `cmp-cas-all-gov`, `cmp-cas-closed` and
`cmp-sig-machtiging`.

## Requirements

### Requirement: Your cases from every app in one list (REQ-CMC-001)

The portal SHALL offer a "My cases" page listing, newest first, every case from
every contribution collection declared as `kind: cases` that the person may
read, each row naming the app and organisation it comes from.

#### Scenario: Cases from two apps in one list
- **GIVEN** a resident with one case in dossiq and one in pipelinq, both contributed as `kind: cases`
- **WHEN** they open "My cases"
- **THEN** both cases are in one list, newest first, each naming its source
- @e2e exclude covered by tests/my-cases-page.spec.mjs 'site: every app's cases are in one list, each naming its source, with the tabs counted' (node)

#### Scenario: Nothing to show
- **GIVEN** a resident with no case in any contribution
- **WHEN** they open "My cases"
- **THEN** they read "U heeft nog geen zaken." (board MyCases)

### Requirement: Open and closed cases are told apart by a declared field (REQ-CMC-002)

A contribution collection MAY declare `closedField`. A case SHALL count as closed
when that field is present and not empty, and as open otherwise. The page SHALL
show open and closed cases on separate tabs with their counts. A collection
that declares no closed marker SHALL have all its cases shown as open.

#### Scenario: A decided case moves to Closed
- **GIVEN** a collection declaring `closedField: endDate` and a case with an end date
- **WHEN** the resident opens "My cases"
- **THEN** that case is on the "Afgerond" tab and not on "Open" (board MyCases)
- @e2e exclude covered by tests/mijn-case-closed-and-turn.spec.mjs 'a case is closed by the server's mark, else by a filled closed field' and tests/my-cases-page.spec.mjs 'open and closed cases are split by the server marker, keeping the order' (node)

### Requirement: A case you see through a mandate says why (REQ-CMC-003)

A case the person may read because of a mandate SHALL show that mandate's label.

#### Scenario: A mandated case carries its label
- **GIVEN** a business user acting under the mandate "Bakkerij Jansen BV"
- **WHEN** they open "My cases"
- **THEN** each of the company's cases shows "Bakkerij Jansen BV"
- @e2e exclude covered by tests/my-cases-acting-for.spec.mjs 'site: a mandated case carries its label, a group too large is refused, and the case screen reads under the mandate' (node)

### Requirement: You choose whom you act for (REQ-CMC-004)

When the person holds one or more mandates, the acting-for bar (REQ-SMO-008)
SHALL offer themself and each mandate under "Wissel naar". The choice SHALL apply to the case
list and to every case screen for the rest of the session. Acting for themself
SHALL list only their own cases. A case opened under a mandate SHALL be shown
read-only, naming the mandate, and no write SHALL be accepted under it. A
mandate that reaches more cases than the portal lists SHALL be refused with a
message, never shown as a partial list.

#### Scenario: Switching to a mandate
- **GIVEN** a resident who holds a mandate for their father
- **WHEN** they choose their father's mandate under "Wissel naar"
- **THEN** "My cases" lists the father's cases with the mandate's label, and opening one shows it under that mandate
- @e2e exclude covered by tests/my-cases-acting-for.spec.mjs 'site: "My cases" is read under the mandate in effect and tells the store what it holds' (node)

#### Scenario: A mandated case is read, not changed
- **GIVEN** a business user who opened a company case under the mandate "Bakkerij Jansen BV"
- **WHEN** the case screen shows it
- **THEN** they read "You are viewing this case on behalf of Bakkerij Jansen BV. It cannot be changed here." and no change, document or withdrawal is offered
- @e2e exclude covered by MandatedCaseReaderTest::testOnlyANotYoursRefusalBecomesTheReadOnlyScreen (phpunit)

#### Scenario: Too large to list
- **GIVEN** a mandate whose party tree is larger than the portal's bound
- **WHEN** the person chooses it
- **THEN** they read "This organisation has too many cases to list here. Choose a narrower mandate." and no partial list
- @e2e exclude covered by tests/my-cases-acting-for.spec.mjs 'site: a mandated case carries its label, a group too large is refused, and the case screen reads under the mandate' (node)

### Requirement: A case opens where it lives (REQ-CMC-005)

Choosing a case in the list SHALL open it on the page of the contribution it
came from, with the case selected.

#### Scenario: Opening a case from the list
- **GIVEN** a dossiq case in "My cases"
- **WHEN** the resident chooses it
- **THEN** the portal opens dossiq's case screen for that case
- @e2e exclude covered by tests/my-cases-page.spec.mjs 'site: opening a case hands the shell the target and the row' (node)

### Requirement: A cases collection may name the field its status reads as

A `cases` collection MAY declare `statusLabelField`. The normaliser MUST keep it only as a non-empty string naming one of the projected `fields`, or any field when the collection projects none. The case list MUST stamp the field's text on each own and mandated row as `_statusLabel` when it holds text, and MUST leave the raw status on the row. "My cases" MUST show `_statusLabel` when present and the status as before otherwise.

#### Scenario: A Woo request reads "Ontvangen", not a uuid
- GIVEN dossiq's `mijnZaken` declares `statusLabelField: "statusPublicLabel"`
- AND a case has `status: "3c0f5a00-…-b001"` and `statusPublicLabel: "Ontvangen"`
- WHEN the resident opens "Mijn zaken"
- THEN the row shows "Ontvangen"
- AND the row still carries the raw `status`
- @e2e exclude covered by CaseStatusLabelFieldTest::testARowIsStampedWithItsLabel and PortalCaseListReaderTest::testEachRowCarriesTheStatusWordsTheCollectionNames (phpunit)

#### Scenario: A label field the rows never carry is dropped
- GIVEN a `cases` collection with `fields: ["status"]` and `statusLabelField: "statusPublicLabel"`
- WHEN the manifest is normalised
- THEN the collection has no `statusLabelField`
- @e2e exclude covered by PortalManifestNormaliserTest::testAStatusLabelFieldIsKeptOnlyWhenItNamesAProjectedField (phpunit)

### Requirement: A case on "My cases" shows its status in words, never a code

Each case on the site's "My cases" page MUST show its status as the status's public label when the contributing app projects one (`statusPublicLabel`, else `statusLabel`), else the `status` value itself. A value that is a uuid MUST NOT be shown: the row then shows no status. No other identifier of the case (its case type, its status type) MUST appear in the row.

#### Scenario: A Woo request in dossiq
- GIVEN a case with `status: 3c0f5a00-...-b001` (the status type's uuid) and `statusPublicLabel: "Ontvangen"`
- WHEN the resident opens "Mijn zaken"
- THEN the row reads the title, "Dossiq" and "Ontvangen", and no uuid
- @e2e exclude partly covered by tests/Unit/Service/PortalCaseListReaderTest.php::testEachRowCarriesTheStatusWordsTheCollectionNames (phpunit): the row carries the declared status words as `_statusLabel` and only for a row that has them; the rendered "Mijn zaken" row is not driven

#### Scenario: A status known only by its uuid
- GIVEN a case whose only status value is a uuid
- WHEN the row renders
- THEN it shows no status
- @e2e exclude covered by tests/my-cases-page.spec.mjs 'a case status reads as its public label, never as a uuid' (node)

### Requirement: My cases MUST name each case's type (REQ-SMO-030)

For a `cases` collection that declares `caseTypeSource`, the case list MUST stamp the case type's name on each own and mandated row as `_caseTypeName`, read once per list. "Mijn zaken" MUST show it with the case. A row whose type does not resolve MUST show no type, and MUST NOT show the type's id.

#### Scenario: A Woo request names its type
- GIVEN dossiq's `mijnZaken` declares `caseTypeSource` and a case of type "Woo-verzoek"
- WHEN the resident opens "Mijn zaken"
- THEN the case shows "Woo-verzoek" and no uuid
- @e2e exclude covered by PortalCaseListReaderTest::testEachRowCarriesItsCaseTypeName (phpunit)

#### Scenario: An unknown type stays silent
- GIVEN a case whose type id is not in the case type source
- WHEN "Mijn zaken" renders
- THEN the case shows no type
- @e2e exclude covered by PortalCaseListReaderTest::testAnUnknownTypeLeavesNoName (phpunit)

### Requirement: Mijn zaken lets a representative choose whose cases it lists (REQ-MZC-001)
Mijn zaken MUST show the acting-for bar (REQ-SMO-008) to a resident who holds a mandate, with the options under "Wissel naar": themself by name, each party a mandate names, and everyone they act for. Choosing a party MUST list that party's cases and act for it for the rest of the session. Choosing everyone MUST list the resident's own cases and every mandate's, each case once. A resident without a mandate MUST NOT see the bar.

#### Scenario: Linda chooses her father's cases
- GIVEN Linda holds a mandate from Henk de Vries
- WHEN she opens Mijn zaken
- THEN "Wissel naar" offers "Uzelf, Linda de Vries", "Henk de Vries" and "Iedereen voor wie u zaken regelt"
- AND choosing "Henk de Vries" lists Henk's cases
- @e2e exclude covered by tests/my-cases-parties.spec.mjs 'the choices are the resident by name, each party, and everyone' (node)

#### Scenario: Everyone lists every case once
@e2e exclude Node: tests/my-cases-parties.spec.mjs
- GIVEN Linda chooses "Iedereen voor wie u zaken regelt"
- WHEN the list is read
- THEN her own cases and Henk's stand in one list, each case once

### Requirement: A case read under a mandate offers no writes

A record page that shows a record read under a mandate SHALL NOT offer a write on that record: no form or button bound to the record, no add button on its documents and no propose-change action on its details. It SHALL keep showing what it reads. A mandate grants reading only (REQ-CMC-004), so this applies to every mandate.

#### Scenario: Acting for a parent
- GIVEN Linda acts for her father Henk under a mandate
- WHEN she opens Henk's case on its record page
- THEN she reads its steps, details, documents and history
- AND no add button, Bericht sturen, Bezwaar maken or Klacht indienen is offered

### Requirement: A case read under a mandate opens on its record page

When the page a case opens on is a record page, choosing a case that "My cases" read under a mandate MUST open that case on the page, read under the mandate it carries. Its steps and its history MUST be read under that mandate, proven by the same reader that lists the case on "My cases"; its documents MUST come from the read-only case screen. A row outside the resident's own list that carries no mandate MUST still open nothing.

#### Scenario: Linda opens her father's case
- GIVEN Linda Bakker holds a mandate for Henk Bakker
- AND dossiq's case page is a record page over `mijnZaken`
- WHEN she opens Henk's case from "Mijn zaken"
- THEN the case page shows Henk's case, read under the mandate
- AND where it stands and what happened are read under that mandate

#### Scenario: A foreign row without a mandate
- GIVEN a record link to a case that is not in the resident's list and carries no mandate
- WHEN the record page opens
- THEN no case opens
- @e2e exclude covered by tests/collection-loader.spec.mjs 'a record page opens a row picked under a mandate, and nothing else outside the list' (node --test, run by check:specs)

### Requirement: Everyone is the default and reads every active mandate (REQ-RR3-002)

Mijn zaken SHALL open on "Iedereen voor wie u zaken regelt" unless the page is fixed to a mandate or the resident chose a party earlier in the session. Reading everyone SHALL read the resident's own cases first, SHALL learn the mandates held from that answer, and SHALL then read the cases of each mandate it names, listing each case once. Choosing everyone SHALL forget the party chosen on the page, so the next visit opens on everyone again.

#### Scenario: Linda's first visit

- **GIVEN** Linda holds a mandate from Henk and has not chosen a party this session
- **WHEN** she opens Mijn zaken
- **THEN** "Wissel naar" shows "Iedereen voor wie u zaken regelt" and the bar reads "U ziet nu de zaken van iedereen voor wie u zaken regelt." (board huisstijl/NamensBalk; for herself it reads "U regelt nu uw eigen zaken.")
- **AND** the list holds her own cases and Henk's, each once
- @e2e exclude covered by tests/mijn-lists.spec.mjs 'Linda acts for her father: one bar with "Wissel naar" inside it' (node)

### Requirement: The case page shows the open tasks of that case (REQ-CPT-001)

The case page SHALL list the resident's open tasks whose `caseField` value equals the case's reference, read from every tasks collection that declares `caseField`. The list SHALL sit in a warning-toned banner above the status steps, with the sentence "Wij hebben nog stukken van u nodig. Stuur ze voor {earliest due date}" and, when `legalDecisionDate` is set, ", dan nemen wij uiterlijk {legalDecisionDate} een besluit." Each task SHALL link to its own task page. A tasks collection without `caseField` MUST NOT add tasks to the case page.

#### Scenario: One open task on the case
- **WHEN** a resident opens case 2026-0082, which has one open task "Stuur een kopie van uw ID-bewijs" due 18 October and a legal decision date of 1 November
- **THEN** the banner reads "Wij hebben nog stukken van u nodig. Stuur ze voor 18 oktober, dan nemen wij uiterlijk 1 november een besluit."
- **AND** the task links to its task page
- @e2e exclude covered by tests/case-page-next-step.spec.mjs 'site: one open task shows the banner with a link to the task; another case's task shows none' (node)

#### Scenario: A task of another case stays away
- **WHEN** the resident opens case 2026-0082 while her only open task belongs to case 2026-0061
- **THEN** the case page shows no task banner
- @e2e exclude covered by tests/case-page-next-step.spec.mjs 'tasksOfCase keeps the open tasks of this case, soonest first, and no other' and 'site: one open task shows the banner with a link to the task; another case's task shows none' (node)

#### Scenario: The task read fails
- **WHEN** the tasks collection answers with an error
- **THEN** the page shows "Uw taken konden niet worden geladen." and never an empty banner
- @e2e exclude covered by tests/case-page-next-step.spec.mjs 'site: a failed task read says so and never shows an empty banner' (node)

### Requirement: The case page tells the planned and the legal decision date apart (REQ-CPT-002)

`portalCase` SHALL accept the optional dates `plannedDecisionDate` and `legalDecisionDate`. Gegevens on the case page SHALL show "Verwacht besluit" with `plannedDecisionDate` and "Uiterlijk klaar op" with `legalDecisionDate`, each only when set. The case card on Mijn zaken SHALL keep one due day and SHALL take `legalDecisionDate` for it when set.

#### Scenario: Both dates are set
- **WHEN** a case has `plannedDecisionDate` 20 October and `legalDecisionDate` 1 November
- **THEN** Gegevens shows "Verwacht besluit: 20 oktober 2026" and "Uiterlijk klaar op: 1 november 2026"
- @e2e exclude covered by tests/case-page-next-step.spec.mjs 'site: Gegevens shows both dates, or only the one that is set' (node)

#### Scenario: Only the legal date is set
- **WHEN** a case has only `legalDecisionDate`
- **THEN** Gegevens shows "Uiterlijk klaar op" and no "Verwacht besluit" row
- @e2e exclude covered by tests/case-page-next-step.spec.mjs 'decisionDateRows shows each date only when set' and 'site: Gegevens shows both dates, or only the one that is set' (node)

### Requirement: The current status step offers the next action (REQ-CPT-003)

`portalCaseType` SHALL accept `portalStatusActions`, keyed by status, each with `label`, `kind` (`task`, `page`, `action`) and `target`. When the case's current status has an entry, the current step SHALL show a primary button with that label, leading to the first open task of the target type on this case, the target route, or the named case action. When the target task is not open or the action is not offered to this resident, the button MUST NOT show. The next status SHALL show greyed as "Volgende stap: {label}".

#### Scenario: Missing documents
- **WHEN** a case sits in status "In behandeling" and its case type maps that status to `{label: "Stuur de ontbrekende stukken", kind: "task", target: "aanvullen"}` with an open task of that type
- **THEN** the current step shows "Stuur de ontbrekende stukken", which opens that task
- **AND** the next step reads "Volgende stap: besluit" in grey
- @e2e exclude covered by tests/case-page-next-step.spec.mjs 'the button follows the case type: a task that is open, a page, an action that is offered' (node)

#### Scenario: The task is already done
- **WHEN** the mapped task type has no open task on the case
- **THEN** the current step shows no button
- @e2e exclude covered by tests/case-page-next-step.spec.mjs 'the button follows the case type: a task that is open, a page, an action that is offered' (node)

### Requirement: A company session lists the cases filed for its company

An eHerkenning session that carries its company's KVK number SHALL also list, from every case collection that declares a party field (`mandateField`), the cases whose party is that company (`kvk:<number>` or the bare number), each once. Any other session SHALL list its own cases only, and a branch session its branch's cases only.

#### Scenario: A colleague's case of the same company is listed
- **GIVEN** two employees of KVK 12345678, and a case the first filed with `portalParty` "kvk:12345678"
- **WHEN** the second signs in with eHerkenning for that company and opens Mijn zaken
- **THEN** the case is on the list
- @e2e exclude covered by PortalCaseListReaderTest::testACompanySessionListsTheCasesFiledForItsCompany (phpunit)

#### Scenario: A resident reads no company's cases
- **GIVEN** a resident signed in with DigiD
- **WHEN** they open Mijn zaken
- **THEN** no collection is read by party
- @e2e exclude covered by PortalCaseListReaderTest::testNoOtherSessionReadsByTheParty (phpunit)
