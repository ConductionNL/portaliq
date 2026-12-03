---
kind: code
depends_on: []
---

# Proposal: report-block-offers-the-report-case-types

## Why

The report block (`report`) takes the id of the case type whose report
declaration governs it, typed by hand in the page designer together with its
register and schema. dossiq's change `a-report-without-an-account-is-a-case-type`
(T03b) wants to offer its declaring case types to the author, and needs a
seam in portaliq's contribution contract to do so.

## What changes

- The contribution contract gains an optional, duck-typed `reportCaseTypes`
  (`[{id, label, register?, schema?}]`), normalised fail-closed and carried on
  the anonymous contributions answer.
- The page designer offers them as a picker on the report block's case type
  field; a choice sets `caseType`, `register` and `schema` together.

## Not in this change

- Which case types declare a report: dossiq's configuration.
