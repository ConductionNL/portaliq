## ADDED Requirements

### Requirement: My details may show the record the account is linked to

When the signed-in account carries no registration identifier but its claims link it to a register
object (`objectRegister`, `objectSchema`, `objectId`), the registered-details answer SHALL be that
object's data with `kind: record`, read from the account and never from the request. A portal that
sets `detailsRecord` SHALL draw it with that layout: the line above the title, the title, the
sentence, the organisation button, the buttons, and the main and side sections, each text filled
from the record's paths. A row, list item or section whose placeholders are all empty MUST be left
out. A portal without `detailsRecord`, and an account with a BSN or KvK number, MUST see My details
as before.

#### Scenario: Fenna opens Mijn gegevens
- **WHEN** Fenna's account is linked to Bakkerij De Gouden Korst's company record and the kvk site sets `detailsRecord`
- **THEN** the title reads "Bakkerij De Gouden Korst", the cards Onderneming, Vestiging, Activiteiten and Eigenaar en bevoegdheid fill the main column and Contactgegevens, Andere registers, Wat je hier niet wijzigt and Wie gebruikt deze gegevens the side column, and the line above the title says when the record last changed

#### Scenario: A field the record does not hold
- **WHEN** the record has no website
- **THEN** the Contactgegevens card leaves the Website row out

#### Scenario: An account with a KvK number
- **WHEN** an eHerkenning account with a KvK number opens My details
- **THEN** it sees the KvK record as before
