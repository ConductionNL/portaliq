# The request form walks PtRequest's three steps beside an order summary

## Why

Board conduction/PtRequest draws "Een app of omgeving aanvragen" as a form in three steps, with an
order summary and a "what happens next" column beside it. Mijn Conduction's `/aanvragen` page shows
one flat `contactForm` instead, so a client does not see what they ask for, or what follows, before
they send it (portaliq#5243, split from portaliq#5226).

The site can already walk an action's form in steps (`portal-action-form-steps`: a `form` on a
`blockLayout` entry, used by the new-ticket form from the same board). What it cannot do is show a
column beside those steps. That column is generic: any stepped form can show the answers given so
far and a short list of what happens next.

## What changes

- A `form` on a `blockLayout` entry MAY carry `aside`: a `summary` (a title and the fields to list,
  each shown with its answer so far, per language) and a `next` list (a title and short lines, per
  language). The site renders it as a column beside the steps at desktop width, and under the
  steps on a phone.
- The aside only reads answers of fields the action declares. It never adds a field or sends
  anything of its own.
- `PortalBlockLayoutForm` keeps `aside` server-side, and the register declares it.
- Mijn Conduction's `/aanvragen` (nl and en) moves from the `contactForm` widget to pipelinq's
  `createRequest` action block, category Sales, with the board's three steps and the aside.

## Impact

Site configuration plus one generic option on the action form. No app changes: the request is
still a pipelinq ticket through `createRequest`, and pipelinq checks the same answers as before.

## Boards

conduction/PtRequest (desktop and phone).
