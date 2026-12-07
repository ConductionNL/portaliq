## ADDED Requirements

### Requirement: A portal may set values in the greeting line in bold
A portal MAY list placeholder names in `greetingLineStrong`. The greeting line then sets the values of those placeholders in bold. Without the key the line is plain, as before.

#### Scenario: Mijn KVK sets the company name in bold
- GIVEN portal mijn-kvk with `greetingLine` "Je bent ingelogd voor {organisationName}, KVK-nummer {kvkNumber}." and `greetingLineStrong` ["organisationName"]
- WHEN Fenna of Bakkerij De Gouden Korst opens /mijn
- THEN the line reads "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736."
- AND only "Bakkerij De Gouden Korst" is bold

#### Scenario: A portal without the key keeps a plain line
- GIVEN a portal with a greeting line and no `greetingLineStrong`
- WHEN its resident opens /mijn
- THEN the line has no bold part

### Requirement: A portal may name the organisation under the greeting
A portal MAY set `greetingOrganisation` with a label, optional labels per language and an in-site route. The overview then shows a button under the greeting line with that label, filled from the session like the line, which opens the route. A label with a missing value, or a route outside the site, shows no button.

#### Scenario: Mijn KVK names Fenna's company
- GIVEN portal mijn-kvk with `greetingOrganisation` label "Organisatie: {organisationName}, eigenaar" and route "/mijn/details"
- WHEN Fenna opens /mijn
- THEN a button "Organisatie: Bakkerij De Gouden Korst, eigenaar" stands under the line
- AND choosing it opens /mijn/details

#### Scenario: Without the key nothing is added
- GIVEN a portal without `greetingOrganisation`
- WHEN its resident opens /mijn
- THEN the greeting shows no organisation button

### Requirement: A portal may add a counted sentence to the greeting line
A portal MAY set `greetingCounts`: at most one clause per count, each `{count, one, other, labels}`. `count` is `closedToday` (the overview's cases closed today, by their end date) or `yourTurn` (the open cases whose turn value is one of the overview's cases block `yourTurn`). `one` is the wording for one case, `other` for more, with `{count}` for the number; `labels` gives both per language code. The site counts over the rows of the page's first cases block, leaves out a clause whose count is zero, joins the rest as the page language joins a list, starts with a capital and ends with a full stop, and sets the sentence after the greeting line in the same paragraph. Without the key, or with every count zero, the line stays as it was.

#### Scenario: Mijn KVK counts Fenna's cases
- GIVEN portal mijn-kvk with `greetingCounts` closedToday "je inschrijving is vandaag afgerond" and yourTurn "één zaak wacht op jou"
- AND Fenna's registration case closed today and her branch case waits on her
- WHEN Fenna opens /mijn
- THEN the line reads "Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736. Je inschrijving is vandaag afgerond en één zaak wacht op jou."

#### Scenario: Nothing to count adds nothing
- GIVEN portal mijn-kvk with `greetingCounts`
- AND no case of the resident closed today or waits on them
- WHEN the resident opens /mijn
- THEN the line ends after the KVK number

### Requirement: The greeting buttons stay beside a capped greeting text
When a theme caps the greeting's text column (`--nldesign-website-account-greeting-text-max-width`) and the cap plus the greeting buttons is wider than the overview, the text column MUST give way so the buttons stay beside it, bottom-aligned with the organisation button. From 20rem down the buttons wrap under the text, and on a narrow screen the buttons wrap among themselves rather than widen the page.

#### Scenario: Mijn KVK keeps its two buttons beside the counted line
- GIVEN portal mijn-kvk with the kvk token set (text column capped at 800) at 1440 wide
- AND the greeting line with its counted sentence, which wraps to two lines
- WHEN Fenna opens /mijn
- THEN the organisation button stands at y 352 and both greeting buttons beside the text at y 340, 48 high (board kvk/PtHome)

#### Scenario: A phone does not scroll sideways
- GIVEN the same overview 390 wide
- WHEN Fenna opens /mijn
- THEN the greeting buttons stand under the text, one under the other, and the page is no wider than the screen
