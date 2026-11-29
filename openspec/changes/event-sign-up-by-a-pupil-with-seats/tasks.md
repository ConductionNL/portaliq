# Tasks: event-sign-up-by-a-pupil-with-seats

- [x] 1. Register: `event.rsvpBy`, `askSeats`, `maxSeatsPerAnswer`, `capacity`, `signupDeadline`; RSVP `seats`; `newsItem.eventRef`.
- [x] 2. RSVP service: the learner herself, one answer per child per event, seats against capacity, deadline.
  - PHPUnit for the upsert, capacity and deadline (`EventRsvpServiceTest`, `EventGuardianControllerTest`)
- [x] 3. Article: event facts and sign-up card, sign-in return to the article. — facts, the sign-in line with its return to the article, the closed sentence and the signed-in card are done; a signed-in pupil whom the event lets answer for herself answers in the article (seats, sign-up, cancel, refusals in words): the guardian feed now says `mayAnswerSelf` with her `selfRef` and the answer given for her (`ownAnswer`). A guardian keeps the button to the resident area, as the site does not know her children's names. `node --test tests/site-news-event.spec.mjs`; PHPUnit `EventFeedReaderTest`, `EventRsvpAnswerersTest`
- [x] 4. i18n en and nl; staff News screen picks the event. — i18n (schema strings, article words, the picker's two labels) and the News endpoint's `eventRef` are done; staff list events through `GET /api/events` (`EventController::index`, the `portal.manage-event` guard) and pick one in `NewsItemDialog`.
  - PHPUnit `EventControllerTest`; `node --test tests/news-authoring-steps.spec.mjs tests/news-authoring.spec.mjs`
- [ ] 5. learniq's vo example portal publishes the evening with its event. — not run: needs learniq
- [x] 6. A pupil's own school and groups decide which events reach her: `LeafLearnerAudienceReader` reads the student contribution's `learnerAudience`; `EventFeedReader` uses it in the feed and the event read for a subject with no guardian audience (news, activities and group threads keep the guardian's).
  - PHPUnit `LeafLearnerAudienceReaderTest`, `EventFeedReaderTest` (three new). learniq declares `learnerAudience` in its student contribution.
- [x] 7. A collection scoped on the row's own `id` reads that row: `PortalObjectReader` selects it by id (`ids`) in the direct read and the scoped page, because OpenRegister ignores an `id` filter (found live 29 Nov 2026: learniq's `studentOwnSchool`, scoped on the profile's own id, read nothing; learniq's `employerCompany` has the same shape).
  - PHPUnit `PortalObjectReaderOwnIdScopeTest`; live, the direct read of Fenna's own profile by id returns her profile (0 rows before).
