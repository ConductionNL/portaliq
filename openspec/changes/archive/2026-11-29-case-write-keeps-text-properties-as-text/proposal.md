---
kind: code
---

# Proposal: case-write-keeps-text-properties-as-text

## Why

A resident's write on a case (withdraw, amend, answer) re-reads the case, merges the written fields onto it and saves the whole row. OpenRegister reads a property its schema types as text, and that holds JSON text, back as a structure. dossiq keeps `statusHistory`, `activity`, `relatedCases` and four more of its case fields as JSON text. The merged row then carries an array where the schema asks for a string, and OpenRegister refuses the save: "Property 'statusHistory' should be type 'string or null' but is 'array'". Found live on 29 Nov 2026 (Zuiddrecht example set): every withdrawal of a dossiq case from the portal failed with "This case is not yours." OpenRegister's own example-set changes fixed the same round trip on their side (openregister#4870).

## What changes

- Before an update is saved, a top-level property the target schema types as text only (`string`, optionally `null`) that holds a structure, and that the write did not set itself, goes back as the JSON text it was stored as.
- A field the write sets is sent as written, so a wrong value is still refused by the store.
- Without a readable schema nothing changes.

## Capabilities

- Modified: `portal-contribution-contract`.
