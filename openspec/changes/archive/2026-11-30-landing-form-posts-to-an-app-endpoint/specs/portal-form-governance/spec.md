# Spec delta: portal-form-governance

## MODIFIED Requirements

### Requirement: Each form names where its submissions go (REQ-FGV-002)

A form binding names its `destination { register, schema }` (REQ-PIFO-007) and MAY name `destinationRules`, a list of `{ when, destination }`. `when` SHALL use the local `visibleWhen` grammar of the form's conditional questions. Before the submit, the first rule whose `when` holds over the answers SHALL decide the destination; with no match the binding's own `destination` SHALL apply. The submit then creates the object at that destination in the same request; there is no routing step after it. A rule without a condition, with a condition the portal cannot check, or without a register and schema SHALL never route and SHALL be a finding that stops the binding from being published, and every rule's destination SHALL be checked against its schema like the binding's own. A landing-page form MAY instead name an instance-local app `endpoint` (REQ-LFE-001), which portaliq forwards to through the instance loopback. A mailbox or an external system (ZGW, StUF, a JSON endpoint on another host) is reached through a destination schema whose app forwards it (integriq), not by portaliq.

#### Scenario: An environment question goes to the environment register
- **WHEN** a Woo request answers `onderwerp: milieu` and the binding has a rule `{when: {field: onderwerp, op: eq, value: milieu}, destination: {register: milieu, schema: melding}}`
- **THEN** the submit creates a `milieu/melding` object and no dossiq case

#### Scenario: No rule holds
- **WHEN** the same form answers `onderwerp: verkeer`
- **THEN** the submit creates the object at the binding's own destination

#### Scenario: A sign-up form posts to its app's intake
- **WHEN** a landing-page form names `endpoint: "/index.php/apps/stackiq/api/intake/register"`
- **THEN** the submit is forwarded to that route on this instance and no object is written by portaliq
