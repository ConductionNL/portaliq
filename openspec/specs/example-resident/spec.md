# example-resident Specification

## Purpose
A demo of the portal needs a resident a visitor can become in one click. This spec covers the example resident an app installs for that: how a demo signs that resident in without a password, and the conditions that keep the shortcut shut everywhere else. The switch is an app config an administrator turns on by hand, `debug` mode never opens it, the session is always for the resident's own account, and every refusal looks the same to the caller.

## Requirements

### Requirement: The set's other residents and business contacts have a portal account
portaliq's fragment MUST give the cast members whose dossiq cases the set writes a portal account under their own account id: residents `henk`, `linda` and `fatima` (audience `citizen`), and business contacts `janwillem` and `mark` (audience `supplier`). It MUST record the mandates that open cases they did not file: Linda for her father Henk (`subject:` Henk's account id), Jan-Willem for Slagerij Van der Berg and Mark for CloudGemeente B.V. (`kvk:` and the KVK number). They sign in with their own Nextcloud account and the `nextcloud` mode. The residents Sanne, Henk, Linda and Fatima MUST each be an entry of `exampleResident`, and exactly those accounts MUST carry `identityRef: example-resident`.

#### Scenario: Linda sees her father's case
@e2e exclude Live: needs dossiq #3872 and an installed set; the fragment is checked by tests/example-resident.spec.mjs
- GIVEN the set is installed with dossiq's fragment
- WHEN Linda signs in
- THEN Henk's case with Linda as authorised representative MUST be listed, named as granted by the mandate "Namens Henk Bakker"

#### Scenario: The residents are one click away, the business contacts are not
@e2e exclude Node: tests/example-resident.spec.mjs
- GIVEN the shipped `zuiddrecht.json`
- WHEN its portal accounts are read
- THEN the accounts of Sanne, Henk, Linda and Fatima MUST be the example residents, and Jan-Willem's and Mark's MUST NOT

### Requirement: A demo may sign in each example resident with one click
A fragment's `exampleResident` MAY be one entry or a list of entries, each naming the portal, the cast key, the key of the resident's portal account object and a card (`title`, `text`, `button`). A resident MUST count only when OpenRegister's install record of the set holds its portal account under `portaliq/<key>` and lists the account's `subjectRef` as created or adopted; one that fails MUST be left out and the others MUST stand. While the app config `example_resident_demo_login` is `yes` (system `debug` MUST NOT open it), the shell's sign-in config MUST carry the set id as `exampleResident` and per resident its key, its name and its card as `exampleResidents`, never an account id. The site MUST draw one card per resident after the portal's own ways in, linking to `GET /portal/api/session/example-resident?id=<set>&resident=<key>&portal=<slug>`, and MUST say "Alleen op deze demo" under its button. The cards MUST NOT replace or hide any way in the portal declares: the `nextcloud` way MUST stay the account route with its "Wachtwoord vergeten" and "Account aanmaken" links. The route MUST mint a session at trust `low` for the account id the record vouches for, for the named resident, or the set's first resident of the portal when no resident is named, and only when the portal offers the `nextcloud` mode and the resident's portal account is active. Every refusal MUST be a throttled 404. With the switch off there MUST be no card and the route MUST answer 404.

#### Scenario: Linda with one click
@e2e exclude Unit: tests/Unit/Controller/ExampleResidentControllerTest.php; the live click needs an installed set
- GIVEN the switch is on and set `zuiddrecht` installed Linda's portal account for `linda.bakker`
- WHEN the route is called with `id=zuiddrecht&resident=linda&portal=zuiddrecht`
- THEN a session MUST be issued for `linda.bakker` at trust `low`

#### Scenario: A resident the record does not vouch for
@e2e exclude Unit: tests/Unit/Service/ExampleResident/ExampleSetResidentsTest.php
- GIVEN Henk's recorded portal account was edited to name an account the set did not make
- WHEN portaliq lists the example residents of the portal
- THEN Henk MUST be left out and Sanne, Linda and Fatima MUST still be listed

#### Scenario: The cards sit beside the account card
@e2e exclude Node: tests/site-auth.spec.mjs and tests/nextcloud-registration-link.spec.mjs
- GIVEN a portal offering DigiD and `nextcloud`, with a registration address, and the switch on with four residents
- WHEN the sign-in routes are built
- THEN the `nextcloud` route MUST lead to the account sign-in and carry the registration address
- AND four demo cards MUST follow it, each with its own key and `resident` in its link

