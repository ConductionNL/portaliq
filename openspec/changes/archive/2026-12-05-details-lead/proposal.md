# Proposal: details-lead

## Why

Board zuidwaard/PtAccount opens Mijn gegevens with one line under the heading: "Klant sinds juni 2024 · klantnummer K-2024-0388". The customer number and the date live on shillinq's debtor record, so shillinq contributes the line; portaliq had no way to place a details section above the registered details, and a text block wrote every date with its day.

## What Changes

- A `detailsSection` page may declare `detailsLead: true`: its blocks open the details page, right under its heading, before the registered details.
- A text block filled from the record may name `months`: those date fields are written as month and year ("juni 2024").
- shillinq (its own PR) adds `customerNumber` and `customerSince` to CustomerMaster and the lead page.

Not in this change: Machtigingen en toestemmingen, Je gegevens en privacy, Contact's Liefst bereikbaar.
