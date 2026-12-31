## ADDED Requirements

### Requirement: Example site news is dated relative to the day it is read

An example site's news items SHALL be able to declare their dates as `{{date:N}}` or `{{datetime:N HH:MM}}`, where N is a number of days before (negative) or after (positive) the day the declaration is read, in the Europe/Amsterdam time zone. The catalogue MUST resolve them before the site is installed, and MUST keep any other text unchanged.

#### Scenario: News stays current

- **GIVEN** the Zuiddrecht example site, whose news is dated 21, 14, 7 and 3 days back
- **WHEN** the catalogue hands out the site on any day
- **THEN** the news items are published on the days 21, 14, 7 and 3 days before that day
- **AND** no placeholder is left in the news

@e2e exclude no screen of its own; proven by tests/Unit/Service/ExampleSite/ExampleSiteRelativeDatesTest.php::testZuiddrechtNewsIsDatedRelativeToTheDay (phpunit)

#### Scenario: Text that only looks like a placeholder stays

- **GIVEN** a value that holds a placeholder inside a longer text, or a moment without a time
- **WHEN** the catalogue resolves the news
- **THEN** that value is kept as written

@e2e exclude no screen of its own; proven by tests/Unit/Service/ExampleSite/ExampleSiteRelativeDatesTest.php::testOnlyExactPlaceholdersAreReplacedAtAnyDepth (phpunit)

### Requirement: A site notice is a full-width bar

A notice the public site shows above every page (a `portalNotice` with the `site` surface) SHALL be drawn as a bar across the full width with its text in the page's container, the same style as the board's banner (portaliq/Home). It MUST NOT be drawn as a boxed alert card stacked above the page's own banner.

#### Scenario: The closure notice is a full-width bar

- **GIVEN** the Zuiddrecht site with the closure notice running
- **WHEN** a visitor opens a page
- **THEN** the notice is a bar from the left edge to the right edge of the page, with its text and close button in the page's container
- **AND** it is not a boxed alert card

@e2e tests/e2e/operate-maintenance-notice.spec.ts "visitors read the maintenance notice, and an expired or draft one is gone"
