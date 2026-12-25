<?php

/**
 * A create with a live draft of its action sends that draft (decision 180):
 * the draft leaves status draft through OpenRegister's submit service, with
 * its owner portal:<subjectRef>, and no second object is written.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-saved-form-is-a-draft-of-its-destination-object-req-pifo-008
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Controller\ContributionController;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\Intake\ActionDraft;
use OCA\Portaliq\Service\NotificationDispatchService;
use OCA\Portaliq\Service\PortalActionForwarder;
use OCA\Portaliq\Service\PortalAuditHook;
use OCA\Portaliq\Service\PortalFileReader;
use OCA\Portaliq\Service\PortalFileWriter;
use OCA\Portaliq\Service\PortalInboxReader;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Service\SubmissionReceiptService;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\FormSubmitFake;
use OCA\Portaliq\Service\Intake\DestinationSubmit;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\PortalOwnerDraft;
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
 * A create action's field that takes its options from a collection the
 * subject reads refuses a value it did not offer (action-field-options-from-collection).
 *
 * @covers \OCA\Portaliq\Controller\ContributionController
 * @uses \OCA\Portaliq\Contribution\ActionFieldOptions
 * @uses \OCA\Portaliq\Contribution\OptionsFromResolver
 * @uses \OCA\Portaliq\Contribution\OptionSource
 * @uses \OCA\Portaliq\Contribution\SubjectCollectionRows
 * @uses \OCA\Portaliq\Service\Intake\ActionDraft
 * @uses \OCA\Portaliq\Service\Intake\ActionAnswerFields
 * @uses \OCA\Portaliq\Service\Intake\DestinationDraft
 * @uses \OCA\Portaliq\Service\Intake\DestinationSubmit
 * @uses \OCA\Portaliq\Contribution\ActionScopeResolver
 * @uses \OCA\Portaliq\Contribution\CreateActionMatcher
 * @uses \OCA\Portaliq\Contribution\CreateBody
 * @uses \OCA\Portaliq\Kernel\Support\PortalBranchScope
 * @uses \OCA\Portaliq\Service\PortalCrossRefGuard
 * @uses \OCA\Portaliq\Service\PortalSessionService
 * @uses \OCA\Portaliq\Service\PortalUserDisplayNames
 * @uses \OCA\Portaliq\Service\RequiredFieldsGuard
 * @uses \OCA\Portaliq\Contribution\RowIdentifier
 * @uses \OCA\Portaliq\Kernel\Support\SessionTrust
 * @uses \OCA\Portaliq\Contribution\EndpointDraftSchema
 * @uses \OCA\Portaliq\Contribution\FieldMap
 * @uses \OCA\Portaliq\Contribution\SessionPartyField
 * @uses \OCA\Portaliq\Contribution\PortalHiddenFields
 * @uses \OCA\Portaliq\Service\Branch\BranchNumber
 * @uses \OCA\Portaliq\Service\CaseTypeColumns\ColumnOverrides
 * @uses \OCA\Portaliq\Service\Tenancy\SchemaTenancy
 * @uses \OCA\Portaliq\Service\VisibleFromGate
 * @uses \OCA\Portaliq\Contribution\RowActionFiles
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */
class ContributionControllerActionOptionsTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 'sanne', 'audience' => 'resident', 'organisation' => '', 'trust' => 'low', 'jti' => 'jti-1'];

	private const ACTION = [
		'id' => 'request',
		'type' => 'create',
		'register' => 'dossiq',
		'schema' => 'case',
		'fields' => ['title', 'environment'],
		'fieldConfigs' => [
			'environment' => [
				'optionsFrom' => ['app' => 'stackiq', 'collection' => 'myEnvironments', 'value' => 'id', 'label' => 'name', 'extra' => [['value' => 'anders', 'label' => 'Anders']]],
			],
		],
	];

	private const ENDPOINT_ACTION = [
		'id' => 'askAboutEnvironment',
		'endpoint' => '/index.php/apps/dossiq/api/portal/questions',
		'method' => 'POST',
		'fields' => ['environment', 'text'],
		'fieldConfigs' => self::ACTION['fieldConfigs'],
	];

	private const COLLECTION = ['id' => 'myEnvironments', 'register' => 'stackiq', 'schema' => 'environment', 'scopeField' => 'clientRef'];

	private const ROWS = [['id' => 'env-1', 'name' => 'Productie'], ['id' => 'env-2', 'name' => 'Test']];

	private FormSubmitFake $fake;

	public function testAnOfferedValueIsWritten(): void {
		foreach (['env-2', 'anders', ''] as $value) {
			$writer = $this->writer();
			$writer->expects($this->once())->method('createObject')->willReturn(['id' => 'new-1']);

			$response = $this->controller(writer: $writer, params: ['environment' => $value], collection: self::COLLECTION, rows: self::ROWS)->create('dossiq', 'case');

			$this->assertSame(['object' => ['id' => 'new-1']], $response->getData(), $value);
		}
	}//end testAnOfferedValueIsWritten()

	public function testAValueNotOfferedIsRefusedAndNothingIsWritten(): void {
		$writer = $this->writer();
		$writer->expects($this->never())->method('createObject');

		$response = $this->controller(writer: $writer, params: ['environment' => 'env-of-org-2'], collection: self::COLLECTION, rows: self::ROWS)->create('dossiq', 'case');

		$this->assertSame(422, $response->getStatus());
		$this->assertSame(['error' => 'option_not_offered', 'field' => 'environment'], $response->getData());
	}//end testAValueNotOfferedIsRefusedAndNothingIsWritten()

	public function testAnEndpointActionRefusesAValueNotOfferedBeforeItForwards(): void {
		$writer = $this->writer();
		$writer->expects($this->never())->method('createObject');

		$response = $this->controller(writer: $writer, params: ['environment' => 'env-of-org-2', 'text' => 'Hoi'], collection: self::COLLECTION, rows: self::ROWS)->action('dossiq', 'askAboutEnvironment');

		$this->assertSame(422, $response->getStatus());
		$this->assertSame(['error' => 'option_not_offered', 'field' => 'environment'], $response->getData());
	}//end testAnEndpointActionRefusesAValueNotOfferedBeforeItForwards()

	public function testACollectionAboveTheSubjectsTrustLeavesTheFieldFreeText(): void {
		$writer = $this->writer();
		$writer->expects($this->once())->method('createObject')->willReturn(['id' => 'new-1']);

		$response = $this->controller(writer: $writer, params: ['environment' => 'typed'], collection: self::COLLECTION + ['minTrust' => 'high'], rows: self::ROWS)->create('dossiq', 'case');

		$this->assertSame(['object' => ['id' => 'new-1']], $response->getData());
	}//end testACollectionAboveTheSubjectsTrustLeavesTheFieldFreeText()

	public function testAnUnknownCollectionLeavesTheFieldFreeText(): void {
		$writer = $this->writer();
		$writer->expects($this->once())->method('createObject')->willReturn(['id' => 'new-1']);

		$response = $this->controller(writer: $writer, params: ['environment' => 'typed'], collection: ['id' => 'otherCollection'] + self::COLLECTION, rows: self::ROWS)->create('dossiq', 'case');

		$this->assertSame(['object' => ['id' => 'new-1']], $response->getData());
	}//end testAnUnknownCollectionLeavesTheFieldFreeText()

	public function testAFailedReadIsLoggedAndLeavesTheFieldFreeText(): void {
		$writer = $this->writer();
		$writer->expects($this->once())->method('createObject')->willReturn(['id' => 'new-1']);
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->atLeastOnce())->method('warning')->with($this->stringContains('action field options unread'));
		$rows = static function (): array {
			throw new \RuntimeException('reader down');
		};

		$response = $this->controller(writer: $writer, params: ['environment' => 'typed'], collection: self::COLLECTION, rows: $rows, logger: $logger)->create('dossiq', 'case');

		$this->assertSame(['object' => ['id' => 'new-1']], $response->getData());
	}//end testAFailedReadIsLoggedAndLeavesTheFieldFreeText()

	/**
	 * A writer double whose stamp sets the scope field.
	 */
	private function writer(): PortalObjectWriter {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('stamp')->willReturnCallback(
			static fn (string $schema, string $scopeField, string $subjectRef, string $organisation, array $data): array => array_merge($data, [$scopeField => $subjectRef])
		);

		return $writer;
	}//end writer()

	/**
	 * The controller with one stackiq collection the subject may read.
	 *
	 * @param PortalObjectWriter     $writer     The writer double.
	 * @param array<string, mixed>   $params     The submitted fields.
	 * @param array<string, mixed>   $collection The stackiq collection in the aggregate.
	 * @param \Closure|array<int, mixed> $rows  What reading it answers.
	 * @param LoggerInterface|null   $logger     The logger.
	 */
	private function controller(PortalObjectWriter $writer, array $params, array $collection, \Closure|array $rows, ?LoggerInterface $logger = null): ContributionController {
		$outcome = [];
		$found   = null;
		$drafts  = null;
		$params  = ['actionId' => 'request', 'title' => 'Whole'] + $params;
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturnCallback(static fn (string $name): string => ($name === 'Idempotency-Key' ? 'key-7' : 'Bearer token'));
		$request->method('getParam')->willReturnCallback(static fn (string $key, mixed $default = null) => ($params[$key] ?? $default));
		$request->method('getParams')->willReturn($params);

		$aggregate = [
			'contributions' => [
				['app' => 'dossiq', 'collections' => [], 'actions' => [self::ACTION, self::ENDPOINT_ACTION]],
				['app' => 'stackiq', 'collections' => [$collection], 'actions' => []],
			],
		];
		$registry  = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn($aggregate);

		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn(self::SUBJECT);

		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('resolveScopeValue')->willReturn('sanne');
		if ($rows instanceof \Closure) {
			$reader->method('readCollection')->willReturnCallback($rows);
		} else {
			$reader->method('readCollection')->willReturn($rows);
		}

		$this->fake        = new FormSubmitFake(outcome: $outcome);
		$this->fake->found = $found;
		$destinations      = new PortalOwnerDraft($this->fake->container(), $this->createMock(LoggerInterface::class), new DestinationSubmit($this->fake->container(), $this->createMock(LoggerInterface::class)));

		return new ContributionController(
			request: $request,
			registry: $registry,
			session: $session,
			reader: $reader,
			writer: $writer,
			fileWriter: $this->createMock(PortalFileWriter::class),
			fileReader: $this->createMock(PortalFileReader::class),
			inboxReader: $this->createMock(PortalInboxReader::class),
			auditHook: $this->createMock(PortalAuditHook::class),
			forwarder: $this->createMock(PortalActionForwarder::class),
			auditor: $this->createMock(AuditTrailService::class),
			receiptService: $this->createMock(SubmissionReceiptService::class),
			notificationDispatch: $this->createMock(NotificationDispatchService::class),
			logger: ($logger ?? $this->createMock(LoggerInterface::class)),
			drafts: ($drafts ?? new ActionDraft(registry: $registry, reader: $reader, writer: $writer, drafts: $destinations, createBody: new CreateBody())),
			destinations: $destinations, caseRowMarker: new CaseRowMarker(), createActionMatcher: new CreateActionMatcher(), createBody: new CreateBody(), inboxMessageFields: new InboxMessageFields(), pageChoice: new PageChoice(), requestedPortal: new RequestedPortal(), requiredFieldsGuard: new RequiredFieldsGuard(), rowIdentifier: new RowIdentifier(), themeChoice: new ThemeChoice(), visibleFromGate: new VisibleFromGate(), writeRefusal: new WriteRefusal()
		);
	}//end controller()
}//end class
