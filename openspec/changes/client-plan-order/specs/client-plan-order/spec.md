## ADDED Requirements

### Requirement: A visitor compares the packages and works out a price (REQ-CPO-001)

A public page MUST show each package with who it is for, its price and unit, what is in it and a
button, and MUST mark the package the site recommends. A calculator MUST let the visitor pick a
package, a number of users and options, choose monthly or yearly payment, and MUST show the lines,
the monthly sum without VAT and the price per user. Prices MUST come from the package catalogue.
A comparison table and questions MUST follow. Board: commonground/Plans.

#### Scenario: The calculator sums the choice
@e2e exclude the sum and the absent-catalogue text are pure rules, proven in tests/plan-calculator.spec.mjs; a browser test needs the shillinq catalogue on a stack
- GIVEN the catalogue prices Gemeente at € 3 per user per month and extra storage at € 80 per month
- WHEN a visitor picks Gemeente, 420 users and extra storage
- THEN the calculator shows € 1.260,00 and € 80,00, a sum of € 1.340 per month without VAT and € 3,19 per user

#### Scenario: The catalogue does not answer
@e2e exclude the sum and the absent-catalogue text are pure rules, proven in tests/plan-calculator.spec.mjs; a browser test needs the shillinq catalogue on a stack
- GIVEN the package catalogue cannot be read
- WHEN a visitor opens the packages page
- THEN the page says prices cannot be shown right now, and shows no price

### Requirement: A visitor asks for an environment in three steps (REQ-CPO-002)

The portal MUST offer a request in three steps: the organisation, the environment (package, users,
address, data location, apps, a test environment, a wish to talk about migration) and the
administrator account. A summary with the monthly price MUST stay beside the steps. The visitor MUST
be able to save and continue later. Sending MUST write one request for the operator and MUST say
what happens next. Board: commonground/Start.

#### Scenario: A request is sent
@e2e exclude the steps, presets and wording are site configuration proven by tests/environment-request-steps.spec.mjs; a browser run needs pipelinq's createRequest on a stack
- GIVEN Sanne fills in Gemeente Noorderwaard, package Gemeente, 420 users, address `noorderwaard`, data in the Netherlands
- WHEN she sends the request after step 3
- THEN one request is written with those answers, and she reads that payment starts when the environment is live

#### Scenario: Saved and continued later
@e2e exclude the steps, presets and wording are site configuration proven by tests/environment-request-steps.spec.mjs; a browser run needs pipelinq's createRequest on a stack
- GIVEN Sanne is at step 2
- WHEN she saves and comes back later
- THEN she continues at step 2 with her answers

### Requirement: An administrator orders more or extends from the portal (REQ-CPO-003)

A signed-in client administrator MUST be able to change storage, the number of licences and options,
and add a second environment, starting from the current subscription. The order summary MUST show
each line, the monthly sum now and after, when the change starts and how it shows on the next
invoice, the organisation and its purchase number. Confirming MUST write one order for the
organisation. Board: commonground/PtOrder, commonground/PtStart ("Uitbreiden").

#### Scenario: More storage
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Noorderwaard pays € 1.340 per month with 2 TB storage
- WHEN Sanne picks 4 TB in total
- THEN the summary shows € 1.420 per month after, starting today, prorated on the January invoice, under purchase number NW-2026-0133

#### Scenario: The order opens a ticket for the operator
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Sanne confirms the order
- WHEN the order is written
- THEN a ticket for her organisation names the order, so the operator carries it out

### Requirement: An order above the limit waits for a second administrator (REQ-CPO-004)

An order whose extra monthly sum is above the organisation's approval limit MUST wait for a second
client administrator before it is placed. The page MUST say the limit, whether this order needs a
second approval and who can give it. The limit MUST be configuration per organisation. Board:
commonground/PtOrder ("Wie mag dit?").

#### Scenario: Below the limit
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN the limit is € 500 per month extra
- WHEN Sanne orders € 80 per month extra
- THEN she places it alone

#### Scenario: Above the limit
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN the limit is € 500 per month extra
- WHEN Sanne orders € 700 per month extra
- THEN the order waits, and the other administrators are asked to approve

### Requirement: An approval in a ticket places the order (REQ-CPO-005)

When an order waits for the client's agreement in a ticket, agreeing in that ticket MUST place the
order under the same rules as REQ-CPO-004. Board: commonground/PtTickets ("Akkoord geven",
"Bestelling", T-2026-0418), commonground/PtOrder ("Ticket T-2026-0418 wacht op dit akkoord").

#### Scenario: Agree to the storage offer
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN ticket T-2026-0418 offers 2 TB extra for € 80 per month and waits for Sanne
- WHEN she agrees in the ticket
- THEN the order is placed and the ticket moves on

### Requirement: A client asks for a quote instead of ordering (REQ-CPO-006)

From the packages page, the order page and the app request, the client MUST be able to ask for a
quote with the current choice. The quote request MUST be written for the operator and MUST say when
the quote comes. Board: commonground/PtOrder ("Offerte aanvragen"), commonground/Plans ("Of vraag een
offerte voor je inkoopdossier"), conduction/PtRequest (step 3).

#### Scenario: A quote for the purchase file
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Sanne's order of 4 TB
- WHEN she asks for a quote
- THEN a quote request with those lines is written, and she reads she gets it within one working day

### Requirement: A client asks for an app, an extra environment or more room (REQ-CPO-007)

A signed-in client MUST be able to ask for an app, an extra environment or more room in three steps:
what (apps already in the environment are shown but cannot be picked), details (start date, users,
purpose, contact, systems to link) and confirm. A summary MUST stay beside the steps. Sending MUST
write one request and MUST say what happens next and who the consultant is. Board:
conduction/PtRequest, conduction/PtHome ("Vraag een app aan"), conduction/PtEnvironment.

#### Scenario: Ask for Decidiq
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Dossiq is already in Zuiddrecht's environment
- WHEN Fatima asks for Decidiq for 40 users from February 2027, linked to OpenCatalogi
- THEN Dossiq cannot be picked, and one request is written with her answers and the consultant named

### Requirement: The client changes the package from the invoices page (REQ-CPO-008)

The invoices and contract page MUST offer a way to change the package, which opens the order page
on the current subscription. Board: commonground/PtInvoices ("Pakket wijzigen").

#### Scenario: From the contract to the order
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Sanne is on the invoices page
- WHEN she chooses to change the package
- THEN the order page opens on Noorderwaard's current subscription
