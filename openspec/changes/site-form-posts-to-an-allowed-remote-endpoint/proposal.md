# A site form may post to an allowed remote endpoint

## Why

Zuiddrecht's demo password should leave its public login page. Visitors ask for access with a short form instead, and the lead is created in pipelinq on Conduction's own instance. The site cannot post there from the browser: its Content-Security-Policy keeps every call on its own origin (portaliq#5729). Portaliq must post for the visitor, server side, and only to an instance the operator allowed.

## What changes

- A form destination may name a remote instance: `{"remote": "<name>", "endpoint": "/index.php/apps/..."}`.
- The administrator keeps the list of allowed remotes (name to https base address) in portaliq's app config, never in a site definition.
- Portaliq posts the mapped answers to the remote with Nextcloud's HTTP client, a fresh Idempotency-Key and a short timeout. The remote's answer is the visitor's answer, as for a local endpoint (REQ-LFE-002).
- A remote that is not on the list is refused, and nothing is posted.
- Zuiddrecht gets the page "Toegang tot de demo aanvragen" with the form, linked from the home page and the sign-in page.

Amends landing-page-provisioning (REQ-LFE-001) and the site forms. Story: ConductionNL/portaliq#6049.
