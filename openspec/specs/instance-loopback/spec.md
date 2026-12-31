# instance-loopback Specification

## Purpose
TBD - created by archiving change instance-loopback-self-calls. Update Purpose after archive.

## Requirements

### Requirement: Every call to this instance goes through one loopback service

Every server-to-server request portaliq sends to its own Nextcloud instance MUST go through `InstanceLoopback`. This covers the task gateway (list, detail, complete, create), the endpoint-action forwarder and the availability probe. A caller MUST pass a path on this instance, never a full URL. The service MUST keep the caller's headers and MUST NOT add credentials of its own.

#### Scenario: The task list loads behind a port mapping
- GIVEN the instance's public address is `http://localhost:8090` and nothing listens on 8090 inside the server
- WHEN a signed-in resident opens "Mijn taken"
- THEN the task list loads from openregister through the loopback
- AND the request carries the `X-Portal-Subject` assertion and no Authorization header
- @e2e exclude pinned by `PortalTaskGatewayTest::testAnUnreachablePublicAddressFallsBackToTheLoopback`; the live check on :8090 without the Apache workaround follows the merge

#### Scenario: An endpoint action uses the same path
- GIVEN an action declares an instance-local endpoint
- WHEN the resident runs it
- THEN the forwarder hands the endpoint path and method to `InstanceLoopback`
- @e2e exclude covered by PortalActionForwarderTest::testTheForwardGoesThroughTheInstanceLoopback (phpunit)

#### Scenario: The availability probe does not report a reachable portal down
- GIVEN the public address does not answer from inside the server
- WHEN the probe checks a portal
- THEN it reaches the site and the health check on the loopback and reports the portal available
- @e2e exclude pinned by `AvailabilityProbeTest::testAnUnreachablePublicAddressStillProbesThroughTheLoopback` (phpunit)

### Requirement: A transport failure on the absolute URL is retried on the addresses this server answers on

Without a configured address the service MUST call the absolute URL first. When that call fails before a connection exists (cURL 5, 6, 7, 35, or 28 with no connection made), the service MUST retry with the same path and query and the original `Host` header on, in order: the address and port the web server took the current request on (`SERVER_ADDR`, `SERVER_PORT`), `127.0.0.1` on that port, the origin of `overwrite.cli.url`, and `http://127.0.0.1`, leaving out the absolute URL's own origin and duplicates. It MUST move to the next address only after a connect-phase failure. It MUST log the fallback once at info naming the address that answered, keep that address for the rest of the request, and never remember it across requests. When no address answers, it MUST log one warning naming every failure and surface the first failure.

#### Scenario: A web server on 8080 next to PHP-FPM
- GIVEN the absolute URL does not answer from inside the server and nothing listens on port 80
- AND the web server took the request on `10.1.2.3:8080`
- WHEN portaliq calls its own instance
- THEN it calls `http://10.1.2.3:8080` with the same path and the original `Host`
- AND the next call in the same request goes there directly
- @e2e exclude pinned by `InstanceLoopbackTest::testTheAddressPhpWasReachedOnIsTriedFirstAndKept` and `LoopbackOriginsTest::testAWebRequestTriesTheServerAddressFirst`

#### Scenario: One retry with the original Host
- GIVEN the absolute URL fails with cURL error 7 and PHP was not reached through a web server
- WHEN portaliq calls its own instance
- THEN it calls `http://127.0.0.1` with the same path and `Host: localhost:8090`
- @e2e exclude pinned by `InstanceLoopbackTest::testATransportFailureIsRetriedOnceOnTheLoopbackWithTheOriginalHost` and `LoopbackOriginsTest::testWithoutAWebServerOnlyTheConfiguredAndLocalOriginsRemain`

#### Scenario: No address answers
- GIVEN neither the absolute URL nor any loopback address answers
- WHEN portaliq calls its own instance
- THEN one warning names every failure and the caller sees the first failure
- @e2e exclude pinned by `InstanceLoopbackTest::testEveryOriginIsTriedAndNamedWhenNoneAnswers` and `::testWhenBothFailTheOriginalFailureSurfacesWithAWarning`

