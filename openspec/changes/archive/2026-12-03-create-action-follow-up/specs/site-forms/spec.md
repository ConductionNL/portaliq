## ADDED Requirements

### Requirement: A form whose create has a follow-up runs it on the record it wrote

The submit button of a form whose create action declares `followUp` SHALL create the record and then
run the follow-up's row action on it. When the follow-up does not go through, the record SHALL stay
as written and the form SHALL say "Opgeslagen, maar de volgende stap is niet gelukt. U kunt die
vanuit de lijst nog doen."; the page's lists SHALL reload either way.

#### Scenario: Fenna hands in her leesverslag
- **WHEN** Fenna fills in the hand-in form on Mijn Zuiddrecht and presses "Inleveren"
- **THEN** the submission is created and handed in, and "Je inleveringen" shows it as Ingeleverd

#### Scenario: Handing in is refused
- **WHEN** the follow-up answers with a refusal
- **THEN** the draft stays and the form says the next step did not go through

### Requirement: A form whose create has a follow-up offers a second button that only saves

Beside its submit button the form SHALL offer a second button labelled with the follow-up's
`skipLabel`, which creates the record without the follow-up, and SHALL show the follow-up's `note`
under the buttons. On a form with steps both SHALL show on the review only.

#### Scenario: Fenna keeps a concept
- **WHEN** Fenna presses "Bewaren als concept"
- **THEN** the submission is created as a draft and nothing is handed in
