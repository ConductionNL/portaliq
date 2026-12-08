---
sidebar_position: 2
title: Build a portal page in the editor
description: Place NL Design System widgets on a portal page, arrange them on the 12-column grid, set their content, and publish, in the designer or on the portal itself
---

# Build a portal page in the editor

You build a portal page by placing widgets on a grid of 12 columns. You do it in the page designer in Nextcloud, or on the portal itself. Both use the same editor, so what you learn here works in both places.

The screens in this tutorial show the Dutch interface, and buttons are named as they appear there. Where it helps, the English meaning follows in brackets.

## Goal

By the end you have placed widgets on a page, moved and resized them, filled in their content, saved a draft and published the page.

## Prerequisites

- Portaliq and OpenRegister installed and enabled.
- A portal with at least one page. An instance administrator creates the portal; see [Build a Woo portal with OpenCatalogi](./03-build-a-woo-portal.md), step 1.
- You may edit that portal's pages, see below.

## Who may edit

Two settings, both made by an administrator, decide what you can do:

- **Page editor groups.** In **Administration settings**, **Portaliq**, tab **General**, section **Page editors**, the administrator picks the groups whose members may create, change and delete portal pages. Members also get the editing control on the portal itself. With no groups chosen, only administrators may edit pages.
- **The portal's own administrators.** To let editors see and look after a portal, the administrator adds their group to the portal's `adminGroups`. Without it, the Portals list shows them nothing. [Portals per organisation](../../operations/portals-per-organisation.md) explains this setting.

A portal's pages belong to the portal's organisation, so the editors of that portal can edit them. The rules are enforced where pages are stored, in OpenRegister. A save by anyone else is refused there, whatever screen it comes from.

Creating a portal is not an editor's job. Only an instance administrator provisions a portal.

## Steps

### 1. Open the designer

1. Open Portaliq and choose **Portals**. You see the portals you look after.

   ![The Portals list with the portal Woo-publicaties Zuiddrecht, its theme, organisation and status Gepubliceerd](/screenshots/tutorials/admin/editor-01-portals-list.png)

2. Open your portal and go to the **Pagina's** tab (Pages).
3. Choose **Alles weergeven** (Show all). The full list of the portal's pages opens, with their routes.
4. Open the **⋯** menu at the end of the page's row and choose **Indeling** (Layout).

