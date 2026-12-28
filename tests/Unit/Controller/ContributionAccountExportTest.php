<?php

/**
 * ContributionController asks for everything the portal shows a resident as
 * one zip behind a mailed link, and hands that zip out once to the resident
 * who asked (download-everything-we-hold).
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
 * @spec openspec/changes/archive/2026-12-05-download-everything-we-hold/tasks.md#1
 */

declare(strict_types=1);

// phpcs:disable PEAR.Commenting.FunctionComment.Missing -- arrange/act/assert PHPUnit conventions.

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\CreateActionMatcher;
use OCA\Portaliq\Contribution\CreateBody;
use OCA\Portaliq\Contribution\InboxMessageFields;
use OCA\Portaliq\Contribution\PageChoice;
use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Contribution\RowIdentifier;
use OCA\Portaliq\Contribution\ThemeChoice;
use OCA\Portaliq\Controller\ContributionController;
use OCA\Portaliq\Kernel\Contracts\AccountExportInterface;
use OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\CaseRowMarker;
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
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Service\RequestedPortal;
use OCA\Portaliq\Service\RequiredFieldsGuard;
use OCA\Portaliq\Service\SubmissionReceiptService;
use OCA\Portaliq\Service\VisibleFromGate;
use OCA\Portaliq\Service\WriteRefusal;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\DataDownloadResponse;
use OCP\Http\Client\IClientService;
use OCP\IRequest;
use OCP\IURLGenerator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * @covers \OCA\Portaliq\Controller\ContributionController
 * @uses   \OCA\Portaliq\Kernel\Support\SessionTrust
 * @uses   \OCA\Portaliq\Kernel\Support\PortalBranchScope
 * @uses   \OCA\Portaliq\Service\InstanceLoopback
 * @uses   \OCA\Portaliq\Service\PortalActionForwarder
 * @uses   \OCA\Portaliq\Service\PortalUserDisplayNames
 * @uses   \OCA\Portaliq\Service\VisibleFromGate
 * @uses   \OCA\Portaliq\Contribution\CreateBody
 * @uses   \OCA\Portaliq\Service\Branch\BranchNumber
 * @uses   \OCA\Portaliq\Service\CaseTypeColumns\ColumnOverrides
 * @uses   \OCA\Portaliq\Service\Tenancy\SchemaTenancy
 * @uses   \OCA\Portaliq\Contribution\SubjectCollectionRows
 * @uses   \OCA\Portaliq\Contribution\PortalHiddenFields
 */
class ContributionAccountExportTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 's1', 'audience' => 'citizen', 'organisation' => '', 'trust' => 'substantial', 'roles' => [], 'jti' => 'j'];

	private MockObject $reader;

	/**
	 * The collections the aggregate declares, by app.
	 *
	 * @return array<string, mixed>
	 */
	private function aggregate(): array {
		return ['contributions' => [
			['app' => 'dossiq', 'collections' => [
				['id' => 'cases', 'label' => 'Mijn zaken', 'register' => 'dossiq', 'schema' => 'case', 'scopeField' => 'subjectRef', 'fields' => ['title']],
				['id' => 'news', 'label' => 'Nieuws', 'register' => 'dossiq', 'schema' => 'news', 'anonymous' => true],
				['id' => 'secret', 'label' => 'Geheim', 'register' => 'dossiq', 'schema' => 'secret', 'minTrust' => 'high'],
				['id' => 'broken', 'label' => 'Kapot', 'register' => '', 'schema' => 'x'],
				'not-a-collection',
			]],
			['collections' => [
				['title' => 'Betalingen', 'register' => 'budgetiq', 'schema' => 'payment'],
			]],
		]];
	}//end aggregate()

	private function controller(?AccountExportInterface $export, ?array $subject=self::SUBJECT): ContributionController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturnMap([['Authorization', 'Bearer t']]);
		$request->method('getParam')->willReturn('');
		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn($this->aggregate());
		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn($subject);
		$this->reader = $this->createMock(PortalObjectReader::class);
		$urls         = $this->createMock(IURLGenerator::class);

		return new ContributionController(
			$request,
			$registry,
			$session,
			$this->reader,
			$this->createMock(PortalObjectWriter::class),
			$this->createMock(PortalFileWriter::class),
			$this->createMock(PortalFileReader::class),
			$this->createMock(PortalInboxReader::class),
			$this->createMock(PortalAuditHook::class),
			new PortalActionForwarder($request, new InstanceLoopback($this->createMock(IClientService::class), $urls, $this->createMock(InternalBaseUrl::class), $this->createMock(LoggerInterface::class)), $this->createMock(SubjectAssertionIssuer::class)),
			$this->createMock(AuditTrailService::class),
			$this->createMock(SubmissionReceiptService::class),
			$this->createMock(NotificationDispatchService::class),
			$this->createMock(LoggerInterface::class),
			caseRowMarker: new CaseRowMarker(), createActionMatcher: new CreateActionMatcher(), createBody: new CreateBody(), inboxMessageFields: new InboxMessageFields(), pageChoice: new PageChoice(), requestedPortal: new RequestedPortal(), requiredFieldsGuard: new RequiredFieldsGuard(), rowIdentifier: new RowIdentifier(), themeChoice: new ThemeChoice(), visibleFromGate: new VisibleFromGate(), writeRefusal: new WriteRefusal(),
			accountExport: $export
		);
	}//end controller()

	public function testWithoutASessionTheExportIs401(): void {
		$export = $this->createMock(AccountExportInterface::class);
		$export->expects($this->never())->method('request');
		$export->expects($this->never())->method('take');
		$controller = $this->controller($export, null);

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->exportAll()->getStatus());
		$this->assertSame(['authenticated' => false], $controller->exportAll()->getData());
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->downloadExport('tok')->getStatus());
	}//end testWithoutASessionTheExportIs401()

	public function testWithoutTheServiceTheExportIs404(): void {
		$controller = $this->controller(null);

		$this->assertSame(['error' => 'not_found'], $controller->exportAll()->getData());
		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->exportAll()->getStatus());
		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->downloadExport('tok')->getStatus());
	}//end testWithoutTheServiceTheExportIs404()

	public function testAskedWithinTheHourIsRefusedBeforeAnythingIsRead(): void {
		$export = $this->createMock(AccountExportInterface::class);
		$export->method('tooSoon')->willReturn(true);
		$export->expects($this->never())->method('request');
		$controller = $this->controller($export);
		$this->reader->expects($this->never())->method('readCollection');

		$response = $controller->exportAll();

		$this->assertSame(Http::STATUS_TOO_MANY_REQUESTS, $response->getStatus());
		$this->assertSame(['error' => 'too_soon'], $response->getData());
	}//end testAskedWithinTheHourIsRefusedBeforeAnythingIsRead()

	public function testTheExportHoldsOnlyTheSubjectsOwnReachableCollections(): void {
		$parts  = null;
		$export = $this->createMock(AccountExportInterface::class);
		$export->method('tooSoon')->willReturn(false);
		$export->expects($this->once())->method('request')->willReturnCallback(
			function (array $subject, array $given) use (&$parts): string {
				$this->assertSame('s1', $subject['subjectRef']);
				$parts = $given;
				return AccountExportInterface::SENT;
			}
		);
		$controller = $this->controller($export);
		$read       = [];
		$this->reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema) use (&$read): array {
				$read[] = $register . '/' . $schema;
				return [['id' => $schema . '-1', 'title' => 'Rij']];
			}
		);

		$response = $controller->exportAll();

		$this->assertSame(Http::STATUS_ACCEPTED, $response->getStatus());
		$this->assertSame(['sent' => true], $response->getData());
		$this->assertSame(['dossiq/case', 'budgetiq/payment'], $read, 'anonymous, out-of-trust and incomplete collections are never read');
		$this->assertCount(2, $parts);
		$this->assertSame(['app' => 'dossiq', 'collection' => 'cases', 'title' => 'Mijn zaken'], array_diff_key($parts[0], ['rows' => true]));
		$this->assertSame(['app' => '', 'collection' => 'payment', 'title' => 'Betalingen'], array_diff_key($parts[1], ['rows' => true]));
		$this->assertNotSame([], $parts[0]['rows']);
	}//end testTheExportHoldsOnlyTheSubjectsOwnReachableCollections()

	/**
	 * @return array<string, array{0: string, 1: int, 2: array<string, mixed>}>
	 */
	public static function outcomes(): array {
		return [
			'too soon'   => [AccountExportInterface::TOO_SOON, Http::STATUS_TOO_MANY_REQUESTS, ['error' => 'too_soon']],
			'no address' => [AccountExportInterface::NO_ADDRESS, Http::STATUS_CONFLICT, ['error' => 'no_address']],
			'failed'     => [AccountExportInterface::FAILED, Http::STATUS_SERVICE_UNAVAILABLE, ['error' => 'unavailable']],
		];
	}//end outcomes()

	#[DataProvider('outcomes')]
	public function testEachOutcomeOfTheRequestHasItsOwnAnswer(string $status, int $code, array $body): void {
		$export = $this->createMock(AccountExportInterface::class);
		$export->method('tooSoon')->willReturn(false);
		$export->method('request')->willReturn($status);
		$controller = $this->controller($export);
		$this->reader->method('readCollection')->willReturn([]);

		$response = $controller->exportAll();

		$this->assertSame($code, $response->getStatus());
		$this->assertSame($body, $response->getData());
	}//end testEachOutcomeOfTheRequestHasItsOwnAnswer()

	public function testAnUnknownTokenIs404(): void {
		$export = $this->createMock(AccountExportInterface::class);
		$export->expects($this->once())->method('take')->with(self::SUBJECT, 'nope')->willReturn(null);
		$controller = $this->controller($export);

		$response = $controller->downloadExport('nope');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testAnUnknownTokenIs404()

	public function testAKnownTokenDownloadsTheZipOnce(): void {
		if (class_exists(\Symfony\Component\HttpFoundation\HeaderUtils::class) === false) {
			// DownloadResponse builds its Content-Disposition with Symfony's HeaderUtils,
			// which a Nextcloud server ships and the bare unit vendor does not.
			$this->markTestSkipped('symfony/http-foundation is not installed');
		}

		$export = $this->createMock(AccountExportInterface::class);
		$export->expects($this->once())->method('take')->with(self::SUBJECT, 'tok')->willReturn('PK-zip-bytes');
		$controller = $this->controller($export);

		$response = $controller->downloadExport('tok');

		$this->assertInstanceOf(DataDownloadResponse::class, $response);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('PK-zip-bytes', $response->render());
		$this->assertSame('application/zip', $response->getHeaders()['Content-Type']);
		$this->assertStringContainsString('export-' . gmdate('Y-m-d') . '.zip', $response->getHeaders()['Content-Disposition']);
	}//end testAKnownTokenDownloadsTheZipOnce()
}//end class
