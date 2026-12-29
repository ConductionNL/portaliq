## MODIFIED Requirements

### Requirement: A menu link to a site page carries the site's own address

A link in the header menu, the menu block, the footer or the legal row of a full-page sign-in that names a page of the site (a path starting with one `/`) MUST carry the address that opens that page in the site's addressing: the short address on a host that serves the site at its root, the long address with the portal and the route anywhere else. A click MUST still move to the route in place. A link to another site, a `mailto:` or a `tel:` address MUST stay as authored.

#### Scenario: The site under the app path
- GIVEN the site is served at `/index.php/apps/portaliq/site?portal=zuiddrecht`
- WHEN the header menu shows "Woo-publicaties" for `/zoeken`
- THEN its link is `/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2Fzoeken`
- @e2e exclude covered by tests/site-address.spec.mjs 'links are long addresses anywhere else, exactly as before' (node)

#### Scenario: The site on its own domain
- GIVEN the host serves the site at its root
- WHEN the header menu shows `/zoeken`
- THEN its link is `/zoeken` on that host
- @e2e exclude covered by tests/site-address.spec.mjs 'links are short addresses on a host that serves the site at its root' (node)

#### Scenario: The footer
- GIVEN the site is served under the app path
- WHEN the footer shows a column link, a legal link, its button or a contact link to a site page
- THEN each carries the long address, and a link to another site stays as authored

#### Scenario: The full-page sign-in's legal links
- GIVEN mijn-commonground is closed and served under the app path, and a visitor is signed out
- WHEN its sign-in shows the legal links "Toegankelijkheid" (`/toegankelijkheid`) and "Privacy" (`https://www.conduction.nl/privacy/`)
- THEN "Toegankelijkheid" carries the long address with `route=%2Ftoegankelijkheid`, and "Privacy" is `https://www.conduction.nl/privacy/` and opens in a new tab
