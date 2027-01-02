<?php

/**
 * Unit tests for TrafficDefinitionFields: the normalising steps the traffic definitions share.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Traffic;

use OCA\Portaliq\Service\Traffic\TrafficDefinitionFields;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A class that uses the trait, with its private steps made callable.
 */
final class TrafficDefinitionFieldsProbe {
	use TrafficDefinitionFields;

	/**
	 * Run a step by name.
	 *
	 * @param string            $step The step.
	 * @param array<int, mixed> $args The arguments.
	 *
	 * @return mixed
	 */
	public function run(string $step, array $args): mixed {
		return $this->$step(...$args);
	}
}//end class

/**
 * A token, a name, the map rows and the goal ids are normalised the way every definition expects.
 *
 * @spec openspec/specs/portal-traffic-reporting/spec.md#requirement-a-scheduled-report-must-be-sent-once-per-period
 */
#[CoversClass(TrafficDefinitionFields::class)]
class TrafficDefinitionFieldsTest extends TestCase {

	/**
	 * Only a short id of letters, digits, dash and underscore is a token.
	 *
	 * @return void
	 */
	public function testATokenIsAShortPlainId(): void {
		$probe = new TrafficDefinitionFieldsProbe();

		$this->assertSame(expected: 'goal_1-a', actual: $probe->run('token', ['goal_1-a']));
		$this->assertSame(expected: '', actual: $probe->run('token', ['has space']));
		$this->assertSame(expected: '', actual: $probe->run('token', [str_repeat('a', 65)]));
		$this->assertSame(expected: '', actual: $probe->run('token', [12]));
	}//end testATokenIsAShortPlainId()

	/**
	 * A name is trimmed and cut to the length given; a blank one falls back.
	 *
	 * @return void
	 */
	public function testANameIsTrimmedCutAndFallsBack(): void {
		$probe = new TrafficDefinitionFieldsProbe();

		$this->assertSame(expected: 'Home', actual: $probe->run('boundedName', ['  Home ', 'x', 10]));
		$this->assertSame(expected: 'Hom', actual: $probe->run('boundedName', ['Homepage', 'x', 3]));
		$this->assertSame(expected: 'fallback', actual: $probe->run('boundedName', ['   ', 'fallback', 10]));
		$this->assertSame(expected: 'fallback', actual: $probe->run('boundedName', [null, 'fallback', 10]));
	}//end testANameIsTrimmedCutAndFallsBack()

	/**
	 * Only the rows that are maps are kept, up to the bound.
	 *
	 * @return void
	 */
	public function testMapRowsKeepsMapsUpToTheBound(): void {
		$probe = new TrafficDefinitionFieldsProbe();
		$list  = [['id' => 'a'], 'text', ['id' => 'b'], ['id' => 'c']];

		$this->assertSame(expected: [['id' => 'a'], ['id' => 'b']], actual: $probe->run('mapRows', [$list, 2]));
		$this->assertSame(expected: [], actual: $probe->run('mapRows', ['not a list', 5]));
	}//end testMapRowsKeepsMapsUpToTheBound()

	/**
	 * The goal ids become keys; entries without an id are ignored.
	 *
	 * @return void
	 */
	public function testGoalIdsBecomeKeys(): void {
		$probe = new TrafficDefinitionFieldsProbe();

		$this->assertSame(expected: ['g1' => true, '2' => true], actual: $probe->run('goalIds', [[['id' => 'g1'], ['name' => 'none'], ['id' => 2]]]));
	}//end testGoalIdsBecomeKeys()
}//end class
