# A messages block on a list page follows the picked row

## Why

Board conduction/PtTicket opens one ticket from the ticket list and shows its
conversation with a reply form. Pipelinq declares the conversation as a
`messages` block on the client portals' ticket page (organisationRequests), a
list page, not a record page. The messages block read only the open record of a
record page, so on the ticket list it stayed empty, and its reply button carried
no ticket.

## What changes

- On a page that is not a record page, a messages block reads the row picked in
  its collection's table, the same row a detail block on that page shows.
- Its ask button exists only once a row is picked, and carries that row as the
  record the ask action writes into its `recordField`.
- Record pages are unchanged.
