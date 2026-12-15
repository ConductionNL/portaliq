# Detail link rows

## Why

Board conduction/PtTicket draws a card "Hoort bij": what the ticket belongs
to, as rows of a bold title over one line ("OpenCatalogi 2.4.0" over
"zuiddrecht.conduction.cloud"), each leading to the page of that thing. The
detail card can draw a field as text, a meter, a QR code, facts or a table of
lines, but not as rows that lead somewhere. pipelinq now projects
`clientRequests.relations` as `[{kind, title, detail}]` without ids
(pipelinq client-request-relations).

## What changes

- A collection's `fieldConfigs.<field>.format` may be `links`: the field holds
  `[{kind, title, detail?}]` and the detail card draws it as link rows, at most
  five, a row without a title left out. The PHP normaliser keeps the format.
- A detail block's `kindRoutes` (`{<kind>: '/in-site/route'}`) says where a
  row of each kind leads. Only in-site routes (one leading slash) are kept, at
  most ten, client side and server side. A kind without a route reads as text.
  The app never chooses where a row leads, and never sends an id.
- Both client portals put `relations` last in the ticket card's Details and
  route `environment` to the environment page and `agreement` to the contracts page.

- A detail block's `apartFields` names link-rows fields drawn as a section of
  their own after the timeline, headed by the field's label (board: "Hoort
  bij" is its own card under the timeline). Both client portals name
  `relations`.

- Each row has the board's hexagon mark: stacked pages for an environment
  (in the link colour), a document for an agreement, a link otherwise.
