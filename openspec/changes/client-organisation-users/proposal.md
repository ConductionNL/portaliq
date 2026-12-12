## Why

A client organisation has two kinds of people the boards let it manage. On mijn.conduction.nl it is
the team that uses the portal itself: who may open tickets, sign documents or order, who is the
administrator, and how they sign in (conduction/PtTeam). On mijn.commonground.nu it is also the users
and groups of the client's own environment: licences, roles, storage, invitations and guests
(commonground/PtUsers). Portaliq can issue and invite portal accounts from the staff side
(`portal-account-administration`), but a client administrator cannot run their own team, and nothing
reads the users of a client's environment.

## What Changes

- New capability `client-organisation-users` with two parts.
- **The portal team.** A client administrator sees the people of their organisation who use the
  portal, with role, what the role may do and when they were last active, against the number of
  seats. They invite a colleague, change a role and withdraw access. Each person keeps their own
  details and second step. The data is Portaliq's own portal accounts.
- **The environment users.** A client administrator sees the users and groups of their environment,
  with licence, role, storage and status, filters them, exports them, invites a user or a guest,
  revokes a licence and changes a group. The data lives in the client's environment, which the
  portal cannot reach today: open question Q1 in design.md.
- Every change is written to the portal audit trail and is limited to the administrator role.

## Boards

conduction/PtTeam, commonground/PtUsers, commonground/PtStart ("Gebruiker uitnodigen"),
commonground/PtHeader ("Gebruikers en groepen").

## Impact

- Portaliq: the portal-team part extends existing portal accounts and invitations
  (`portal-account-administration` REQ-ISA-001, `portal-admin-roles`) from the staff side to the
  client administrator. No new schema is needed for that part, a `role` per account excepted (Q3).
- Environment users: depends on a way to read and write the users of a client's environment (Q1).
  The build MUST NOT start on that part before Q1 is decided.
