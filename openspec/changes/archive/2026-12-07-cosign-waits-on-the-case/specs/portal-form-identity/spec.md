## MODIFIED Requirements

### Requirement: A form can require a second person to co-sign (REQ-RIF-003)

A binding with `cosign.required` SHALL, when its destination declares `intakeObligations`, create the
case at once with one entry there for the co-signer: the kind (`cosign.kind`, default `cosign`), the
co-signer's name and e-mail, the due day (`cosign.deadlineDays`, default 14), state `awaiting`, and
`claimDigest`, the lower-case hex sha256 of the invitation's code upper-cased with everything but A-Z
and 0-9 removed. The code itself MUST NOT be stored. The co-signer SHALL get an invitation mail with
the code, the due day and a link that names the case and the kind; they sign in with their own DigiD
at level substantial, see the request read-only and choose "Mede-ondertekenen" or "Weigeren". The
portal SHALL forward the read and the answer to the case app with the co-signer's signed subject
assertion and the code; the case app binds the first subject with the matching code and refuses the
case's own subject. The submitter's confirmation and case SHALL show "Wacht op mede-ondertekening door
{naam}" until the answer. The portal MUST NOT hold a submission itself: a destination that does not
declare `intakeObligations` cannot keep the co-signer, so the portal SHALL refuse that submit with
`cosign_unavailable` and create nothing, and a co-sign link that names no case SHALL be answered as
not found.

#### Scenario: Henk co-signs
- **WHEN** Sanne submits a Woo request that needs co-signing and Henk signs in with his DigiD, ticks "Ik heb de aanvraag gelezen en onderteken mee." and chooses "Mede-ondertekenen"
- **THEN** Sanne's case, created when she submitted, records Henk's signature and no longer says it waits

#### Scenario: Co-signing your own request
- **WHEN** the submitter opens the co-sign link and signs in with the same DigiD
- **THEN** the portal refuses the co-signature

#### Scenario: A wrong code
- **WHEN** somebody signs in with DigiD and opens the co-sign page of Sanne's case with a code that is not the one mailed to Henk
- **THEN** the portal answers that the request is not found, and nothing changes on the case

#### Scenario: The deadline passes
- **WHEN** nobody co-signs before 22 October 2026
- **THEN** the case app marks the entry expired and applies its kind's rule, and the submitter sees it on the case

#### Scenario: A destination that cannot keep the co-signer
- **WHEN** Sanne submits a form that needs co-signing whose destination does not declare `intakeObligations`
- **THEN** the portal refuses the submit as unavailable and no case and no held request exist
