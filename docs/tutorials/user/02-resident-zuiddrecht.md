---
sidebar_position: 2
title: Arrange your affairs on the municipality's site
description: A resident of the demo municipality Zuiddrecht finds a task, follows a case, reads a message and sees their permits, on the site portaliq serves
---

# Arrange your affairs on the municipality's site

A resident uses the public site of their municipality, and the own area behind it, "Mijn Zuiddrecht". This tutorial follows Sanne de Vries, a resident of the demo municipality Zuiddrecht, through the pages she uses most.

## Goal

By the end you have seen the public home page, signed in, found what the municipality still needs from you, followed one case, read one message, found your parking permits and filled in a form.

## Prerequisites

- portaliq, OpenRegister and dossiq on the instance; thematiq for the house style.
- The Zuiddrecht example site and example set installed, and the demo sign-in switched on. [Example site Zuiddrecht](../../Installation/example-site-zuiddrecht.md) has the commands.

## Steps

### 1. Open the site

Open `/index.php/apps/portaliq/site?portal=zuiddrecht`. The home page has the tasks under "Direct regelen", the "Online melden" and "Liever bellen?" blocks side by side, the news, and in the right-hand column "Mijn Zuiddrecht", the live publication counts in "Openbare informatie" and the shared block "Contact en openingstijden".

![The home page of the demo municipality Zuiddrecht](/screenshots/tutorials/user/resident-01-home.png)

### 2. Sign in and open Mijn overzicht

Choose "Mijn Zuiddrecht" and sign in. On the demo, the card "Sanne" signs you in with one click. Mijn overzicht greets you, puts what you still have to do on top ("Stuur de bouwtekening van uw dakkapel" with "Document toevoegen"), shows your open cases as folders with their step and status, and your newest messages.

![Mijn overzicht: the task on top, the open cases and the new messages](/screenshots/tutorials/user/resident-02-mijn-overzicht.png)

### 3. See all your cases

"Mijn zaken" in the menu lists every case, open and closed.

![Mijn zaken](/screenshots/tutorials/user/resident-03-mijn-zaken.png)

### 4. Open one case

A case opens on its own address, so a reload or a shared link reopens it. The page says what the municipality still needs, where the request stands ("Waar staat uw aanvraag?"), your tasks on this case, its details, its documents with "Document toevoegen", and what happened so far.

![A case page: the task banner, the steps, the details and the documents](/screenshots/tutorials/user/resident-04-case.png)

### 5. Read a message and reply

Open a message from Mijn overzicht or from "Berichten". The page says when it was received and from whom, shows its attachments under "Bijlagen", and holds the reply form on the page ("Reageren op dit bericht"). When the message names its case, "Naar uw zaak" opens it.

![One message, with its attachment and the reply form](/screenshots/tutorials/user/resident-05-message.png)

### 6. Find your permits under a theme

Under "Thema's", "Parkeren" collects what belongs together: what you can arrange ("Kenteken wijzigen") and your parking permits with how long they are valid.

![The theme page Parkeren with the resident's permits](/screenshots/tutorials/user/resident-08-parkeren.png)

### 7. Apply for something with a form

A form opens on its own page. Signed in, it starts with the questions: "Buurtfeest aanvragen" asks in three steps about the party, where and who, then lets you check and send. "Opslaan en later verdergaan" keeps your answers for later. What you send becomes a case under "Mijn zaken".

![The Buurtfeest form, step 1 of 3, as Sanne](/screenshots/tutorials/user/resident-06-buurtfeest-form.png)

Some forms do not need you to sign in, such as "Woo-verzoek indienen". Without signing in, the form first asks how you want to go on. With DigiD, your details are filled in and the request shows up in Mijn zaken. Without, you fill in everything yourself and hear back by e-mail.

![The start of the Woo form: sign in with DigiD or go on without](/screenshots/tutorials/user/resident-07-woo-start.png)

"Start" opens the questions.

![The Woo form's questions](/screenshots/tutorials/user/resident-07-woo-form.png)

### 8. Dark mode

A visitor whose browser or system prefers dark sees the house style's dark variant, when the theme app ships one for the set.

![The waste page in dark mode](/screenshots/tutorials/user/resident-09-dark-mode.png)

### 9. Look up public information

"Woo-publicaties" in the main menu searches what the municipality published: decisions, reports and contracts. You do not have to sign in.

![Woo search with one result](/screenshots/tutorials/user/resident-10-woo-search.png)

Open a publication for its documents. "Alle gegevens" at the bottom lists every property the publication was stored with, also the ones the page does not put in words.

![A publication with its documents and Alle gegevens](/screenshots/tutorials/user/resident-11-publication.png)

## Verification

- The home page shows "Online melden" and "Liever bellen?" side by side, and "Contact en openingstijden" in the right-hand column.
- After signing in, Mijn overzicht names you and lists your open cases.
- A case page reloads on the same case.
- A form you send shows up as a case under "Mijn zaken".

## Common issues

| Symptom | Fix |
|---|---|
| The own area is empty after signing in | The example set is not installed; see the prerequisites. |
| "Openbare informatie" is missing on the home page | OpenCatalogi is not installed, or holds no published Woo publications. |
| The site shows without its house style | thematiq is not installed, or does not offer the set `zuiddrecht`. |
| A form page says "Dit formulier bestaat niet (meer)" | The form's binding is not published on this instance. |

## Reference

- [Example site Zuiddrecht](../../Installation/example-site-zuiddrecht.md)
- The screenshots come from `tests/e2e/docs-screenshots.spec.ts` (project `docs-capture`).
