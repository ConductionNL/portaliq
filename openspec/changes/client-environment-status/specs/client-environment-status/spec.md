## ADDED Requirements

### Requirement: A client sees only the environments of the organisation they act for (REQ-CES-001)

The portal MUST show a signed-in person the environments of the organisation they act for, and no
other. It MUST read every environment block through stackiq's contribution, the owner of the
environment data, scoped to that organisation's pipelinq client (claim `pipelinq.clientId`), and
MUST answer a request for another organisation's environment exactly as it answers
one for an environment that does not exist.

#### Scenario: A person sees their own organisation's environment
@e2e exclude covered by tests/environment-page-facts.spec.mjs 'A person sees their own organisation's environment' (node)
- GIVEN Fatima acts for Gemeente Zuiddrecht, which has the environment `zuiddrecht.conduction.cloud`
- WHEN she opens the environment page
- THEN she sees that environment and no other

#### Scenario: Another organisation's environment is not found
@e2e exclude covered by tests/environment-page-facts.spec.mjs 'Another organisation's environment is not found' (node)
- GIVEN Fatima acts for Gemeente Zuiddrecht
- WHEN she asks for the environment of Gemeente Noorderwaard by its id
- THEN the portal answers as for an id that does not exist, and logs nothing that names that organisation to her

### Requirement: The environment page states the facts of the environment (REQ-CES-002)

The environment page MUST open with the address of the environment, its Nextcloud version, its
package, where it is hosted and since when the organisation is a client. A test environment, when
there is one, MUST be named with its own address and a link to open it. A link MUST open the
environment itself. Board: conduction/PtEnvironment (facts and "Open de omgeving"),
commonground/PtEnvironment (heading line, "Open de testomgeving", "Open de werkplek").

#### Scenario: The facts are shown with a way in
@e2e exclude covered by tests/environment-page-facts.spec.mjs 'The facts are shown with a way in' (node)
- GIVEN the environment `noorderwaard.commonground.nu` on Nextcloud 33.0.1, package Gemeente, in the Netherlands, with a test environment
- WHEN Sanne opens the environment page
- THEN she reads the address, the version, the package and the location, and sees a link to the workplace and one to the test environment

### Requirement: The client sees the health of each service and when it was last checked (REQ-CES-003)

The portal MUST show one state per service of the environment (workplace, sign-in, mail, back-up,
test environment, certificate), each with a short text and a tone, and the time of the last check.
The overview MUST sum this up in one line ("alles werkt" or what does not). Board:
commonground/PtStart ("Gezondheid van je omgeving", "laatste controle").

#### Scenario: Everything works
- GIVEN every check of Noorderwaard's environment passed at 09.12
- WHEN Sanne opens the overview
- THEN the greeting says everything works, and each service shows its passing state and text

#### Scenario: One service fails
- GIVEN the mail check of the environment failed at its last run
- WHEN Sanne opens the overview
- THEN the summary names mail as the service that does not work, and the mail row shows the failing tone

### Requirement: The client sees availability over a period (REQ-CES-004)

