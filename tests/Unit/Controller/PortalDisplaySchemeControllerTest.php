<?php

/**
 * PortalDisplaySchemeController: the bearer reads and changes only their own
 * display scheme.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PortalDisplaySchemeController;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\Identity\OwnAccountRows;
use OCA\Portaliq\Service\Identity\OwnDisplayScheme;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The display scheme routes.
 *
 * @covers \OCA\Portaliq\Controller\PortalDisplaySchemeController
 * @uses   \OCA\Portaliq\Service\Identity\OwnDisplayScheme
 * @uses   \OCA\Portaliq\Service\Identity\OwnAccountRows
 */
class PortalDisplaySchemeControllerTest extends TestCase {

	/**
	 * A controller whose bearer resolves to this subject (null: no session),
	 * over an account store holding only 'bsn-1'.
	 *
	 * @param array<string, mixed>|null $subject The bearer's subject.
	 * @param PortalObjectWriter|null   $writer  The writer, a silent mock by default.
	 *
	 * @return PortalDisplaySchemeController
	 */
	private function controller(?array $subject, ?PortalObjectWriter $writer = null): PortalDisplaySchemeController {
		$session = $this->createMock(originalClassName: BearerSessionResolverInterface::class);
		$session->method('resolveFromBearer')->willReturn($subject);
		$lookup = $this->createMock(originalClassName: PortalAccountLookup::class);
		$lookup->method('bySubjectRef')->willReturnMap([['bsn-1', ['id' => 'a1', 'displayScheme' => 'light']], ['bsn-2', null]]);
		$rows = new OwnAccountRows(accounts: $lookup, writer: ($writer ?? $this->createMock(originalClassName: PortalObjectWriter::class)));

		return new PortalDisplaySchemeController(
			request: $this->createMock(originalClassName: IRequest::class),
			session: $session,
			schemes: new OwnDisplayScheme(rows: $rows)
		);
	}//end controller()

	/**
	 * The bearer reads their own scheme; no session is 401 and no account 404.
	 *
	 * @return void
	 */
	public function testTheBearerReadsTheirOwnScheme(): void {
		$own = $this->controller(subject: ['subjectRef' => 'bsn-1'])->show();
		$this->assertSame(expected: Http::STATUS_OK, actual: $own->getStatus());
		$this->assertSame(expected: ['displayScheme' => 'light'], actual: $own->getData());

		$this->assertSame(expected: Http::STATUS_UNAUTHORIZED, actual: $this->controller(subject: null)->show()->getStatus());
		$this->assertSame(expected: Http::STATUS_NOT_FOUND, actual: $this->controller(subject: ['subjectRef' => 'bsn-2'])->show()->getStatus());
	}//end testTheBearerReadsTheirOwnScheme()

	/**
	 * A known scheme is stored on the bearer's own account and answered back.
	 *
	 * @return void
	 */
	public function testTheBearerStoresTheirOwnScheme(): void {
		$writer = $this->createMock(originalClassName: PortalObjectWriter::class);
		$writer->expects($this->once())->method('updateObject')
			->with('portaliq', 'portalAccount', '', '', '', 'a1', ['displayScheme' => 'dark'])
			->willReturn(['id' => 'a1']);

		$saved = $this->controller(subject: ['subjectRef' => 'bsn-1'], writer: $writer)->update(displayScheme: 'dark');
		$this->assertSame(expected: Http::STATUS_OK, actual: $saved->getStatus());
		$this->assertSame(expected: ['displayScheme' => 'dark'], actual: $saved->getData());
	}//end testTheBearerStoresTheirOwnScheme()

	/**
	 * An unknown scheme is 400 and writes nothing; no session is 401.
	 *
	 * @return void
	 */
	public function testAnUnknownSchemeOrNoSessionIsRefused(): void {
		$never = $this->createMock(originalClassName: PortalObjectWriter::class);
		$never->expects($this->never())->method('updateObject');

		$unknown = $this->controller(subject: ['subjectRef' => 'bsn-1'], writer: $never)->update(displayScheme: 'sepia');
		$this->assertSame(expected: Http::STATUS_BAD_REQUEST, actual: $unknown->getStatus());

		$anonymous = $this->controller(subject: null, writer: $never)->update(displayScheme: 'dark');
		$this->assertSame(expected: Http::STATUS_UNAUTHORIZED, actual: $anonymous->getStatus());
	}//end testAnUnknownSchemeOrNoSessionIsRefused()
}//end class
