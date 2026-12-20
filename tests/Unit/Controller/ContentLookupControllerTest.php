<?php

/**
 * ContentLookupController: one reference lookup.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ContentLookupController;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\ReferenceLookupInterface;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * A hit answers the app's answer, never cached; a miss answers the shared
 * 404 and counts toward the throttle; an unknown portal is the same 404.
 *
 * @covers \OCA\Portaliq\Controller\ContentLookupController
 * @uses   \OCA\Portaliq\Controller\PublicContentGate
 * @uses   \OCA\Portaliq\Auth\PortalAuthConfig
 * @uses   \OCA\Portaliq\Service\Cms\ClosedPortal
 *
 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-2
 */
final class ContentLookupControllerTest extends TestCase {

	private PortalResolverInterface&MockObject $resolver;

	private ReferenceLookupInterface&MockObject $lookup;

	protected function setUp(): void {
		$this->resolver = $this->createMock(PortalResolverInterface::class);
		$this->lookup   = $this->createMock(ReferenceLookupInterface::class);
	}

	private function controller(): ContentLookupController {
		return new ContentLookupController(
			'portaliq',
			$this->createMock(IRequest::class),
			$this->resolver,
			$this->createMock(BearerSessionResolverInterface::class),
			$this->lookup
		);
	}

	public function testAHitAnswersTheAppsAnswer(): void {
		$this->resolver->method('resolve')->willReturn(['slug' => 'hhnk']);
		$answer = ['title' => 'Job 12', 'facts' => [], 'sections' => []];
		$this->lookup->expects($this->once())->method('answerFor')
			->with('hhnk', 'planninq', 'R-12', '1234AB', 'en')
			->willReturn($answer);

		$response = $this->controller()->show('hhnk', 'planninq', 'R-12', '1234AB', 'en');

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['answer' => $answer], $response->getData());
		$this->assertSame('private, no-store', $response->getHeaders()['Cache-Control']);
		$this->assertSame([], $response->getThrottleMetadata());
		$this->assertFalse($response->isThrottled());
	}

	public function testAMissIsAThrottled404(): void {
		$this->resolver->method('resolve')->willReturn(['slug' => 'hhnk']);
		$this->lookup->method('answerFor')->willReturn(null);

		$response = $this->controller()->show(null, 'planninq', 'nope');

		$this->assertSame(404, $response->getStatus());
		$this->assertSame(['error' => 'not_found'], $response->getData());
		$this->assertSame('private, no-store', $response->getHeaders()['Cache-Control']);
		$this->assertTrue($response->isThrottled());
		$this->assertSame(['action' => 'portaliq_reference_lookup'], $response->getThrottleMetadata());
	}

	public function testAnUnknownPortalIsNotAskedAbout(): void {
		$this->resolver->method('resolve')->willReturn(null);
		$this->lookup->expects($this->never())->method('answerFor');

		$response = $this->controller()->show('ghost', 'planninq', 'R-1', '1234AB');

		$this->assertSame(404, $response->getStatus());
		$this->assertSame(['error' => 'not_found'], $response->getData());
	}
}
