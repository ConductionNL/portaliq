---
sidebar_position: 2
title: Build a portal page in the editor
description: Place NL Design System widgets on a portal page, arrange them on the 12-column grid, set their content, and publish, in the designer or on the portal itself
---

# Build a portal page in the editor

You build a portal page by placing widgets on a grid of 12 columns. You do it in the page designer in Nextcloud, or on the portal itself. Both use the same editor, so what you learn here works in both places.

The screens in this tutorial show the Dutch interface. Where a label differs from the English one, the Dutch label follows in brackets.

## Goal

By the end you have placed widgets on a page, moved and resized them, filled in their content, saved a draft and published the page.

## Prerequisites

- Portaliq and OpenRegister installed and enabled.
- A portal with at least one page. An instance administrator creates the portal; see [Build a Woo portal with OpenCatalogi](./03-build-a-woo-portal.md), step 1.
- You may edit pages. Administrators always may. Anyone else needs to be in a page editor group, see below.

## Who may edit

An administrator chooses the page editor groups in **Administration settings**, **Portaliq**, tab **General**, section **Page editors**. Members of those groups may create, change and delete portal pages. They also get the editing control on the portal itself. With no groups chosen, only administrators may edit pages.

The setting is enforced where pages are stored, in OpenRegister. A save by someone outside these groups is refused there, whatever screen it comes from.

An organisation's own portal administrators (the portal's `adminGroups`) may also open the editor on that portal. [Portals per organisation](../../operations/portals-per-organisation.md) explains that setup.

Creating a portal is not an editor's job. Only an instance administrator provisions a portal.

## Steps

### 1. Open the designer

