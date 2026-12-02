## ADDED Requirements

### Requirement: A public form takes a submit without a session (REQ-PFS-001)

The portal MUST accept a submit to a form whose portal, binding and form ask no sign-in from a visitor without a portal session. It MUST decide per binding with the same sign-in gate the form render uses. A form that asks a sign-in MUST answer 401 `sign_in_required` to a visitor without a session, and 403 to a session below its level. The other intake routes that read or write a resident's own data keep the bearer gate.

#### Scenario: A visitor sends the public Woo request
- **GIVEN** the Woo-verzoek form on the Zuiddrecht portal, public, bound to a destination that takes an anonymous write
- **WHEN** a visitor without a session chooses "Doorgaan zonder in te loggen", fills it in and sends it
- **THEN** the destination holds the request and the visitor reads the confirmation, not "Het versturen is niet gelukt"

#### Scenario: The answers can travel as one object
- **GIVEN** a binding whose destination names `answersAt: intakeAnswers`
- **WHEN** the form is sent
- **THEN** the destination receives the form's answers as one object at `intakeAnswers`, and the tracking fields stay flat

#### Scenario: A form that asks a sign-in still refuses
- **GIVEN** the Buurtfeest form, which asks a sign-in
- **WHEN** a visitor without a session sends answers to it
- **THEN** the answer is 401 `sign_in_required` and nothing is written
