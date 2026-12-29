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
