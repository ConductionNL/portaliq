## ADDED Requirements

### Requirement: A pupil may answer an event for herself, with the number of seats

An `event` MAY allow answers by the learner herself and MAY ask for seats. A signed-in pupil in the event's audience MUST then be able to answer for herself; one answer MUST exist per child per event, whether a guardian or the pupil gave it. With seats asked, an answer MUST carry 1 to the event's maximum per answer, the event MUST count the seats taken, and an answer that would pass the event's capacity MUST be refused in words. After the sign-up deadline answers MUST be refused.

#### Scenario: Noor comes with her father
- **GIVEN** the information evening of 3 November allows pupils to answer and asks seats, capacity 300
- **WHEN** Noor answers yes with 2 seats
- **THEN** one answer exists for Noor with 2 seats, and the seats taken rise by 2
- @e2e exclude spec-only proposal; asserted in PHPUnit and learniq's `tests/e2e/portal-design/vaartveld.spec.ts`

#### Scenario: Her father answers afterwards
- **GIVEN** Noor answered yes with 2 seats
- **WHEN** Erik answers yes with 3 seats for Noor
- **THEN** still one answer exists for Noor, now 3 seats
- @e2e exclude upsert asserted in PHPUnit

### Requirement: A news item may carry the sign-up of its event

A `newsItem` MAY reference an event; the article MUST then show the event's when, where, for whom and deadline as facts and a sign-up card, and a visitor who is not signed in MUST see a sign-in button that returns to the article.

#### Scenario: Signed out
- **GIVEN** the article about the information evening
- **WHEN** an anonymous visitor reads it
- **THEN** the card reads "Je logt eerst in bij Mijn Vaartveld" with a sign-in button
- @e2e exclude spec-only proposal

### Requirement: A pupil's own school and groups decide which events reach her

A signed-in pupil who reaches nothing as a guardian MUST read the published events of her own school and groups, which the school app declares in its student contribution as `learnerAudience` (a `school` and a `groups` collection, each with its reference field). Only the event feed and the event read MUST use this audience; she MUST NOT reach an event targeted at one child.

#### Scenario: Noor reads her school's evening
- **GIVEN** Noor is signed in as a pupil and learniq declares her school and groups under `learnerAudience`
- **AND** the information evening is published for her school
- **WHEN** she opens the event feed
- **THEN** the evening is listed and she may answer it for herself
- @e2e exclude asserted in PHPUnit (`EventFeedReaderTest`, `LeafLearnerAudienceReaderTest`) and live through learniq's example-set-declares-its-events T3

#### Scenario: Another school's event stays out
- **GIVEN** an event published for another school
- **WHEN** Noor opens the event feed or asks for that event
- **THEN** it is not listed and the event read answers nothing
- @e2e exclude asserted in PHPUnit

#### Scenario: Her guardians' group threads stay theirs
- **GIVEN** Noor reads her school's events through her own audience
- **WHEN** she opens a group message thread of her group's guardians
- **THEN** she is no participant: news, activities and group threads keep the guardian's audience
- @e2e exclude asserted in PHPUnit (`EventFeedReaderTest::testAGuardiansAudienceDoesNotAskForTheLearnersOne`; the thread guard reads `GuardianAudienceFixtureReader` unchanged)

### Requirement: A collection scoped on the row's own id reads that row

A collection a contribution scopes on the row's own `id` (or `uuid`), without a join, MUST read the row whose id is the scope value: the read MUST select it by id, because OpenRegister ignores an `id` filter, and the row MUST still be verified against the scope value.

#### Scenario: Her own profile by its id
- **GIVEN** a collection on `learner-profile` scoped on `id` with the pupil's `learnerRef` claim
- **WHEN** portaliq reads it for her
- **THEN** her own profile is read, and no other profile
- @e2e exclude asserted in PHPUnit (`PortalObjectReaderOwnIdScopeTest`) and live on 29 Nov 2026 (the read returned nothing before)
