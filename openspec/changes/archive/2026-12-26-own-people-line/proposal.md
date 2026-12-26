# Own people line

## Why

Board commonground/PtStart draws "Je aanspreekpunt" as one line: the
initials in a diamond, "Joris Bakker is je aanspreekpunt" in bold and the
service hours under it, with no heading. The `nlOwnPeople` widget only draws a
list under a visible heading, each person with name over role, in a round mark.

## What changes

- `nlOwnPeople` MAY take `display: "line"`: it draws only the first person, as
  the sentence `sentence` (`{name}` and `{role}` are the person's) beside the
  initials, with `note` under it. The sentence goes through the page
  translator, so the portal's words (`texts`) give it another language. The
  heading stays in the page for screen readers only.
- The initials mark reads its size, radius, clip path, colours and type from
  `--nldesign-website-own-people-initials-*` tokens; without them it stays the
  round mark it is today. The line's gap is `--nldesign-website-own-people-line-gap`.
- mijn-commonground uses the line display with "{name} is je aanspreekpunt"
  (English in `texts.en`) and sets the diamond through its tokens. Commonground
  keeps its own shape; no hexagon.

## Portal-level fields on an installed portal

`tokens` (eight new `--nldesign-website-own-people-*` entries) and `texts.en`
("{name} is je aanspreekpunt"); the overview block props change too. A site
reload applies all three since beta.19.

## Not in this change

The board's phone number in the line is an example number; the note stays the
authored service hours.
