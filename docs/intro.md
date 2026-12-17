---
sidebar_position: 1
description: Portaliq is the external portal on Nextcloud for your clients, residents and suppliers. They sign in once and see and act on their own records from every app, read through OpenRegister.
---

# Portaliq

Portaliq is the external portal on Nextcloud. Your clients, residents and
suppliers sign in once. Then they see their own cases, messages and details
from every app you run, and act on them. Your staff keep working inside
Nextcloud.

## What portaliq does

- **One portal for every app.** Apps do not build their own portal. Each app
  registers its portal contribution, and portaliq shows it. The data comes
  through OpenRegister, so the portal only shows what the signed-in person may
  see.
- **Signing in.** People sign in with DigiD, eHerkenning or eIDAS through
  integriq, or with an account you issue. See
  [signing in through integriq](operations/signing-in-through-integriq.md) and
  [accounts, invitations and registration](operations/staff-accounts-and-registration.md).
- **Their own affairs.** A signed-in person sees [their cases](operations/my-cases.md),
  [replies to messages](operations/reply-to-a-message.md),
  [checks their registered details](operations/my-registered-details.md) and
  [signs documents](operations/signing-a-document.md).
- **Public pages and forms.** You build the public site in the page editor:
  subject pages, a publication page, forms with conditional questions, file
  fields and payments.
- **Your own look.** Each portal gets its own house style, pages and domain.
  One Nextcloud can run [portals for several organisations](operations/portals-per-organisation.md).

Portaliq has two faces. The public site is a separate renderer built on the NL
Design System, served at `/site`. The admin side runs inside Nextcloud, where
you manage portals, pages and contributions.

## Where to start

- **Using a portal?** The [user guide](/docs/category/user-guide) shows how a
  resident arranges their affairs and how staff answer them.
- **Setting up a portal?** The [admin guide](/docs/category/admin-guide) covers
  the settings. Then follow
  [build a portal page in the editor](tutorials/admin/02-build-a-page-in-the-editor.md)
  and [build a Woo portal with OpenCatalogi](tutorials/admin/03-build-a-woo-portal.md).
- **Running portaliq?** The operations pages explain each feature for the
  people who configure and support it, starting with
  [which apps contribute to the portal](operations/contributing-apps.md).
- **Trying it out?** [Run a local demo](Installation/demo-environment.md) or
  install one of the example sites.

## Install

Portaliq needs [OpenRegister](https://github.com/ConductionNL/openregister).
Install that first, then build portaliq from source:

```bash
cd /var/www/html/custom_apps
git clone https://github.com/ConductionNL/portaliq.git portaliq
cd portaliq
npm install && npm run build
php occ app:enable portaliq
```

Portaliq is free and open source under the EUPL-1.2 licence. For support,
contact support@conduction.nl.
