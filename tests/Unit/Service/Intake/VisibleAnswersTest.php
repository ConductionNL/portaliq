<?php

/**
 * VisibleAnswers: the answers to the shown, browser-filled fields.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\VisibleAnswers;
use OCA\Portaliq\Service\Intake\VisibleWhenLocal;
use PHPUnit\Framework\TestCase;

/**
 * Filters answers down to the shown, browser-filled fields.
 *
 * @covers \OCA\Portaliq\Service\Intake\VisibleAnswers
 */
final class VisibleAnswersTest extends TestCase {

	/**
	 * Only answers to plain, named, answered fields the condition shows are kept.
	 *
	 * @return void
	 */
	public function testOnlyShownBrowserFilledAnswersAreKept(): void {
		$visibleWhen = $this->createMock(VisibleWhenLocal::class);
		$visibleWhen->method('isVisible')->willReturnCallback(
			static fn (mixed $condition, array $answers): bool => $condition !== 'hidden'
		);

		$render = [
			'fields' => [
				'not-a-field',
				['name' => ''],
				['name' => 'unanswered'],
				['name' => 'total', 'calculate' => 'a+b'],
				['name' => 'stamp', 'computed' => true],
				['name' => 'secret', 'visibleWhen' => 'hidden'],
				['name' => 'city'],
			],
		];
		$answers = ['total' => 3, 'stamp' => 'x', 'secret' => 's', 'city' => 'Utrecht', 'extra' => 'e'];

		$this->assertSame(['city' => 'Utrecht'], (new VisibleAnswers(visibleWhen: $visibleWhen))->keptOf($render, $answers));
	}//end testOnlyShownBrowserFilledAnswersAreKept()

	/**
	 * A render without fields keeps nothing.
	 *
	 * @return void
	 */
	public function testARenderWithoutFieldsKeepsNothing(): void {
		$visibleWhen = $this->createMock(VisibleWhenLocal::class);
		$visibleWhen->expects($this->never())->method('isVisible');
		$this->assertSame([], (new VisibleAnswers(visibleWhen: $visibleWhen))->keptOf([], ['a' => 1]));
	}//end testARenderWithoutFieldsKeepsNothing()
}//end class
