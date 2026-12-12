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

Only an instance administrator creates a portal. Other users do not see the button. In Portaliq, open **Portals** and choose **Nieuwe portal** (New portal).

Fill in:

- **Title**, for example "Woo-publicaties Zuiddrecht".
- **Slug**: lower case letters, digits and hyphens, for example `woo-zuiddrecht`.
- **Organisation**: the organisation the portal belongs to.
- **Web address**: the host, without `https://` and without a port, for example `woo.zuiddrecht.example`.

Then create the portal.

Portaliq creates a draft portal with a main menu ("Hoofdmenu") and an empty, published home page, all in the portal's organisation. It shows a DNS TXT record named `_portaliq-verify.<host>`. Publish that record at your DNS provider so the host can be verified.

The same works from the command line:

```
occ portaliq:portal:provision <organisation> <slug> <title> <host>
```

It refuses a slug or host another portal already uses, and then writes nothing.

Last, give your editors the portal. Add their group to the portal's `adminGroups`, and to the page editor groups if it is not there yet. Without `adminGroups`, the Portals list shows them nothing. See [who may edit](./02-build-a-page-in-the-editor.md#who-may-edit).

### 2. The editor builds the home page

Open the portal and its **Pagina's** tab. Choose **Alles weergeven**, then the **⋯** menu on the home page's row, then **Indeling**. Choose **Blok toevoegen**: the window **Widget toevoegen** opens. Type the word in brackets in **Widgets zoeken**, and drag each card onto the page:

1. **Kop** ("kop"). A heading needs its text, so its settings open as soon as it lands. Set Tekst to "Openbaar gemaakt door Gemeente Zuiddrecht" and choose **Opslaan**.
2. **Alinea** ("alinea"). Drop it below the heading.
3. **Lijst met links** ("links"). Drop it below the paragraph. Use it to list what residents look for most.
4. **Federatief zoeken** ("zoeken"). This is the OpenCatalogi search. It fills the full width and already shows live results on the canvas. Its filters are the Woo information category and the organisation, so you need not change anything. Drop it below the others.

The window folds into a tray while you drag, and a dashed outline shows where the card lands. After the drop the window comes back for the next card. Close it with **Annuleren** when you are done.

![The window Widget toevoegen with "zoeken" typed in Widgets zoeken and the card Federatief zoeken first](/screenshots/tutorials/admin/woo-01-widget-picker-search.png)

Choose **Instellen** on the paragraph and set Tekst to one line on what residents find here, for example "Hier vindt u de besluiten, raadsstukken en rapporten die de gemeente openbaar maakt onder de Wet open overheid." Then **Opslaan**.

Choose **Instellen** on the link list. Set **Kop boven de lijst** to "Zoek per categorie". In **Links (tekst, adres, uitleg)**, give each category a label and a link that opens the search filtered on it:

```json
[
  { "label": "Vergaderstukken decentrale overheden", "href": "/?f.wooCategory=infocat008" },
  { "label": "Adviezen", "href": "/?f.wooCategory=infocat010" },
  { "label": "Convenanten", "href": "/?f.wooCategory=infocat011" }
]
```

Choose **Opslaan**. `f.wooCategory` filters the search block on that category. A category is stored by its official code, `infocat001` to `infocat017`. The search shows the Dutch name of each code. Start the link with the route of the page that holds the search; here that is the home page, `/`.

![The window Widgetinstellingen of the link list, with its heading and its links filled in](/screenshots/tutorials/admin/woo-02-link-list-settings.png)

Arrange the paragraph and the link list side by side, 6 columns each, above the search. Drag the link list by its title bar and widen it by its lower right corner. Then choose **Concept opslaan** (Save draft).

### 3. Add the publication page

Every search result links to `/publicatie/<id>`. The portal shows that address with its own page at `/publicatie`. Portaliq does not create that page for you, and without it every result ends on "Pagina niet gevonden".

In the portal's **Pagina's** tab, choose **Pagina toevoegen** (Add page). The form **Pagina aanmaken** needs four fields:

- **Titel**: "Publicatie".
- **Route**: `/publicatie`.
- **Portal**: already filled in with this portal, because you started from its own page list.
- **Status**: concept for now.

You can also add the page from the full list under **Alles weergeven**. There, pick the portal from the list in the **Portal** field. A page on a portal that does not exist is refused when you save it.

Choose **Aanmaken**. Open the new page with **⋯**, then **Indeling**, add **Publicatiedetail** (`publicationDetail`) from the widget picker, stretch it over the full width, and publish it.

[The publication page every portal needs](../../operations/publication-page.md) has the exact page, in case you create it through the API.

### 4. Publish

Go back to the home page and choose **Publiceren** (Publish). A window asks "Deze pagina publiceren?" and shows the page's public address. Confirm, and the designer says "Gepubliceerd."

![The designer after publishing, with the green notice Gepubliceerd above the canvas](/screenshots/tutorials/admin/woo-03-published.png)

The portal itself goes live once its host is verified and an administrator sets the portal to published.

### 5. What the resident sees

A resident opens the portal at its host, without signing in. On a test instance, the address is `/index.php/apps/portaliq/site?portal=<slug>`.

The home page shows the page title, your heading and text, and the search with every publication and its filters.

![The public home page: the heading Openbaar gemaakt door Gemeente Zuiddrecht, the intro, and the search with 18 results and the Informatiecategorie filters](/screenshots/tutorials/admin/woo-04-resident-home.png)

1. **Search.** The resident types "fietspad". Suggestions appear while typing. After Zoeken (Search), the results list the publications that match.

   ![The search for fietspad, with suggestions under the search box and the results below](/screenshots/tutorials/admin/woo-05-search-fietspad.png)

2. **Filter.** Under **Informatiecategorie** the resident ticks "Vergaderstukken decentrale overheden". Only council papers stay: on the demo, 6 results become 2. The filter is in the address, so a shared link keeps it. A link from your category list lands here too.

   ![The search for fietspad filtered on Vergaderstukken decentrale overheden, with 2 results](/screenshots/tutorials/admin/woo-06-filtered-on-category.png)

3. **Open.** The resident opens "Raadsbesluit krediet verlichting fietspad Lindelaan". The page `/publicatie/<id>` shows the title, the summary, the publication date, the information category and the themes. Under **Documenten** (Documents) it lists the PDFs, with a link to download them all.

   ![The publication page of Raadsbesluit krediet verlichting fietspad Lindelaan, with its information category and two PDFs under Documenten](/screenshots/tutorials/admin/woo-07-publication-page.png)

4. **Read the PDF.** The resident opens a PDF from the documents list.

   ![The council decision PDF open in the browser](/screenshots/tutorials/admin/woo-08-pdf.png)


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
