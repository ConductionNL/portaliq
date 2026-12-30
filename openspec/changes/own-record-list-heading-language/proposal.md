# Own record list heading follows the page language

## Why
On mijn-commonground in English, the "To sign" block of the contract page still read "Te tekenen". The block's authored `labels.en` was never read by the own-record list.

## What changes
`nlOwnRecordList` takes a `labels` prop (heading per page language). The heading is the label for the page language, with the Dutch `label` as the fallback.

Spec: client-documents-overview.
