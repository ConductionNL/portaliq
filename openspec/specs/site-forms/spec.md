# site-forms Specification

## Purpose
Forms on a portal site: how an endpoint action declares its fields, what a form attached to a record asks and sends, where a refusal lands, and how a form on a page of its own is titled.

## Requirements

### Requirement: An endpoint action may declare a field's input (REQ-EAF-001)
A field config of an action MUST keep a declared `input` of `date`, `datetime`, `number` or `email` and MUST drop any other value. On a create or update action the input the schema's format gives MUST win.

#### Scenario: dossiq asks the Woo period as dates
@e2e exclude PHP: tests/Unit/Contribution/ActionConfigNormaliserTest.php
- GIVEN an endpoint action declares `periodeVan` with `input: date`
- WHEN the manifest is normalised
- THEN the field keeps `input: date` and the site asks it as day, month and year

### Requirement: A form attached to a record asks and sends what its action declares (REQ-EAF-002)
An attached action's listing MUST carry its `optionsProviders`, and the forward MUST send a field answered with several choices as a list of the chosen values.

#### Scenario: The Woo request on a dossier
@e2e exclude PHP: tests/Unit/Contribution/AttachedActionResolverTest.php; Node: tests/attached-actions.spec.mjs
- GIVEN dossiq's Woo request is attached to opencatalogi's dossier and declares the requester kind as choices
- WHEN a resident opens it on her dossier
- THEN the requester kind is asked as choices, and her chosen document kinds are sent as a list

### Requirement: A refusal of a form attached to a record lands on its field (REQ-EAF-003)
The answer of an attached action's forward MUST keep its status, and the app's `errors` and `invalid` per field MUST be shown on those fields, as on an endpoint form.

#### Scenario: dossiq refuses a date on the dossier page
@e2e exclude Node: tests/site-form-steps.spec.mjs
- GIVEN dossiq answers 400 with `errors.onderwerp` "Zeg waar uw verzoek over gaat."
- WHEN the resident sends the request from her dossier
- THEN the error summary links that field with that sentence, and the form does not say "Opslaan is niet gelukt"

### Requirement: A form on a page of its own does not repeat the page title (REQ-EAF-004)
An action block whose action label equals the title of the page it stands on MUST NOT print that label as a heading. Anywhere else it MUST.

#### Scenario: The Woo request's start page
- GIVEN the page "Informatie opvragen (Woo-verzoek)" holds only that action's form
- WHEN a resident opens it
- THEN the title stands once, as the page's h1

### Requirement: An action field may ask for a count with a stepper

A field with `widget: count` MUST render as a − button, the number and a + button, the buttons named for a screen reader and disabled at `min` and `max`, with a line under it that a screen reader hears when it changes: the count and the unit in its singular or plural form, and " × " with `priceLabel` when one is declared. The value sent MUST be the whole number between `min` and `max`; with nothing chosen the form MUST send `min`.

#### Scenario: Three participants
- **GIVEN** the stepper starts at 1 with unit deelnemer/deelnemers and price label [PRIJS], max 3
- **WHEN** the employer presses + three times and − once
- **THEN** the line reads "2 deelnemers × [PRIJS]" and the field holds 2
- @e2e exclude covered by tests/site-count-field.spec.mjs 'through the action form: the stepper starts at min and steps within max' (node)

### Requirement: A choice card may carry a second line

A `collection` options provider MAY declare `descriptionField`; each option MUST then carry that row field as its description when it is a non-empty string. A choice card MUST show an option's description as a second line under its label, and MUST draw no empty line for an option without one. A named-day card MUST read as a name over its date: "Vandaag" or "Morgen" over the date in the site's language, and a later day as its date alone.

#### Scenario: Who is absent, as cards with the group and teacher
- GIVEN the absence form's `learnerRef` provider with `labelField: givenName` and `descriptionField: groupLabel`
- WHEN a guardian of Vera ("Groep 7 · Meester Daan") and Sami ("Groep 4 · Juf Esra") opens the form
- THEN she sees a card "Vera" with "Groep 7 · Meester Daan" under it and a card "Sami" with "Groep 4 · Juf Esra" under it
- @e2e exclude covered by tests/site-form-widgets.spec.mjs 'a child card carries its group and teacher as a second line (wilgenboom/MobielDetail)' and 'a collection option carries the row field its provider names as its description' (node)

#### Scenario: When, as today and tomorrow
- GIVEN a `dateChoices` field with two named days, opened on Monday 5 October 2026
- WHEN the form renders in Dutch
- THEN the cards read "Vandaag" over "Maandag 5 oktober" and "Morgen" over "Dinsdag 6 oktober", then "Een andere dag"
- @e2e exclude covered by tests/site-form-widgets.spec.mjs 'named days: a name over the date, as wilgenboom/MobielDetail draws them' (node)

### Requirement: Today reads as the whole day

