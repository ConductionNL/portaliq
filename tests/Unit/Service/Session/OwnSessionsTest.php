<?php

/**
 * Tests for OwnSessions (sign-out-on-a-device 2).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Session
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

namespace OCA\Portaliq\Tests\Unit\Service\Session;

use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\Session\OwnSessions;
use PHPUnit\Framework\TestCase;

class OwnSessionsTest extends TestCase {

	private const WILMA = ['subjectRef' => 'wilma', 'organisation' => 'zuidwaard', 'jti' => 'jti-phone'];

	/**
	 * The session rows the reader holds.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $rows = [];

	/**
	 * The jtis revoked.
	 *
	 * @var array<int, string>
	 */
	private array $revoked = [];

	protected function setUp(): void {
		$future = gmdate(DATE_ATOM, time() + 900);
		$past   = gmdate(DATE_ATOM, time() - 60);
		$this->rows = [
			$this->row('u-laptop', 'wilma', 'zuidwaard', 'jti-laptop', '2026-11-28T20:12:00+00:00', $future, ['kind' => 'computer', 'system' => 'Linux', 'browser' => 'Firefox']),
			$this->row('u-phone', 'wilma', 'zuidwaard', 'jti-phone', '2026-12-02T07:58:00+00:00', $future, ['kind' => 'phone', 'system' => 'Android', 'browser' => 'Chrome']),
			$this->row('u-old', 'wilma', 'zuidwaard', 'jti-old', '2026-11-01T10:00:00+00:00', $past, []),
			$this->row('u-gone', 'wilma', 'zuidwaard', 'jti-gone', '2026-11-30T10:00:00+00:00', $future, [], revoked: true),
			$this->row('u-ahmed', 'ahmed', 'zuidwaard', 'jti-ahmed', '2026-12-02T08:00:00+00:00', $future, []),
			$this->row('u-elsewhere', 'wilma', 'other-tenant', 'jti-elsewhere', '2026-12-02T08:00:00+00:00', $future, []),
		];
		$this->revoked = [];

	}//end setUp()

	public function testTheListHoldsOnlyTheLiveSessionsOfThisPersonThisOneFirst(): void {
		$list = $this->sessions()->listFor(subject: self::WILMA);

		$this->assertSame(['u-phone', 'u-laptop'], array_column($list, 'id'));
		$this->assertTrue($list[0]['current']);
		$this->assertFalse($list[1]['current']);
		$this->assertSame(['kind' => 'computer', 'system' => 'Linux', 'browser' => 'Firefox'], $list[1]['device']);
		$this->assertSame('2026-11-28T20:12:00+00:00', $list[1]['lastActive']);
		$this->assertArrayNotHasKey('jti', $list[1]);
		$this->assertSame('email-link', $list[0]['way']);
		$this->assertSame('', $list[1]['way']);

	}//end testTheListHoldsOnlyTheLiveSessionsOfThisPersonThisOneFirst()

	public function testAnUnreadableStoreIsNoList(): void {
		$this->assertNull($this->sessions(down: true)->listFor(subject: self::WILMA));
		$this->assertNull($this->sessions()->listFor(subject: ['subjectRef' => '', 'organisation' => 'zuidwaard']));

	}//end testAnUnreadableStoreIsNoList()

	public function testSigningOneDeviceOutRevokesThatSessionOnly(): void {
		$this->assertTrue($this->sessions()->signOut(subject: self::WILMA, id: 'u-laptop'));
		$this->assertSame(['jti-laptop'], $this->revoked);

	}//end testSigningOneDeviceOutRevokesThatSessionOnly()

	public function testAnotherPersonsTenantsOrDeadSessionIsNeverRevoked(): void {
		foreach (['u-ahmed', 'u-elsewhere', 'u-old', 'u-gone', 'nope', ''] as $id) {
			$this->assertFalse($this->sessions()->signOut(subject: self::WILMA, id: $id), $id);
		}

		$this->assertSame([], $this->revoked);

	}//end testAnotherPersonsTenantsOrDeadSessionIsNeverRevoked()

	public function testSignOutEverywhereRevokesEveryLiveSessionThisOneLast(): void {
		$this->assertSame(['revoked' => 2, 'complete' => true], $this->sessions()->signOutEverywhere(subject: self::WILMA));
		$this->assertSame(['jti-laptop', 'jti-phone'], $this->revoked);

	}//end testSignOutEverywhereRevokesEveryLiveSessionThisOneLast()

	public function testSignOutEverywhereOnAnUnreadableStoreIsIncomplete(): void {
		$this->assertSame(['revoked' => 0, 'complete' => false], $this->sessions(down: true)->signOutEverywhere(subject: self::WILMA));

	}//end testSignOutEverywhereOnAnUnreadableStoreIsIncomplete()

	public function testAStringRevokedFlagAnUnreadableExpiryAndAStrayDeviceAreReadSafely(): void {
		$future = gmdate(DATE_ATOM, time() + 900);
		$this->rows = [
			['device' => 'not-a-device', 'revoked' => 'no'] + $this->row('u-tablet', 'wilma', 'zuidwaard', 'jti-tablet', '2026-12-01T10:00:00+00:00', $future, []),
			['revoked' => ' Yes '] + $this->row('u-yes', 'wilma', 'zuidwaard', 'jti-yes', '2026-12-01T10:00:00+00:00', $future, []),
			['revoked' => '1'] + $this->row('u-one', 'wilma', 'zuidwaard', 'jti-one', '2026-12-01T10:00:00+00:00', $future, []),
			$this->row('u-garbled', 'wilma', 'zuidwaard', 'jti-garbled', '2026-12-01T10:00:00+00:00', 'not a date', []),
		];

		$list = $this->sessions()->listFor(subject: self::WILMA);

		$this->assertSame(['u-tablet'], array_column($list, 'id'));
		$this->assertSame(['kind' => '', 'system' => '', 'browser' => ''], $list[0]['device']);

	}//end testAStringRevokedFlagAnUnreadableExpiryAndAStrayDeviceAreReadSafely()

	/**
	 * One session row.
	 *
	 * @param string               $uuid         The row id.
	 * @param string               $subject      The subject.
	 * @param string               $organisation The tenant.
	 * @param string               $jti          The token id.
	 * @param string               $issued       When it was last minted.
	 * @param string               $expires      When it expires.
	 * @param array<string,string> $device       The device.
	 * @param bool                 $revoked      Whether it is revoked.
	 *
	 * @return array<string, mixed>
	 */
	private function row(string $uuid, string $subject, string $organisation, string $jti, string $issued, string $expires, array $device, bool $revoked = false): array {
		return [
			'uuid' => $uuid, 'subjectRef' => $subject, 'organisation' => $organisation, 'jti' => $jti,
			'issuedAt' => $issued, 'authTime' => $issued, 'expiresAt' => $expires, 'revoked' => $revoked, 'device' => $device,
			'way' => ($jti === 'jti-phone') ? 'email-link' : null,
		];

	}//end row()

	/**
	 * The service over the rows; the reader returns every row of the scope
	 * value whatever its tenant, so the service's own check is what is tested.
	 *
	 * @param bool $down Whether OpenRegister cannot be read.
	 *
	 * @return OwnSessions
	 */
	private function sessions(bool $down = false): OwnSessions {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readScopedPage')->willReturnCallback(
			function (array $target, array $page) use ($down): ?array {
				['scopeField' => $scopeField, 'scopeValue' => $scopeValue] = $target;
				if ($down === true) {
					return null;
				}

				$rows = array_values(array_filter($this->rows, static fn (array $row): bool => $row[$scopeField] === $scopeValue || $row['uuid'] === 'u-ahmed'));
				return ['rows' => $rows, 'read' => count($rows)];
			}
		);
		$service = $this->createMock(PortalSessionServiceInterface::class);
		$service->method('revoke')->willReturnCallback(
			function (string $jti): bool {
				$this->revoked[] = $jti;
				return true;
			}
		);

		return new OwnSessions($reader, $service);

	}//end sessions()
}//end class
