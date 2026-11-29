## ADDED Requirements

### Requirement: A closed destination is written as portaliq for the portal's organisation (REQ-PCD-001)

A submit onto a destination whose schema grants portaliq its create MUST run through OpenRegister's `runForOrganisationAsApp('portaliq', <organisation>, ...)`, where the organisation is that of the published portal the submit came through. The write MUST stay anonymous and unowned and run under OpenRegister's RBAC; it MUST never enter the system scope. When OpenRegister offers no app principal for organisation writes, or the portal names no organisation or it does not resolve, the submit MUST write nothing and answer 403.

#### Scenario: A resident's form becomes a case in the portal's organisation
- GIVEN dossiq's case schema with `"create": ["app:portaliq"]`
- AND a form on portal `zuid`, of organisation `zuid-org`, bound to dossiq/case
- WHEN a resident submits it
- THEN the case is created inside `runForOrganisationAsApp('portaliq', <uuid of zuid-org>, ...)`
- AND the submitter passed to OpenRegister names no Nextcloud user
- @e2e exclude backend write path; PHPUnit `DestinationSubmitClosedTest`, `ClosedDestinationWriteTest`

#### Scenario: Without the app principal nothing is written
- GIVEN the same binding on an OpenRegister without `runForOrganisationAsApp()`
- WHEN a resident submits it
- THEN the answer is 403 and OpenRegister's submit service is not called
- @e2e exclude fail-closed contract; PHPUnit `DestinationSubmitClosedTest`

#### Scenario: A portal without an organisation writes nothing
- GIVEN the same binding on a portal that names no organisation
- WHEN a resident submits it
- THEN the answer is 403 and nothing is written
- @e2e exclude fail-closed contract; PHPUnit `ClosedDestinationWriteTest`, `DestinationSubmitClosedTest`

### Requirement: Only a destination that grants portaliq its create is written this way (REQ-PCD-002)

A destination MUST be treated as closed only when its schema's `create` rule names `app:portaliq`, as a string or as a rule's `group`, and neither admits `public` nor carries `public: true`. Any other destination MUST keep the anonymous write.

#### Scenario: A public destination keeps the anonymous write
- GIVEN a destination whose create rule admits `public`
- WHEN a resident submits a form bound to it
- THEN the write runs as before, without an acting app
- @e2e exclude backend write path; PHPUnit `DestinationSubmitClosedTest`

#### Scenario: A grant to another app is not a grant to portaliq
- GIVEN a destination whose create rule names `app:shillinq`
- THEN it is not a closed destination for portaliq
- @e2e exclude pure rule; PHPUnit `ClosedDestinationWriteTest`

### Requirement: A binding onto a closed destination is checked as portal-system (REQ-PCD-003)

Publishing a binding onto a closed destination MUST validate it with OpenRegister's `portal-system` audience, and only while OpenRegister can write for an organisation as an app. Otherwise the binding MUST be validated as `public`, so a binding the portal could not send is never published.

#### Scenario: The case binding publishes once OpenRegister can write as portaliq
- GIVEN dossiq's case schema granting `app:portaliq` and an OpenRegister with `runForOrganisationAsApp()`
- WHEN the binding is checked
- THEN the validator is asked with audience `portal-system`
- @e2e exclude backend check; PHPUnit `DestinationSubmitClosedTest`

#### Scenario: Without the app principal the case binding is still refused
- GIVEN the same schema on an OpenRegister without `runForOrganisationAsApp()`
- WHEN the binding is checked
- THEN the validator is asked with audience `public`
- @e2e exclude backend check; PHPUnit `DestinationSubmitClosedTest`