1. Open Portaliq and choose **Portals**.
2. Open your portal and go to the **Pages** tab (Pagina's).
3. Open the page by its title.
4. Open the **Layout** tab, or choose **Edit layout** in the page header. That opens the designer on its own, at `/pages/<page id>/layout`.

![The Pages tab of a portal, with the home page and the publication page](/screenshots/tutorials/admin/editor-01-portal-pages.png)

An empty page says "This page has no widgets yet. Add one to start."

<!-- IMAGE: the designer on an empty page, with the toolbar (Add block, Undo, Redo, Media, Save draft, Publish, History) and the empty canvas -->

A page written in markdown is not a grid. The designer shows its text as it is and offers no grid actions. You change that text in the page details.

### 2. Add widgets from the palette

Choose **Add block**. The palette opens beside the page, not over it, so the grid stays in reach.

The palette groups its widgets under Inhoud, Navigatie, Formulieren, Terugkoppeling, Mijn omgeving and Opmaak. Most are NL Design System components, such as Kop (heading), Tekst (paragraph) and Lijst met links (link list). App blocks such as **Federatief zoeken** (`federatedSearch`) sit under Overig.

Type in **Search widgets** to narrow the list. The search matches the Dutch label, common synonyms, the NL Design System name and the widget key. So "kop", "heading" and "nlHeading" all find the heading. The count under the field says how many widgets match.

<!-- IMAGE: the palette open beside the canvas, with "kop" typed in the search and the Kop tile visible -->

There are two ways to place a widget:

- **Drag** a tile onto the page. It lands in the cell under your pointer. A drop near the right edge lands in the last columns.
- **Choose** a tile with a click, or tab to it and press Enter. The widget is placed below everything already on the page, and the palette closes.

Both ways add one undo step and select the new widget.

Widgets that a published page will not show are listed last, under "Niet op een openbare pagina", with the reason on each tile. You can still place one. On the canvas it shows "This widget is not shown on a public page."

The palette closes with **Close** or Escape, and focus goes back to the button that opened it.

### 3. Move and resize on the grid

The page is 12 columns wide. Each widget shows its width in its title bar, such as "6 kolommen" or "over de hele breedte".

- **Move** a widget by dragging its title bar. Other widgets make room.
- **Resize** it by dragging its lower right corner.
- **With the keyboard**, tab to a widget and move it with the arrow keys. Press Enter or Space to select it.

To remove a widget, choose ✕ in its title bar.

<!-- IMAGE: the canvas with a heading, a text, the search block and a link list arranged side by side, one of them selected -->

### 4. Set a widget's content in the inspector

Select a widget. The inspector on the right shows its settings. What you see depends on the widget:

- **Fields**, for most NL Design System widgets. A heading has Tekst and Niveau 1 tot 6. A text has Tekst and Groter, als inleiding. The markdown text block gets a toolbar, so you need no markdown syntax.
- **A shared form**, for widgets that also live on Nextcloud dashboards. It is the same form those dashboards use.
- **Settings (JSON)**, for a widget that describes no fields. Type valid JSON; the inspector says when it is not.

The canvas previews each widget the way the public page renders it.

<!-- IMAGE: the inspector with the Kop widget selected and its Tekst field filled in -->

### 5. Undo and redo

Use **Undo** (Ctrl+Z) and **Redo** (Ctrl+Shift+Z or Ctrl+Y). The shortcuts work outside text fields. Undo covers adding, removing, moving, resizing and changing settings, up to 50 steps. Typing in one field counts as one step, so undo takes back the edit, not one letter.

### 6. Save a draft, then publish

- **Save draft** keeps your work without changing the live page. The page then shows "unpublished draft".
- **Publish** asks "Publish this page?" and shows the public address. After you confirm, the page is live and the draft is cleared.
- **Discard draft** throws the draft away. The live page stays as it was.

The designer says "Unsaved changes" while you have work that is not saved yet.

Two editors can work on one page. If someone else saved after you opened it, your save is refused and nothing is overwritten. Your work stays on screen; choose **Reload the page** to load their version.

<!-- IMAGE: the "Publish this page?" dialog with the page's public address -->

### 7. Go back to an earlier version

**History** lists the published versions of the page, newest first, with who published each one and when. **Restore this version** puts that version in the draft. Check it, then publish. [Page history and the media library](../../operations/page-history-and-media-library.md) has the details.

### 8. Edit on the portal itself

Signed in as a page editor, you see a pencil button on the portal: **Deze site bewerken**. A visitor who may not edit does not get it at all. Its menu offers:

- **Deze pagina bewerken**: edit this page in place.
- **In de beheeromgeving openen**: open the page in the designer.
- **Alle pagina's** and **Nieuwe pagina**: go to the pages in Nextcloud.

Editing in place shows the same grid, palette and inspector, in the portal's own house style. The toolbar has Add widget, Undo, Redo, Save draft, Publish, Discard draft and History. Two more panels help you look after the whole site:

- **Pages**: create a page (as a draft), rename, move or delete one.
- **Menu**: add, reorder and remove menu items, then **Save the menu**.

**Stop editing** leaves edit mode. With unsaved changes, it asks you to save the draft first or to stop and lose them.

<!-- IMAGE: a portal page in edit mode, with the editing toolbar above the grid -->

## Verification

- Open the page on the portal, or choose **View on the site** in the designer. The published widgets show in the order and widths you set.
- Reload the designer. The page no longer shows "unpublished draft".

## Common issues

| Symptom | Fix |
|---|---|
| Your save is refused, but not because of a newer version. | You are not in a page editor group. Ask an administrator to add your group under **Page editors**. |
| "The page changed since it was loaded." | Someone else saved in between. Choose **Reload the page**, then redo your change. |
| A widget shows "This widget is not shown on a public page." | Pick a widget from the public groups instead. |
| No **Add block** button works and the page shows its text. | It is a markdown page. Change its text in the page details. |
| A search result on your portal opens "Pagina niet gevonden". | The portal has no page at `/publicatie`. See [the publication page](../../operations/publication-page.md). |

## Next steps

- [Build a Woo portal with OpenCatalogi](./03-build-a-woo-portal.md): put the editor to work on a portal for public records.
- [The publication page every portal needs](../../operations/publication-page.md): add the page your search results link to.
- [Page history and the media library](../../operations/page-history-and-media-library.md): restore a version, or put an image on a page.