![The list of the portal's pages, each row with its route, status and a ⋯ menu](/screenshots/tutorials/admin/editor-02-pages-list.png)

In the Pagina's tab itself, clicking a row selects it rather than opening it. Use the ⋯ menu.

You can also go straight to the designer at `/pages/<page id>/layout` in the app.

An empty page says "Deze pagina heeft nog geen widgets. Voeg er een toe om te beginnen." (This page has no widgets yet.)

![The designer on an empty page, with Blok toevoegen, undo, redo, Media, Concept opslaan, Publiceren, Geschiedenis and Bekijk op de site above the empty canvas](/screenshots/tutorials/admin/editor-03-empty-designer.png)

A page written in markdown is not a grid. The designer shows its text as it is and offers no grid actions. You change that text in the page details.

### 2. Add widgets from the palette

Choose **Blok toevoegen** (Add block). The palette opens beside the page, not over it, so the grid stays in reach.

The palette groups its widgets under Inhoud, Navigatie, Formulieren, Terugkoppeling, Mijn omgeving and Opmaak. Most are NL Design System components, such as Kop (heading), Tekst (paragraph) and Lijst met links (link list). App blocks such as **Federatief zoeken** (`federatedSearch`) sit under Overig.

Type in the search field to narrow the list. The search matches the Dutch label, common synonyms, the NL Design System name and the widget key. So "kop", "heading" and "nlHeading" all find the heading. The line under the field says how many widgets match.

![The palette beside the empty canvas, with "kop" typed in the search and the Kop tile listed under Inhoud](/screenshots/tutorials/admin/editor-04-palette.png)

There are two ways to place a widget:

- **Drag** a tile onto the page. It lands in the cell under your pointer. The canvas keeps room below the last widget, so you can drop a widget under the others.
- **Choose** a tile with a click, or tab to it and press Enter. The widget is placed below everything already on the page, and the palette closes.

Both ways add one undo step and select the new widget.

Widgets that a published page will not show are listed last, under "Niet op een openbare pagina" (not on a public page), with the reason on each tile. You can still place one, but visitors see an empty space.

Close the palette with **Sluiten** (Close) or Escape. Focus goes back to the button that opened it.

### 3. Move and resize on the grid

The page is 12 columns wide. Each widget shows its width in its title bar, such as "6 kolommen" or "over de hele breedte" (full width).

- **Move** a widget by dragging its title bar. Other widgets make room.
- **Resize** it by dragging its lower right corner.
- **With the keyboard**, tab to a widget and move it with the arrow keys. Press Enter or Space to select it.

To remove a widget, choose ✕ in its title bar.

![The canvas with a full-width heading, a text and a link list side by side at 6 columns each, the link list selected and its fields in the inspector](/screenshots/tutorials/admin/editor-05-moved-and-resized.png)

### 4. Set a widget's content in the inspector

Select a widget. The inspector on the right, under **Widget**, shows its settings. What you see depends on the widget:

- **Fields**, for most widgets. A heading has Tekst and Niveau 1 tot 6. A link list has Kop boven de lijst, Regel onder de kop and Links. The markdown text block gets a toolbar, so you need no markdown syntax.
- **A shared form**, for widgets that also live on Nextcloud dashboards. It is the same form those dashboards use.
- **Settings (JSON)**, for a widget that describes no fields. Type valid JSON; the inspector says when it is not.

The canvas shows each widget the way the public page renders it, and it updates while you type.

![The Kop widget selected, with "Woo-publicaties van Gemeente Zuiddrecht" in its Tekst field and in the preview on the canvas](/screenshots/tutorials/admin/editor-06-inspector.png)

### 5. Undo and redo

Use the undo and redo arrows next to Blok toevoegen, or the keys: Ctrl+Z to undo, Ctrl+Shift+Z or Ctrl+Y to redo. The keys work outside text fields. Undo covers adding, removing, moving, resizing and changing settings, up to 50 steps. Typing in one field counts as one step, so undo takes back the edit, not one letter.

### 6. Save a draft, then publish

While you have work that is not saved, the designer says "Niet-opgeslagen wijzigingen" (unsaved changes).

- **Concept opslaan** (Save draft) keeps your work without changing the live page. The designer confirms "Concept opgeslagen. De gepubliceerde pagina is niet veranderd." and marks the page "ongepubliceerd concept" (unpublished draft).
- **Publiceren** (Publish) asks you to confirm and shows the page's public address. After you confirm, the page is live, the draft is cleared, and the designer says "Gepubliceerd."
- **Concept verwijderen** (Discard draft) throws the draft away. The live page stays as it was.

![The designer after Concept opslaan: the green notice that the draft is saved and the published page is unchanged](/screenshots/tutorials/admin/editor-07-draft-saved.png)

Two editors can work on one page. If someone else saved after you opened it, your save is refused and nothing is overwritten. Your work stays on screen; reload the page to load their version.

### 7. Go back to an earlier version

**Geschiedenis** (History) lists the published versions of the page, newest first, with who published each one and when. Restoring a version puts it in the draft. Check it, then publish. [Page history and the media library](../../operations/page-history-and-media-library.md) has the details.

### 8. Edit on the portal itself

Signed in as a page editor, you see a pencil button on the portal, "Deze site bewerken" (edit this site). A visitor who may not edit does not get it at all. Its menu offers:

- **Deze pagina bewerken**: edit this page in place.
- **In de beheeromgeving openen**: open the page in the designer.
- **Alle pagina's** and **Nieuwe pagina**: go to the pages in Nextcloud.

Editing in place shows the same grid, palette and inspector, in the portal's own house style. The toolbar above the page reads **Widget toevoegen** (Add widget), **Ongedaan maken** (Undo), **Opnieuw** (Redo), **Concept opslaan** (Save draft), **Publiceren** (Publish) and **Geschiedenis** (History). It speaks your Nextcloud language, not the language the portal shows the page in.

The pencil menu then offers **Pagina's…** and **Menu…**, which open panels that help you look after the whole site, and **Annuleren** (Cancel) to stop editing:

- **Pagina's**: create a page (as a draft), rename, move or delete one.
- **Menu**: add, reorder and remove menu items, then save the menu.

Stopping edit mode with unsaved changes asks you to save the draft first, or to stop and lose them.

## Verification

- Open the page on the portal, or choose **Bekijk op de site** (View on the site) in the designer. The published widgets show in the order and widths you set.
- Reload the designer. The page no longer shows "ongepubliceerd concept".

## Common issues

| Symptom | Fix |
|---|---|
| The Portals list is empty. | Your group is not in the portal's `adminGroups`. Ask an administrator to add it. |
| Clicking a page in the Pagina's tab only ticks its row. | Use **Alles weergeven**, then the row's **⋯** menu, then **Indeling**. |
| Your save is refused, but not because of a newer version. | You are not a page editor for this portal. Ask an administrator to add your group under **Page editors** and to the portal's `adminGroups`. |
| Your save is refused because the page changed since you loaded it. | Someone else saved in between. Reload the page, then redo your change. |
| A widget is listed under "Niet op een openbare pagina". | Visitors will not see it. Pick a widget from the other groups instead. |
| The designer shows the page's text and no grid. | It is a markdown page. Change its text in the page details. |
| A search result on your portal opens "Pagina niet gevonden". | The portal has no page at `/publicatie`. See [the publication page](../../operations/publication-page.md). |

## Next steps

- [Build a Woo portal with OpenCatalogi](./03-build-a-woo-portal.md): put the editor to work on a portal for public records.
- [The publication page every portal needs](../../operations/publication-page.md): add the page your search results link to.
- [Page history and the media library](../../operations/page-history-and-media-library.md): restore a version, or put an image on a page.
