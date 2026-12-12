## ADDED Requirements

### Requirement: An app may leave the organisation to the portal

An app that dispatches `PortalAccountProvisionRequestedEvent` with `nextcloudUid` and `portal` MAY
leave `organisation` empty. Portaliq MUST then use the organisation of the published portal with that
slug, read fresh before it refuses on the memoised portal list, and MUST provision the account under
the rules of "An app may provision an active account for a Nextcloud user". When no published portal
has the slug it MUST refuse as `unknown_portal`, and when that portal is bound to no organisation it
MUST refuse as `no_organisation`, writing nothing in both cases. An app that names the organisation
MUST be handled as before.

#### Scenario: A supplier contact gets an account on the supplier portal
@e2e exclude PHPUnit through the real event and listener: tests/Unit/Service/Identity/NextcloudAccountProvisionerTest.php::testWithoutAnOrganisationThePortalsIsTaken; no route reaches this path
- GIVEN the published portal `warmtepompacademie` of organisation `academie`, offering the `nextcloud` mode
- WHEN an app dispatches the event with a Nextcloud user id, that portal and no organisation
- THEN an active account in organisation `academie` is written and the event answers status `active`

#### Scenario: A portal that is unknown or bound to no organisation
@e2e exclude PHPUnit: tests/Unit/Service/Identity/NextcloudAccountProvisionerTest.php::testWithoutAnOrganisationAnUnboundPortalIsRefused
- GIVEN no published portal with slug `elders`, and a published portal bound to no organisation
- WHEN an app dispatches the event naming either portal and no organisation
- THEN it is refused as `unknown_portal` and `no_organisation` respectively, and nothing is written