On a `dateChoices` field, today's card MUST read its date followed by ", de hele dag" in Dutch (", the whole day" in English). Tomorrow and later days MUST read their date alone.

#### Scenario: Sami is ill today
- GIVEN the absence form on Monday 5 October 2026
- WHEN his mother opens "Wanneer?"
- THEN the first card reads "Vandaag" over "Maandag 5 oktober, de hele dag"
- AND the second reads "Morgen" over "Dinsdag 6 oktober"
- @e2e exclude covered by tests/site-form-widgets.spec.mjs 'named days: a name over the date, as wilgenboom/MobielDetail draws them' (node)

### Requirement: A form must send each value in the type its field declares

The server MUST give a field whose schema type is `integer`, `number` or `boolean` that type as
its `valueType`. The site MUST send the value of such a field, of a number input and of a count
stepper as a JSON number or boolean, read a decimal comma as a point, and leave an empty number
or boolean field out of the body. The form MUST refuse a number field that holds no number before
it sends.

#### Scenario: Milan logs his hours
@e2e exclude Node: tests/site-action-forms.spec.mjs; PHPUnit SchemaInputHintNormaliserTest; checked live on the proof instance
- GIVEN the action `submitHourWeek` whose schema declares `hoursSubmitted` as a number
- WHEN Milan types "16" and sends the form
- THEN the body holds `hoursSubmitted: 16`, not `"16"`
- AND OpenRegister saves the week

#### Scenario: A word in a number field
- GIVEN a number field "Uren die je goedkeurt"
- WHEN the resident types "acht" and sends
- THEN nothing is sent and the field says "Uren die je goedkeurt: vul een getal in, bijvoorbeeld 8 of 7,5."

### Requirement: A field that holds a list must be sent as a list

The server MUST read a field's schema hints from the property the action's `fieldMap` path names
when the field is not a top-level property of the written schema. A field whose property is of
type `array` MUST get `valueType: array`, and its options MUST come from the enum of the
property's `items` unless the app declared an options provider for it. The site MUST send the
answer of such a field as a JSON list and MUST leave an unanswered list field out of the body.
The site MUST also leave an unanswered date, date-time or choice field out of the body, since an
empty string is no date and none of the options.

#### Scenario: Sanne asks for information without choosing a kind of document
- GIVEN dossiq's Woo request maps `documentSoorten` to `wooRequest.documentSoorten`, an array
- WHEN Sanne fills in only "Waar gaat uw verzoek over?" and sends the request
- THEN the body holds no `documentSoorten`, `periodeVan`, `periodeTot` or `verzoekerType`
- AND the case is created

#### Scenario: Sanne chooses one kind of document
- GIVEN the same Woo request
- WHEN Sanne chooses "Besluiten en vergunningen" and sends
- THEN the body holds `documentSoorten: ["besluiten"]`

### Requirement: An action that needs input must open its form before it sends

An action needs input when it has a field the resident fills in: a field in `fields` that is not
the `subjectField` or `rowField`, not set by the action's `set`, and not hidden. On an `action`
block, an endpoint action that needs input MUST draw its form and send the answers to its
endpoint through the portal. On a `cta` block, and on a greeting's button, an endpoint action, or a
create action without a `recordField`, that needs input MUST be a button that opens its form (a
create about a record keeps opening only with that record). Pressing that button MUST send
nothing. An action without fields to fill in keeps its single button.

#### Scenario: Petra approves a week of hours
@e2e exclude Node: tests/site-action-forms.spec.mjs; checked live on the proof instance
- GIVEN the trainer's cta "Uren goedkeuren" on the endpoint action `approveHourWeek`
- WHEN Petra presses it
- THEN the form asks for the week, the hours and a note, and nothing is sent yet
- AND when she sends it, the portal forwards `hourWeekId` and `hoursApproved` as a number

#### Scenario: Linda books places and fills in a birth date
@e2e exclude Node: tests/site-action-forms.spec.mjs; checked live on the proof instance
- GIVEN the greeting's "Medewerkers inschrijven" on `enrolEmployees` and the block `supplyBirthDate`
- WHEN Linda opens them
- THEN each shows its form (course and date with a count of participants; participant and birth date)
- AND sending it reaches learniq's endpoint with her answers

#### Scenario: The guardian reports an absence from the overview
@e2e exclude Node: tests/site-action-forms.spec.mjs
- GIVEN the greeting's "Afwezig melden" on the create action `createExcuseRequest`
- WHEN the guardian presses it
- THEN the absence form opens, and sending it creates the request

### Requirement: An update row action that needs input must open its form on the row

A `type: update` row action that needs input MUST open its form below the table, starting from
the row's own values, and MUST send only the answers in its PATCH. An update row action whose
values are all set by the action MUST still run at once.