#### Scenario: A loopback address that connected is not followed by another
- GIVEN a loopback address connected and then timed out
- WHEN portaliq completes a task
- THEN no further address is tried and the completion is not sent again
- @e2e exclude pinned by `InstanceLoopbackTest::testAnOriginThatTimedOutAfterConnectingEndsTheRetries` (phpunit)

### Requirement: A real HTTP answer is never retried

Any HTTP response, whatever its status, MUST be returned as it is. A failure that carries a response MUST NOT be retried. A timeout after the connection was made MUST NOT be retried, because the request may already have been applied.

#### Scenario: A 502 comes back as a 502
- GIVEN the absolute URL answers 401, 404, 500 or 502
- WHEN portaliq calls its own instance
- THEN that answer is returned and no second request is sent
- @e2e exclude pinned by `InstanceLoopbackTest::testAnHttpErrorStatusIsNeverRetried` and `::testAFailureCarryingAResponseIsNeverRetried`

#### Scenario: A slow answer is not sent twice
- GIVEN the connection was made and the answer timed out
- WHEN portaliq completes a task
- THEN the completion is not sent again
- @e2e exclude covered by InstanceLoopbackTest::testOnlyATimeoutBeforeTheConnectionIsRetried (phpunit)

### Requirement: An administrator can name the internal address

An administrator MAY set `internal_base_url` in the app config, in the admin settings or with occ. A valid value is an http or https address with a host, an optional port and an optional plain path (the web root). It MUST NOT carry credentials, a query, a fragment, percent-encoding, backslashes, whitespace, or `.` or `..` segments. A valid address MUST win over the absolute URL, carry the original `Host` header, and MUST NOT fall back to the loopback. The admin settings MUST refuse an invalid address and keep the stored one. An invalid stored value MUST be ignored with one warning per request.

#### Scenario: The configured address wins
- GIVEN `internal_base_url` is `http://nextcloud-app:8080`
- WHEN portaliq calls its own instance
- THEN it calls `http://nextcloud-app:8080` with the same path and the public `Host`
- @e2e exclude pinned by `InstanceLoopbackTest::testAConfiguredInternalBaseUrlWins` and `::testAConfiguredBaseUrlReplacesTheWebRoot`

#### Scenario: An invalid address is refused
- GIVEN an administrator enters `http://user:pw@evil/../x`
- WHEN they save it
- THEN the settings answer that it was refused and the stored address stays
- @e2e exclude pinned by `InternalBaseUrlTest::testTheAdminSettingsStoreAndShowTheAddress`, `::testStoreValidatesFirst`, `::testAnInvalidStoredValueIsIgnoredWithOneWarning` and `InstanceLoopbackTest::testAnInvalidConfiguredUrlIsIgnoredWithAWarning`

### Requirement: An app path reaches the app with and without pretty URLs
A bare app path (`/apps/<app>/...`) that portaliq sends to its own instance SHALL go through `/index.php` when the instance has no pretty URLs, and travel unchanged when it has them. A path that already names `index.php`, or names no app, is never changed. (portaliq#5668)

#### Scenario: Forward on an instance without pretty URLs
- GIVEN a Nextcloud whose front controller is not active (its route URLs carry `/index.php/`)
- WHEN the portal forwards an action to `/apps/keepiq/api/portal/handovers`
- THEN the request goes to `/index.php/apps/keepiq/api/portal/handovers`
- @e2e exclude pinned by `InstanceLoopbackTest::testABareAppPathGoesThroughIndexPhpWithoutPrettyUrls` and `::testAPathWithIndexPhpOrNoAppIsNotPrefixed`

#### Scenario: Forward on an instance with pretty URLs
- GIVEN a Nextcloud whose front controller is active
- WHEN the portal forwards the same action
- THEN the request goes to `/apps/keepiq/api/portal/handovers` as before
- @e2e exclude pinned by `InstanceLoopbackTest::testABareAppPathStaysWithPrettyUrls`
