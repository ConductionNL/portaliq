## MODIFIED Requirements

### Requirement: An activity MUST be able to require a guardian's consent, recorded on the sign-up

`activityOffer` SHALL carry `consentRequired` (boolean) and `consentStatement`
(the text a guardian agrees to). An activity whose `consentRequired` is true and
whose `consentStatement` is empty SHALL NOT open; staff open activities on
learniq's staff side, which refuses it with 422 `no_consent_statement`
(decision 286). When `consentRequired` is true, a sign-up SHALL carry
`acceptedStatement` equal to the current `consentStatement`; a missing or
different text SHALL be refused with 422 `consent_required` before anything is
written. An accepted sign-up SHALL store `consent: {statement, grantedByRef,
grantedAt}` with the statement as agreed, the signing guardian and the time.
When `consentRequired` is false, no consent record SHALL be written.

#### Scenario: A sign-up without the consent text is refused
@e2e exclude {an API refusal with no screen in this change; asserted in tests/Unit/Service/ActivitySignupServiceTest.php::testConsentIsRequiredAndRecorded}

- **GIVEN** an open activity with `consentRequired: true` and a consent text
- **WHEN** a guardian signs up their child without `acceptedStatement`, or with an older text
- **THEN** the answer SHALL be 422 `consent_required` and no sign-up SHALL exist

#### Scenario: The agreed text is kept on the sign-up
@e2e exclude {a stored-record assertion; asserted in tests/Unit/Service/ActivitySignupServiceTest.php::testConsentIsRequiredAndRecorded}

- **GIVEN** that activity
- **WHEN** the guardian sends back the exact consent text
- **THEN** the sign-up SHALL store the text, the guardian and the time of agreement

#### Scenario: An activity needing consent does not open without a text
@e2e exclude {an ownership reference; opening is specified and tested in learniq's school-activities-staff-side change}

- **GIVEN** a draft with `consentRequired: true` and no `consentStatement`
- **WHEN** staff open it on learniq's staff side
- **THEN** the answer SHALL be 422 `no_consent_statement`

### Requirement: A freed place MUST go to the child who waited longest

When a confirmed sign-up is withdrawn, or staff add supervisors on learniq's
staff side so the places grow, the waitlisted children SHALL be confirmed in
the order they signed up until the places are full. Withdrawing a waitlisted
sign-up SHALL promote nobody. A guardian SHALL be able to withdraw only a
sign-up of one of their own children.

#### Scenario: A withdrawal promotes the first child on the list
@e2e exclude {an ordering rule on stored rows; asserted in tests/Unit/Service/ActivitySignupServiceTest.php::testAWithdrawalPromotesTheLongestWaitingChild}

- **GIVEN** a full activity with two waitlisted children, the older sign-up first
- **WHEN** a guardian withdraws a confirmed child
- **THEN** the older waitlisted child SHALL be confirmed and the other SHALL stay waitlisted

#### Scenario: More supervisors make more places
@e2e exclude {an ownership reference; supervisors are specified and tested in learniq's school-activities-create-close-supervise change}

- **GIVEN** a full activity with one supervisor, `childrenPerSupervisor: 2` and three waitlisted children
- **WHEN** staff set two supervisors on learniq's staff side
- **THEN** two waitlisted children SHALL be confirmed in sign-up order
