## ADDED Requirements

### Requirement: A set may give the signed-in pages a ground of their own

A set that opts in with `--nldesign-website-account-ground: on` and names `--nldesign-website-account-ground-color` SHALL see the main of every signed-in
page of the own area painted in that colour from the left to the right edge of the viewport and
down to the footer. The sign-in page of the own area MUST keep its own ground. A set that does not
opt in MUST see no change.

#### Scenario: Mijn KVK on grey
- **WHEN** the kvk set names `#efefef` and Fenna opens her Berichten
- **THEN** the page between the header and the footer is #efefef from edge to edge

#### Scenario: A set without the token
- **WHEN** the zuiddrecht set names no account ground and a resident opens the own area
- **THEN** the page keeps the ground it had
