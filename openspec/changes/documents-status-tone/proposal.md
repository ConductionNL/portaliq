# A document's status may show in its tone

## Why
Board conduction/PtDocuments draws each document's status as a coloured mark beside the word. The documents table showed the status as plain words only.

## What changes
- A status word of an `nlOwnRecordList` source may name a tone (`neutral`, `success`, `warning`, `error` or `info`). Its rows show the status as a data badge in that tone. Any other tone, or none, stays plain words.
- mijn-conduction's invoices and contracts name their tones (REQ-CDO-016).
