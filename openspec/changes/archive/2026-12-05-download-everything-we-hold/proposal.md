# Proposal: download-everything-we-hold

## Why

Board zuidwaard/PtAccount puts "Download alles wat we over je hebben" first in the card "Je gegevens en privacy" ("één zip met je gegevens, klussen, facturen en berichten · klaar binnen een uur, link per e-mail") and an "Alles downloaden" button beside the heading of Mijn gegevens. The board's note calls download and deletion "the portal's GDPR actions". `details-cards-from-the-portal` left the row out, because nothing built the export.

OpenRegister's subject export (`SubjectExportService`) answers a privacy officer: it runs as a Nextcloud user under RBAC and finds a person through the PII index. A portal resident is not a Nextcloud user, and what the resident may take home is what the portal shows them. So the portal builds the file itself, from the same reads its screens make.

## What Changes

- `POST /portal/api/account/export`: for a signed-in resident, one zip of every collection of their own aggregate (not the public `anonymous` ones), read through the same screen passes as the list and its PDF, so the file holds nothing the screens do not. One JSON file per collection plus `index.json`. Stored under a random one-time token for 7 days; the account's e-mail address gets a link to the site with `#download=<token>`. One request per resident per hour; a second answers 429.
- `GET /portal/api/account/export/{token}`: the zip, once, only to a session of the same resident; anything else is one 404.
- A `detailsCards` row may carry `action: "exportAll"` instead of a route: it asks for the export and then says the link is on its way. While a row offers it, My details shows "Alles downloaden" beside its heading, which does the same.
- The site keeps `#download=<token>` through the sign-in, like `#open=`, opens My details and saves the zip.
- Mijn Zuidwaard declares the board's row, nl and en.

## Not in this change

Deletion ("Vraag om verwijdering") stays a row to the contact page. Files attached to records (pdfs, photos) are not packed: the zip holds the records, and each record's files stay downloadable on its own page.
