# Proposal: contributed-words-follow-the-portal

## Why

Live check of Mijn KVK (3 Dec 2026, after portaliq#3472): the portal says "je", and `texts` already
gives "What you still have to do" as "Wat je nog moet doen", yet the overview read "Wat u nog moet
doen", "Dit kunt u meteen online regelen." and "Lopende zaken van uw bedrijf". Those headings are not
the site's strings: the case app writes them on its own overview page, in its own words, so the
portal's `texts` never reached them.

## What changes

- The site applies the portal's `texts` for the page language to the words an app writes on its
  page blocks (`label`, `groupHeading`, `groupLead`), keyed by the text exactly as the app sent it.
  Nothing changes for a portal without `texts` or for text it does not name.
- `mijn-kvk` words those headings and the overview's empty states with "je".
