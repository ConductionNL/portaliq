# Reply help names a field of the open record

## Why

Board commonground/PtTickets writes under the reply field on an open ticket:
"Je antwoord gaat naar Joris. Iedereen met de rol Beheerder leest mee." A
form's help line was fixed text, so mijn-commonground could only say "je
behandelaar" (portaliq#4976). The ticket already carries its handler's name
(`handlerName`, projected by pipelinq for the organisation's tickets).

## What changes

- A field in a messages block's reply form (`blockLayout[].askForm.fields`)
  MAY name fields of the open record in its help line as `{field}`. The site
  fills them from the open record (the record page's record, or the row
  picked on a list page).
- The field MAY carry `fallbackHelp` (per language in `fallbackHelps`): the
  line that stands when a named field is empty or there is no record. Without
  it the help line is left out. A `{field}` token is never shown as text.
- `PortalBlockLayoutForm` keeps `fallbackHelp` / `fallbackHelps` beside the
  other field words.

## Not in this change

mijn-commonground's reply form switches to "Je antwoord gaat naar
{handlerName}." with the current line as `fallbackHelp` once portaliq#4976
(which adds that reply form) is on main: a config-only follow-up.
