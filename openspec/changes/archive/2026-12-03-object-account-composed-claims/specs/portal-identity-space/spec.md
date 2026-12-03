## ADDED Requirements

### Requirement: An object account's claims can be composed (REQ-PIS-OBJ-004)

A `claimFields` entry of an account for a register object SHALL be one of: a dotted path, read as one scalar as
before; a text with `{path}` placeholders, each filled from the object, with whitespace collapsed and no separator
left where a part is empty, and no claim when every placeholder is empty; or a list field, a path with `*` or
`{ path, where?, join? }`, that reads the value after `*` from every item of the list, keeps the items whose fields
equal each `where` value, and joins the values with `join` (", " by default), with no claim when none is left.

#### Scenario: Groenwerk's card
- **GIVEN** Groenwerk Van Dijk & Zn. VOF with address Polderweg 5, 8021 PD Zwolle, activity 81301 Hoveniers and officers Gerrit van Dijk and Mila van Dijk as Vennoot
- **WHEN** a clerk creates its account with `address` `{address.streetName} {address.houseNumber}, {address.postcode} {address.place}`, `activity` `{activityCodes.0.code} {activityCodes.0.description}` and `partners` `{ path: officers.*.name, where: { role: Vennoot } }`
- **THEN** the account claims "Polderweg 5, 8021 PD Zwolle", "81301 Hoveniers" and "Gerrit van Dijk, Mila van Dijk"

#### Scenario: A sole trader has no partners
- **GIVEN** Bakkerij De Gouden Korst, an eenmanszaak whose one officer is Eigenaar
- **WHEN** its account is created with the same fields
- **THEN** it claims no partners
