# Proposal: table-foot-documents-zip

## Why
Board commonground/PtInvoices ends the invoices table with a foot line that
says how many invoices it shows, their total, and a link "alles downloaden
(zip)". Mijn commonground.nu draws the count and the total (table-foot-line,
foot-line-year) but not the link: a client who needs every invoice of the year
for the accountant opens them one by one, each through its "pdf · UBL" word.

The files already reach the portal one row at a time: shillinq declares a
`documents` provider on `salesInvoices` (`InvoiceDocuments`, the released
files on an invoice), and `PortalCollectionDocumentsController` lists and
opens them after proving the row is the subject's own. Nothing packs the
documents of the rows a table holds into one file.

## What changes
- A collection table's `foot` may name `download` words ("alles downloaden
  (zip)", per language). The foot then draws a link that fetches one zip with
  the documents of every row the table holds for its tab, search and filters.
- A new endpoint packs that zip: it takes the collection and the row ids,
  proves each row is the subject's own (the same scoped read the single
  opening uses), lists each row's documents through the collection's
  `documents` provider, and adds each file once, named
  `<row title> - <document title>.<ext>`. A row that is not the subject's own
  is left out silently, as the single opening answers 404.
- Limits: at most 100 rows and 50 MB per zip; above that the answer is 413
  with a sentence, never a partial zip that looks complete.
- A collection without a `documents` provider draws no link: the words are
  left out whole, never a link that answers nothing.
- mijn-commonground's invoices foot names the words.

## Impact
- `src/site/lib/tableFoot.js` (`footLine`), `src/site/lib/blockLayout.js`
  (`footIn`), `lib/Service/Cms/PortalBlockLayoutFoot.php`, the register
  schema (`foot.download`, `foot.downloads`; register and portal schema
  version bump above main's).
- New: `lib/Controller/PortalCollectionDocumentsController::zip` (route
  `POST /api/portal/collection-documents/{register}/{schema}/zip`), a zip
  packer next to `Service/Export/AccountExportArchive`.
- shillinq: none; its `InvoiceDocuments` provider already lists the files.
- Portal-level field on an installed portal: mijn-commonground `blockLayout`
  (the salesInvoices entry's `foot`).

## Boards
commonground/PtInvoices (foot line, "alles downloaden (zip)").
