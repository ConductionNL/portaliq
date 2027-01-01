<?php

/**
 * A landing-page form whose destination names an app endpoint on this
 * instance is forwarded there (landing-form-posts-to-an-app-endpoint T2):
 * the whitelisted answers with the fixed values on top, wrapped under the
 * body key; the endpoint's answer is the visitor's answer, and portaliq's
 * per-visitor limit runs before any forward.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use OCA\Portaliq\Controller\ContributionController;
use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRateLimitInterface;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\NotificationDispatchService;
use OCA\Portaliq\Service\PortalAuditHook;
use OCA\Portaliq\Service\PortalFileReader;
use OCA\Portaliq\Service\PortalFileWriter;
use OCA\Portaliq\Service\PortalInboxReader;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Service\SubmissionReceiptService;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Http\Client\IResponse;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use OCA\Portaliq\Service\CaseRowMarker;
use OCA\Portaliq\Contribution\CreateActionMatcher;
use OCA\Portaliq\Contribution\CreateBody;
use OCA\Portaliq\Contribution\InboxMessageFields;
use OCA\Portaliq\Contribution\PageChoice;
use OCA\Portaliq\Service\RequestedPortal;
use OCA\Portaliq\Service\RequiredFieldsGuard;
use OCA\Portaliq\Contribution\RowIdentifier;
use OCA\Portaliq\Contribution\ThemeChoice;
use OCA\Portaliq\Service\VisibleFromGate;
use OCA\Portaliq\Service\WriteRefusal;

/**
 * Landing-page forms to an app endpoint.
 *
 * @covers \OCA\Portaliq\Controller\ContributionController
 * @uses \OCA\Portaliq\Service\Intake\EndpointFormSubmit
 * @uses \OCA\Portaliq\Kernel\LocalEndpoint
 * @uses \OCA\Portaliq\Contribution\ActionConfigNormaliser
 * @uses \OCA\Portaliq\Contribution\ActionFormShape
 * @uses \OCA\Portaliq\Contribution\ActionOptionsNormaliser
 * @uses \OCA\Portaliq\Contribution\ActionSummaryNormaliser
 * @uses \OCA\Portaliq\Contribution\CitizenWriteConfigNormaliser
 * @uses \OCA\Portaliq\Contribution\CaseFieldDisplayHints
 * @uses \OCA\Portaliq\Contribution\CollectionConfigNormaliser
 * @uses \OCA\Portaliq\Contribution\CollectionSchemaLabels
 * @uses \OCA\Portaliq\Contribution\ConfirmationMailKeys
 * @uses \OCA\Portaliq\Contribution\CreateActionMatcher
 * @uses \OCA\Portaliq\Contribution\CreateBody
 * @uses \OCA\Portaliq\Contribution\CrossRefConfigNormaliser
 * @uses \OCA\Portaliq\Contribution\FieldWidgetNormaliser
 * @uses \OCA\Portaliq\Contribution\FileFieldConfigNormaliser
 * @uses \OCA\Portaliq\Contribution\FormStepsNormaliser
 * @uses \OCA\Portaliq\Contribution\GuestActionConfigNormaliser
 * @uses \OCA\Portaliq\Contribution\InboxReplyConfigNormaliser
 * @uses \OCA\Portaliq\Contribution\ItemListConfigNormaliser
 * @uses \OCA\Portaliq\Contribution\ManifestValueNormaliser
 * @uses \OCA\Portaliq\Contribution\PortalManifestNormaliser
 * @uses \OCA\Portaliq\Contribution\PortalPageResolver
 * @uses \OCA\Portaliq\Contribution\RequiredFieldsNormaliser
 * @uses \OCA\Portaliq\Contribution\RowActionInputs
 * @uses \OCA\Portaliq\Contribution\RowActionResolver
 * @uses \OCA\Portaliq\Contribution\SchemaInputHintNormaliser
 * @uses \OCA\Portaliq\Contribution\StartTileNormaliser
 * @uses \OCA\Portaliq\Contribution\ThemeTagKeys
 * @uses \OCA\Portaliq\Contribution\TimedTaskConfigNormaliser
 * @uses \OCA\Portaliq\Contribution\ValueLabelsNormaliser
 * @uses \OCA\Portaliq\Service\PortalJwtService
 * @uses \OCA\Portaliq\Service\PortalUserDisplayNames
 * @uses \OCA\Portaliq\Service\RequiredFieldsGuard
 * @uses   \OCA\Portaliq\Contribution\ActionGuards
 * @uses   \OCA\Portaliq\Contribution\SchemaFieldProperty
 * @uses   \OCA\Portaliq\Contribution\EndpointDraftSchema
 * @uses   \OCA\Portaliq\Contribution\FieldMap
 * @uses   \OCA\Portaliq\Contribution\OnCaseConfigNormaliser
 * @uses   \OCA\Portaliq\Kernel\DestinationRefusal
 * @uses   \OCA\Portaliq\Kernel\ScopeClaims
 * @uses   \OCA\Portaliq\Service\Intake\DestinationRules
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenComparison
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenLocal
 * @uses   \OCA\Portaliq\Contribution\ProfilePrefillKey
 * @uses \OCA\Portaliq\Contribution\ChoiceSubmitLabelKey
 * @uses \OCA\Portaliq\Contribution\CreateFollowUpKeys
 * @uses \OCA\Portaliq\Contribution\InboxFormActionNormaliser
 * @uses \OCA\Portaliq\Contribution\SessionPartyField
 * @uses   \OCA\Portaliq\Contribution\EndpointCollectionSource
 * @uses   \OCA\Portaliq\Contribution\SensitiveActionKeys
 */
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Contribution\ActionKeyRules::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Contribution\CollectionActionResolvers::class)]
class ContributionControllerEndpointFormTest extends TestCase {

