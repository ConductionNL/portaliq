<?php

/**
 * OwnDisplayScheme: the light, dark or device scheme a person chose,
 * stored on their own portal account.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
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

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\OwnAccountRows;
use OCA\Portaliq\Service\Identity\OwnDisplayScheme;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\PortalObjectWriter;
use PHPUnit\Framework\TestCase;

/**
 * The own display scheme.
 *
 * @covers \OCA\Portaliq\Service\Identity\OwnDisplayScheme
 * @uses   \OCA\Portaliq\Service\Identity\OwnAccountRows
 */
class OwnDisplaySchemeTest extends TestCase {

	/**
	 * A scheme over a lookup that answers this account for 'bsn-1' and none otherwise.
	 *
	 * @param array<string, mixed>|null $account The account behind 'bsn-1'.
	 * @param PortalObjectWriter|null   $writer  The writer, a silent mock by default.
	 *
	 * @return OwnDisplayScheme
	 */
	private function scheme(?array $account, ?PortalObjectWriter $writer = null): OwnDisplayScheme {
		$lookup = $this->createMock(originalClassName: PortalAccountLookup::class);
		$lookup->method('bySubjectRef')->willReturnMap([['bsn-1', $account], ['bsn-2', null]]);

		return new OwnDisplayScheme(
			rows: new OwnAccountRows(accounts: $lookup, writer: ($writer ?? $this->createMock(originalClassName: PortalObjectWriter::class)))
		);
	}//end scheme()

	/**
	 * A stored choice is read back; no choice or an unknown value follows the device.
	 *
	 * @return void
	 */
	public function testTheStoredChoiceIsReadAndTheDeviceIsTheDefault(): void {
		$this->assertSame(expected: 'dark', actual: $this->scheme(account: ['id' => 'a1', 'displayScheme' => 'dark'])->read(subjectRef: 'bsn-1'));
		$this->assertSame(expected: 'light', actual: $this->scheme(account: ['id' => 'a1', 'displayScheme' => 'light'])->read(subjectRef: 'bsn-1'));
		$this->assertSame(expected: 'device', actual: $this->scheme(account: ['id' => 'a1'])->read(subjectRef: 'bsn-1'));
		$this->assertSame(expected: 'device', actual: $this->scheme(account: ['id' => 'a1', 'displayScheme' => 'sepia'])->read(subjectRef: 'bsn-1'));
	}//end testTheStoredChoiceIsReadAndTheDeviceIsTheDefault()

	/**
	 * Without an account, or for a removed one, there is no scheme.
	 *
	 * @return void
	 */
	public function testNoAccountHasNoScheme(): void {
		$this->assertNull(actual: $this->scheme(account: ['id' => 'a1'])->read(subjectRef: 'bsn-2'));
		$this->assertNull(actual: $this->scheme(account: ['id' => 'a1', 'status' => 'removed', 'displayScheme' => 'dark'])->read(subjectRef: 'bsn-1'));
		$this->assertNull(actual: $this->scheme(account: ['id' => 'a1'])->read(subjectRef: ''));
	}//end testNoAccountHasNoScheme()

	/**
	 * A known choice is written on the person's own account row by its id.
	 *
	 * @return void
	 */
	public function testAChoiceIsWrittenOnTheOwnAccount(): void {
		$writer = $this->createMock(originalClassName: PortalObjectWriter::class);
		$writer->expects($this->once())->method('updateObject')
			->with('portaliq', 'portalAccount', '', '', '', 'a1', ['displayScheme' => 'dark'])
			->willReturn(['id' => 'a1']);

		$scheme = $this->scheme(account: ['@self' => ['id' => 'a1']], writer: $writer);
		$this->assertSame(expected: 'dark', actual: $scheme->choose(subjectRef: 'bsn-1', scheme: 'dark'));
	}//end testAChoiceIsWrittenOnTheOwnAccount()

	/**
	 * An unknown scheme, a missing account or a failed write stores nothing and answers null.
	 *
	 * @return void
	 */
	public function testAnUnknownSchemeOrAMissingAccountOrAFailedWriteIsRefused(): void {
		$never = $this->createMock(originalClassName: PortalObjectWriter::class);
		$never->expects($this->never())->method('updateObject');
		$this->assertNull(actual: $this->scheme(account: ['id' => 'a1'], writer: $never)->choose(subjectRef: 'bsn-1', scheme: 'sepia'));
		$this->assertNull(actual: $this->scheme(account: ['id' => 'a1'], writer: $never)->choose(subjectRef: 'bsn-2', scheme: 'light'));

		$failing = $this->createMock(originalClassName: PortalObjectWriter::class);
		$failing->expects($this->once())->method('updateObject')->willReturn(null);
		$this->assertNull(actual: $this->scheme(account: ['uuid' => 'a1'], writer: $failing)->choose(subjectRef: 'bsn-1', scheme: 'device'));
	}//end testAnUnknownSchemeOrAMissingAccountOrAFailedWriteIsRefused()
}//end class
