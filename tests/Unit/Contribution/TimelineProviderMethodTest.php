<?php

/**
 * TimelineProviderMethod: which provider method a collection's timeline may call.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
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

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\TimelineProviderMethod;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The timeline provider method rules.
 */
class TimelineProviderMethodTest extends TestCase {
	/**
	 * A provider with methods of every shape.
	 *
	 * @return object
	 */
	private function provider(): object {
		return new class() {
			/**
			 * One argument, callable.
			 *
			 * @param string $id The id.
			 *
			 * @return array<int, mixed>
			 */
			public function events(string $id): array {
				return [$id];
			}//end events()

			/**
			 * Needs two arguments.
			 *
			 * @param string $a First.
			 * @param string $b Second.
			 *
			 * @return array<int, mixed>
			 */
			public function twoRequired(string $a, string $b): array {
				return [$a, $b];
			}//end twoRequired()

			/**
			 * A static method.
			 *
			 * @return array<int, mixed>
			 */
			public static function staticOne(): array {
				return [];
			}//end staticOne()

			/**
			 * A private method.
			 *
			 * @return array<int, mixed>
			 */
			private function hidden(): array {
				return [];
			}//end hidden()

			/**
			 * A reserved contract method.
			 *
			 * @return array<int, mixed>
			 */
			public function getContribution(): array {
				return [];
			}//end getContribution()
		};
	}//end provider()

	/**
	 * Names that are plain lower-camel identifiers and not contract methods are accepted.
	 *
	 * @param mixed $name   The name.
	 * @param bool  $expect Whether it is accepted.
	 *
	 * @return void
	 */
	#[DataProvider('names')]
	public function testAcceptsOnlyPlainNonReservedNames(mixed $name, bool $expect): void {
		$this->assertSame(expected: $expect, actual: (new TimelineProviderMethod())->accepts(name: $name));
	}//end testAcceptsOnlyPlainNonReservedNames()

	/**
	 * Names and whether they are accepted.
	 *
	 * @return array<string, array<int, mixed>>
	 */
	public static function names(): array {
		return [
			'plain' => ['events', true],
			'with digits' => ['events2', true],
			'upper first' => ['Events', false],
			'underscore' => ['my_events', false],
			'empty' => ['', false],
			'not a string' => [5, false],
			'null' => [null, false],
			'getContribution' => ['getContribution', false],
			'getAudience' => ['getAudience', false],
			'getAudiences' => ['getAudiences', false],
			'getPublicIndex' => ['getPublicIndex', false],
		];
	}//end names()

	/**
	 * A method is callable when it is accepted, public, not static and needs at most one argument.
	 *
	 * @return void
	 */
	public function testCallableOnlyForPublicInstanceMethodsWithAtMostOneRequiredArgument(): void {
		$rules = new TimelineProviderMethod();
		$provider = $this->provider();

		$this->assertTrue(condition: $rules->callableOn(provider: $provider, method: 'events'));
		$this->assertFalse(condition: $rules->callableOn(provider: $provider, method: 'twoRequired'));
		$this->assertFalse(condition: $rules->callableOn(provider: $provider, method: 'staticOne'));
		$this->assertFalse(condition: $rules->callableOn(provider: $provider, method: 'hidden'));
		$this->assertFalse(condition: $rules->callableOn(provider: $provider, method: 'missing'));
		$this->assertFalse(condition: $rules->callableOn(provider: $provider, method: 'getContribution'));
	}//end testCallableOnlyForPublicInstanceMethodsWithAtMostOneRequiredArgument()

	/**
	 * A collection without a timeline is left alone.
	 *
	 * @return void
	 */
	public function testCollectionWithoutTimelineIsUnchanged(): void {
		$collection = ['name' => 'events'];
		$this->assertSame(expected: $collection, actual: (new TimelineProviderMethod())->normaliseTimeline(collection: $collection));
	}//end testCollectionWithoutTimelineIsUnchanged()

	/**
	 * A usable timeline keeps its label and provider and nothing else.
	 *
	 * @return void
	 */
	public function testUsableTimelineKeepsLabelAndProvider(): void {
		$collection = ['name' => 'events', 'timeline' => ['provider' => 'events', 'label' => 'Agenda', 'extra' => 'x']];
		$result = (new TimelineProviderMethod())->normaliseTimeline(collection: $collection);
		$this->assertSame(expected: ['name' => 'events', 'timeline' => ['label' => 'Agenda', 'provider' => 'events']], actual: $result);

		$noLabel = (new TimelineProviderMethod())->normaliseTimeline(collection: ['timeline' => ['provider' => 'events', 'label' => 7]]);
		$this->assertSame(expected: ['timeline' => ['label' => '', 'provider' => 'events']], actual: $noLabel);
	}//end testUsableTimelineKeepsLabelAndProvider()

	/**
	 * A timeline that is not a list or names a bad provider is removed.
	 *
	 * @return void
	 */
	public function testUnusableTimelineIsRemoved(): void {
		$rules = new TimelineProviderMethod();
		$this->assertSame(expected: ['name' => 'e'], actual: $rules->normaliseTimeline(collection: ['name' => 'e', 'timeline' => 'events']));
		$this->assertSame(expected: ['name' => 'e'], actual: $rules->normaliseTimeline(collection: ['name' => 'e', 'timeline' => ['label' => 'x']]));
		$bad = ['name' => 'e', 'timeline' => ['provider' => 'getAudience', 'label' => 'x']];
		$this->assertSame(expected: ['name' => 'e'], actual: $rules->normaliseTimeline(collection: $bad));
	}//end testUnusableTimelineIsRemoved()
}//end class
