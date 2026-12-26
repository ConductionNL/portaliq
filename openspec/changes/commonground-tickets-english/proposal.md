# The mijn-commonground tickets page reads in English throughout

## Why

In English the tickets page of mijn-commonground kept Dutch words: the summary sentence, the table headers, the words for status, category and priority, and the support hours line above the footer. Three of these had no way to be worded per language: a table block's words per value, a table block's own lead, and the site's support line.

## What changes

- A collection block's `valueLabels` may word a value per language (`{nl, en}`), read in the page language; a plain string works as before.
- The site's `support` takes `translations.<language>` for the hours and the outage line text.
- mijn-commonground words its tickets block (columns, status, priority, category, lead) and its support line in English. Dutch reads as it did.

## Capabilities

portal-contribution-contract.
