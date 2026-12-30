# An action field may take another label while another answer holds

## Why

Board conduction/PtTicketNew asks "Wat ging er mis?" under a bug or an outage, while the same
pipelinq `createRequest` form also serves a question and an application, where that wording is
wrong. A field config could only carry one label. Story ConductionNL/portaliq#5310.

## What changes

- A field config may declare `labelWhen`: a list of `{when, label}`, where `when` is
  `{field, op: eq, value: <string>}` or `{field, op: in, value: [<string>, ...]}`.
- `ActionFormShape` keeps only well-formed entries, in their declared order.
- The site's `labelVariant` gives the label of the first entry whose condition the answers meet;
  the inputs and the review show it,
  else the field's own label. The form's inputs and its review use it.

## Out of scope

Other condition operators; a `visibleWhen`-style server or clock condition.
