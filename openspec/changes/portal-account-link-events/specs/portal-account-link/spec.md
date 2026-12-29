## ADDED Requirements

### Requirement: A portal account links to one contact and announces it (REQ-PAL-001)

Linking a portal account to a contact MUST store the contact on the account and dispatch `PortalSubjectLinkedEvent` with the contact id and the subject reference. Unlinking MUST clear it and dispatch `PortalSubjectUnlinkedEvent` with the contact the account held. An account MUST hold at most one contact: linking another one MUST be refused and MUST dispatch nothing.

#### Scenario: Linking raises an event
@e2e exclude no screen yet: the operator entry point is a follow-up, the service is covered by PortalAccountContactLinkTest
- GIVEN a portal account with subject reference `sub-1` and a contact `c-1`
- WHEN an operator links them
- THEN the linked event is dispatched with `c-1` and `sub-1`

#### Scenario: Unlinking raises an event
@e2e exclude no screen yet: the operator entry point is a follow-up, the service is covered by PortalAccountContactLinkTest
- GIVEN a portal account linked to contact `c-1`
- WHEN an operator unlinks it
- THEN the unlinked event is dispatched with `c-1` and `sub-1`

#### Scenario: A subject is linked to one contact only
@e2e exclude no screen yet: the operator entry point is a follow-up, the service is covered by PortalAccountContactLinkTest
- GIVEN subject `sub-1` is linked to contact `c-1`
- WHEN an operator links `sub-1` to contact `c-2`
- THEN the link is refused and nothing is dispatched

#### Scenario: An operator links and unlinks through the API
@e2e exclude behaviour with no screen of its own; asserted by phpunit:Controller\PortalAccountContactLinkControllerTest
- GIVEN a signed-in staff member who holds the `portal.provision` action
- WHEN they post to `/api/accounts/sub-1/link` with a contact id, or to `/api/accounts/sub-1/unlink`
- THEN the service links or unlinks the account and the matching event is dispatched
- AND a user without the action gets 403, an unknown account 404 and an account that holds another contact 409 with a message

#### Scenario: Closing an account unlinks its contact first
@e2e exclude behaviour with no screen of its own; asserted by phpunit:Controller\PortalAccountCloseTest::testTheCloserUnlinksTheContactBeforeItClosesTheAccount
- GIVEN an active portal account linked to contact `c-1`
- WHEN staff close the account
- THEN the unlinked event is dispatched before the account is withdrawn, so the contact does not keep the subject of a closed account
