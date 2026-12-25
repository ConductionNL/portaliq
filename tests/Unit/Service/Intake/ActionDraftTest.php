<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\OpenRegister\Service\Object\DiscardDraftRequest;
use DateTimeImmutable;
use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Service\Intake\ActionDraft;
use OCA\Portaliq\Service\Intake\DestinationSubmit;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\FormSubmitFake;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\PortalOwnerDraft;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use OCA\Portaliq\Contribution\CreateBody;

/**
 * submit-creates-the-case-directly 5.1/5.2: a create action's draft is the
 * destination object in status draft; the action is the subject's own, the
 * body holds only declared answers plus the create's stamps, and a draft past
 * the action's retention (decision 201, 30 days by default) reads as none and
 * is discarded.
 *
 * @covers \OCA\Portaliq\Service\Intake\ActionDraft
 * @uses \OCA\Portaliq\Service\Intake\ActionAnswerFields
 * @uses \OCA\Portaliq\Service\Intake\DestinationDraft
 * @uses \OCA\Portaliq\Service\Intake\DestinationSubmit
 * @uses \OCA\Portaliq\Contribution\ActionScopeResolver
 * @uses \OCA\Portaliq\Contribution\CreateBody
 * @uses \OCA\Portaliq\Service\PortalSessionService
 * @uses \OCA\Portaliq\Kernel\Support\SessionTrust
 * @uses   \OCA\Portaliq\Contribution\EndpointDraftSchema
 * @uses   \OCA\Portaliq\Contribution\FieldMap
 * @uses   \OCA\Portaliq\Contribution\ActionSummaryNormaliser
 * @uses   \OCA\Portaliq\Contribution\FormStepsNormaliser
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
 */
class ActionDraftTest extends TestCase {

	private const ACTION = [
		'id' => 'request',
		'type' => 'create',
		'register' => 'dossiq',
		'schema' => 'case',
		'fields' => ['title', 'description', 'attachment', 'claims'],
		'fieldConfigs' => ['attachment' => ['type' => 'file']],
		'defaults' => ['caseType' => 'ct-1', 'labels' => ['a']],
		'draft' => ['retentionDays' => 10],
	];

	private FormSubmitFake $fake;

	private object $discard;

	private function drafts(array $aggregate = []): ActionDraft {
		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn($aggregate);
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('resolveScopeValue')->willReturnCallback(
			static fn (string $scopeClaim, string $contributingApp, array $subject): ?string => ($scopeClaim === 'missing' ? null : (string)($subject['subjectRef'] ?? ''))
		);
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('stamp')->willReturnCallback(
			static fn (string $schema, string $scopeField, string $subjectRef, string $organisation, array $data): array => array_merge($data, [$scopeField => $subjectRef, 'organisation' => $organisation])
		);

		$this->fake    = new FormSubmitFake();
		$this->discard = new class {
			public array $asked = [];

			public function discard(DiscardDraftRequest $request): bool {
				[$destination, $draftId, $owner] = [$request->destination, $request->draftId, $request->owner];
				$this->asked[] = $draftId;
				return true;
			}
		};
		$submit = new PortalOwnerDraft($this->fake->container(['OCA\\OpenRegister\\Service\\Object\\DraftDiscard' => $this->discard]), $this->createMock(LoggerInterface::class), new DestinationSubmit($this->fake->container(['OCA\\OpenRegister\\Service\\Object\\DraftDiscard' => $this->discard]), $this->createMock(LoggerInterface::class)));

		return new ActionDraft(registry: $registry, reader: $reader, writer: $writer, drafts: $submit, createBody: new CreateBody());
	}//end drafts()

