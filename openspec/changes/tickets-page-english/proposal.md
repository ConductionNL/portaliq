# The tickets page of mijn-commonground reads in English throughout

Story: ConductionNL/portaliq#5347.

On the English page the tickets table kept Dutch table heads, Dutch words for status, category and priority, and a Dutch summary sentence. The words come from pipelinq's collection, which declares one language.

## What changes

- A collection table block in a site's `blockLayout` may carry `valueLabelsByLanguage`: its words per stored value for each page language, in the shape of `valueLabels`. The language's words win over `valueLabels`.
- The server keeps `valueLabelsByLanguage` and the block's own `lead` and `leads` for a collection table, as it already does for an overview block.
- mijn-commonground words its tickets table in English: the column heads, the status, priority and category words and the summary sentences. Dutch stays as it is.
- Register 0.262.0, portal schema 0.145.0.
