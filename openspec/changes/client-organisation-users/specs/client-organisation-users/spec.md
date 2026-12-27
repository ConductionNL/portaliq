## ADDED Requirements

### Requirement: Only a client administrator manages people (REQ-COU-001)

Inviting, changing a role, withdrawing access and every change to an environment user MUST be
allowed only to a person with the client administrator role in the organisation they act for. The
server MUST check that role before it writes, and MUST record every such change in the portal audit
trail with who, what and when. A person without the role MUST see the lists read-only, or not at all
when the site says so.

#### Scenario: A colleague without the role cannot invite
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Bram acts for Gemeente Zuiddrecht without the administrator role
- WHEN he sends an invitation request straight to the server
- THEN it is refused, and nothing is written

#### Scenario: An administrator's change is in the audit trail
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Fatima is the administrator of Gemeente Zuiddrecht's portal team
- WHEN she changes Bram's role
- THEN the audit trail records Fatima, Bram, the old and the new role and the time

### Requirement: The client administrator sees the portal team against the seats (REQ-COU-002)

The team page MUST list the people of the organisation who have a portal account, with name, role,
what that role may do and when they were last active, and MUST show the seats in use against the
seats available. Board: conduction/PtTeam ("Team", "6 van 10 plekken").

#### Scenario: The team with its seats
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN six people of Gemeente Zuiddrecht have a portal account and ten seats are available
- WHEN Fatima opens the team page
- THEN she sees the six people with their role and last activity, and "6 van 10 plekken"

### Requirement: The client administrator invites a colleague (REQ-COU-003)