	private const ACTION = [
		'id' => 'submit-org',
		'type' => 'create',
		'anonymous' => true,
		'register' => 'portaliq',
		'schema' => 'landingPageSubmission',
		'fields' => ['name', 'registrationNumber', 'registrationStatus', 'utmFirstTouch'],
		'destination' => [
			'endpoint' => '/index.php/apps/stackiq/api/intake/register',
			'bodyKey' => 'organisation',
			'fixed' => ['registrationStatus' => 'pending'],
		],
		'intakeScope' => 'zuiddrecht//softwarecatalogus',
		'server' => ['formId' => 'organisation-registration', 'nonce' => 'n-1', 'campaign' => []],
	];

	/**
	 * The forwards the controller made: endpoint, subject and body.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $forwards = [];

	/**
	 * The body reaches the endpoint wrapped under its key, the fixed value
	 * over the visitor's answer, an undeclared field left out; the endpoint's
	 * body is the visitor's object.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T2
	 */
	public function testTheAnswersReachTheEndpointUnderItsKeyWithTheFixedValuesOnTop(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('createAnonymousObject');

		$response = $this->controller(writer: $writer, status: 202, body: ['message' => 'Registration received', 'id' => 'org-1'])
			->create('portaliq', 'landingPageSubmission');

		$this->assertSame(expected: 200, actual: $response->getStatus());
		$this->assertSame(expected: ['message' => 'Registration received', 'id' => 'org-1'], actual: $response->getData()['object']);
		$this->assertCount(expectedCount: 1, haystack: $this->forwards);
		$this->assertSame(expected: '/index.php/apps/stackiq/api/intake/register', actual: $this->forwards[0]['action']['endpoint']);
		$this->assertSame(expected: 'POST', actual: $this->forwards[0]['action']['method']);
		$this->assertSame(expected: '', actual: $this->forwards[0]['subject']['subjectRef'], message: 'an anonymous forward asserts nobody');
		$this->assertSame(
			expected: ['organisation' => ['name' => 'Gemeente Voorbeeld', 'registrationNumber' => '12345678', 'registrationStatus' => 'pending']],
			actual: $this->forwards[0]['body']
		);
	}//end testTheAnswersReachTheEndpointUnderItsKeyWithTheFixedValuesOnTop()

