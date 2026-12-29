# portal-public-catalogue Specification

**Status**: implemented
**Scope**: portaliq
**OpenSpec changes**:

- [portal-public-catalogue](../../changes/archive/2026-11-29-portal-public-catalogue/) _(archived 2026-11-29)_

## Purpose

What a visitor finds on a portal without signing in: the portal's own public news and every installed app's public index, searched, filtered and paged.

## Requirements

### Requirement: An app may offer a portal an index of its public things

An app MAY implement `getPublicIndex(string $portal): array`. Portaliq MUST hold every answer to `{id, type, kind, title, summary?, date?, endDate?, dateLabel?, meta?, facets?, note?, noteTone?, href?, badge?}`: an entry without an id, a lower-camel `type`, a `kind` or a `title` MUST be dropped; markup MUST be stripped and lengths capped; a date that does not parse, an `href` that is not a site path or an http(s) address, and any other key MUST be dropped. An app that fails MUST add nothing while the rest still count. `getPublicIndex` MUST NOT be accepted as a manifest provider name.

#### Scenario: A script link never reaches a visitor
- GIVEN an app item with `href: "javascript:alert(1)"` and an unknown key `secret`
- WHEN the catalogue gathers it
- THEN the item has neither an `href` nor a `secret`
- @e2e exclude covered by PublicCatalogueTest::testAnAppAnswerIsHeldToItsShape (phpunit: an item with `href: javascript:alert(1)` and an unknown key `secret` comes out with neither)

### Requirement: A visitor may search and filter a portal's public catalogue

`GET /api/content/catalogue` MUST answer, for the resolved portal, one page of its public news and every app's index for that portal, after the portal's sign-in modes allow it (a portal without `public` answers only a session that meets its trust; an unknown portal is the shared 404). Every word of `search` MUST occur in an item's title, kind, summary or meta, case and accents ignored. `types` MUST keep only those types. `filters` MUST keep the items that hold one of the chosen values of every chosen facet. Each facet MUST be returned with each value's count among the items that match every OTHER facet's choice. `upcoming` MUST keep only items whose (end) date is today or later. The answer MUST carry `items`, `total`, `page`, `pages` and `facets`, at most 50 items a page.

#### Scenario: The academy's courses by start month
- GIVEN three courses, two starting in November 2026
- WHEN a visitor chooses "Start in: November 2026"
- THEN two courses are returned and the "Start in" facet still counts October
- @e2e exclude covered by PublicCatalogueTest::testAQueryFiltersByWordsTypeAndFacetsWithCountsFromTheOtherFacets (phpunit: choosing "Start in: November 2026" returns the two November courses, and the facet counts as if its own choice were not made)

#### Scenario: A closed portal refuses a visitor
- GIVEN a portal whose sign-in modes are only `digid`
- WHEN a visitor without a session asks its catalogue
- THEN the answer is 401
- @e2e exclude covered by PublicCatalogueTest::testTheEndpointAnswersAVisitorOfAPublicPortalAndRefusesOneThatIsNot (phpunit)

### Requirement: A catalogue may filter by kind and by audience

The catalogue query MUST accept a label for a facet by kind and a label for a facet by audience. With
a kind label every item MUST carry that facet with its kind, a news item with the word the block
gives for news. With an audience label every news item that names its audience MUST carry that facet
with it. A facet label an item already declares MUST stay as declared. Without labels nothing is
added.

#### Scenario: "Soort" and "Voor wie" on De Wilgenboom's news
@e2e exclude PHPUnit: PublicCatalogueTest; live check on :8092 in the PR
- GIVEN two public news items for "hele school" and "groep 7"
- WHEN the block asks for `{"kind": "Soort", "news": "Nieuws", "audience": "Voor wie"}`
- THEN the answer's facets hold "Soort" with "Nieuws (2)" and "Voor wie" with "hele school" and "groep 7"
- AND choosing "Soort: Nieuws" leaves only the news
