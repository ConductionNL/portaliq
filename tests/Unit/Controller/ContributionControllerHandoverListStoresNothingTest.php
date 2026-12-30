<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\CreateActionMatcher;
use OCA\Portaliq\Contribution\CreateBody;
use OCA\Portaliq\Contribution\InboxMessageFields;
use OCA\Portaliq\Contribution\PageChoice;
use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Contribution\RowIdentifier;
use OCA\Portaliq\Contribution\ThemeChoice;
use OCA\Portaliq\Controller\ContributionController;
use OCA\Portaliq\Kernel\Contracts\DestinationDraftInterface;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\CaseRowMarker;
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
use OCA\Portaliq\Service\RequestedPortal;
use OCA\Portaliq\Service\RequiredFieldsGuard;
use OCA\Portaliq\Service\SubmissionReceiptService;
use OCA\Portaliq\Service\VisibleFromGate;
use OCA\Portaliq\Service\WriteRefusal;
use OCP\Http\Client\IResponse;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Keepiq's handover list is read through its own endpoint action, and portaliq
 * only relays it: the forward writes no object, file, receipt or draft, and the
 * audit names no label, status or expiry (keepiq portal-handover, "The portal
 * reads, portaliq stores nothing", board conduction/PtCredentials).
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
class ContributionControllerHandoverListStoresNothingTest extends TestCase {
	private const SUBJECT = [
		'subjectRef'   => 'fatima',
		'audience'     => 'client',
		'organisation' => 'zuiddrecht',
		'trust'        => 'substantial',
		'jti'          => 'jti-1',
	];

	/**
	 * The list action as keepiq's contribution declares it.
	 */
	private const ACTION = [
		'id'        => 'listCredentialHandovers',
		'type'      => 'endpoint-forward',
		'endpoint'  => '/apps/keepiq/api/portal/handovers',
		'method'    => 'POST',
		'fields'    => ['environmentRef'],
		'minTrust'  => 'low',
		'sensitive' => false,
	];

	/**
	 * What keepiq answers: one waiting item.
	 */
	private const ROWS = [
		'summary' => ['sent' => 1],
		'results' => [
			[
				'itemId'    => 'item-1',
				'label'     => 'API-sleutel OpenRegister',
				'status'    => 'sent',
				'expiresAt' => '2026-12-30T09:00:00+01:00',
			],
		],
	];

	/**
	 * The list is relayed as keepiq answered it, and portaliq writes nothing of it.
	 *
	 * @return void
	 */
	public function testTheListIsRelayedAndNothingIsStored(): void {
		$audited  = [];
		$response = $this->controller(audited: $audited)->action('keepiq', 'listCredentialHandovers');

		$this->assertSame(expected: 200, actual: $response->getStatus());
		$this->assertSame(expected: self::ROWS, actual: $response->getData());

		$this->assertNotSame(expected: [], actual: $audited, message: 'the forward is audited');
		$trail = json_encode(value: $audited, flags: JSON_UNESCAPED_UNICODE);
		$this->assertStringNotContainsString(needle: 'API-sleutel OpenRegister', haystack: (string) $trail);
		$this->assertStringNotContainsString(needle: '2026-12-30', haystack: (string) $trail);
		$this->assertStringNotContainsString(needle: '"sent"', haystack: (string) $trail);
	}//end testTheListIsRelayedAndNothingIsStored()

	/**
	 * The controller with keepiq's list action contributed and the forward answering its rows.
	 * Every store portaliq has fails the test when it is called; the audit calls are kept.
	 *
	 * @param array<int, array<int, mixed>> $audited The audit calls, filled by reference.
	 *
	 * @return ContributionController
	 */
	private function controller(array &$audited): ContributionController {
		$params  = ['environmentRef' => 'zuiddrecht.conduction.cloud'];
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$request->method('getParam')->willReturnCallback(
			callback: static fn (string $key, mixed $default = null) => ($params[$key] ?? $default)
		);
		$request->method('getParams')->willReturn($params);

		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn(
			value: ['contributions' => [['app' => 'keepiq', 'collections' => [], 'actions' => [self::ACTION]]]]
		);

		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn(self::SUBJECT);

		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('resolveScopeValue')->willReturn('fatima');

		$answer = $this->createMock(IResponse::class);
		$answer->method('getStatusCode')->willReturn(200);
		$forwarder = $this->createMock(PortalActionForwarder::class);
		$forwarder->expects($this->once())->method('forward')->willReturn($answer);
		$forwarder->method('decodeBody')->willReturn(self::ROWS);

		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method($this->anything());
		$fileWriter = $this->createMock(PortalFileWriter::class);
		$fileWriter->expects($this->never())->method($this->anything());
		$receipts = $this->createMock(SubmissionReceiptService::class);
		$receipts->expects($this->never())->method('record');
		$destinations = $this->createMock(DestinationDraftInterface::class);
		$destinations->expects($this->never())->method($this->anything());

		$auditor = $this->createMock(AuditTrailService::class);
		$auditor->method($this->anything())->willReturnCallback(
			callback: static function (mixed ...$args) use (&$audited): mixed {
				$audited[] = $args;
				return null;
			}
		);

		return new ContributionController(
			request: $request,
			registry: $registry,
			session: $session,
			reader: $reader,
			writer: $writer,
			fileWriter: $fileWriter,
			fileReader: $this->createMock(PortalFileReader::class),
			inboxReader: $this->createMock(PortalInboxReader::class),
			auditHook: $this->createMock(PortalAuditHook::class),
			forwarder: $forwarder,
			auditor: $auditor,
			receiptService: $receipts,
			notificationDispatch: $this->createMock(NotificationDispatchService::class),
			logger: $this->createMock(LoggerInterface::class),
			drafts: $this->createMock(ActionDraft::class),
			destinations: $destinations,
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
			writeRefusal: new WriteRefusal()
		);
	}//end controller()
}//end class
