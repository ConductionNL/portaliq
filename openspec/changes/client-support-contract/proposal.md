## Why

Both client portals put support and the contract at the centre: tickets with a priority, a promised
response time and a clock that stops while the ticket waits on the client; how the operator did
against the service levels this month; the support hours and the outage line; the contract, its
documents and every invoice; for a small client, the support hours left this month. pipelinq already
contributes the client's requests, contracts and contact moments, and shillinq the invoices, but
none of them carries priority, service-level targets, a paused clock or an hour budget, and the
portal has no page that shows a contract as one whole.

## What Changes

- New capability `client-support-contract`.
- **Tickets.** A list with priority, status, the service-level promise and how far it has run, last
  update and handler, in tabs (open, waiting on you, solved, all), with search, filters and export.
  A ticket page with the conversation, the timeline, details, followers, attachments, "mark as
  solved", and the service-level clock that stops while the ticket waits on the client.
- **Service levels.** The targets of the client's agreement and how the operator did this month.
- **Support hours and outages.** The hours support answers, the outage line and what counts as a P1,
  as site configuration.
- **Contract and documents.** The contract facts in one block (package, licences times price,
  extras, monthly sum, term, start, purchase number, data location), the contract documents with
  what still needs a signature, folders for documents, and the invoices with PDF and UBL, a yearly
  total, a download of all, the cost per month and the billing address.
- **Support hour budget.** For a client on a support bundle: hours used of hours contracted this
  month and when unused hours lapse.
- **Your contact.** The people at the operator who help this client, with how to reach them.

## Boards

conduction/PtTickets, conduction/PtTicket, conduction/PtDocuments, conduction/PtMessages,
conduction/PtHome, conduction/PtHomeMkb, conduction/PtTeam (contract facts), commonground/PtTickets,
commonground/PtInvoices, commonground/PtStart, commonground/PtFooter.

## Impact

- pipelinq: priority, service-level target, paused clock and followers on `clientRequests`
  (contribution change in pipelinq, Q1). shillinq: UBL with each invoice and contract facts on the
  subscription (Q2).
- Portaliq: a ticket list and ticket page on the existing collection blocks, a contract block, a
  service-level block, folders on the documents page. Messages are already covered by the unified
  inbox and `portal-inbox-reply`: no new requirement for conduction/PtMessages.
