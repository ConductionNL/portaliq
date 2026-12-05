# Proposal: details-sections

## Why

Board zuidwaard/PtAccount draws Mijn gegevens with parts that come from other apps: "Je adres en installaties" from planninq, payment details from shillinq, consents. Portaliq's details page showed only the registered (BRP/KvK) details, and an app had no way to add a part to it, as `homeSection` lets it add to the overview.

## What Changes

- A contributed page may declare `detailsSection: true`; its blocks join the details page.
- planninq (its own PR) adds its installations there.

Not in this change: the board's contact block (shillinq CustomerMaster / pipelinq client), the access note, sessions, consents, payment and privacy parts.
