# Proposal: quote-record-page

## Why

Board zuidwaard/PtQuoteAccept draws one quote on a page of its own: its facts, its lines and the accept form. pipelinq's quote record page draws its facts with a `detail` block, and the site counted a `detail` block as listing the collection, so a list row never opened the record page (the requirement speaks of a list block only). On that page the record's name also read twice: the record-head `h2` was the `v-else` of the head buttons, so it showed whenever a page with the record as its heading had no buttons.

## What Changes

- `opensAsRecordPage` counts only `collection` and `citizenCase` blocks as listing.
- The record-head `h2` shows only when the record is not the page heading already.
- pipelinq (its own PR) adds the quote record page and the lines collection.
