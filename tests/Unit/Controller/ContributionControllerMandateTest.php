<?php

/**
 * ContributionController files a create sent under a mandate for the
 * mandate's party (a-new-case-filed-under-a-mandate): a held mandate that
 * covers the case type writes its party over the session's; any other
 * mandate is refused before a write; yourself files as before.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-sent-under-a-mandate-files-for-the-mandates-party
 */

declare(strict_types=1);

// phpcs:disable PEAR.Commenting.FunctionComment.Missing -- arrange/act/assert PHPUnit conventions.

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use OCA\Portaliq\Controller\ContributionController;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\InstanceLoopback;
use OCA\Portaliq\Service\InternalBaseUrl;
use OCA\Portaliq\Service\NotificationDispatchService;
use OCA\Portaliq\Service\PortalActionForwarder;
use OCA\Portaliq\Service\PortalAuditHook;
use OCA\Portaliq\Service\PortalFileReader;
use OCA\Portaliq\Service\PortalFileWriter;
use OCA\Portaliq\Service\PortalInboxReader;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer;
use OCA\Portaliq\Service\SubmissionReceiptService;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IRequest;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;
use OCA\Portaliq\Service\Identity\MandatedFiling;
use OCA\Portaliq\Service\Identity\MandateParties;
use OCA\Portaliq\Kernel\Contracts\MandatePartiesInterface;
use OCA\Portaliq\Kernel\Contracts\PortalMandateServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalPartyTreeResolverInterface;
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
 * @covers \OCA\Portaliq\Controller\ContributionController
 * @covers \OCA\Portaliq\Service\Identity\MandatedFiling
 * @uses   \OCA\Portaliq\Contribution\SessionPartyField
 * @uses   \OCA\Portaliq\Service\Identity\MandateParties
 * @uses   \OCA\Portaliq\Service\CaseActionsResolver
 * @uses   \OCA\Portaliq\Contribution\ActionConfigNormaliser
 * @uses   \OCA\Portaliq\Contribution\ActionFormShape
 * @uses   \OCA\Portaliq\Contribution\ActionGuards
 * @uses   \OCA\Portaliq\Contribution\ActionOptionsNormaliser
 * @uses   \OCA\Portaliq\Contribution\ActionScopeResolver
 * @uses   \OCA\Portaliq\Contribution\ActionSummaryNormaliser
 * @uses   \OCA\Portaliq\Contribution\CitizenWriteConfigNormaliser
 * @uses   \OCA\Portaliq\Contribution\CollectionConfigNormaliser
 * @uses   \OCA\Portaliq\Contribution\CollectionSchemaLabels
 * @uses   \OCA\Portaliq\Contribution\ConfirmationMailKeys
 * @uses   \OCA\Portaliq\Contribution\CreateActionMatcher
 * @uses   \OCA\Portaliq\Contribution\CreateBody
 * @uses   \OCA\Portaliq\Contribution\CrossRefConfigNormaliser
 * @uses   \OCA\Portaliq\Contribution\EndpointDraftSchema
 * @uses   \OCA\Portaliq\Contribution\FieldMap
 * @uses   \OCA\Portaliq\Contribution\FieldWidgetNormaliser
 * @uses   \OCA\Portaliq\Contribution\FormStepsNormaliser
 * @uses   \OCA\Portaliq\Contribution\GuestActionConfigNormaliser
 * @uses   \OCA\Portaliq\Contribution\InboxReplyConfigNormaliser
 * @uses   \OCA\Portaliq\Contribution\ItemListConfigNormaliser
 * @uses   \OCA\Portaliq\Contribution\ManifestValueNormaliser
 * @uses   \OCA\Portaliq\Contribution\OnCaseConfigNormaliser
 * @uses   \OCA\Portaliq\Contribution\PortalManifestNormaliser
 * @uses   \OCA\Portaliq\Contribution\PortalPageResolver
 * @uses   \OCA\Portaliq\Contribution\RequiredFieldsNormaliser
 * @uses   \OCA\Portaliq\Contribution\RowActionInputs
 * @uses   \OCA\Portaliq\Contribution\RowActionResolver
 * @uses   \OCA\Portaliq\Contribution\RowIdentifier
 * @uses   \OCA\Portaliq\Contribution\SchemaInputHintNormaliser
 * @uses   \OCA\Portaliq\Contribution\StartTileNormaliser
 * @uses   \OCA\Portaliq\Contribution\ThemeTagKeys
 * @uses   \OCA\Portaliq\Contribution\TimedTaskConfigNormaliser
 * @uses   \OCA\Portaliq\Kernel\ScopeClaims
 * @uses   \OCA\Portaliq\Kernel\Support\PortalBranchScope
 * @uses   \OCA\Portaliq\Kernel\Support\SessionTrust
 * @uses   \OCA\Portaliq\Service\InstanceLoopback
 * @uses   \OCA\Portaliq\Service\PortalActionForwarder
 * @uses   \OCA\Portaliq\Service\PortalCrossRefGuard
 * @uses   \OCA\Portaliq\Service\PortalUserDisplayNames
 * @uses   \OCA\Portaliq\Service\RequiredFieldsGuard
 * @uses \OCA\Portaliq\Contribution\ChoiceSubmitLabelKey
 * @uses \OCA\Portaliq\Contribution\CreateFollowUpKeys
 * @uses \OCA\Portaliq\Contribution\InboxFormActionNormaliser
 * @uses   \OCA\Portaliq\Contribution\EndpointCollectionSource
 * @uses   \OCA\Portaliq\Contribution\SensitiveActionKeys
 */
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Contribution\ActionKeyRules::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Contribution\CollectionActionResolvers::class)]
class ContributionControllerMandateTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 'intermediary', 'audience' => 'citizen', 'organisation' => '', 'trust' => 'substantial', 'jti' => 'jti-1'];

	/**
	 * The stored bodies.
	 *
	 * @var list<array<string, mixed>>
	 */
	private array $stored = [];

	private function filing(): MandatedFiling {
		$held     = [
			['id' => 'm-all', 'onBehalfOf' => 'kvk:12345678'],
			['id' => 'm-klacht', 'onBehalfOf' => 'kvk:12345678', 'caseTypes' => ['klacht']],
		];
		$mandates = $this->createMock(PortalMandateServiceInterface::class);
		$mandates->method('mandatesFor')->willReturnCallback(static fn (string $subjectRef): array => ($subjectRef === 'intermediary' ? $held : []));
		$mandates->method('activeMandate')->willReturnCallback(
			static function (array $list, string $mandateId = '') {
				foreach ($list as $mandate) {
					if ($mandate['id'] === $mandateId) {
						return $mandate;
					}
				}

				return null;
			}
		);
		$mandates->method('describe')->willReturnCallback(
			static fn (array $mandate): array => ['id' => $mandate['id'], 'organisation' => '', 'onBehalfOf' => '12345678', 'caseTypes' => ($mandate['caseTypes'] ?? [])]
		);
		$mandates->method('reachOf')->willReturn('organisation');
		$tree = $this->createMock(PortalPartyTreeResolverInterface::class);
		$tree->method('entitiesFor')->willReturn(['entities' => ['12345678'], 'refused' => false, 'bound' => []]);
		$parties = $this->createMock(MandatePartiesInterface::class);
		$parties->method('holdersOf')->willReturn(['subject:intermediary']);
		$parties->method('untyped')->willReturnCallback(static fn (string $value): string => (new MandateParties())->untyped(value: $value));

		return new MandatedFiling(mandates: $mandates, tree: $tree, parties: $parties);
	}//end filing()

	private function reader(): PortalObjectReader {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('resolveScopeValue')->willReturn('intermediary');

		return $reader;
	}//end reader()

	private function bezwaar(): array {
		return [
			'id'         => 'createBezwaar',
			'type'       => 'create',
			'label'      => 'Bezwaar maken',
			'register'   => 'dossiq',
			'schema'     => 'case',
			'scopeField' => 'portalSubject',
			'partyField' => 'portalParty',
			'fields'     => ['title'],
			'defaults'   => ['caseType' => 'bezwaar'],
		];
	}//end bezwaar()

	private function writer(): PortalObjectWriter {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('createObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, array $data): array {
				$this->stored[] = ['subjectRef' => $subjectRef, 'data' => $data];
				return array_merge($data, ['id' => 'case-1']);
			}
		);

		return $writer;
	}//end writer()

	public function testACaseFiledUnderAHeldMandateIsTheCompanys(): void {
		$controller = $this->controller(
			params: ['actionId' => 'createBezwaar', 'mandate' => 'm-all', 'title' => 'Bezwaar', 'portalParty' => 'kvk:99999999'],
			action: $this->bezwaar(),
			writer: $this->writer()
		);

		$this->assertSame(200, $controller->create('dossiq', 'case')->getStatus());
		$this->assertCount(1, $this->stored);
		$this->assertSame('kvk:12345678', $this->stored[0]['data']['portalParty']);
		// The person who filed stays the case's portal subject.
		$this->assertSame('intermediary', $this->stored[0]['subjectRef']);
	}//end testACaseFiledUnderAHeldMandateIsTheCompanys()

	public function testAMandateThatDoesNotCoverTheCaseTypeWritesNothing(): void {
		$controller = $this->controller(
			params: ['actionId' => 'createBezwaar', 'mandate' => 'm-klacht', 'title' => 'Bezwaar'],
			action: $this->bezwaar(),
			writer: $this->writer()
		);

		$response = $controller->create('dossiq', 'case');

		$this->assertSame(403, $response->getStatus());
		$this->assertSame(['error' => 'mandate_refused'], $response->getData());
		$this->assertSame([], $this->stored);
	}//end testAMandateThatDoesNotCoverTheCaseTypeWritesNothing()

	public function testAMandateTheSessionDoesNotHoldWritesNothing(): void {
		$controller = $this->controller(
			params: ['actionId' => 'createBezwaar', 'mandate' => 'not-mine', 'title' => 'Bezwaar'],
			action: $this->bezwaar(),
			writer: $this->writer()
		);

		$this->assertSame(403, $controller->create('dossiq', 'case')->getStatus());
		$this->assertSame([], $this->stored);
	}//end testAMandateTheSessionDoesNotHoldWritesNothing()

	public function testYourselfFilesAsThePerson(): void {
		$controller = $this->controller(
			params: ['actionId' => 'createBezwaar', 'mandate' => 'self', 'title' => 'Bezwaar'],
			action: $this->bezwaar(),
			writer: $this->writer()
		);

		$this->assertSame(200, $controller->create('dossiq', 'case')->getStatus());
		$this->assertSame('subject:intermediary', $this->stored[0]['data']['portalParty']);

		// Without a mandate parameter at all, the same person files as themselves.
		$this->stored = [];
		$plain        = $this->controller(
			params: ['actionId' => 'createBezwaar', 'title' => 'Bezwaar'],
			action: $this->bezwaar(),
			writer: $this->writer()
		);
		$this->assertSame(200, $plain->create('dossiq', 'case')->getStatus());
		$this->assertSame('subject:intermediary', $this->stored[0]['data']['portalParty']);
	}//end testYourselfFilesAsThePerson()

	private function controller(
		array $params,
		array $action,
		?PortalObjectWriter $writer = null,
		array &$sent = [],
		?AuditTrailService $auditor = null,
		?array $subject = self::SUBJECT,
		?PortalObjectReader $reader = null,
	): ContributionController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn($subject === null ? '' : 'Bearer token');
		$request->method('getParam')->willReturnCallback(fn (string $key, mixed $default = null) => ($params[$key] ?? $default));

		$schemas = $this->createMock(PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn(['required' => [], 'properties' => []]);
		$normalised = (new PortalManifestNormaliser($schemas))->normalise(['collections' => [], 'actions' => [$action]]);
		$app        = 'dossiq';
		$aggregate  = ['contributions' => [['app' => $app, 'collections' => [], 'actions' => $normalised['actions']]]];

		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn($aggregate);
		$registry->method('aggregateAnonymous')->willReturn($aggregate);

		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn($subject);
		$assertions = $this->createMock(SubjectAssertionIssuer::class);
		$assertions->method('issueAssertion')->willReturn('ASSERTION_JWT_HERE');

		$response = $this->createMock(IResponse::class);
		$response->method('getBody')->willReturn('{"identifier":"2026-0003"}');
		$response->method('getStatusCode')->willReturn(200);
		$client = $this->createMock(IClient::class);
		$client->method('post')->willReturnCallback(
			function (string $uri, array $options) use (&$sent, $response) {
				$sent = $options;
				return $response;
			}
		);
		$clientService = $this->createMock(IClientService::class);
		$clientService->method('newClient')->willReturn($client);
		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('getAbsoluteURL')->willReturnCallback(fn (string $path) => 'https://cloud.example' . $path);

		$reader ??= $this->reader();

		return new ContributionController(
			$request,
			$registry,
			$session,
			$reader,
			($writer ?? $this->createMock(PortalObjectWriter::class)),
			$this->createMock(PortalFileWriter::class),
			$this->createMock(PortalFileReader::class),
			$this->createMock(PortalInboxReader::class),
			$this->createMock(PortalAuditHook::class),
			new PortalActionForwarder($request, new InstanceLoopback($clientService, $urls, $this->createMock(InternalBaseUrl::class), $this->createMock(LoggerInterface::class)), $assertions),
			($auditor ?? $this->createMock(AuditTrailService::class)),
			$this->createMock(SubmissionReceiptService::class),
			$this->createMock(NotificationDispatchService::class),
			$this->createMock(LoggerInterface::class),
			new CaseRowMarker(),
			new CreateActionMatcher(),
			new CreateBody(),
			new InboxMessageFields(),
			new PageChoice(),
			new RequestedPortal(),
			new RequiredFieldsGuard(),
			new RowIdentifier(),
			new ThemeChoice(),
			new VisibleFromGate(),
			new WriteRefusal(),
			mandatedFiling: $this->filing()
		);
	}//end controller()
}//end class