The environment page MUST show the availability over the last 30 days as a percentage and one mark
per day, with each incident in that period named with its date and duration. The overview tile MUST
show the availability over the last 90 days. Board: conduction/PtEnvironment ("Beschikbaarheid,
laatste 30 dagen"), conduction/PtHome (tile "Omgeving 99,98%").

#### Scenario: An incident shows on its day
@e2e tests/e2e/environment-page-apps-availability-and-changes.spec.ts "An incident shows on its day"
- GIVEN one outage of 50 minutes on 26 November
- WHEN Fatima opens the environment page on 12 December
- THEN the day of 26 November carries the incident tone and the text names the 50 minutes and the date

### Requirement: The client sees each app with its version and what is next (REQ-CES-005)

The portal MUST list the apps installed in the environment with name, purpose, installed version, the
newest version available, a state (current, update ready, planned, trial) and a usage note. The
newest version MUST come from the Nextcloud app store, not from the contributing app. Board:
conduction/PtEnvironment (table "Apps"), conduction/PtHome ("Je omgeving"), commonground/PtEnvironment
("Aan in je omgeving").

#### Scenario: An app has an update planned
@e2e tests/e2e/environment-page-apps-availability-and-changes.spec.ts "An app has an update planned"
- GIVEN Dossiq 2.4.1 is installed, 2.5.0 is released and the update is planned for 18 December
- WHEN Fatima opens the environment page
- THEN the Dossiq row shows 2.4.1, available 2.5.0 and the state "Gepland 18 dec"

#### Scenario: The app store does not answer
@e2e tests/e2e/environment-page-apps-availability-and-changes.spec.ts "The app store does not answer"
- GIVEN the app store cannot be reached
- WHEN Fatima opens the environment page
- THEN every row shows its installed version, and the available column says it cannot be read right now

### Requirement: The client sees storage and licences in use against the contract (REQ-CES-006)

The portal MUST show storage in use against contracted storage, and users or licences in use against
contracted licences. The in-use numbers MUST come from the environment and the contracted numbers
from the client's subscription. Above 90% the block MUST take the warning tone and link to ordering
more (`client-plan-order`). Board: conduction/PtEnvironment ("Opslag", "Gebruikers"),
commonground/PtStart ("Opslag en gebruikers", "Bijna vol", "Uitbreiden").

#### Scenario: Storage is almost full
- GIVEN 1,84 TB of 2 TB in use
- WHEN Sanne opens the overview
- THEN the storage block shows 92% in the warning tone with a link to extend

### Requirement: The client sees the next maintenance window and can agree or ask to move it (REQ-CES-007)

The portal MUST show the next planned maintenance: date and time, what changes, the downtime and
the runbook link when there is one. Agreeing or asking to move it MUST go through a ticket in
`client-support-contract`; the portal MUST NOT change the plan itself. Boards: conduction/PtHome,
conduction/PtEnvironment, commonground/PtStart, commonground/PtEnvironment.

#### Scenario: The client asks to move an update
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN the update to Nextcloud 33.0.2 is planned for Saturday 20 December, 02.00
- WHEN Sanne chooses to move it and gives a reason
- THEN a ticket is opened for her organisation that names the update and her reason, and the window keeps its date until the operator changes it

#### Scenario: The client agrees to an update
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN the update is planned and waits for agreement
- WHEN Sanne agrees
- THEN her agreement is recorded on the ticket of that update, with her name and the time

### Requirement: The client sees back-ups and can ask for a restore (REQ-CES-008)

The portal MUST show the back-up schedule, how long back-ups are kept, where the copy is, the last
runs and the last restore test with its result. A request to restore a file or folder MUST open a
ticket. Board: conduction/PtEnvironment ("Back-ups"), commonground/PtEnvironment (tab Back-ups,
"Een bestand of map terugzetten").

#### Scenario: A restore becomes a ticket
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN the last back-up ran last night at 02.14
- WHEN Sanne asks to restore a folder and names it
- THEN a ticket is opened for her organisation naming the folder and the back-up she chose

### Requirement: The client sees the recent changes to the environment (REQ-CES-009)

The environment page MUST list the latest changes to the environment, newest first, each with a
label, a date and a tone that marks an incident apart from a change. Board: conduction/PtEnvironment
("Laatste wijzigingen").

#### Scenario: An incident stands out among changes
@e2e tests/e2e/environment-page-apps-availability-and-changes.spec.ts "An incident stands out among changes"
- GIVEN an app update on 5 December and an outage on 26 November
- WHEN Fatima opens the environment page
- THEN both are listed newest first, and the outage carries the incident tone

### Requirement: The client sees the domain and sign-in settings and asks to change them (REQ-CES-010)

The portal MUST show the address of the workplace, other addresses it answers on, when its
certificate ends, the identity provider, how groups are synchronised and whether administrators need
a second step. A change MUST be asked through a ticket. Board: commonground/PtEnvironment (tab
"Domein en inloggen", "Instellingen wijzigen").

#### Scenario: The client asks for a settings change
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN the workplace answers on `werkplek.noorderwaard.nl`
- WHEN Sanne asks to change the sign-in settings
- THEN a ticket is opened for her organisation with the current settings attached

### Requirement: A block without an answering source says so (REQ-CES-011)

When the data source of an environment block does not answer, or no source is configured, the block
MUST say the information is not available right now and MUST NOT show example, default or stale
values as current. When an earlier read succeeded, the block MAY show that read with its time.

#### Scenario: Monitoring does not answer
- GIVEN the health source does not answer
- WHEN Sanne opens the overview
- THEN the health block says it cannot show the state right now, and no service is shown as working

### Requirement: A self-hosted client sees apps against the app store only (REQ-CES-012)

For an organisation whose Nextcloud is not run by the operator, the portal MUST NOT show hosting
facts, health, back-ups or maintenance. It MUST show the operator's apps the client uses with the
newest version in the app store and a link to the release notes, and say that the client updates
in their own app store. Board: conduction/PtHomeMkb ("eigen beheer", "Open de app store",
"Pipelinq 1.6 staat klaar in de app store"). Which blocks a self-hosted client sees is site
configuration: an overview block MAY declare `shownWhen` (an app, a collection of the visitor's own
rows and a `{field, in}` condition), and the site MUST draw it only when one of those rows meets the
condition. mijn-conduction gates its maintenance block on the environment's `kind` being `platform`
or `instance`. While the rows are read the block waits; when they cannot be read the block shows as
before. A client without stackiq installed sends no apps, so the portal shows no update block.

#### Scenario: A self-hosted client sees an update waiting
@e2e exclude built (release notes link, `shownWhen` gate, node spec tests/overview-block-shown-when.spec.mjs); the Playwright test tests/e2e/mijn-conduction-self-hosted-update-waiting.spec.ts drops this line once CI has run it green
- GIVEN Veldhuis Engineering hosts its own Nextcloud and uses Pipelinq
- WHEN Bram opens the overview after Pipelinq 1.6 is released
- THEN he sees that 1.6 is ready in the app store with a link to its release notes, and no hosting or back-up block

### Requirement: The overview shows one tile per subject, each from its own source (REQ-CES-013)

The overview MUST show a row of tiles: environment, tickets, invoices and the next update on
mijn.conduction.nl; availability, users, storage, apps and tickets on mijn.commonground.nu. Each tile
MUST carry a state label, a number, a short note and a link to its page, and MUST read its number
from the capability that owns it. Which tiles a portal shows and in which order is site
configuration. Board: conduction/PtHome, conduction/PtHomeMkb, commonground/PtStart.

#### Scenario: Two portals, two rows of tiles, one code path
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN the sites `mijn-conduction` and `mijn-commonground` each configure their tiles
- WHEN a client opens the overview on each host
- THEN each shows its own tiles in its own order, and a tile whose source does not answer says so
