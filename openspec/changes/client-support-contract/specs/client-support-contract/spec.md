## ADDED Requirements

### Requirement: The client sees their tickets with priority and the promise (REQ-CSP-001)

The tickets page MUST list the tickets of the organisation the person acts for with title, number,
app, priority, status, the service-level promise with how far it has run, last update and handler.
It MUST offer tabs for open, waiting on you, solved and all with their counts, search, a filter on
app, priority and "reported by me", paging and an export. A ticket waiting on the client MUST stand
out. Board: conduction/PtTickets, commonground/PtTickets.

#### Scenario: A ticket waits on the client
@e2e exclude covered by the node spec tests/block-layout.spec.mjs; the render follows the conduction demo check
- GIVEN ticket T-2026-0871, priority P2, waits on Gemeente Zuiddrecht
- WHEN Fatima opens the tickets page
- THEN the ticket shows "Wacht op jou" in the warning tone, and the tab "Wacht op jou" counts 1

#### Scenario: Another organisation's tickets are not listed
@e2e exclude a server-side scope, not a browser journey: pipelinq's PortalContributionProviderTest::testClientCollectionsAreOrgScoped declares clientRequests scoped on `client` by the `clientId` claim, and portaliq's PortalObjectReaderViaQueryTest::testADeclaredFilterOnTheScopeFieldCannotWidenTheVia shows a filter cannot widen that scope
- GIVEN tickets of Gemeente Noorderwaard exist
- WHEN Fatima opens the tickets page
- THEN none of them is listed or counted

### Requirement: The client follows and answers a ticket (REQ-CSP-002)

The ticket page MUST show the conversation with system events between the messages, a timeline of
the steps with the next steps still open, the details (number, status, priority, app, reported,
handler, followers) and what the ticket belongs to. The client MUST be able to reply with a file of up
to 50 MB, and mark the ticket as solved. Board: conduction/PtTicket, commonground/PtTickets (detail
and "Antwoord").

#### Scenario: Reply with a log file
@e2e exclude covered by the node spec tests/ticket-reply-with-file.spec.mjs (the reply form and its 50 MB file field); the upload itself is the object store's, tested with the form's file field in tests/e2e/action-file-field-picker-and-uploads.spec.ts
- GIVEN ticket T-2026-0871 waits on Fatima
- WHEN she replies with a zip file of 12 MB
- THEN the reply and the file are added to the conversation, and the ticket no longer waits on her

#### Scenario: The client closes their own ticket
@e2e exclude covered by the node spec tests/record-head.spec.mjs here and pipelinq's PortalTicketResolutionTest, which sets the status
- GIVEN a ticket the handler answered
- WHEN Fatima marks it as solved
- THEN its status is solved and the timeline shows her step

### Requirement: The service-level clock stops while a ticket waits on the client (REQ-CSP-003)

