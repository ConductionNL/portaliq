<?php

/**
 * Unit tests for WithdrawnPublication.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Publication;

use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Publication\PublicPublicationRead;
use OCA\Portaliq\Service\Publication\WithdrawnPublication;
use OCP\IRequest;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * A site request is a withdrawn publication's page only on a portal that
 * resolves; without a resolver, or when it fails, it never is.
 */
#[CoversClass(WithdrawnPublication::class)]
class WithdrawnPublicationTest extends TestCase {

	/**
	 * Without a portal resolver no request is a withdrawn page, and the
	 * publication is never read.
	 *
	 * @return void
	 */
	public function testWithoutAResolverNoRequestIsWithdrawn(): void {
		$publications = $this->createMock(PublicPublicationRead::class);
		$publications->expects($this->never())->method('read');

		$withdrawn = new WithdrawnPublication(publications: $publications);

		$this->assertFalse($withdrawn->isWithdrawnRequest(request: $this->createMock(IRequest::class), slug: 'open-tilburg', path: '/publicatie/p1'));
	}//end testWithoutAResolverNoRequestIsWithdrawn()


	/**
	 * A resolver that throws is no portal, so not withdrawn.
	 *
	 * @return void
	 */
	public function testAFailingResolverIsNotWithdrawn(): void {
		$request = $this->createMock(IRequest::class);
		$portals = $this->createMock(PortalResolverInterface::class);
		$portals->expects($this->once())->method('resolve')->with($request, 'open-tilburg')->willThrowException(new RuntimeException('down'));
		$publications = $this->createMock(PublicPublicationRead::class);
		$publications->expects($this->never())->method('read');

		$withdrawn = new WithdrawnPublication(publications: $publications, portals: $portals);

		$this->assertFalse($withdrawn->isWithdrawnRequest(request: $request, slug: 'open-tilburg', path: '/publicatie/p1'));
	}//end testAFailingResolverIsNotWithdrawn()


	/**
	 * A resolved portal with the notices on asks the public read about the
	 * decoded id, and a gone publication is withdrawn.
	 *
	 * @return void
	 */
	public function testAResolvedPortalAsksThePublicRead(): void {
		$request = $this->createMock(IRequest::class);
		$portals = $this->createMock(PortalResolverInterface::class);
		$portals->method('resolve')->willReturn([WithdrawnPublication::SWITCH => true]);
		$publications = $this->createMock(PublicPublicationRead::class);
		$publications->expects($this->once())->method('read')->with('p 1')->willReturn(['status' => PublicPublicationRead::GONE]);

		$withdrawn = new WithdrawnPublication(publications: $publications, portals: $portals);

		$this->assertTrue($withdrawn->isWithdrawnRequest(request: $request, slug: null, path: '/publicatie/p%201/'));
	}//end testAResolvedPortalAsksThePublicRead()
}//end class
