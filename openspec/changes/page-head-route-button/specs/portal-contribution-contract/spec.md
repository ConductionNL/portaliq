## ADDED Requirements

### Requirement: A page head button may open a page of the site

A button of `pageHeads` `actions` MAY name a `route` instead of an `action`: a path of the site, one
slash first and no second, without a scheme, a colon or white space, at most 200 characters. The
shell MUST keep the route only on a button without an action and MUST leave out a button whose route
is not such a path. Pressing the button MUST open that page of the site, in the same tab, as the
site's own links do. A button that names both an action and a route opens its call to action.

#### Scenario: Board commonground/PtInvoices, Pakket wijzigen
- **GIVEN** Mijn commonground.nu's `shillinq:salesInvoices` head carries "Pakket wijzigen" with `route: /bestellen`, tone primary
- **WHEN** a client opens Facturen en contract
- **THEN** "Pakket wijzigen" stands beside the title as the primary button
- **WHEN** they press it
- **THEN** the order page "Bestellen of uitbreiden" opens

#### Scenario: A route off the site
- **GIVEN** a head button with `route: https://example.com` or `//example.com` and no action
- **THEN** the head draws no such button

@e2e exclude covered by tests/Unit/Service/Cms/PortalPageHeadsTest.php::testButtonWithoutActionOpensARouteOfTheSite (phpunit)