	public function testOnlyTheSubjectsOwnCreateActionInThatAppHoldsADraft(): void {
		$aggregate = ['contributions' => [
			['app' => 'other', 'actions' => [self::ACTION]],
			['app' => 'dossiq', 'actions' => [
				'not-an-action',
				['id' => 'send', 'type' => 'endpoint', 'register' => 'dossiq', 'schema' => 'case'],
				['id' => 'strict', 'type' => 'create', 'register' => 'dossiq', 'schema' => 'case', 'minTrust' => 'substantial'],
				['id' => 'nowhere', 'type' => 'create'],
				self::ACTION,
			]],
		]];
		$drafts  = $this->drafts($aggregate);
		$subject = ['subjectRef' => 'sub-1', 'trust' => 'low'];

		$this->assertSame(['action' => self::ACTION, 'app' => 'dossiq'], $drafts->actionFor(subject: $subject, appId: 'dossiq', actionId: 'request'));
		$this->assertNull($drafts->actionFor(subject: $subject, appId: 'dossiq', actionId: 'send'));
		$this->assertNull($drafts->actionFor(subject: $subject, appId: 'dossiq', actionId: 'strict'));
		$this->assertNull($drafts->actionFor(subject: $subject, appId: 'dossiq', actionId: 'nowhere'));
		$this->assertNull($drafts->actionFor(subject: $subject, appId: 'dossiq', actionId: 'unknown'));
		$this->assertNull($drafts->actionFor(subject: $subject, appId: 'none', actionId: 'request'));
	}//end testOnlyTheSubjectsOwnCreateActionInThatAppHoldsADraft()

	public function testTheBodyHoldsDeclaredAnswersDefaultsAndTheCreatesStamps(): void {
		$body = $this->drafts()->bodyOf(
			match: ['action' => self::ACTION, 'app' => 'dossiq'],
			subject: ['subjectRef' => 'sub-1', 'organisation' => 'org-1'],
			answers: ['title' => 'Half', 'attachment' => ['fileName' => 'x.pdf'], 'claims' => ['bsn' => '1'], 'caseType' => 'forged', 'other' => 'x', 'description' => null]
		);

		$this->assertSame(['title' => 'Half', 'caseType' => 'ct-1', 'labels' => ['a'], 'subjectRef' => 'sub-1', 'organisation' => 'org-1'], $body);
		$this->assertNull(
			$this->drafts()->bodyOf(match: ['action' => self::ACTION + ['scopeClaim' => 'missing'], 'app' => 'dossiq'], subject: ['subjectRef' => 'sub-1'], answers: [])
		);
	}//end testTheBodyHoldsDeclaredAnswersDefaultsAndTheCreatesStamps()

	/**
	 * REQ-SMF-021: a field the resident left blank arrives as "", which the
	 * destination refuses as no date or no list; it is a missing answer and
	 * stays out of the draft, while a real answer goes in.
	 *
	 * @return void
	 */
	public function testABlankAnswerIsAMissingAnswer(): void {
		$action = self::ACTION;
		$action['fields'][] = 'kinds';
		$action['fieldConfigs']['kinds'] = ['valueType' => 'array', 'widget' => 'choices'];

		$body = $this->drafts()->bodyOf(
			match: ['action' => $action, 'app' => 'dossiq'],
			subject: ['subjectRef' => 'sub-1', 'organisation' => 'org-1'],
			answers: ['title' => 'Windparken', 'description' => '', 'kinds' => '']
		);
		$this->assertSame(['title' => 'Windparken', 'caseType' => 'ct-1', 'labels' => ['a'], 'subjectRef' => 'sub-1', 'organisation' => 'org-1'], $body);

		$chosen = $this->drafts()->bodyOf(
			match: ['action' => $action, 'app' => 'dossiq'],
			subject: ['subjectRef' => 'sub-1', 'organisation' => 'org-1'],
			answers: ['kinds' => ['besluiten'], 'description' => '0']
		);
		$this->assertSame(['besluiten'], $chosen['kinds']);
		$this->assertSame('0', $chosen['description']);
	}//end testABlankAnswerIsAMissingAnswer()