	/**
	 * A 422 that names fields comes back on those fields.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T2
	 */
	public function testA422ComesBackOnItsFields(): void {
		$response = $this->controller(writer: $this->writer(), status: 422, body: ['errors' => ['registrationNumber' => 'Fill in a KvK number.']])
			->create('portaliq', 'landingPageSubmission');

		$this->assertSame(expected: 422, actual: $response->getStatus());
		$this->assertSame(
			expected: ['error' => 'refused_by_destination', 'errors' => ['registrationNumber' => 'Fill in a KvK number.']],
			actual: $response->getData()
		);
	}//end testA422ComesBackOnItsFields()

	/**
	 * A duplicate refused with a message shows that message above the form.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T2
	 */
	public function testADuplicateShowsTheEndpointsMessage(): void {
		$response = $this->controller(writer: $this->writer(), status: 409, body: ['message' => 'Deze organisatie is al aangemeld'])
			->create('portaliq', 'landingPageSubmission');

		$this->assertSame(expected: 422, actual: $response->getStatus());
		$this->assertSame(expected: ['_form' => 'Deze organisatie is al aangemeld'], actual: $response->getData()['errors']);
	}//end testADuplicateShowsTheEndpointsMessage()

	/**
	 * Any other status, and no answer at all, say try again later.
	 *
	 * @param int|null $status The endpoint's status, null for no answer.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T2
	 */
	#[\PHPUnit\Framework\Attributes\DataProvider('failingAnswers')]
	public function testAFailingEndpointSaysTryAgainLater(?int $status): void {
		$response = $this->controller(writer: $this->writer(), status: $status, body: ['message' => 'internal'])
			->create('portaliq', 'landingPageSubmission');

		$this->assertSame(expected: 503, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'try_again_later'], actual: $response->getData());
	}//end testAFailingEndpointSaysTryAgainLater()

	/**
	 * Statuses that are no refusal of the answers.
	 *
	 * @return array<string, array{0: int|null}>
	 */
	public static function failingAnswers(): array {
		return ['503' => [503], '500' => [500], '429' => [429], '403' => [403], 'no answer' => [null]];
	}//end failingAnswers()

	/**
	 * Past the visitor's limit portaliq answers 429 and the endpoint is never called.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/tasks.md#T2
	 */
	public function testTheVisitorsLimitRunsBeforeAnyForward(): void {
		$limit = $this->createMock(PortalRateLimitInterface::class);
		$limit->expects($this->once())->method('refusal')->with('form-endpoint', null)
			->willReturn(new JSONResponse(['error' => 'rate_limited'], 429));

		$response = $this->controller(writer: $this->writer(), status: 202, body: [], rateLimit: $limit)
			->create('portaliq', 'landingPageSubmission');

		$this->assertSame(expected: 429, actual: $response->getStatus());
		$this->assertSame(expected: [], actual: $this->forwards);
	}//end testTheVisitorsLimitRunsBeforeAnyForward()

	/**
	 * A filled honeypot reads as a success and nothing is forwarded.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-form-posts-to-an-allowed-remote-endpoint/specs/landing-page-provisioning/spec.md#scenario-spam-protection
	 */
	public function testAFilledHoneypotForwardsNothing(): void {
		$response = $this->controller(writer: $this->writer(), status: 202, body: [], extra: ['_hp' => 'http://spam.example'])
			->create('portaliq', 'landingPageSubmission');

		$this->assertSame(expected: 200, actual: $response->getStatus());
		$this->assertSame(expected: [], actual: $this->forwards);
	}//end testAFilledHoneypotForwardsNothing()

	/**
	 * The controller for an anonymous visitor, the action passed through the
	 * real normaliser, the forward answering `$status` with `$body`.
	 *
	 * @param PortalObjectWriter            $writer    The writer, which must stay untouched.
	 * @param int|null                      $status    The endpoint's status, null for no answer.
	 * @param array<string, mixed>          $body      The endpoint's body.
	 * @param PortalRateLimitInterface|null $rateLimit The visitor's limit.
	 * @param array<string, mixed>          $extra     More request parameters.
	 *
	 * @return ContributionController
	 */
	private function controller(
		PortalObjectWriter $writer,
		?int $status,
		array $body,
		?PortalRateLimitInterface $rateLimit = null,
		array $extra = []
	): ContributionController {
		$params  = $extra + [
			'actionId' => 'submit-org',
			'name' => 'Gemeente Voorbeeld',
			'registrationNumber' => '12345678',
			'registrationStatus' => 'approved',
			'isAdmin' => true,
		];
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('');
		$request->method('getParam')->willReturnCallback(static fn (string $key, mixed $default = null) => ($params[$key] ?? $default));

		$schemas = $this->createMock(PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn(['required' => [], 'properties' => []]);
		$normalised = (new PortalManifestNormaliser(schemaReader: $schemas))->normalise(contribution: ['collections' => [], 'actions' => [self::ACTION]]);
		$aggregate  = ['contributions' => [['app' => 'portaliq', 'collections' => [], 'actions' => $normalised['actions']]]];

		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateAnonymous')->willReturn($aggregate);
		$registry->method('aggregateFor')->willReturn($aggregate);

		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn(null);

		return new ContributionController(
			request: $request,
			registry: $registry,
			session: $session,
			reader: $this->createMock(PortalObjectReader::class),
			writer: $writer,
			fileWriter: $this->createMock(PortalFileWriter::class),
			fileReader: $this->createMock(PortalFileReader::class),
			inboxReader: $this->createMock(PortalInboxReader::class),
			auditHook: $this->createMock(PortalAuditHook::class),
			forwarder: $this->forwarder(status: $status, body: $body),
			auditor: $this->createMock(AuditTrailService::class),
			receiptService: $this->createMock(SubmissionReceiptService::class),
			notificationDispatch: $this->createMock(NotificationDispatchService::class),
			logger: $this->createMock(LoggerInterface::class),
			caseRowMarker: new CaseRowMarker(),
			createActionMatcher: new CreateActionMatcher(),
			createBody: new CreateBody(),
			inboxMessageFields: new InboxMessageFields(),
			pageChoice: new PageChoice(),
			requestedPortal: new RequestedPortal(),
			requiredFieldsGuard: new RequiredFieldsGuard(),
			rowIdentifier: new RowIdentifier(),
			themeChoice: new ThemeChoice(),
			visibleFromGate: new VisibleFromGate(),
			writeRefusal: new WriteRefusal(),
			rateLimit: $rateLimit
		);
	}//end controller()

	/**
	 * A writer the endpoint path must never call.
	 *
	 * @return PortalObjectWriter
	 */
	private function writer(): PortalObjectWriter {
		return $this->createMock(PortalObjectWriter::class);
	}//end writer()

	/**
	 * A forwarder that records each forward and answers `$status` with `$body`.
	 *
	 * @param int|null             $status The status, null for no answer.
	 * @param array<string, mixed> $body   The body.
	 *
	 * @return PortalActionForwarderInterface
	 */
	private function forwarder(?int $status, array $body): PortalActionForwarderInterface {
		$answer = null;
		if ($status !== null) {
			$answer = $this->createMock(IResponse::class);
			$answer->method('getStatusCode')->willReturn($status);
			$answer->method('getBody')->willReturn((string)json_encode($body));
		}

		$forwarder = $this->createMock(PortalActionForwarderInterface::class);
		$forwarder->method('forward')->willReturnCallback(
			function (array $action, array $subject, ?array $whitelisted = null) use ($answer): ?IResponse {
				$this->forwards[] = ['action' => $action, 'subject' => $subject, 'body' => $whitelisted];
				return $answer;
			}
		);
		$forwarder->method('decodeBody')->willReturnCallback(
			static fn (IResponse $response): array => (array)json_decode((string)$response->getBody(), true)
		);

		return $forwarder;
	}//end forwarder()
}//end class
