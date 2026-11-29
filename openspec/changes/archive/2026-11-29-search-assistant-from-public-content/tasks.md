# Tasks: search-assistant-from-public-content

## Before any code

- [x] **T01**: Confirm with the hermiq lane the in-process entry point for an anonymous, tool-free, source-scoped conversation (sibling half), and record its class and method in this change's design before T03. Verification: the reference in the PR body; no portaliq code calls hermiq until it exists.
  - Done 29 Nov 2026 (hermiq lane): hermiq ships it as `OCA\Hermiq\PublicChat\PublicChatEntryPoint::ask(string $channelKey, string $question, string $locale, array $sourceScope, ?string $conversationToken): PublicAnswer` (hermiq REQ-PUBCHAT-004, `openspec/specs/public-chat-channel/spec.md`), not the `PublicChannelConversation::converse()` this change first assumed. Design D1a records the mapping. `PublicAssistantChannel` now calls it on the app channel `app:portaliq:<slug>` with the register and schema pairs of `PublicSourceScope` (`portaliq/page`, `portaliq/glossaryTerm`, `opencatalogi/publication`) and reads `PublicAnswer::toArray()`; a channel answering `available: false` is `unavailable`. The sources name their schema since hermiq `public-answer-sources-name-their-schema` (hermiq#2136, REQ-PUBCHAT-005); until that is merged hermiq's sources carry no schema, so every answer abstains, which is the safe side. PHPUnit `PublicAssistantChannelTest::testThePortalAsksItsAppChannelForItsPublicSchemasOnly`, `::testAStoppedChannelIsUnavailableNotAnAbstention` and the existing T03 tests on the new contract.

## The scope and the adapter

- [x] **T02**: `lib/Service/Assistant/PublicSourceScope.php` and `portal.assistant` (`enabled`, `excludedRoutes`) in `lib/Settings/portaliq_register.json`, register version bump (REQ-SAP-002, REQ-SAP-006). Verification: `PublicSourceScopeTest::testOnlyPublishedPublicSchemas`.
- [x] **T03**: `lib/Service/Assistant/PublicAssistantChannel.php`: in-process call, no identity, personal details stripped (REQ-SAP-002, REQ-SAP-004, REQ-SAP-005). Verification: `PublicAssistantChannelTest::testNoIdentityForwarded`, `::testCitizenServiceNumberRemoved`, `::testNoToolsRequested`.
- [x] **T04**: `POST /api/assistant/ask`, `#[PublicPage]`, throttled, 400 on a portal bearer, answer only with sources (REQ-SAP-001, REQ-SAP-002). Verification: `PublicAssistantControllerTest::testBearerIsRefused`, `::testAnswerWithoutSourceBecomesAbstention`.

## The widget

- [x] **T05**: `src/site/components/AssistantBlock.vue` as widget `assistant`, registered only when enabled; disclosure, input note, answer with sources, abstention, removal notice (REQ-SAP-001, REQ-SAP-003, REQ-SAP-006). Verification: `tests/e2e/search-assistant-from-public-content.spec.ts` against a stubbed hermiq entry point. Built: the block, the gate and `tests/search-assistant.spec.mjs`.
  - Run live 29 Nov 2026 on Nextcloud 34.0.6 + PostgreSQL 16, OpenRegister main (abdb1d7d) and portaliq development, CMS seeded with `tests/e2e/fixtures/seed-cms.sh`: `tests/e2e/search-assistant-from-public-content.spec.ts` 4 of 4 passed, no retries (both sentences before typing; the waste question answered with its source; no source, no answer; a request to act answered in words with the form page and nothing written).
- [x] **T06**: A traffic event `assistant.asked` (stored as `assistant_asked`, the repo spelling) with no text (design D5). Verification: `TrafficIngestServiceTest` accepts it without a text field.

## Docs, strings and validation

- [x] **T07**: English and Dutch strings for every sentence in design D3 and D4; a docs page for organisations on what the assistant reads, where the model runs, and how to turn it on. Verification: `npm run lint`, `test:l10n`.
- [x] **T08**: `openspec validate search-assistant-from-public-content --strict`. Valid (20 Nov, openspec 2.1.1).
