# Proposal: quote-accept-in-mijn-zuidwaard

## Why

Board zuidwaard/PtQuoteAccept: Ahmed Benali, a new client of Zuidwaard Installatietechniek, reads quote OFF-2026-0141 in Mijn Zuidwaard and accepts it by ticking three statements and typing his name. pipelinq#4617 gave the quote the fields to hold that; the portal had no quote page, no way to ask a statement as a tick in an action form, and Ahmed had no portal account.

## What Changes

- An action field may be one tick (`widget: tick`), its label the sentence beside the box.
- The zuidwaard example set gives Ahmed a portal account and an example-resident card (claim `pipelinq.clientRef`), and Wilma the same claim; Mijn Zuidwaard's menu gains Offertes (`pipelinq:quotes`).
- pipelinq (its own PR) contributes the client's quotes and `acceptQuote`; OpenRegister (its own PR) gives Ahmed a Nextcloud account in the cast.

Not in this change: the board's lines table and yield block, the four steps after acceptance, writing `openedAt` when the page opens, the confirmation e-mail, and keeping a draft quote out of the client's list (portaliq has no row filter on a collection yet; shillinq's draft invoices show the same way).
