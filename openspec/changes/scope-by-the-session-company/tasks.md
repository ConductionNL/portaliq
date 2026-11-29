# Tasks: scope-by-the-session-company

- [x] 1. `VerifiedSessionClaims`: a request-scoped holder of the admitted session's KVK number per subject reference; `BearerSessionResolver` records the subject it admits. PHPUnit. — `lib/Kernel/Support/VerifiedSessionClaims.php`; `VerifiedSessionClaimsTest`, `BearerSessionResolverTest::testAnAdmittedSessionsCompanyIsKeptForTheRequest`.
- [x] 2. `PortalObjectReader`: `session.kvk` resolves from the holder on reads and from the subject on actions; never from the account, fail closed when absent; other `session.*` names resolve to null. PHPUnit. — `PortalObjectReaderSessionClaimTest` (read, no company, never admitted, stored `session.kvk` claim ignored, undefined name, action path).
- [x] 3. The forward assertion of an action declaring `session.kvk` carries `kvk` and nothing else extra. PHPUnit. — no code change needed: `createAssertion()` already names the extra claim after the bare name; pinned in `PortalJwtServiceTest::testASessionCompanyScopeAddsExactlyTheKvkClaim`.
- [ ] 4. Live: an eHerkenning employer session reads shillinq's employer invoices scoped by its KVK number (with shillinq's side). — needs shillinq's half and a live instance.