	/**
	 * endpoint-forward-draft-schema T2: an endpoint action that declares
	 * `draftSchema` holds a draft there, stamped with its subject field.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/endpoint-forward-draft-schema/tasks.md#T2
	 */
	public function testAnEndpointActionHoldsItsDraftOnItsDraftSchema(): void {
		$endpoint  = [
			'id' => 'assess',
			'type' => 'endpoint-forward',
			'endpoint' => '/apps/learniq/api/portal/werkproces-assessments',
			'subjectField' => 'practicalTrainerId',
			'fields' => ['werkprocesCode', 'assessment'],
			'draft' => ['retentionDays' => 30],
			'draftSchema' => ['register' => 'learniq', 'schema' => 'werkproces-assessment-draft'],
		];
		$withoutIt = array_merge($endpoint, ['id' => 'plain', 'draftSchema' => null]);
		$drafts    = $this->drafts(aggregate: ['contributions' => [['app' => 'learniq', 'actions' => [$endpoint, $withoutIt]]]]);
		$subject   = ['subjectRef' => 'trainer-1', 'trust' => 'low', 'organisation' => 'org-1'];

		$match     = ['action' => $endpoint, 'app' => 'learniq'];
		$this->assertSame(expected: $match, actual: $drafts->actionFor(subject: $subject, appId: 'learniq', actionId: 'assess'));
		$this->assertNull(actual: $drafts->actionFor(subject: $subject, appId: 'learniq', actionId: 'plain'));
		$this->assertSame(
			expected: ['register' => 'learniq', 'schema' => 'werkproces-assessment-draft'],
			actual: $drafts->destinationOf(action: $endpoint)
		);
		$this->assertSame(
			expected: ['werkprocesCode' => 'WP1', 'practicalTrainerId' => 'trainer-1', 'organisation' => 'org-1'],
			actual: $drafts->bodyOf(match: $match, subject: $subject, answers: ['werkprocesCode' => 'WP1', 'other' => 'x'])
		);
	}//end testAnEndpointActionHoldsItsDraftOnItsDraftSchema()

	/**
	 * A create action that declares `draftSchema` loses it on normalisation,
	 * and its draft stays on the action's own register and schema.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#scenario-a-draft-schema-on-a-create-action-is-dropped
	 */
	public function testACreateActionKeepsItsDraftOnItsOwnSchemaWhateverItDeclares(): void {
		$declared   = array_merge(self::ACTION, ['endpoint' => '/apps/dossiq/api/cases', 'draftSchema' => ['register' => 'dossiq', 'schema' => 'case-draft']]);
		$normalised = (new \OCA\Portaliq\Contribution\FormStepsNormaliser())->applyToAction(action: $declared, whitelist: $declared['fields']);

		$this->assertArrayNotHasKey(key: 'draftSchema', array: $normalised);
		$this->assertSame(expected: ['retentionDays' => 10], actual: $normalised['draft'], message: 'the draft itself stays');
		$this->assertSame(
			expected: ['register' => 'dossiq', 'schema' => 'case'],
			actual: $this->drafts()->destinationOf(action: $declared),
			message: 'even a create that still carries the key drafts on its own schema'
		);
	}//end testACreateActionKeepsItsDraftOnItsOwnSchemaWhateverItDeclares()

	public function testALiveDraftIsFoundByItsScalarDefaultsWithItsExpiry(): void {
		$drafts            = $this->drafts();
		$this->fake->found = ['id' => 'd-1', 'status' => 'draft', 'data' => ['title' => 'Half', 'subjectRef' => 'sub-1'], 'updatedAt' => '2026-10-01T10:00:00+00:00'];

		$draft = $drafts->existing(action: self::ACTION, subjectRef: 'sub-1', now: new DateTimeImmutable('2026-10-05T10:00:00+00:00'));

		$this->assertSame('d-1', $draft['id']);
		$this->assertSame('2026-10-11T10:00:00+00:00', $draft['expiresAt']);
		$this->assertSame(['caseType' => 'ct-1'], $this->fake->calls[0]['match']);
		$this->assertSame(['register' => 'dossiq', 'schema' => 'case'], $this->fake->calls[0]['destination']);
		$this->assertSame(['title' => 'Half'], $drafts->answersOf(action: self::ACTION, draft: $draft));
		$this->assertSame([], $this->discard->asked);
	}//end testALiveDraftIsFoundByItsScalarDefaultsWithItsExpiry()