The ticket page MUST show the service-level promise and whether its clock runs or is paused. While
the ticket waits on the client, it MUST say the clock is paused and why. The portal MUST show the
clock as the owning app reports it and MUST NOT compute it. Board: conduction/PtTicket ("Afspraak:
oplossing binnen 2 dagen gepauzeerd"), conduction/PtTickets (progress bar per row).

#### Scenario: The clock is paused
@e2e exclude covered by the node spec tests/ticket-clock-paused.spec.mjs, which renders the meter with Mijn Conduction's own pause line
@e2e exclude covered by the node spec tests/meter-render.spec.mjs; the render follows the conduction demo check
- GIVEN ticket T-2026-0871 waits on the client since yesterday 16:12
- WHEN Fatima opens it
- THEN the promise reads paused, with the line that the clock stands still while the ticket waits on her

### Requirement: The client sees how the operator met the service levels (REQ-CSP-004)

The portal MUST show the targets of the organisation's agreement (first response, solution per
priority, availability) and how the operator did this month against each, with the counts of tickets
reported and solved and the average response time. It MUST link to the full agreement. Board:
conduction/PtTickets ("Je afspraken", "Deze maand"), commonground/PtTickets ("Reactietijden deze
maand").

#### Scenario: The month against the targets
- GIVEN a first-response target under 4 hours and an average of 1 hour 40 this month
- WHEN Fatima opens the tickets page
- THEN she reads the target, the average and how far within the target it is

### Requirement: The client knows when support answers and how to report an outage (REQ-CSP-005)

Every page of the signed-in area MUST let the client reach the support hours, the outage line and the
way to report an outage, from the site's configuration. Reporting an outage MUST open a ticket with
the highest priority the agreement allows the client to set. Board: conduction/PtHome ("Support
bereikbaar"), conduction/PtTickets ("Storing? Bel direct."), commonground/PtTickets ("Storing
melden"), commonground/PtFooter.

#### Scenario: The support hours come from the site
@e2e exclude covered by the node spec tests/support-block.spec.mjs and PortalSupportTest
- GIVEN a client portal site whose configuration names support hours "ma-vr 08:30-17:00" and an outage line
- WHEN a signed-in client opens any page of the signed-in area
- THEN the page shows those support hours and the outage line, taken from the site configuration, with no hours or number written in code

#### Scenario: Without configuration nothing is shown
@e2e exclude covered by the node spec tests/support-block.spec.mjs and PortalSupportTest
- GIVEN a site that configures no support hours and no outage line
- WHEN a signed-in client opens a page
- THEN no support block is drawn, and no placeholder text is shown

#### Scenario: Report an outage
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Sanne's agreement lets her report a P1
- WHEN she reports an outage
- THEN a P1 ticket is opened for Noorderwaard, and she reads the outage line and the response promise

#### Scenario: The outage button opens the request as an outage
@e2e exclude covered by the node spec tests/block-note-preset.spec.mjs and BlockNotePresetTest; the P1 itself is set by pipelinq
- GIVEN the side-column note "Storing? Bel direct." on the tickets page, whose button "Meld een storing" opens the new ticket with the preset `requestType: storing`
- WHEN Sanne presses "Meld een storing"
- THEN the new-ticket form opens with the type Storing filled in, and the portal sends no field the form does not ask

### Requirement: The client sees the contract as one whole (REQ-CSP-006)

The contract block MUST show the package, licences times price, extras, the monthly sum without VAT,
the term and notice, the start, the purchase number and where the data is kept. The contract
documents MUST be listed with their state, and a document waiting for a signature MUST offer to sign
it. Board: commonground/PtInvoices ("Je contract", "Documenten"), conduction/PtDocuments (folders
Contracten, SLA, Privacy), conduction/PtTeam (contract facts), conduction/PtHomeMkb ("Je contract").

#### Scenario: A new processing agreement to sign
- GIVEN the processing agreement 2027 is ready to sign
- WHEN Sanne opens the contract block
- THEN the document is marked new and offers to sign it

### Requirement: The client finds every invoice and what it costs per month (REQ-CSP-007)

The invoices page MUST list the organisation's invoices with number, period, description, amount
without VAT and status, each as PDF and as UBL. It MUST show the yearly total, offer all invoices of
a year as one download, show the cost per month of the year as a chart with a table alternative, and
show the billing address with a way to change it. Board: commonground/PtInvoices,
conduction/PtDocuments ("Facturen", "PDF", "UBL").

#### Scenario: An open invoice
@e2e exclude covered by the node spec tests/invoice-due-warning-tone.spec.mjs; the render follows the conduction demo check
- GIVEN invoice 2026-118 of € 4.840,00 is due on 20 December
- WHEN Fatima opens her documents
- THEN the invoice shows open with its due date in the warning tone, with PDF and UBL

#### Scenario: The year in one download
@e2e exclude the zip is built server-side, proven by tests/Unit/Service/CollectionYearBundleTest.php, tests/Unit/Service/DocumentYearArchiveTest.php and tests/Unit/Controller/PortalCollectionDocumentsControllerTest.php and tests/foot-year-download.spec.mjs; the Playwright test lands once shillinq declares the year (shillinq#4592)
- GIVEN seven invoices in 2026
- WHEN Sanne downloads all
- THEN she gets one zip with the seven invoices, and the page shows the total for 2026

#### Scenario: The cost per month
@e2e exclude covered by the node spec tests/own-month-totals.spec.mjs (the sums per month and the table alternative's rows); the chart's drawing follows the commonground demo check
- GIVEN invoices of € 1.210,00 dated 1 February 2026 and 1 March 2026, and one of € 605,00 dated 15 March 2026
- WHEN Sanne opens her invoices
- THEN she reads the cost per month of 2026 as a chart, with € 1.210,00 in February, € 1.815,00 in March and € 0,00 in the other months, and the same figures in a table

### Requirement: Documents are grouped in folders (REQ-CSP-008)

The documents page MUST group the organisation's documents in folders with a count each (all,
contracts, service levels, privacy, invoices, reports), list them newest first with type, folder,
date, size and state, and say how to ask for a missing document. Board: conduction/PtDocuments.

#### Scenario: Open one folder
@e2e exclude built by client-documents-overview (REQ-CDO-006); covered by tests/own-record-list.spec.mjs and tests/e2e/mijn-zuidwaard-invoices.spec.ts
- GIVEN 38 documents, 24 of them invoices
- WHEN Fatima opens the folder Facturen
- THEN she sees the 24 invoices, newest first

### Requirement: A client on a support bundle sees the hours left (REQ-CSP-009)

For an organisation whose agreement holds a monthly bundle of support hours, the overview MUST show
the hours used of the hours in the bundle this month and when unused hours lapse, and MUST link to
a larger bundle. Board: conduction/PtHomeMkb ("Supporturen in december 3 van 8 gebruikt").

#### Scenario: Hours left this month
- GIVEN Veldhuis Engineering has 8 hours in December and used 3
- WHEN Bram opens the overview
- THEN he reads 3 of 8 used, that unused hours lapse on 1 January, and a link to Support plus

### Requirement: The client knows who helps them (REQ-CSP-010)

The overview MUST show the people at the operator who help this organisation, each with name, role
and one action (new ticket, send a message, book a call). Board: conduction/PtHome ("Je team bij
Conduction"), conduction/PtHomeMkb ("Je support bij Conduction"), commonground/PtStart ("Joris
Bakker is je aanspreekpunt").

#### Scenario: The contact person on the overview
@e2e exclude covered by the node spec tests/own-people.spec.mjs; the render follows the commonground demo check
- GIVEN Joris Bakker is the contact for Gemeente Noorderwaard
- WHEN Sanne opens the overview
- THEN she reads his name, his hours and how to reach him
