## ADDED Requirements

### Requirement: A form may open with a step 0 beside cards, as its board draws it

Board rijkshuisstijl/PtForm opens the Woo request at step 0 "Voordat u begint": the parts on one
numbered line from 0, the organisation as radio cards, "Goed om te weten" as the step's note, the two
statements the board puts there, "Start: uw verzoek" and "Terug naar het overzicht", and beside the
form the cards "Dit heeft u nodig", "En dan?", "Al eerder openbaar?" and "Hulp nodig?". All of it is
the binding's configuration; no code knows the Woo request.

- `progress: line` draws the parts on one line, each a number in a square and its title, the current
  one filled; `progressFrom: 0` starts the numbers at 0. The step's heading is its title.
- `aside` lists cards drawn beside the form at every step, the form then standing in a card of its
  own: a title, a text and/or lines, `ordered` numbering the lines, `tone: tint`, and `links` turning
  the first occurrence of a text into a link. A site route links to that page of the site.
- `stepButtons.<stepId>` gives a step its own `next` label and a `back` link out of the form.
- `helpLink: false` drops "Hulp nodig?" at the form's title when a card offers the help.
- A statement may name its `step`: it is asked on that step and, when required, the step cannot be
  left without it. A statement whose step the form lacks stays on the review. The portal's wording
  may carry `links`, `{name}` (the signed-in resident's own name, never an employee's, a reference or
  a number) and `translations` per language; the version recorded stays the wording's.
- A translation of the cards and the step buttons carries words only: a card keeps its numbering and
  tone in every language.

#### Scenario: Esther opens the Woo request at step 0
- **GIVEN** Esther van Dam is signed in on MijnOverheid (voorbeeld)
- **WHEN** she opens Woo-verzoek indienen
- **THEN** the line reads 0 Voordat u begint, 1 Uw verzoek, 2 Uw gegevens, 3 Controleren en versturen, with 0 filled
- **AND** she reads "Ik dien het verzoek in als **Esther van Dam**, niet namens iemand anders." with "privacyverklaring" a link in the second statement
- **AND** the four cards stand beside the form, "En dan?" numbered and "Al eerder openbaar?" on the tint

#### Scenario: Step 0 is not left without its statements
- **GIVEN** Esther chose the ministry and ticked no statement
- **WHEN** she presses "Start: uw verzoek"
- **THEN** she stays on step 0 and each statement says to tick it to go on
- **AND** once both are ticked she reaches Uw verzoek, and the review asks no statement again

#### Scenario: The English page reads the cards in English
- **GIVEN** the binding translates the cards and the step buttons into English
- **WHEN** the form opens on the English page
- **THEN** every card, the note, both statements and "Start: your request" read in English, "And then?" still numbered
