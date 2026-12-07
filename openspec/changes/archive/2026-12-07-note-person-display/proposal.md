# Proposal: a side-column note may show a person

## Why
Board kvk/PtStatus draws "Behandeld door" in the side column as a person: a square tile with the handler's initials,
their name with the team under it, one sentence on where a question goes, and an outlined "Vraag stellen" button.
A note draws a title, text, rows or terms and at most one in-site link, so the card could only be a list of words, and
its button could not open the page's own question form. Dossiq publishes the handler's name on opt-in since
dossiq#8733 (`assigneePublicName`), so the record now holds what the card needs.

## What changes
- `blockNotes[].display: 'person'`: the first line with ` | ` is a person, drawn as a square tile with their initials
  (first letter of the first and last word) beside the name (before ` | `) and its line (after it). The line under the
  name is left out when its value is empty; a note whose person is empty is not drawn at all. The other lines are
  the note's sentence.
- `blockNotes[].action`: a note without an in-site route whose `link.label` is set draws that label as an outlined
  button that opens the call to action of the page with this action, as the record head button for that action does.
  Without such a head button on the page the note draws no button. A note with a route keeps its link and no action.
- Every measure of the person is a `--nldesign-website-note-person-*` token whose fallback is the board's value (tile
  40, radius 0, heading colour, initials 14/700, name 15/500); the button's height is
  `--nldesign-website-note-action-min-height` (40).
- register 0.196.0, portal schema 0.86.0 (additive).
- mijn-kvk: "Behandeld door" becomes a person note on `{assigneePublicName} | {assignedGroupPublicName}` with
  "Vraag stellen" opening `replyToMessage`.

## Impact
Opt-in per note: a note without these keys is projected and drawn exactly as before (every other site's notes
project byte-identically, checked against development). Only mijn-kvk sets them; Zuiddrecht is untouched.
