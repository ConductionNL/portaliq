---
sidebar_position: 3
title: Build a Woo portal with OpenCatalogi
description: An administrator provisions a portal, an editor builds a home page with search and Woo categories, and residents find a publication and open its PDF
---

# Build a Woo portal with OpenCatalogi

Under the Wet open overheid (Woo), a government publishes its decisions, council papers and reports. OpenCatalogi holds those publications. Portaliq gives residents a site to search them.

This tutorial builds that site from nothing: one portal, a home page with a search, and a page for a single publication. The example is the demo municipality Zuiddrecht. Its publication "Raadsbesluit krediet verlichting fietspad Lindelaan" is a council decision with a PDF attached.

Watch the whole journey in the film on [identity.conduction.nl/movies](https://identity.conduction.nl/movies/).

## Goal

By the end, a resident can open your portal, search the publications, filter on a Woo category and open a publication with its PDF.

## Prerequisites

- Portaliq, OpenRegister and OpenCatalogi installed and enabled.
- Publications in OpenCatalogi, each with a Woo information category (`wooCategory`) and its documents.
- An instance administrator for step 1.
- A page editor for steps 2 to 4. [Build a portal page in the editor](./02-build-a-page-in-the-editor.md) explains who that is and how the editor works.

## Steps

### 1. The administrator provisions the portal

Only an instance administrator creates a portal. In Portaliq, open **Portals** and choose **New portal** (Nieuwe portal).

![The Portals list, with the New portal button at the top right](/screenshots/tutorials/admin/woo-01-portals-list.png)

Fill in:

- **Title**, for example "Woo-publicaties Zuiddrecht".
- **Slug**: lower case letters, digits and hyphens, for example `woo-zuiddrecht`.
- **Organisation**: the organisation the portal belongs to.
- **Web address**: the host, without `https://` and without a port, for example `woo.zuiddrecht.example`.

Then choose **Create portal**.

<!-- IMAGE: the New portal dialog filled in for the Woo portal -->

Portaliq creates a draft portal with a main menu ("Hoofdmenu") and an empty, published home page. It shows a DNS TXT record named `_portaliq-verify.<host>`. Publish that record at your DNS provider so the host can be verified.

The same works from the command line:

```
occ portaliq:portal:provision <organisation> <slug> <title> <host>
```

It refuses a slug or host another portal already uses, and then writes nothing.

Last, make sure your editors may edit pages. See [who may edit](./02-build-a-page-in-the-editor.md#who-may-edit).

### 2. The editor builds the home page

Open the portal, go to **Pages**, open the home page and open its **Layout** tab. Choose **Add block** and place four widgets. Search the palette for the word in brackets:

1. **Kop** ("kop"). In the inspector, set Tekst to "Woo-publicaties van Gemeente Zuiddrecht" and Niveau to 1.
2. **Tekst** ("alinea"). Set Tekst to one line on what residents find here, for example "Hier vindt u de besluiten, raadsstukken en rapporten die de gemeente openbaar maakt."
3. **Federatief zoeken** ("zoeken"). This is the OpenCatalogi search. It fills the full width by default. Its filters are the Woo information category and the organisation, so you need not change anything.
4. **Lijst met links** ("links"). Use it to list the Woo categories residents look for most.

<!-- IMAGE: the palette with "zoeken" typed and the Federatief zoeken tile, beside the canvas with the heading and text already placed -->

For the link list, set **Kop boven de lijst** to "Zoek per categorie". In **Links**, give each category a label and a link that opens the search filtered on it:

```json
[
  { "label": "Vergaderstukken decentrale overheden", "href": "/?f.wooCategory=infocat008" },
  { "label": "Adviezen", "href": "/?f.wooCategory=infocat010" },
  { "label": "Convenanten", "href": "/?f.wooCategory=infocat011" }
]
```

`f.wooCategory` filters the search block on that category. A category is stored by its official code, `infocat001` to `infocat017`. The search shows the Dutch name of each code. Start the link with the route of the page that holds the search; here that is the home page, `/`.

Drag the link list beside the search, or make the search 8 columns wide and the list 4. Then choose **Save draft**.

<!-- IMAGE: the finished home page in the designer, heading and text on top, the search block with the link list beside it -->

### 3. Add the publication page

Every search result links to `/publicatie/<id>`. The portal shows that address with its own page at `/publicatie`. Portaliq does not create that page for you, and without it every result ends on "Pagina niet gevonden".

In the portal's **Pages** tab, choose **Add** (Toevoegen). Give the page the title "Publicatie" and the route `/publicatie`. Open it, go to **Layout**, add **Publicatiedetail** (`publicationDetail`) over the full width, and publish it.

[The publication page every portal needs](../../operations/publication-page.md) has the exact page, in case you create it through the API.

### 4. Publish

Go back to the home page and choose **Publish**. The dialog "Publish this page?" shows the public address. Confirm.

<!-- IMAGE: the "Publish this page?" dialog for the home page -->

The portal itself goes live once its host is verified and an administrator sets the portal to published.

### 5. What the resident sees

A resident opens the portal at its host. On a test instance, the address is `/index.php/apps/portaliq/site?portal=<slug>`.

1. **Search.** The resident types "fietspad" and presses Enter. The results list the publications that match.
2. **Filter.** Under **Informatiecategorie** the resident ticks "Vergaderstukken decentrale overheden". Only council papers stay. The filter is in the address, so a shared link keeps it. A link from your category list lands here too.
3. **Open.** The resident opens "Raadsbesluit krediet verlichting fietspad Lindelaan". The page `/publicatie/<id>` shows the title, the summary, its details including the Woo information category, and under **Documents** the PDF.
4. **Read the PDF.** The resident opens the PDF from the documents list.

<!-- IMAGE: the resident's home page with the heading, the intro and the search block -->
<!-- IMAGE: search results for "fietspad" with the Informatiecategorie filter ticked -->
<!-- IMAGE: the publication page of "Raadsbesluit krediet verlichting fietspad Lindelaan" with the Documents list and the PDF -->

## Verification

- Open the portal without signing in. The home page shows your heading, text, search and category links.
- Choose a category link. The search opens with that category ticked.
- Open a result. The publication page opens, not "Pagina niet gevonden".

## Common issues

| Symptom | Fix |
|---|---|
| Every result opens "Pagina niet gevonden". | The portal has no published page at `/publicatie`. Do step 3. |
| The search shows no publications at all. | Check that OpenCatalogi is installed and enabled, and that its publications are published. |
| A category shows as a code such as `infocat008`. | The code is not one of the 17 Woo categories. Correct the publication's category in OpenCatalogi. |
| The portal's address does not open. | The host is not verified yet, or the portal is still a draft. Check the DNS TXT record, then ask an administrator to publish the portal. |

## Next steps

- [Search by relevance](../../operations/search-by-relevance.md): tune how the search orders its results.
- [Subject pages and live counts](../../operations/subject-pages-and-live-counts.md): give each subject its own page and show how much you publish.
- [Choosing a portal house style](../../operations/choosing-a-portal-house-style.md): make the portal look like your organisation.
