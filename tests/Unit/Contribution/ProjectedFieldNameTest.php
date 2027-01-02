<?php

/**
 * Tests for ProjectedFieldName.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ProjectedFieldName;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProjectedFieldName::class)]
class ProjectedFieldNameTest extends TestCase {

	/**
	 * Names and projections with the answer each should give.
	 *
	 * @return array<string, array{mixed, array<int, string>|null, bool}>
	 */
	public static function cases(): array {
		return [
			'a plain name, no projection' => ['status', null, true],
			'an underscore start' => ['_id', null, true],
			'a name the projection lists' => ['status', ['status', 'title'], true],
			'a name the projection does not list' => ['owner', ['status', 'title'], false],
			'an empty projection lists nothing' => ['status', [], false],
			'a digit start' => ['1status', null, false],
			'a dash' => ['next-step', null, false],
			'a dot' => ['a.b', null, false],
			'64 characters' => [str_repeat('a', 64), null, true],
			'65 characters' => [str_repeat('a', 65), null, false],
			'not a string' => [['status'], null, false],
			'null' => [null, null, false],
		];
	}//end cases()

	/**
	 * Whether a declared value is a usable field name.
	 *
	 * @param mixed                   $field     The declared name.
	 * @param array<int, string>|null $projected The projected fields.
	 * @param bool                    $expected  The answer.
	 *
	 * @return void
	 */
	#[DataProvider('cases')]
	public function testAFieldNameIsUsableWhenWellFormedAndProjected(mixed $field, ?array $projected, bool $expected): void {
		$this->assertSame(expected: $expected, actual: (new ProjectedFieldName())->isUsable(field: $field, projected: $projected));
	}//end testAFieldNameIsUsableWhenWellFormedAndProjected()
}//end class