#### Scenario: Milan fills in his self-assessment
@e2e exclude Node: tests/site-action-forms.spec.mjs; checked live on the proof instance
- GIVEN the row action "Nu invullen" (`fillInSelfAssessment`) on work process B1-K2-W1
- WHEN Milan presses it
- THEN a form asks for his estimate and nothing is sent yet
- AND when he picks "Goed" and sends, the PATCH holds only `selfAssessment: "goed"`

### Requirement: A detail card offers its update action in its heading

A `detail` block whose collection declares a `type: update` row action that needs input MUST
show one "Wijzigen" link beside the card's heading, only when the shown row offers that action
(its `rowWhen` holds). The link MUST open the same form a table row's update action opens,
starting from the row's own values, and MUST send only the answers in its PATCH. Its accessible
name MUST name the card ("Wijzigen Contactgegevens"). A record read under a mandate MUST show no
link. An update action whose values are all set by the action MUST NOT show the link.

#### Scenario: Wilma changes when she is best reached
- GIVEN shillinq's `myContact` detail on Mijn gegevens with the update action `contactEdit` on `telephone` and `contactPreference`
- WHEN Wilma presses "Wijzigen" beside Contactgegevens and sends a new "Liefst bereikbaar"
- THEN the PATCH holds only `telephone` and `contactPreference` and the card shows the new value

#### Scenario: The e-mail address is not changed from the Contact card
- GIVEN shillinq's `myContact` detail on Mijn gegevens, read in a low-trust e-mail-link session
- WHEN Wilma presses "Wijzigen" beside Contactgegevens
- THEN the form offers no e-mail address: a sign-in address changes only by staff or in a session at substantial trust or higher (security review H2)
- AND the portal's note under the card reads "Ander e-mailadres? Bel of mail ons, dan passen wij het aan."

### Requirement: My details offers one change details button

My details MUST show one "Gegevens wijzigen" ("Change details") button beside its heading while
at least one card on the page offers its "Wijzigen" (see the requirement above), and none
otherwise. Pressing it MUST open the edit form of the first card in reading order that offers
one, the same form that card's own "Wijzigen" opens. A card that stops offering its change, or
leaves the page, MUST no longer count.

#### Scenario: Wilma changes her details from the page heading
- GIVEN Mijn gegevens with shillinq's Contact card offering `contactEdit`
- WHEN Wilma presses "Gegevens wijzigen" beside the heading
- THEN the Contact card's edit form opens with her telephone and "Liefst bereikbaar"
- @e2e exclude covered by tests/details-change-button.spec.mjs 'My details shows the button only while a card offers its change, and it opens that card' and 'a detail card registers its offered change with the page and opens its own form' (node)

#### Scenario: No card offers a change
- GIVEN My details whose cards offer no update action, or a record read under a mandate
- THEN no "Gegevens wijzigen" button shows
- @e2e exclude covered by tests/details-change-button.spec.mjs 'My details shows the button only while a card offers its change, and it opens that card' (node)

### Requirement: A refused answer must say in plain words which field to change

When OpenRegister refuses a value the portal wrote on a create or an update, the portal MUST
answer 422 with `invalid`, each refused field with its kind (`number`, `integer`, `boolean`,
`date`, `required` or `invalid`), naming only fields the portal wrote and never repeating the
store's text. The form MUST show a short message on each named field, from `invalid` and from
`errors`. A refusal that names no field MUST read by its status: 400 and 422 "Niet alles is goed
ingevuld. Kijk uw antwoorden na.", 403, 404 and 409 "Dit kan voor dit item niet meer.", anything
else "Opslaan is niet gelukt."

#### Scenario: The store refuses a number sent as text
@e2e exclude PHPUnit WriteRefusalTest, ContributionControllerRequiredFieldsTest
- GIVEN OpenRegister refuses with "Property 'notes' should be type 'number' but is 'string'"
- WHEN the create was for an action that wrote `notes`
- THEN the portal answers 422 `{error: "invalid", invalid: {notes: "number"}}`

#### Scenario: The app refuses without naming a field
@e2e exclude Node: tests/site-action-forms.spec.mjs
- GIVEN learniq answers 422 `{error: "incomplete"}`
- WHEN the form receives it
- THEN the form says "Niet alles is goed ingevuld. Kijk uw antwoorden na.", not "Dit is nu niet beschikbaar"

### Requirement: A refusal by the record's own app MUST read as no longer possible (REQ-ORR-001)

