# The open thread draws the client's own posts apart

## Why

Board conduction/PtMessages draws Fatima's own reply in a pale badge and a
pale bubble, and Conduction's posts in the primary colour, so the client sees
at a glance who said what. The inbox rows carried nothing that says who wrote
a message, so every post looked the same.

## What changes

- An inbox collection may name a `directionField`; the row serves its value as
  `direction`: `inbound` for a message the client wrote, `outbound` for one
  from the organisation. pipelinq's tickets already carry `direction`.
- In the open thread (`inboxSplit.threadPosts`) a post with `direction`
  inbound gets a pale badge and a pale bubble.
- A collection without the field changes nothing. pipelinq naming its
  `direction` field is a follow-up in pipelinq.

## Impact

- `lib/Contribution/InboxMessageFields.php`, `src/site/pages/inbox/InboxPage.vue`,
  `css/site-theme.css`.
- Builds on `inbox-thread-posts` (PR #5436).

Story: ConductionNL/portaliq#5225 (point 5 of the PtMessages comparison, second part).
