<?php

/**
 * NewsGuardianControllerTest
 *
 * @category Test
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
 * @spec openspec/changes/news-and-newsletter-authoring/design.md#api-design
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\NewsGuardianController;
use OCA\Portaliq\Service\Identity\PortalSelfServiceService;
use OCA\Portaliq\Service\NewsFeedReader;
use OCA\Portaliq\Service\NewsReadReceiptService;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The guardian-facing feed/read/archive endpoints: every handler MUST fail
 * closed 401 without a resolved subject, and never accept a client-supplied
 * subject reference.
 *
 * @spec openspec/changes/news-and-newsletter-authoring/design.md#api-design
 */
class NewsGuardianControllerTest extends TestCase {

	/**
	 * @param array<string, mixed>|null $subject The bearer-resolved subject.
	 */
	private function controller(
		?array $subject,
		?NewsFeedReader $feedReader = null,
		?NewsReadReceiptService $readReceipts = null,
	): NewsGuardianController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');

		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn($subject);

		return new NewsGuardianController(
			$request,
			$session,
			$feedReader ?? $this->createMock(NewsFeedReader::class),
			$readReceipts ?? $this->createMock(NewsReadReceiptService::class)
		);
	}//end controller()

	public function testFeedFailsClosedWithoutAResolvedSubject(): void {
		$feedReader = $this->createMock(NewsFeedReader::class);
		$feedReader->expects($this->never())->method('feedFor');

		$response = $this->controller(null, feedReader: $feedReader)->feed();

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
	}//end testFeedFailsClosedWithoutAResolvedSubject()

	public function testFeedReturnsTheSubjectsOwnFeed(): void {
		$feedReader = $this->createMock(NewsFeedReader::class);
		$feedReader->expects($this->once())->method('feedFor')->with('guardian-anna-devries')->willReturn([['title' => 'X']]);

		$response = $this->controller(['subjectRef' => 'guardian-anna-devries'], feedReader: $feedReader)->feed();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame([['title' => 'X']], $response->getData());
	}//end testFeedReturnsTheSubjectsOwnFeed()

	/**
	 * The feed is read in the guardian's own message language.
	 *
	 * @spec openspec/changes/news-item-translation/specs/guardian-message-translation/spec.md#requirement-a-news-item-keeps-its-ai-translations-next-to-the-original
	 */
	public function testFeedIsReadInTheGuardiansMessageLanguage(): void {
		$feedReader = $this->createMock(NewsFeedReader::class);
		$feedReader->expects($this->once())->method('feedFor')->with('guardian-anna-devries', 'ar')->willReturn([]);
		$selfService = $this->createMock(PortalSelfServiceService::class);
		$selfService->method('messageLanguage')->with('guardian-anna-devries')->willReturn('ar');

		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn(['subjectRef' => 'guardian-anna-devries']);

		$controller = new NewsGuardianController($request, $session, $feedReader, $this->createMock(NewsReadReceiptService::class), $selfService);

		$this->assertSame(Http::STATUS_OK, $controller->feed()->getStatus());
	}//end testFeedIsReadInTheGuardiansMessageLanguage()

	/**
	 * The archive is read in the guardian's own message language, as the feed is.
	 *
	 * @spec openspec/changes/news-title-and-newsletter-translation/specs/guardian-message-translation/spec.md#requirement-the-newsletter-archive-shows-its-items-as-the-news-page-does
	 */
	public function testArchiveIsReadInTheGuardiansMessageLanguage(): void {
		$feedReader = $this->createMock(NewsFeedReader::class);
		$feedReader->expects($this->once())->method('archiveFor')->with('guardian-anna-devries', 'ar')->willReturn([]);
		$selfService = $this->createMock(PortalSelfServiceService::class);
		$selfService->method('messageLanguage')->with('guardian-anna-devries')->willReturn('ar');

		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn(['subjectRef' => 'guardian-anna-devries']);

		$controller = new NewsGuardianController($request, $session, $feedReader, $this->createMock(NewsReadReceiptService::class), $selfService);

		$this->assertSame(Http::STATUS_OK, $controller->archive()->getStatus());
	}//end testArchiveIsReadInTheGuardiansMessageLanguage()

	public function testMarkReadReturns404WhenTheServiceRefuses(): void {
		$readReceipts = $this->createMock(NewsReadReceiptService::class);
		$readReceipts->method('markRead')->willReturn(false);

		$response = $this->controller(['subjectRef' => 's1'], readReceipts: $readReceipts)->markRead('n1');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testMarkReadReturns404WhenTheServiceRefuses()

	public function testMarkReadReturns204OnSuccess(): void {
		$readReceipts = $this->createMock(NewsReadReceiptService::class);
		$readReceipts->method('markRead')->willReturn(true);

		$response = $this->controller(['subjectRef' => 's1'], readReceipts: $readReceipts)->markRead('n1');

		$this->assertSame(Http::STATUS_NO_CONTENT, $response->getStatus());
	}//end testMarkReadReturns204OnSuccess()

	public function testArchiveFailsClosedWithoutAResolvedSubject(): void {
		$response = $this->controller(null)->archive();

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
	}//end testArchiveFailsClosedWithoutAResolvedSubject()
	public function testMarkReadFailsClosedWithoutAResolvedSubject(): void {
		$readReceipts = $this->createMock(NewsReadReceiptService::class);
		$readReceipts->expects($this->never())->method('markRead');

		$response = $this->controller(null, readReceipts: $readReceipts)->markRead('n1');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
		$this->assertSame(['error' => 'unauthorized'], $response->getData());
	}//end testMarkReadFailsClosedWithoutAResolvedSubject()
}//end class
