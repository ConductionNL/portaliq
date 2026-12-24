## ADDED Requirements

### Requirement: A page head button may open an address from the visitor's own row

A page head button MAY name `linkField`, a field of the first own row the head's `rows` read, in
place of `action` or `route`; an `action` or `route` on the same button MUST win. The server MUST
keep `linkField` only as a plain field name. The site MUST open a bare host name in that field as
`https://<host>/` and an https address as it is, and MUST give no address for any other value:
another scheme, a value without a host, or credentials in the address. A link button without an
address MUST be left out. A link button MUST open its address in a new tab without an opener.

#### Scenario: Board conduction/PtEnvironment, Open de omgeving
- **GIVEN** Mijn Conduction's `stackiq:clientEnvironments` head with rows clientEnvironments of stackiq and the button `linkField` host, "Open de omgeving"
- **AND** the client's environment has host zuiddrecht.conduction.cloud
- **WHEN** the client opens Je omgeving
- **THEN** "Open de omgeving" stands beside the title
- **AND** pressing it opens https://zuiddrecht.conduction.cloud/ in a new tab

#### Scenario: A host that is not an address
- **GIVEN** the same head and an environment whose host reads "javascript:alert(1)"
- **THEN** the page draws no "Open de omgeving" button

#### Scenario: No environment yet
- **GIVEN** the same head and a client without an environment row
- **THEN** the page draws no "Open de omgeving" button and keeps its other head buttons