#### Scenario: The switch is off
@e2e exclude Unit: tests/Unit/Service/ExampleResident/ExampleResidentSignInTest.php
- GIVEN the residents are installed and `example_resident_demo_login` is not `yes`
- WHEN the sign-in config is served and the route is called
- THEN `exampleResidents` MUST be empty, the `nextcloud` way MUST still be offered, and the route MUST answer 404

### Requirement: The example residents are in the portal's resident group
portaliq's Zuiddrecht fragment MUST declare the group `inwoners` with the residents Sanne, Henk, Linda and Fatima as members, and its change on the portal MUST set `authentication.registration.residentGroup` to `inwoners` with the `nextcloud` way in. Business contacts MUST NOT be members of `inwoners`: they act for a company, and their portal accounts have audience `supplier`. The fragment MUST declare the group `ondernemers` with the business contacts Jan-Willem, Mark and Karin as members, and a change `ondernemers-op-het-portaal` on the portal MUST set `authentication.registration.businessGroup` to `ondernemers`.

#### Scenario: The residents' group
@e2e exclude Node: tests/example-resident.spec.mjs
- GIVEN the shipped `zuiddrecht.json`
- WHEN its groups and changes are read
- THEN `inwoners` MUST hold exactly `sanne`, `henk`, `linda` and `fatima`, and the change MUST name `inwoners` as the resident group

#### Scenario: The business contacts' group
- GIVEN the shipped `zuiddrecht.json`
- WHEN its groups and changes are read
- THEN `ondernemers` MUST hold exactly `janwillem`, `mark` and `karin`, none of them MUST be in `inwoners`, and the change `ondernemers-op-het-portaal` MUST name `ondernemers` as the business group
- @e2e exclude covered by tests/example-resident.spec.mjs 'zuiddrecht.json puts the business contacts in the business group the portal names, never in inwoners' (node)

### Requirement: The example resident comes from the example set
portaliq MUST ship its part of an example set in `lib/Settings/example-sets/<set>.json`, and
that file MUST name its resident in `exampleResident`: the portal slug, the cast key, the key of
the portal account object and the key of the change that adds the sign-in mode. portaliq MUST take
the example resident of a portal from OpenRegister's install record of that set: the portal
account MUST be an object the record holds under `portaliq/<key>`, and its `subjectRef` MUST be an
account the record lists as created or adopted. A portal account that the record does not hold, or
whose account id the set did not make or adopt, MUST NOT make anyone the example resident.

#### Scenario: The installed resident of the portal
@e2e exclude covered by tests/Unit/Service/ExampleResident/ExampleResidentSignInTest.php::testTheUserIsTheInstalledResidentOfTheNamedPortal (phpunit)
- GIVEN set `zuiddrecht` installed the portal account `portaalaccount-sanne` for the account `sanne.devries` it created
- WHEN portaliq asks for the example resident of portal `zuiddrecht`
- THEN it MUST get set `zuiddrecht` and account `sanne.devries`
- @e2e exclude covered by ExampleResidentSignInTest::testTheUserIsTheInstalledResidentOfTheNamedPortal (phpunit)

#### Scenario: An edited account makes nobody the resident
- GIVEN the recorded portal account's `subjectRef` was changed to an account the set did not make
- WHEN portaliq asks for the example resident of the portal
- THEN there MUST be none, and the demo sign-in MUST offer nobody
- @e2e exclude covered by ExampleSetResidentsTest::testAPortalAccountTheSetDidNotRecordMakesNobodyTheResident (phpunit)

#### Scenario: The set keeps the Woo journey's cases
- GIVEN the shipped `zuiddrecht.json`
- WHEN its objects are read
- THEN they MUST hold the five cases, "Verlichting fietspad Lindelaan" first, with the question and the four messages
@e2e exclude covered in part by tests/example-resident.spec.mjs 'zuiddrecht.json keeps the six cases of the Woo journey, the Lindelaan case's related cases and the resident boards' (node --test, run by check:specs). Spec drift: the test holds more cases than the five this scenario names, and its list starts with 'Aanleg fietspad Lindelaan', not 'Verlichting fietspad Lindelaan'. Not covered: the question and the four messages. Needs the spec corrected.

### Requirement: The old install can be removed for one release
`occ portaliq:example-resident:remove <site>` MUST remain for one release after the install
command retired, MUST delete only what the old install recorded, MUST take the portal from
`--portal` (default the site id), and MUST name `occ openregister:example-set:install <site>` as
the way to install the resident again.

#### Scenario: Remove points at the loader
@e2e exclude Unit: tests/Unit/Command/ExampleResidentCommandsTest.php
- WHEN the remove command runs, with or without a record
- THEN its output MUST name `occ openregister:example-set:install zuiddrecht`
