---
title: Install the Mijn Zuidwaard example site
sidebar_label: Mijn Zuidwaard example site
description: Put the customer portal of the business example on your instance with one command
---

# Install the Mijn Zuidwaard example site

The business example (Zuidwaard Installatietechniek, an installer of heat pumps and solar panels that does not exist) has a customer portal: Mijn Zuidwaard. A client follows the installation, the appointments, the messages and the invoices there. Every page says the company is an example, and every person, address and amount in it is made up.

## What you need

- Portaliq and OpenRegister, both enabled.
- The theme app (thematiq) with the `zuidwaard` set. Without it the site installs and shows without its house style; the command says so.

## Install

```bash
occ portaliq:example-site:install mijn-zuidwaard
```

You get one portal, three menus (the main menu and two footer columns) and 17 pages: the start page, heat pumps, solar panels, maintenance and faults, report a fault, request a quote, the maintenance contracts, the ISDE subsidy, frequently asked questions, about us, contact, about this website, accessibility, privacy, cookies, terms and working at Zuidwaard. Open the site at `/index.php/apps/portaliq/site?portal=mijn-zuidwaard`. You do not have to sign in.

The command only writes what is missing, like the [Zuiddrecht example site](example-site-zuiddrecht.md).

## Signing in

Install the site first, then the zuidwaard example set: `occ openregister:example-set:install zuidwaard`. Portaliq's part of it gives the example customer Wilma Brands a portal account. Install it after pipelinq and shillinq: her account points at her client in pipelinq and her debtor in shillinq, so once signed in she sees her heat pump project with its steps and visits (planninq) and her invoices (shillinq). With `occ config:app:set portaliq example_resident_demo_login --value=yes`, the sign-in page shows a one-click card for her.
