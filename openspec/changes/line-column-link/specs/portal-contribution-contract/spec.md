## ADDED Requirements

### Requirement: A line column may link each line to a page

A column of a field of lines (`format: lines`) MAY declare `render: link` with `href`, an address of at most 500 characters holding `{value}`, and `text`, a word of at most 200 characters. The normaliser MUST keep `href` only when it starts with `https://` and a host, or with a single `/` (a path on the portal's own host), and holds no whitespace; it MUST turn a link column without a usable `href` or `text` into a text column, and MUST turn a total that asks for `render: link` into text. On the detail card the site MUST draw the cell of a line whose value is a non-empty text or number as a link reading `text`, to `href` with `{value}` replaced by the URL-encoded value, and MUST draw no link for a line without a value. A portal's `texts` word a link column's `text` the same way as its `label`.

#### Scenario: Each app ends on a Details link to its page
- GIVEN stackiq's clientEnvironments declares the apps column `{field: appId, label: Actie, render: link, href: https://apps.nextcloud.com/apps/{value}, text: Details}`
- AND Zuiddrecht's environment lists Filinq with appId `filinq`
- WHEN a client opens the environment in Mijn Conduction
- THEN Filinq's row reads 'Details' under Actie, linking to https://apps.nextcloud.com/apps/filinq, as on board conduction/PtEnvironment 'Apps'
- @e2e exclude drawn through the real DetailCard component by tests/line-table.spec.mjs; the environment page's full render at 1440 and 390 is the board check of portaliq#5242

#### Scenario: An unsafe address never reaches the page
- GIVEN a collection declares a link column whose `href` is `javascript:alert({value})`, or `//elsewhere.example/{value}`
- WHEN the contribution is normalised and the card is drawn
- THEN the column reads as text and the card draws no link for it
- @e2e exclude backend normalising contract, covered by ColumnLinkNormaliserTest and tests/line-table.spec.mjs; no distinct UI flow
