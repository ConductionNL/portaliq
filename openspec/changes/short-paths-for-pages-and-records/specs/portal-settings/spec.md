## ADDED Requirements

### Requirement: A record must open on a path of its page (REQ-SRH-006)

On a host that serves the site at its root, a detail page SHALL write a record's address as `/<page route>/<segment>`. The segment is the value of the property the page's detail configuration names in `pathProperty`, or the record's id when there is none. Opening that address SHALL show the same record, found by `pathProperty` first and by id second.

#### Scenario: A page opens on its path
@e2e exclude a root host needs the proxy rule of hydra#1005, which no test stack has; covered by tests/site-address.spec.mjs and tests/record-and-search-links.spec.mjs (node --test) and PortalPageControllerHostRootTest (PHPUnit)
- GIVEN the zuiddrecht site served at the root of its own host
- WHEN a visitor opens `https://zuiddrecht.nl/bestuur/besluiten`
- THEN the page with route `/bestuur/besluiten` renders, and every link the site writes on that host is a path, never `?route=`

#### Scenario: A record opens on its own path
@e2e exclude a root host needs the proxy rule of hydra#1005, which no test stack has; covered by tests/site-record-path.spec.mjs (record links, back link, segment) and the shell's existing parent-page fallback
- GIVEN a page whose records open in a detail view, such as `/bestuur/besluiten`
- WHEN the visitor opens a record
- THEN the address becomes `/bestuur/besluiten/<slug>`, or the record's id when it has no slug, and opening that address directly shows the same record

#### Scenario: Which property names a record is configuration
@e2e exclude covered by tests/site-record-path.spec.mjs (segmentOfEntry, recordIdOfSegment) and PublicRecordReaderTest (the slug list key)
- GIVEN a page's detail configuration
- WHEN it names `pathProperty: slug`
- THEN that property makes the path segment, and the record is found by it when the path is opened

#### Scenario: A slug past the list cap still opens its record
@e2e exclude covered by PublicRecordReaderTest::testARecordPastTheListCapStillOpensByItsSlugAndItsId (PHPUnit, the server reads the provider's whole list for a segment the 500 capped entries lack)
- GIVEN a records list with more than 500 entries and a page that names `pathProperty: slug`
- WHEN a visitor opens the short path of a record that is not among the first 500
- THEN the record is found on the server by its slug and shown, not "gone"

### Requirement: Old addresses must redirect to the short path on a root host (REQ-SRH-007)

On a host whose verified domain declares `servedAtRoot`, the server SHALL answer an address that carries `?route=` or `&record=` with a permanent redirect to the short path, keeping only `lang` from the query. A portal without such a host SHALL keep its long address.

#### Scenario: Old addresses redirect
@e2e exclude a redirect, pinned by SiteAddressingShortAddressTest and PortalPageControllerHostRootTest::testAnOldRouteAddressOnARootHostMovesToItsShortPath (PHPUnit)
- GIVEN an old address `/?route=%2Fbestuur%2Fbesluiten&record=<uuid>` or `/index.php/apps/portaliq/site?portal=zuiddrecht&route=...`
- WHEN it is opened on a host that serves the site at its root
- THEN the visitor gets a permanent redirect to the short path, and `lang` is kept

#### Scenario: The long address keeps working where there is no root host
@e2e exclude pinned by PortalPageControllerHostRootTest::testAnOldRouteAddressOnARootHostMovesToItsShortPath (the long address answers 200) and the existing site e2e suite, which runs on the long address
- GIVEN a portal without a host that serves it at the root
- WHEN its site is opened on `/index.php/apps/portaliq/site?portal=<slug>`
- THEN it works as today
