# Tasks: client organisation users

- [ ] 0. Decide design.md Q3 (roles and seats). Decide Q1 before task 6. Q3 decided for the build: two roles, `administrator` and `member`; the seat limit is an input of the rules (the caller reads it from the client's subscription), seats in use count people with access plus open invitations.
- [ ] 1. Client administrator role on the portal account, checked on the server before each write (REQ-COU-001). Started: `clientRole` on portalAccount (administrator, else member), set by staff and answered to keepiq's ClientContactsRequestedEvent; the client account links to its pipelinq contact at sign-in and carries `clientOrganisation` (keepiq REQ-COS-007). The pure gate (`ClientTeamRules::mayManage`, role and organisation) is built; wiring it before each write is still open.
- [ ] 2. Team page (mijn-commonground's Gebruikers en groepen says it cannot read the workplace yet and sends the client to a ticket): list, roles and what they may do, seats (REQ-COU-002).
- [ ] 3. Invitation and role change from the client side through the existing invitation flow, seat check, last-administrator guard (REQ-COU-003, REQ-COU-004). Started: `ClientTeamRules::seatIsFree` and `keepsAnAdministrator` are built and unit tested; the role change itself is built in `ClientTeamService::changeRole` (gate, last-administrator guard, write through `PortalAccountService::setClientRole`, audit entry with from/to role; unit tested); the controller and invitation wiring are open.
- [ ] 4. Own card with read-only fields from the organisation and the outage phone (REQ-COU-005), after Q4.
- [ ] 5. Sign-in link block with a change request as a ticket (REQ-COU-006), after Q2.
- [ ] 6. Environment users: reader and writer through the path chosen in Q1 (REQ-COU-007 to REQ-COU-010).
- [ ] 7. Audit trail entries for every change (REQ-COU-001).
- [ ] 8. Tests: PHPUnit for the role gate and the seat check, Playwright per scenario; drop each `@e2e exclude` line as its test lands.