The client administrator MUST be able to invite a colleague by e-mail address with a role. The portal
MUST send the invitation through the existing invitation flow and MUST refuse when no seat is free.
An invited person MUST show as invited until they accept. Board: conduction/PtTeam ("Nodig een
collega uit").

#### Scenario: An invitation within the seats
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN four seats are free
- WHEN Fatima invites `b.kok@zuiddrecht.nl` as a member
- THEN an invitation is mailed and Bram Kok shows as invited

#### Scenario: No seat is free
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN all seats are taken
- WHEN Fatima invites a colleague
- THEN the portal says no seat is free and points to ordering more, and no invitation is sent

### Requirement: The client administrator changes a role or withdraws access (REQ-COU-004)

The client administrator MUST be able to change the role of a team member and withdraw their access.
Withdrawing MUST end that person's portal sessions. The last administrator of an organisation MUST
NOT be able to remove their own role or access.

#### Scenario: The last administrator stays
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Fatima is the only administrator
- WHEN she tries to change her own role to member
- THEN the portal refuses and says another administrator is needed first

### Requirement: Each person keeps their own details and second step (REQ-COU-005)

A signed-in person MUST see their own name, job, e-mail and phone for outages, read-only, with where
each comes from: name and e-mail from their organisation's account, job and outage phone from the
operator's contact person for the client (Q4). They MUST be able to manage their second step. Board:
conduction/PtTeam (own card, "Beheer je tweede factor", "Telefoon voor storingen").

#### Scenario: A field from the organisation's account is read-only
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Fatima's name and e-mail come from the account of her organisation
- WHEN she opens her own card
- THEN name and e-mail are shown read-only with that reason, and job and the outage phone are shown
  read-only as kept by her contact at the operator

### Requirement: The team page shows how the organisation signs in (REQ-COU-006)

The team page MUST show whether the organisation signs in through its own identity provider, which
one and since when, and offer the administrator a way to ask for a change. A change MUST be asked
through a ticket. Board: conduction/PtTeam ("Inloggen via je organisatie", "Beheer de koppeling").

#### Scenario: The link to the identity provider is shown
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Gemeente Zuiddrecht signs in through Entra ID of `zuiddrecht.nl` since 2 May 2024
- WHEN Fatima opens the team page
- THEN she reads that link and its date, and a request to change it opens a ticket

### Requirement: The client administrator sees the users and groups of the environment (REQ-COU-007)

The portal MUST list the users of the client's environment with name, e-mail, department, role,
storage, last active and status (active, invited, not active, guest), and the groups with their
member count. It MUST filter by group, status and last activity, MUST search by name, MUST count
users not signed in for 90 days, and MUST export the list as CSV. It MUST say where users come from
when they are synchronised from an identity provider. Board: commonground/PtUsers.

#### Scenario: Filter on one group
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Noorderwaard's environment has 412 users and the group Burgerzaken has 48
- WHEN Sanne picks the group Burgerzaken
- THEN she sees its 48 users with their status, and the counts of active, not signed in for 90 days and invited

#### Scenario: Export the list
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN a filter on Burgerzaken
- WHEN Sanne exports
- THEN she gets a CSV of the filtered users with the visible columns

### Requirement: The client administrator manages licences, roles, storage and groups (REQ-COU-008)

The client administrator MUST be able to revoke or give a licence, change the role in the environment,
set a storage limit and change membership of groups that are not synchronised. Fields synchronised
from the identity provider MUST be read-only. Revoking a licence MUST keep the user's files and MUST
say what the next invoice counts. Board: commonground/PtUsers ("licentie intrekken", "groep
wijzigen", "Niet ingelogd in 90 dagen").

#### Scenario: Revoke the licences of inactive users
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN seven users have not signed in for 90 days
- WHEN Sanne revokes their licences
- THEN the seven lose their licence, their files stay, and the portal says next month counts 405

### Requirement: The client administrator invites a user or a guest to the environment (REQ-COU-009)

The client administrator MUST be able to invite a user to the environment, and a guest from another
organisation who gets their own sign-in with a second step and sees only what is shared with them.
Board: commonground/PtUsers ("Gebruiker uitnodigen", "Iemand uitnodigen zonder Entra-account"),
commonground/PtStart ("Gebruiker uitnodigen").

#### Scenario: A guest from another municipality
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Kees Mulder works for Gemeente Westerbrug
- WHEN Sanne invites him as a guest
- THEN he shows as a guest, and his sign-in asks for a second step

### Requirement: Environment users are not shown when the environment cannot be reached (REQ-COU-010)

When the portal cannot reach the client's environment, the users page MUST say so and MUST NOT show
an older list as current or accept a change it cannot carry out.

#### Scenario: The environment does not answer
@e2e exclude spec first: no build yet, the build change adds the e2e test and drops this line
- GIVEN Noorderwaard's environment does not answer
- WHEN Sanne opens the users page
- THEN it says the users cannot be read right now, and the invite and licence actions are not offered

### Requirement: The client link names the year the client became a client (REQ-COU-011)

When the portal's `clientLink` names a `sinceField`, the link MUST write the year that client field
holds (a year, or a date starting with one) as the `clientSince` claim next to `organisationName`,
so a portal can word "{organisationName} · klant sinds {clientSince}". A field without a year, or
no `sinceField`, MUST leave the claim out.

#### Scenario: The overview names the client and since when
@e2e exclude claim only: covered by tests/Unit/Service/Identity/ClientContactLinkTest.php; the overview wording is portal configuration
- GIVEN mijn-conduction's client link names `sinceField` customerSince and Gemeente Zuiddrecht's record holds 2024-03-01
- WHEN Fatima signs in
- THEN her account carries `clientSince` 2024 in the pipelinq claims

### Requirement: Environment users are read only with the environment's consent (REQ-COU-011)

The portal MUST read an environment's users only when that environment's consent setting allows it.
The setting MUST be off by default and set by operator staff, and MUST be read before any call to
the platform API broker. Without consent the users page MUST keep sending the client to a ticket.

#### Scenario: No consent for this environment
@e2e exclude spec first: the page lands in a later commit of this change; covered by tests/Unit/Service/EnvironmentUsersBrokerTest.php until then
- GIVEN an environment whose consent setting does not allow the portal to read its users
- WHEN its administrator opens the users page
- THEN no user is read through the broker, and the page keeps sending the client to a ticket as it does today
