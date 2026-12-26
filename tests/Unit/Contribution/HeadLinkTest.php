<?php

/**
 * Unit tests for HeadLink: a malformed head link is dropped, a good one is trimmed and kept.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 * @author   Conduction B.V. <info@conduction.nl>
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://github.com/ConductionNL/portaliq
 *
 * @spec exclude Pure normalisation of a declared portal contribution, no functional requirement of its own.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\HeadLink;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The link in the head of a block.
 */
class HeadLinkTest extends TestCase {

	/**
	 * A well-formed link keeps a trimmed label, the page and the app.
	 *
	 * @return void
	 */
	public function testWellFormedLinkIsKept(): void {
		$keys = (new HeadLink())->keys(['headLink' => ['label' => '  All cases ', 'page' => 'cases', 'app' => 'pipelinq']]);

		$this->assertSame(['headLink' => ['label' => 'All cases', 'page' => 'cases', 'app' => 'pipelinq']], $keys);
	}

	/**
	 * Without an app the link names only the page.
	 *
	 * @return void
	 */
	public function testAppIsOptional(): void {
		$keys = (new HeadLink())->keys(['headLink' => ['label' => 'Cases', 'page' => 'cases']]);

		$this->assertSame(['headLink' => ['label' => 'Cases', 'page' => 'cases']], $keys);
	}

	/**
	 * Links that are not well-formed produce no keys.
	 *
	 * @return array<string, array{0: array<string, mixed>}>
	 */
	public static function malformed(): array {
		return [
			'no link' => [[]],
			'not an array' => [['headLink' => 'cases']],
			'empty label' => [['headLink' => ['label' => '  ', 'page' => 'cases']]],
			'label too long' => [['headLink' => ['label' => str_repeat('a', HeadLink::MAX_LABEL + 1), 'page' => 'cases']]],
			'no page' => [['headLink' => ['label' => 'Cases']]],
			'page starts with a digit' => [['headLink' => ['label' => 'Cases', 'page' => '1cases']]],
			'page with a slash' => [['headLink' => ['label' => 'Cases', 'page' => 'a/b']]],
			'app not an id' => [['headLink' => ['label' => 'Cases', 'page' => 'cases', 'app' => 'a b']]],
		];
	}

	/**
	 * A malformed link is dropped.
	 *
	 * @param array<string, mixed> $block The block.
	 *
	 * @return void
	 */
	#[DataProvider('malformed')]
	public function testMalformedLinkIsDropped(array $block): void {
		$this->assertSame([], (new HeadLink())->keys($block));
	}

	/**
	 * A label of exactly the maximum length is accepted.
	 *
	 * @return void
	 */
	public function testLabelAtTheLimitIsAccepted(): void {
		$label = str_repeat('a', HeadLink::MAX_LABEL);

		$this->assertSame($label, (new HeadLink())->keys(['headLink' => ['label' => $label, 'page' => 'p']])['headLink']['label']);
	}
}//end class
