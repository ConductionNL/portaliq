# Proposal: head-button-opens-a-row-action

## Why

Board commonground/PtCredentials draws a button "Bekijk wat klaarstaat" beside the page title. It
opens the reveal of the handover that waits, the same row action the "Staat klaar" highlight and
the row's own button open. A page head button could open a call to action of the page, a route or a
host, but not a row action: a row action needs a row, and the head knows none.

## What changes

- A page head button that names an `action` may also name `fromRow: {field, in}`. Pressed, it opens
  the row action of that name on the first row of the page's table block whose `field` is one of
  `in`, as that row's own button would. Without a matching row, or when no table offers the action,
  it opens nothing.
- `PortalHeadButtons` keeps a well-formed `fromRow` on an action button (through
  `BlockNoteRowFilter::fromRow`, the same shaping the notes use) and leaves out a malformed one.
- mijn-commonground's access details head gets the button "Bekijk wat klaarstaat" ("View what is
  ready"), primary, opening keepiq's `revealCredential` on the first handover with status `sent`.

## Not in this change

- The head's "Rotatie aanvragen" button: it links to the rotation page that portaliq#5382 adds
  (PR #5691) and follows once that page is on main.
- A count beside the button, and hiding it while nothing waits.

Tracking: ConductionNL/portaliq#5380.