	public function testADraftPastItsRetentionOrWithoutAMomentIsDiscardedAndReadsAsNone(): void {
		$drafts            = $this->drafts();
		$this->fake->found = ['id' => 'd-old', 'data' => [], 'updatedAt' => '2026-09-01T10:00:00+00:00'];
		$this->assertNull($drafts->existing(action: self::ACTION, subjectRef: 'sub-1', now: new DateTimeImmutable('2026-10-05T10:00:00+00:00')));

		$this->fake->found = ['id' => 'd-blank', 'data' => [], 'updatedAt' => ''];
		$this->assertNull($drafts->existing(action: self::ACTION, subjectRef: 'sub-1'));

		$this->fake->found = ['id' => 'd-bad', 'data' => [], 'updatedAt' => 'not a date'];
		$this->assertNull($drafts->existing(action: self::ACTION, subjectRef: 'sub-1'));

		$this->assertSame(['d-old', 'd-blank', 'd-bad'], $this->discard->asked);

		$this->fake->found = null;
		$this->assertNull($drafts->existing(action: self::ACTION, subjectRef: 'sub-1'));
	}//end testADraftPastItsRetentionOrWithoutAMomentIsDiscardedAndReadsAsNone()

	public function testRetentionIsTheActionsWithinOneToNinetyElseThirty(): void {
		$this->assertSame(10, $this->drafts()->retentionDays(action: self::ACTION));
		$this->assertSame(30, $this->drafts()->retentionDays(action: []));
		$this->assertSame(30, $this->drafts()->retentionDays(action: ['draft' => ['retentionDays' => 0]]));
		$this->assertSame(30, $this->drafts()->retentionDays(action: ['draft' => ['retentionDays' => '12']]));
		$this->assertSame(90, $this->drafts()->retentionDays(action: ['draft' => ['retentionDays' => 400]]));
		$this->assertSame('2026-10-31T00:00:00+00:00', $this->drafts()->expiresAt(action: [], updatedAt: '2026-10-01T00:00:00+00:00')?->format(DATE_ATOM));
	}//end testRetentionIsTheActionsWithinOneToNinetyElseThirty()

	/**
	 * A draft last changed 31 days ago is gone, whether the action names a
	 * retention of 30 days or none at all (the default is 30); one changed 29
	 * days ago is still offered.
	 *
	 * @return void
	 */
	public function testADraftThirtyOneDaysOldIsGoneWithOrWithoutItsOwnRetention(): void {
		$now      = new DateTimeImmutable('2026-10-31T10:00:00+00:00');
		$old      = '2026-09-30T10:00:00+00:00';
		$recent   = '2026-10-02T10:00:00+00:00';
		$own      = ['draft' => ['retentionDays' => 30]] + self::ACTION;
		$default  = array_diff_key(self::ACTION, ['draft' => true]);
		$default += ['draft' => []];

		foreach ([$own, $default] as $action) {
			$drafts            = $this->drafts();
			$this->fake->found = ['id' => 'd-old', 'data' => [], 'updatedAt' => $old];
			$this->assertNull($drafts->existing(action: $action, subjectRef: 'sub-1', now: $now));
			$this->assertSame(['d-old'], $this->discard->asked, 'the expired draft is discarded');

			$drafts            = $this->drafts();
			$this->fake->found = ['id' => 'd-new', 'data' => [], 'updatedAt' => $recent];
			$this->assertSame('d-new', $drafts->existing(action: $action, subjectRef: 'sub-1', now: $now)['id']);
			$this->assertSame([], $this->discard->asked, 'a live draft is kept');
		}
	}//end testADraftThirtyOneDaysOldIsGoneWithOrWithoutItsOwnRetention()
}//end class
