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

You get one portal, five menus (the main menu and the four footer columns) and seven pages: the start page, connected organisations, contact, frequently asked questions, about this site, the privacy statement and accessibility. Open the site at `/index.php/apps/portaliq/site?portal=mijnoverheid-voorbeeld`. You do not have to sign in.

The command only writes what is missing, like the [Zuiddrecht example site](example-site-zuiddrecht.md).

## Signing in

The start page shows "Inloggen met DigiD" with the note that no real DigiD is used. On a demo, the example set of the ministry installs the example residents, and `occ config:app:set portaliq example_resident_demo_login --value=yes` puts a one-click card per resident on the sign-in page.