When the app that owns a record refuses a portal create before it is stored (OpenRegister's creating hook stops the write), the portal MUST answer 409 `{error: "refused"}`, never 502, and MUST NOT repeat the app's text. A value the store refused MUST still answer 422 `invalid`, and a store that fails for any other reason MUST still answer 502 `write_failed`.

#### Scenario: A resident reacts on a closed consultation
- GIVEN decidiq refuses a reaction on a consultation whose status is closed
- WHEN a resident submits that reaction through the portal
- THEN the portal answers 409 `{error: "refused"}`
- AND the form says "Dit kan voor dit item niet meer."
- @e2e exclude covered by ContributionControllerRequiredFieldsTest::testARefusalByTheOwningAppIsNoLongerPossible (phpunit) and tests/site-action-forms.spec.mjs 'a refused value lands on its field in plain words' (node)

#### Scenario: A store failure stays a failure
- GIVEN OpenRegister fails on the write for another reason than a refusal
- WHEN a resident submits a form
- THEN the portal answers 502 `write_failed`
- @e2e exclude covered by ContributionControllerRequiredFieldsTest::testARefusalOfAnotherFieldStaysAWriteFailure (phpunit)

### Requirement: Saving a form first says what saving does (REQ-FSR-001)

On a form whose action can keep a draft, "Save and continue later" SHALL open a dialog before anything is saved. The dialog SHALL say that nothing is sent and no case is made yet, and how many days the answers are kept and until which date. It SHALL offer three choices:

- "Opslaan en stoppen" saves the draft and leaves the form the way cancelling does.
- "Doorgaan met invullen" closes the dialog.
- "Stoppen zonder opslaan" leaves the form without saving.

#### Scenario: Save and stop
- GIVEN a signed-in resident halfway through a form whose action keeps drafts for 30 days
- WHEN they choose "Save and continue later" and then "Opslaan en stoppen"
- THEN the draft is saved and the form is left as when cancelling

### Requirement: Reopening a form asks before it continues (REQ-FSR-002)

When a resident opens a form for which they have a live draft, the site SHALL ask before it fills anything in. The question SHALL name when the answers were last saved. "Verder met mijn antwoorden" SHALL restore the draft's answers. "Opnieuw beginnen" SHALL discard the draft and leave the form empty.

#### Scenario: Start again
- GIVEN a live draft of a form
- WHEN the resident opens the form and chooses "Opnieuw beginnen"
- THEN the draft is discarded and the fields are empty

### Requirement: The own area lists unfinished forms (REQ-FSR-003)

`GET /portal/api/drafts` SHALL list the signed-in subject's live drafts. Each entry SHALL carry its app, its action, the action's label, `updatedAt` and `expiresAt`. A draft past its retention SHALL NOT be listed. Mijn zaken SHALL show each draft as an "Onvoltooid formulier" card that names the form and the day it was saved, with a "Formulier afmaken" link to the form.

#### Scenario: A saved Woo-verzoek
- GIVEN a resident with a live draft of a create action labelled "Woo-verzoek"
- WHEN they open Mijn zaken
- THEN a card "Onvoltooid formulier" names "Woo-verzoek" and the day it was saved, and "Formulier afmaken" opens that form

### Requirement: The contact question form reads in the page's language

The contact block SHALL render its form in the page's language, with the same words as the other site forms, and an optional field's label SHALL read its name, a space and the optional mark.

#### Scenario: A Dutch resident opens the contact question form
@e2e exclude needs a signed-in portal session and pipelinq's action; covered by tests/contact-form.spec.mjs
- **GIVEN** a resident signed in on a Dutch page
- **WHEN** she opens `/contact/vraag` and the form has a field that is not required
- **THEN** the form says "Een veld zonder "niet verplicht" moet u invullen."
- **AND** that field's label reads "<name> (niet verplicht)"

### Requirement: A sent stepped form offers no cancel

An action attached to a record that runs in steps MUST offer to cancel only until it is sent. When its confirmation shows, it MUST NOT offer "Annuleren"; it MUST offer to close the form instead, which shows the record's actions again.

#### Scenario: A Woo request from a dossier
- GIVEN a resident on their dossier starts dossiq's Woo request
- WHEN they send it and the confirmation shows
- THEN no "Annuleren" is offered
- AND "Sluiten" puts the form away

### Requirement: A site form MUST mark the fields that are not required (REQ-SMF-001)

Every form the site renders (the published intake form, a create or update action, the landing page form) MUST show "(niet verplicht)" inside the label or legend of each field that is not required. It MUST NOT mark required fields with a symbol. A required field MUST carry `aria-required="true"`. When a form mixes required and optional fields, it MUST say above the first field that a field without "niet verplicht" must be filled in.

#### Scenario: The explanation is optional
- GIVEN the absence action of `LearniqAbsence.dc.html`, where `reason` is not required
- WHEN the guardian opens the form
- THEN the label reads "Wilt u iets toelichten? (niet verplicht)"
- AND no label on the form carries an asterisk
- AND the text above the fields reads: Een veld zonder "niet verplicht" moet u invullen.

#### Scenario: A required field is announced as required
- GIVEN a required field on a published intake form
- WHEN a screen reader reaches its input
- THEN the input has `aria-required="true"`

### Requirement: A failed submit MUST show an error summary that takes focus (REQ-SMF-002)

When a submit or a step fails validation, on the client or on the server, the form MUST show an error summary above its fields. Its heading MUST count the errors of a failed step, read "Er ontbreekt nog iets" for a failed send, and receive keyboard focus. The summary MUST list one link per error, in field order, and a link MUST move focus to its field. While errors stand, the document title MUST start with "Fout: ".

#### Scenario: A guardian forgets the last day
- GIVEN the absence form with "Tot en met welke dag?" left empty
- WHEN the guardian presses "Melding versturen"
- THEN a summary with the heading "Er ontbreekt nog iets" appears above the fields and has focus
- AND it holds the link "Kies de laatste dag dat Vera afwezig is"
- AND following the link puts focus in the "Tot en met welke dag?" field

#### Scenario: A step with three errors
- GIVEN step 2 of the Woo request with a wrong e-mail address, a wrong postcode and the privacy statement not accepted
- WHEN the resident presses "Volgende stap"
- THEN a summary with the heading "Er zijn 3 fouten" appears above the fields and has focus
- AND it links the three messages
- @e2e exclude a static board state until the counted heading is built

#### Scenario: A step with one error
- GIVEN step 2 of the Woo request with only the e-mail address wrong
- WHEN the resident presses "Volgende stap"
- THEN the summary heading reads "Er is 1 fout"
- AND the document title starts with "Fout: "
- @e2e exclude covered by tests/site-form-steps.spec.mjs 'a failed step counts its errors; a failed send reads "Er ontbreekt nog iets" (REQ-SMF-002)' (node) and tests/site-form-fields.spec.mjs 'the summary heading takes focus, each link focuses its field, the title says Fout' (node)

#### Scenario: A link to a field group focuses its first input
- GIVEN a failed send whose summary links the start date, asked as day, month and year
- WHEN the resident follows that link
- THEN focus moves to the day input
- AND the start date's own message stays under the group and is referenced by its `aria-describedby`

#### Scenario: A server refusal lands in the same summary
- GIVEN a published form whose server validation rejects the field `email`
- WHEN the resident submits
- THEN the summary lists the server's message for `email` as a link
- AND the message also shows under the `email` field

### Requirement: A date field MUST be asked as day, month and year (REQ-SMF-003)

A field whose input is a date MUST render as a fieldset whose legend is the question, with three labelled inputs: Dag, Maand and Jaar. The inputs MUST use a numeric keyboard on a phone. The form MUST send the date as `yyyy-mm-dd`. An incomplete or impossible date MUST fail with a message that gives an example. A date-time field MAY keep the browser's own input.

#### Scenario: A Woo request asks for a start date
- GIVEN the Woo request step "Periode en documenten" of `DossiqWoo.dc.html`
- WHEN the resident fills Dag 1, Maand 3, Jaar 2026
- THEN the answer sent is `2026-03-01`
- @e2e exclude covered by tests/site-form-fields.spec.mjs 'the date group sends yyyy-mm-dd, keeps a bad date as typed, and shows a cleared value' (node)

#### Scenario: 31 February is refused
- GIVEN a date group filled with 31, 2, 2026
- WHEN the resident goes to the next step
- THEN the step does not advance and the summary names the date field

### Requirement: An action field MAY word its own error (REQ-SMF-006)

The contribution contract MUST accept `fieldConfigs.<field>.requiredMessage`, a text. When a required field is left empty, the site MUST show that text as the field's error, under the field and in the error summary, instead of the generic "<label> is verplicht.". Without it the generic message stays. The text never makes a field required; REQ-SMF-023 still decides that.

#### Scenario: The absence form names the missing day
- GIVEN learniq's absence action declares `fieldConfigs.dateTo.requiredMessage: "Kies de laatste dag dat Vera afwezig is"` and `dateTo` is schema-required
- WHEN the guardian sends the form with "Tot en met welke dag?" empty
- THEN the summary links "Kies de laatste dag dat Vera afwezig is"
- AND the same text stands under the field
- @e2e exclude covered by tests/site-form-fields.spec.mjs 'the summary heading takes focus, each link focuses its field, the title says Fout' (node)

#### Scenario: Without its own words the field keeps the generic message
- GIVEN a required field `reasonKind` without `requiredMessage`
- WHEN it is left empty and the form is sent
- THEN its error reads "Soort afwezigheid is verplicht."

### Requirement: A file field on an action MUST look like a button and list the chosen file (REQ-SMF-004)

A file field on a create or update action MUST render a real file input behind a label styled as a secondary button. It MUST show a hint with the size limit when the action declares one. After a choice it MUST list each chosen file by name with a control to remove it. It MUST remain operable by keyboard and announce the chosen file.

#### Scenario: A guardian adds a photo of the appointment card
- GIVEN an action with a file field, drawn as "Bijlage" in `LearniqAbsence.dc.html`
- WHEN the guardian chooses `afsprakenkaart.jpg`
- THEN the form lists "afsprakenkaart.jpg" with a remove control
- AND the button reads "Bestand of foto kiezen"
- @e2e exclude covered by tests/site-form-widgets.spec.mjs 'a file field: a button-like label, the chosen file by name, a remove control' (node)

### Requirement: An action field MAY ask for choice cards or named days (REQ-SMF-005)

The contribution contract MUST accept `fieldConfigs.<field>.widget` with the values `choices` and `dateChoices`, and drop any other value. `choices` on a field with options MUST render one radio card per option in a fieldset; the field MAY narrow the cards with `choiceOptions` and `otherLabel`. `dateChoices` on a date field MUST offer today, the next days the action names (1 to 5, default 2) and "Een andere dag". Neither value changes what is sent or how it is validated.

#### Scenario: The reason as three cards
- GIVEN learniq's absence action declares `fieldConfigs.reasonKind.widget: choices`
- WHEN the guardian opens the form
- THEN "Waarom is Vera afwezig?" shows three radio cards: "Ziek", "Dokter of tandarts", "Een andere reden"
- @e2e exclude covered by tests/site-form-widgets.spec.mjs 'through the action form: cards and the other select send the same value a select would' (node)

#### Scenario: Three cards out of six kinds
- GIVEN `reasonKind` has six options and declares `choiceOptions: [illness, medical-appointment]` and `otherLabel: "Een andere reden"`
- WHEN the guardian chooses "Een andere reden"
- THEN a select with the other four kinds appears
- AND the chosen kind is sent as `reasonKind`
- @e2e exclude covered by tests/site-form-widgets.spec.mjs 'three cards out of six kinds; the other card reveals a select with the rest' (node)

#### Scenario: A choice option the field does not have is dropped
- GIVEN `reasonKind` declares `choiceOptions: [illness, holiday]` and has no option `holiday`
- WHEN the contribution is normalised
- THEN `choiceOptions` holds only `illness`
- @e2e exclude covered by FieldWidgetNormaliserTest::testAStaticProviderNarrowsTheSubset (phpunit)

#### Scenario: The absence form offers named days
- GIVEN learniq's absence action declares `fieldConfigs.lastDay.widget: dateChoices` and names no number of days
- WHEN the guardian opens the form on a Dutch site
- THEN it offers today and the next two days by their Dutch names, plus "Een andere dag"
- AND choosing "Een andere dag" opens the day, month and year group

#### Scenario: An unknown widget falls back
- GIVEN an action declares `fieldConfigs.reasonKind.widget: slider`
- WHEN the contribution is normalised
- THEN the field config has no `widget` and the field renders as a select
- @e2e exclude covered by FieldWidgetNormaliserTest::testAnUnknownWidgetLeavesTheEntry (phpunit)

### Requirement: A date typed or pasted whole fills day, month and year (REQ-RR3-001)

A date field asked as Dag, Maand and Jaar SHALL split a whole date typed or pasted into any of its boxes across the three: `d-m-yyyy` with `-`, `/`, `.` or a space between the parts, `yyyy-mm-dd`, and `ddmmyyyy`, and SHALL then put focus on Jaar. A box SHALL keep digits only. Typing two digits in Dag or Maand, or a separator after one digit, SHALL move focus to the next box. Deleting, Tab and Shift+Tab SHALL NOT move focus, and each box SHALL keep its own label.

#### Scenario: Pasting a date into Dag

- **GIVEN** the Woo request's date field "Periode van"
- **WHEN** the resident pastes "01-01-2026" into Dag
- **THEN** Dag reads 01, Maand 01, Jaar 2026, the field's value is 2026-01-01, and focus is on Jaar

#### Scenario: Typing moves on after two digits

- **GIVEN** focus on Dag
- **WHEN** the resident types 15
- **THEN** focus moves to Maand, and a single 7 there stays until a separator or a second digit

### Requirement: A form asks for a draft only when its action can keep one (REQ-RR3-005)

A stepped form SHALL read or offer to save a draft only when its action declares `draft` and is a `type: create` action that names its register and schema, the actions the server keeps drafts of. The drafts endpoint SHALL answer 200 `{found: false}` when the action can keep a draft but the resident has none, or only one past its retention; it SHALL answer 404 only for an action it does not know.

#### Scenario: The Woo request form opens without a 404

- **GIVEN** dossiq's `startWooVerzoek`, an endpoint action that declares `draft: {retentionDays: 30}`
- **WHEN** a resident opens it
- **THEN** no request is made to `portal/api/drafts/...` and no "Opslaan voor later" button shows

#### Scenario: A create action without a draft yet

- **GIVEN** a create action that declares a draft, and a resident without one
- **WHEN** the form opens
- **THEN** the drafts endpoint answers 200 `{found: false}` and the form starts empty
- @e2e exclude covered by PortalDraftControllerTest::testNoDraftIsAQuietAnswerAndAnUnknownActionIsNotFound (phpunit)

### Requirement: A date question may fill a range (REQ-SDR-001)

A `dateChoices` field MAY name a second date field of the same action as `rangeEnd`, and MAY name `openEndWhen` with a `field` and its `values`. The server MUST keep `rangeEnd` only when it is a field name other than the field itself, among the action's `fields`, with a date input on both fields, and MUST keep `openEndWhen` only with a field among the action's `fields` and at least one value. The site MUST NOT draw the end field on its own: the start field's question MUST offer, after its named days and "Een andere dag", a card "Meerdere dagen" that asks the first and the last day. A one-day answer MUST send its day as the end as well, unless the field `openEndWhen` names holds one of its values, when the end MUST be left out. An error of the end field MUST show on the question, a last day before the first day MUST be refused there, and the review MUST read the first day and, when it is another day, "tot en met" the last day.

#### Scenario: Sami is at the dentist today
- **GIVEN** the guardian's absence form asks "Wanneer?" with `rangeEnd: dateTo` and `openEndWhen` on `reasonKind` `illness`
- **WHEN** his mother picks "Vandaag" on Monday 5 October 2026 and the kind "Dokter of tandarts"
- **THEN** the form sends `dateFrom` and `dateTo` both `2026-10-05`

#### Scenario: Sami is ill and not better yet
- **GIVEN** the same form
- **WHEN** his mother picks "Vandaag" and the kind "Ziek"
- **THEN** the form sends `dateFrom` `2026-10-05` and no `dateTo`

#### Scenario: Three days away
- **GIVEN** the same form
- **WHEN** his mother picks "Meerdere dagen" and types 5 10 2026 and 7 10 2026
- **THEN** the form sends `dateTo` `2026-10-07`, and the review reads "5 oktober 2026 tot en met 7 oktober 2026"

#### Scenario: The last day before the first
- **GIVEN** the same form
- **WHEN** the last day typed is 5 10 2026 and the first 7 10 2026
- **THEN** the question "Wanneer?" shows that the last day cannot be before the first day, and nothing is sent

#### Scenario: A range end that does not fit
- **GIVEN** an app declares `rangeEnd` naming the field itself, a field outside its `fields`, or a field that is no date
- **WHEN** portaliq normalises the action
- **THEN** the field keeps its named days and loses `rangeEnd` and `openEndWhen`
- @e2e exclude normaliser, covered by PHPUnit `DateRangeKeysTest::testARangeWhoseEndDoesNotFitIsDropped`

### Requirement: A form whose create has a follow-up runs it on the record it wrote

The submit button of a form whose create action declares `followUp` SHALL create the record and then
run the follow-up's row action on it. When the follow-up does not go through, the record SHALL stay
as written and the form SHALL say "Opgeslagen, maar de volgende stap is niet gelukt. U kunt die
vanuit de lijst nog doen."; the page's lists SHALL reload either way.

#### Scenario: Fenna hands in her leesverslag
- **WHEN** Fenna fills in the hand-in form on Mijn Zuiddrecht and presses "Inleveren"
- **THEN** the submission is created and handed in, and "Je inleveringen" shows it as Ingeleverd
- @e2e exclude covered by tests/create-action-follow-up.spec.mjs 'the submit button creates the record and runs the follow-up on it' and 'runFollowUp forwards the row action on the new record through its collection' (node); the Ingeleverd status in the list is learniq's row

#### Scenario: Handing in is refused
- **WHEN** the follow-up answers with a refusal
- **THEN** the draft stays and the form says the next step did not go through
- @e2e exclude covered by tests/create-action-follow-up.spec.mjs 'a follow-up that does not go through keeps the record and says so' (node)

### Requirement: A form whose create has a follow-up offers a second button that only saves

Beside its submit button the form SHALL offer a second button labelled with the follow-up's
`skipLabel`, which creates the record without the follow-up, and SHALL show the follow-up's `note`
under the buttons. On a form with steps both SHALL show on the review only.

#### Scenario: Fenna keeps a concept
- **WHEN** Fenna presses "Bewaren als concept"
- **THEN** the submission is created as a draft and nothing is handed in
- @e2e exclude covered by tests/create-action-follow-up.spec.mjs 'the second button creates the record only' (node)

### Requirement: An action field may be one tick

An action's field config MAY declare `widget: tick`: the field MUST render as one checkbox with its label as the sentence beside the box, answered `true` when ticked and nothing otherwise, so a required tick MUST be ticked before the form sends. The normaliser MUST keep the widget on any field.

#### Scenario: Ahmed ticks the three statements of his quote
- GIVEN pipelinq's `acceptQuote` declares `statementRead`, `statementTerms` and `statementPayment` as required ticks
- WHEN Ahmed Benali opens quote OFF-2026-0141 in Mijn Zuidwaard and chooses "Akkoord geven"
- THEN the form shows three checkboxes with their sentences and his name as a signature, as board zuidwaard/PtQuoteAccept

### Requirement: An action field may ask for choice pills

An action's field config MAY declare `widget: pills`: a field with options MUST render as a row of single-select chips, one radio per option inside a fieldset with the field's label as its legend, sending the same value the select would. The first radio MUST carry the field's own id so an error summary link lands on it. The normaliser MUST keep the widget only on a field with options (a declared options provider or `optionsFrom`); on any other field it MUST drop the widget, which then renders as its default input.

#### Scenario: Fatima says where the outage happened
- GIVEN pipelinq's `createRequest` declares `environment` and `affectedApp` with `widget: pills`, their lists ending with Anders and N.v.t.
- WHEN Fatima opens Nieuw ticket on Mijn Conduction and chooses Storing melden
- THEN "Waar gebeurde het" and "In welke app" show their options as chips, Anders and N.v.t. last, as board conduction/PtTicketNew

### Requirement: An unfinished form says how far it got (REQ-FSR-006)

A live draft of a form in parts SHALL say how many of its parts ask something
(`parts`, the steps with fields; a review step is no part) and how many of
those hold at least one answer (`partsDone`). A form without steps SHALL say
neither. A portal MAY lay out a `tasks` block with `drafts: true`; that block
SHALL then list each of the resident's unfinished forms after its own rows, as
"Maak uw aanvraag {name} af", with the day it was saved and how far it got
("Concept, opgeslagen op 30 november · 2 van 4 onderdelen ingevuld"), tagged
Concept, opening the form where the resident left it. A draft row SHALL count
as something to do.

#### Scenario: Noor's unsent Uittreksel under Vraagt uw actie
- GIVEN Noor Lindqvist on Mijn Lindenmark, with a saved Uittreksel bevolkingsregister of which two of four parts are answered
- WHEN she opens her overview
- THEN Vraagt uw actie lists "Maak uw aanvraag Uittreksel bevolkingsregister af", "Concept, opgeslagen op ... · 2 van 4 onderdelen ingevuld" and the tag Concept, after the questions the ministry asks her (board frankendesk/PtOverview)
- test: `tests/mijn-components.spec.mjs` ('a tasks block with drafts lists the unfinished forms after its own rows'), PHPUnit `ActionDraftLiveDraftsTest::testADraftOfAFormInPartsSaysHowFarItGot`, `PortalBlockLayoutTest::testATasksEntryMayListTheUnfinishedForms`
- @e2e exclude covered by tests/mijn-components.spec.mjs ('a tasks block with drafts lists the unfinished forms after its own rows'), ActionDraftLiveDraftsTest::testADraftOfAFormInPartsSaysHowFarItGot, PortalBlockLayoutTest::testATasksEntryMayListTheUnfinishedForms (node, named by this scenario)

### Requirement: A site form may be presented in steps, on one page or compact

A form block (`contactForm`) MAY set `presentation` to `steps` (the default), `one-page` or `compact`; the Dutch `stappen` and `een-pagina` SHALL be read the same, and any other value SHALL fall back to `steps`. The form schema SHALL be the same in all three: the presentation only switches the renderer (PtForm, design-system#1593).
- `steps` SHALL walk the action's declared steps, as before.
- `one-page` SHALL show every step at once, each as a numbered block (a fieldset whose legend carries the number in the portal's house mark (a hex on Conduction) and the step title, the number spoken as "Deel 2:"), with one submit at the bottom and no review step. Fields in no step SHALL form a last block "Overige vragen"; a form without steps SHALL show one unnumbered block.
- `compact` SHALL show the required questions and put every optional one behind one disclosure "Meer details, optioneel", which SHALL open by itself when one of its fields holds an error.

A portal MAY set `formPresentation` (same three values, default `steps`) as the client's setting: a form block that names no `presentation` of its own SHALL show the portal's, and a block's own value SHALL win over it.

#### Scenario: A client asks for an app on one page
- GIVEN a request action with the steps "Wat vraag je aan" and "Je omgeving"
- WHEN the form block sets `presentation: een-pagina`
- THEN both steps show at once as blocks 1 and 2 with their titles, and one button sends the request
- test: `tests/form-presentation.spec.mjs`

#### Scenario: A compact form hides the optional questions
- GIVEN a request action with a required title and an optional description
- WHEN the form block sets `presentation: compact`
- THEN the title shows and the description sits behind "Meer details, optioneel"
- test: `tests/form-presentation.spec.mjs`

#### Scenario: A client's portal lays all its forms out on one page
- GIVEN a portal with `formPresentation: one-page`
- AND a form block that names no presentation
- WHEN the page shows the form
- THEN it shows on one page as numbered blocks; a block that sets `presentation: compact` still shows compact
- test: `tests/form-presentation.spec.mjs`
