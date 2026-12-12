<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\Portaliq\Listener\NoticeWriteGuardListener;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * REQ-OMN-003: the window rule on its own, without OpenRegister's events
 * (which the write tests need and skip without): a readable start and an end
 * strictly after it.
 *
 * @spec openspec/specs/portal-notices/spec.md#requirement-page-editors-manage-notices-req-omn-003
 */
#[CoversClass(NoticeWriteGuardListener::class)]
class NoticeWriteGuardWindowTest extends TestCase {

	/**
	 * @return array<string, array{0: mixed, 1: mixed, 2: bool}>
	 */
	public static function windows(): array {
		return [
			'end after start'      => ['2026-10-03T22:00:00+02:00', '2026-10-04T02:00:00+02:00', true],
			'end before start'     => ['2026-10-03T22:00:00+02:00', '2026-10-03T21:00:00+02:00', false],
			'same moment, two zones' => ['2026-10-03T22:00:00+02:00', '2026-10-03T20:00:00+00:00', false],
			'no start'             => [null, '2026-10-04T02:00:00+02:00', false],
			'end not a string'     => ['2026-10-03T22:00:00+02:00', 20261004, false],
			'unreadable end'       => ['2026-10-03T22:00:00+02:00', 'next tuesday-ish 99:99', false],
		];
	}

	#[DataProvider('windows')]
	public function testTheWindowRule(mixed $startsAt, mixed $endsAt, bool $valid): void {
		$rule = new ReflectionMethod(NoticeWriteGuardListener::class, 'windowIsValid');

		$this->assertSame($valid, $rule->invoke(null, $startsAt, $endsAt));
	}
}
