# Page head button from a row field

## Why

Board conduction/PtEnvironment draws "Open de omgeving" beside the title "Je omgeving": a primary
button that opens the client's own Nextcloud at its host (zuiddrecht.conduction.cloud). A page head
button (`pageHeads` `actions`) could only open a call to action of the page or a route of the site,
so the address of the visitor's own environment had nowhere to come from.

## What changes

- A page head button MAY name `linkField` instead of `action` or `route`: a field of the visitor's
  first own row of the head's `rows` (the rows a filled title or lede already reads). The server
  keeps only a plain field name; an `action` or `route` on the same button wins.
- The site turns the field's value into an address: a bare host name opens as
  `https://<host>/`, an https address opens as it is, anything else (another scheme, a path without
  a host, credentials in the address) gives no address. A link button without an address is left
  out, so a visitor without the row never sees a dead button.
- The button opens its address in a new tab (`noopener,noreferrer`), in the shell's head and in a
  page that draws its own list head.

Not in this change: the mijn-conduction site config. Once portaliq#5061 (PtEnvironment head and
facts, which adds `rows` to the `stackiq:clientEnvironments` head) is merged, the head gets
`{ "linkField": "host", "label": "Open de omgeving", "labels": { "en": "Open the environment" },
"icon": "OpenInNew" }` before "Vraag een app aan".

Portal-level field this needs on an installed portal: `pageHeads`.
