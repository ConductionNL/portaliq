# portal-contribution-contract: delta for site-block-notes-limit

## MODIFIED Requirements

### Requirement: A portal may place a note under a contributed block

A portal MAY name `blockNotes`, at most twenty-four entries. An entry names its block by `collection`
(the collection id of a collection block an app contributes) and optionally by `app` (the
contributing app); it carries an optional `title`, a `text` and optionally a `link` of a `label`
and an in-site `route` (one leading slash), and MAY carry `translations` keyed by language with
`title`, `text` and `label`. Under every collection block or detail card (`type: detail`) that
matches, the own area SHALL draw the note in the page language: its heading, its text and its link, each word of the page language when
`translations` has it. The note SHALL show only where its block shows (a block hidden when empty
hides its note). An entry without a collection or a text SHALL NOT be drawn; a link without a label
or with another route SHALL be left out. The words are the portal's own, so the contributing app's
page stays generic.

#### Scenario: Thirteen notes all show

- **GIVEN** portal `mijn-conduction`, which names thirteen block notes
- **WHEN** the portal's notes are read for the own area
- **THEN** all thirteen are kept, the last one under the client's environments included
- **AND** the site is valid against the portal schema
- @e2e exclude covered by tests/site-schema-valid.spec.mjs (node) and tests/Unit/Service/Cms/PortalBlockNotesTest.php (unit)

#### Scenario: More than twenty-four notes

- **GIVEN** a portal that names thirty block notes
- **WHEN** they are read
- **THEN** the first twenty-four are kept and the rest are left out
- @e2e exclude covered by tests/Unit/Service/Cms/PortalBlockNotesTest.php 'testNoneOrTooMany' (unit)

#### Scenario: The maintenance contract under the installations
- **GIVEN** portal `mijn-zuidwaard` with a note for planninq's `clientInstallations`: "Onderhoudscontract", "Na de oplevering kun je kiezen voor Basis (jaarlijkse beurt, € 165) of Zeker (...)" and "Vergelijk Basis en Zeker" → `/onderhoudscontract`
- **WHEN** Wilma Brands opens /mijn
- **THEN** under "Je installaties" stand "Onderhoudscontract", that text and the link "Vergelijk Basis en Zeker", which opens /onderhoudscontract in the site
- @e2e exclude covered by tests/block-notes.spec.mjs 'Mijn Zuidwaard places the maintenance contract under the installations, nl and en' (node)

#### Scenario: In English the block note reads its English text
- **GIVEN** the note carries `translations.en`
- **WHEN** the page is in English
- **THEN** it reads "Maintenance contract" with the English text and "Compare Basis and Zeker"
- @e2e exclude covered by tests/block-notes.spec.mjs 'Mijn Zuidwaard places the maintenance contract under the installations, nl and en' (node)

#### Scenario: Another app's block of the same name
- **GIVEN** the note names `app` planninq
- **WHEN** another app contributes a collection `clientInstallations`
- **THEN** no note is drawn under that block

#### Scenario: A portal without notes
- **GIVEN** a portal without `blockNotes`
- **THEN** every block is drawn as before

#### Scenario: The direct debit under the payment card
- **GIVEN** portal `mijn-zuidwaard` with a note for shillinq's `myBilling`, `type: detail`, without a title: "Een automatische incasso hoort bij een onderhoudscontract. Kies je na de oplevering voor Basis of Zeker, dan regel je hem daar."
- **WHEN** Wilma Brands opens Mijn gegevens
- **THEN** that line stands under "Betalen en facturen", as board zuidwaard/PtAccount
- @e2e exclude covered by tests/block-notes.spec.mjs 'Mijn Zuidwaard notes the direct debit under the payment card' (node)

#### Scenario: How to change the e-mail address, under the Contact card
- **GIVEN** portal `mijn-zuidwaard` with a note for shillinq's `myContact`, `type: detail`, without a title: "Ander e-mailadres? Bel of mail ons, dan passen wij het aan."
- **WHEN** Wilma Brands opens Mijn gegevens
- **THEN** that line stands under "Contact", as board zuidwaard/PtAccount, and reads "Different e-mail address? Call or e-mail us and we change it for you." in English
- @e2e exclude covered by tests/block-notes.spec.mjs 'Mijn Zuidwaard says how to change the e-mail address under the Contact card' (node)

#### Scenario: What withdrawing does, under the consents
- **GIVEN** portal `mijn-zuidwaard` with a note for shillinq's `myConsents` (its rows block), without a title: "Een machtiging die je intrekt, stopt vanaf dat moment. Wat al is aangevraagd, loopt door."
- **WHEN** Wilma Brands opens Mijn gegevens
- **THEN** that line stands under "Machtigingen en toestemmingen", as board zuidwaard/PtAccount, and reads "An authorisation you withdraw stops from that moment. What has already been applied for continues." in English
- @e2e exclude covered by tests/block-notes.spec.mjs 'Mijn Zuidwaard notes what withdrawing does under the consents' (node)

#### Scenario: A line links inside its sentence
- **GIVEN** a note line holds `[words](/route)` with an in-site route, or `[words](action:name)`
- **WHEN** the note is drawn
- **THEN** the words are a link that opens that route in the site, or a link-styled button that opens that call to action of the page: a head button's action, or what the case screen offers (`withdraw`, while the case may be withdrawn, also when its `citizenCase` block says `withdraw: false`)
- **AND** a link to anything else, or an action the page cannot open now, reads as its words alone

#### Scenario: Uw rechten links as board rijkshuisstijl/PtCase
- **GIVEN** portal `mijnoverheid-voorbeeld`'s "Uw rechten" reads "Dan kunt u de organisatie [in gebreke stellen](/veelgestelde-vragen)." and "U kunt uw verzoek op elk moment [intrekken](action:withdraw)."
- **WHEN** Esther van Dam opens MVZ-2026-1187
- **THEN** "in gebreke stellen" opens the frequently asked questions, which answer "Wat kan ik doen als een besluit te laat is?", and "intrekken" opens the withdraw confirmation, though no "Aanvraag intrekken" button stands on the page
- **AND** in English the same links read "notice of default" and "withdraw"
