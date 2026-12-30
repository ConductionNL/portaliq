# Tasks: documents-head-band

- [x] 1.1 A `surface` row band tone: the page's surface colour and a rule under the band, both overridable by the set.
- [x] 1.2 node spec in tests/site-grid.spec.mjs: a band on the surface tone is kept and its rows read that tone.
- [x] 1.3 The six mijn-conduction documents pages put rows 0 and 1 on a surface band (board conduction/PtDocuments).
- [x] 2.1 The search 'Zoek op naam of factuurnummer' on the right of the head band, filtering the Alle documenten list.
- [x] 2.2 A search field widget `nlSearchField` and a `searchFrom` on the documents list (REQ-CDO-013), with the node spec tests/documents-head-search.spec.mjs.
- [x] 2.3 The six mijn-conduction documents pages put the search on row 1, columns 8 to 12, aimed at their Alle documenten list.
- [x] 2.4 The search field draws a magnifier at its start, hidden from screen readers (board conduction/PtDocuments).
- [x] 2.5 A link list may draw its heading as an eyebrow, a folder icon before each link and a note under its links after a rule; the six documents pages' folders use them (board conduction/PtDocuments).
- [x] 2.6 The search stands beside the heading on the documents and contracts pages; on the invoices pages, where a button stands beside the heading, it stays beside the lead (board conduction/PtDocuments). Checked in a render at 1440 and 390 px on 28 Dec 2026.
- [x] 2.7 A documents list may draw its lede on the right of its heading (`ledeBeside`, REQ-CDO-014); the documents pages use it for Facturen and Alle documenten, with the node spec tests/documents-lede-beside.spec.mjs.
