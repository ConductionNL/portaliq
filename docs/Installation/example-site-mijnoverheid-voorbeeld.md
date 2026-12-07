---
title: Install the MijnOverheid (voorbeeld) example site
sidebar_label: MijnOverheid (voorbeeld) example site
description: Put the citizen portal of the ministry example on your instance with one command
---

# Install the MijnOverheid (voorbeeld) example site

The ministry example (the Ministerie van Voorbeeldzaken, a ministry that does not exist) has a citizen portal modelled on mijn.overheid.nl. Every page says it is an example: it is no website of the Rijksoverheid, the crown is a mark of its own, and every person, organisation and case in it is made up.

## What you need

- Portaliq and OpenRegister, both enabled.
- The theme app (thematiq) with the `rijkshuisstijl` set. Without it the site installs and shows without its house style; the command says so.

## Install

```bash
occ portaliq:example-site:install mijnoverheid-voorbeeld
```

You get one portal, five menus (the main menu and the four footer columns) and eight pages: the start page, connected organisations, contact, frequently asked questions, about this site, the privacy statement, accessibility and the Woo request form. Open the site at `/index.php/apps/portaliq/site?portal=mijnoverheid-voorbeeld`. You do not have to sign in.

The command only writes what is missing, like the [Zuiddrecht example site](example-site-zuiddrecht.md).

## The Woo request form

`/woo-verzoek-indienen` holds the Woo request form of board rijkshuisstijl/PtForm: an introduction ("Voordat u begint"), then the organisation the request goes to as cards, what the request is about, an e-mail address, and a check of the answers with the truth and privacy statements. The form and its binding come with the ministry example set (`occ openregister:example-set:install voorbeeldzaken`), after the site; they need Buildiq for the form and Dossiq's case type `woo-verzoek`. A sent request becomes a case under Lopende zaken. The connected organisations page links to it. The English page places the same form in English (the binding's `translations.en`), with a help line.

## Signing in

The start page shows "Inloggen met DigiD" with the note that no real DigiD is used. On a demo, the example set of the ministry installs the example residents, and `occ config:app:set portaliq example_resident_demo_login --value=yes` puts a one-click card per resident on the sign-in page.

Once a resident is signed in, the bar under the header holds their own menu, as board rijkshuisstijl/PtHeader draws it: Overzicht, Berichtenbox with the number of unread messages, Lopende zaken, Uw gegevens and Instellingen. The portal asks for this with `residentMenu.inHeader`; the own pages then have no menu column beside them, so every link is on the page once.
