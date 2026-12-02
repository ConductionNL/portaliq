---
sidebar_position: 1
title: Use the site as a resident
description: Find your way on a portaliq site, sign in, follow your cases, read your messages and look up public information
---

# Use the site as a resident

This guide walks through a portaliq site as a resident sees it. The pictures come from Zuiddrecht, a demo municipality that does not exist. Your own municipality's site looks different, but works the same way.

## Goal

At the end you know where to find your cases, your messages and the things you can arrange online.

## Prerequisites

- To follow along on a test instance: the Zuiddrecht example site and example set, and the one-click demo sign-in. [Install the Zuiddrecht example site](../../Installation/example-site-zuiddrecht.md) explains all three.
- On a real site you sign in with DigiD. Nothing else is needed.

## Steps

### 1. Start on the home page

The home page leads with the question "Wat wilt u regelen?". Search for a subject, or pick one of the tasks under "Direct regelen". News and public information sit below it.

![The Zuiddrecht home page](/screenshots/tutorials/resident/01-home.png)

### 2. Sign in

Press the button with the site's name for your own area, here "Mijn Zuiddrecht". You choose how to sign in: DigiD as a resident, eHerkenning for a company. A demo instance also shows one card per example resident.

![The sign-in page](/screenshots/tutorials/resident/02-sign-in.png)

### 3. Read your overview

After signing in you land on your overview. It greets you by name. It shows what you still have to do, what you can arrange and your running cases. The menu on the left holds everything else: messages, conversations, your themes, your cases and your details.

![Sanne's overview](/screenshots/tutorials/resident/03-my-overview.png)

### 4. Follow your cases

"Mijn zaken" lists your cases. Running cases come first, finished ones after.

![Mijn zaken](/screenshots/tutorials/resident/04-my-cases.png)

Open a case to see where it stands. The steps show what happened and what comes next. Below them you find your tasks for this case and its details.

![One case with its steps](/screenshots/tutorials/resident/05-case-page.png)

### 5. Read a message

"Berichten" holds what the municipality sent you. Open one to read it whole. A message about a case links to that case, and you can reply to it.

![One message](/screenshots/tutorials/resident/06-message.png)

### 6. Use a theme page

A theme brings everything about one subject together. "Parkeren" shows what you can arrange, your parking cases and your permits on one page.

![The Parkeren theme page](/screenshots/tutorials/resident/07-theme-parking.png)

### 7. Send a request

A request form, such as "Buurtfeest aanvragen" or "Woo-verzoek indienen", opens from the home page, a theme page or the overview. Fill it in step by step and check your answers before you send. The request then shows under "Mijn zaken".

### 8. Look up public information

"Woo-publicaties" searches what the municipality published: decisions, reports and contracts. You do not have to sign in.

![Public information](/screenshots/tutorials/resident/10-public-information.png)

Open a publication for its documents. "Alle gegevens" at the bottom lists every property it was stored with.

![A publication with all its details](/screenshots/tutorials/resident/11-publication-all-details.png)

### 9. Light or dark

Does your device prefer a dark screen? The site follows it, when its house style has a dark version.

![The home page in dark mode](/screenshots/tutorials/resident/12-home-dark.png)

## Verification

You see your own name in the header, your cases under "Mijn zaken" and your messages under "Berichten".

## Common issues

| Symptom | Fix |
|---|---|
| "Mijn Zuiddrecht" shows no sign-in cards | The portal has no sign-in broker yet. See [Signing in through integriq](../../operations/signing-in-through-integriq.md). |
| The overview is empty after signing in | The account has no cases or messages. On a demo, install the example set. |
| A form says "Dit formulier bestaat niet (meer)" | The form is not published on this portal. Ask the site's editor. |

## Reference

- [Install the Zuiddrecht example site](../../Installation/example-site-zuiddrecht.md)
- The pictures are made by `tests/e2e/docs-screenshots.spec.ts`, resident track.
