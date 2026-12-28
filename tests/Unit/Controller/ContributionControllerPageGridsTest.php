<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @license EUPL-1.2
 * @copyright 2026 Conduction B.V.
 */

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
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\CaseRowMarker;
use OCA\Portaliq\Service\Cms\PortalPageGrids;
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
use OCA\Portaliq\Service\RequestedPortal;
use OCA\Portaliq\Service\RequiredFieldsGuard;
use OCA\Portaliq\Service\SubmissionReceiptService;
use OCA\Portaliq\Service\VisibleFromGate;
use OCA\Portaliq\Service\WriteRefusal;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * The contributions a resident reads carry the serving portal's page grids,
 * and a request that names no portal still gets its contributions.
 *
 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-2
 */
class ContributionControllerPageGridsTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 'sub-1', 'audience' => 'client', 'organisation' => 'org-1', 'trust' => 'low', 'jti' => 'j1'];

	/**
	 * A controller for a signed-in resident whose request names this portal.
	 *
	 * @param string          $portal    The X-Portaliq-Portal header; '' for none.
	 * @param PortalPageGrids $pageGrids The grid reader.
	 *
	 * @return ContributionController
	 */
	private function controller(string $portal, PortalPageGrids $pageGrids): ContributionController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturnCallback(
			static fn (string $name): string => match ($name) {
				'Authorization' => 'Bearer client-session-token',
				'X-Portaliq-Portal' => $portal,
				default => '',
			}
		);
		$request->method('getParam')->willReturn(null);

		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => [['app' => 'portaliq', 'pages' => [['id' => 'overzicht']]]]]);
		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn(self::SUBJECT);

		return new ContributionController(
			request: $request,
			registry: $registry,
			session: $session,
			reader: $this->createMock(PortalObjectReader::class),
			writer: $this->createMock(PortalObjectWriter::class),
			fileWriter: $this->createMock(PortalFileWriter::class),
			fileReader: $this->createMock(PortalFileReader::class),
			schemaReader: $this->createMock(PortalSchemaReader::class),
			inboxReader: $this->createMock(PortalInboxReader::class),
			auditHook: $this->createMock(PortalAuditHook::class),
			forwarder: $this->createMock(PortalActionForwarder::class),
			auditor: $this->createMock(AuditTrailService::class),
			receiptService: $this->createMock(SubmissionReceiptService::class),
			notificationDispatch: $this->createMock(NotificationDispatchService::class),
			logger: $this->createMock(LoggerInterface::class),
			caseRowMarker: new CaseRowMarker(), createActionMatcher: new CreateActionMatcher(), createBody: new CreateBody(), inboxMessageFields: new InboxMessageFields(), pageChoice: new PageChoice(), requestedPortal: new RequestedPortal(), requiredFieldsGuard: new RequiredFieldsGuard(), rowIdentifier: new RowIdentifier(), themeChoice: new ThemeChoice(), visibleFromGate: new VisibleFromGate(), writeRefusal: new WriteRefusal(),
			pageGrids: $pageGrids
		);
	}//end controller()

	/**
	 * A request without a portal reads its contributions; the grid reader is
	 * asked for no portal and adds nothing.
	 *
	 * @return void
	 */
	public function testARequestThatNamesNoPortalStillReadsItsContributions(): void {
		$grids = $this->createMock(PortalPageGrids::class);
		$grids->expects($this->once())->method('withGrids')
			->with($this->anything(), '')
			->willReturnArgument(0);

		$response = $this->controller(portal: '', pageGrids: $grids)->index();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('overzicht', $response->getData()['contributions'][0]['pages'][0]['id']);
	}//end testARequestThatNamesNoPortalStillReadsItsContributions()

	/**
	 * The serving portal's slug reaches the grid reader.
	 *
	 * @return void
	 */
	public function testTheServingPortalReachesTheGridReader(): void {
		$grids = $this->createMock(PortalPageGrids::class);
		$grids->expects($this->once())->method('withGrids')
			->with($this->anything(), 'open-tilburg')
			->willReturnArgument(0);

		$this->assertSame(Http::STATUS_OK, $this->controller(portal: 'open-tilburg', pageGrids: $grids)->index()->getStatus());
	}//end testTheServingPortalReachesTheGridReader()
}//end class
