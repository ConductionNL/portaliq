# Documents folder counts match the table

## Why
On the documents page the Alles folder read 10 while the Alle documenten head said 11 documents. The table lists the signing requests of filinq in the Contracten folder, but neither Alles nor Contracten counted them.

## What changes
The Alles and Contracten links of the Mappen card, on every page and language of mijn-conduction, also count filinq's signerSigningRequests. A test walks the whole site and checks that Alles counts every source the table lists.

## Impact
Content only, in `lib/Settings/sites/mijn-conduction.json`. No code and no new widget.
