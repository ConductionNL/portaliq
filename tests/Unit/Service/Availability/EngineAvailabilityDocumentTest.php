<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Availability;

use OCA\Portaliq\Service\Availability\EngineAvailabilityDocument;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RuntimeException;

/**
 * The document the engine renders for the `availability` template, for one
 * portal and period, with the parameters bound into the template's filters.
 *
 * @spec openspec/changes/availability-engine-template/specs/portal-availability/spec.md
 */
class EngineAvailabilityDocumentTest extends TestCase {
	private const GENERATOR = 'OCA\\OpenRegister\\Search\\Service\\Reporting\\ReportTemplateGenerator';

	private const OBJECTS = 'OCA\\OpenRegister\\Service\\ObjectService';

	/**
	 * A container answering the two OpenRegister services.
	 *
	 * @param object|null $objects The object service, or null for none.
	 * @param object|null $generator The report generator, or null for none.
	 *
	 * @return ContainerInterface The container.
	 */
	private function container(?object $objects, ?object $generator): ContainerInterface {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function (string $id) use ($objects, $generator): object {
				$found = ($id === self::OBJECTS) ? $objects : $generator;
				return ($found ?? throw new RuntimeException('not available'));
			}
		);

		return $container;
	}//end container()

	public function testTheTemplateIsBoundToThePortalAndPeriodAndRenderedAsJson(): void {
		if (class_exists(self::GENERATOR) === false) {
			$this->markTestSkipped('OpenRegister is not on the autoload path');
		}

		$template = [
			'slug' => 'availability',
			'parameters' => [['name' => 'portal', 'type' => 'string', 'required' => true], ['name' => 'from', 'type' => 'date', 'required' => true], ['name' => 'until', 'type' => 'date', 'required' => true]],
			'sections' => [['key' => 'intervals', 'filters' => ['portal' => ['$param' => 'portal'], 'date' => ['gte' => ['$param' => 'from'], 'lte' => ['$param' => 'until']]]]],
		];
		$objects = new class ($template) {
			public mixed $slugs = null;

			public function __construct(private readonly array $template) {
			}

			public function searchObjectsBySlug(object $target, array $filters): array {
				$this->slugs = [$target->register, $target->schema, $filters];
				return [['slug' => 'other'], $this->template];
			}
		};
		$generator = $this->createMock(self::GENERATOR);
		$generator->expects($this->once())->method('generate')->willReturnCallback(
			function (array $bound, object $period, string $format): array {
				$this->assertSame('json', $format);
				$this->assertSame('2025-11-01', $period->from);
				$filters = $bound['sections'][0]['filters'];
				$this->assertSame('zuid', $filters['portal']);
				$this->assertSame('2025-11-01', $filters['date']['gte']);
				$this->assertSame('2026-10-31', $filters['date']['lte']);
				return ['mime' => 'application/json', 'filename' => 'r.json', 'bytes' => '{"sections":[{"key":"intervals","groups":[]}]}'];
			}
		);

		$document = (new EngineAvailabilityDocument($this->container(objects: $objects, generator: $generator)))
			->document(portal: 'zuid', days: ['from' => '2025-11-01', 'until' => '2026-10-31']);

		$this->assertSame('intervals', $document['sections'][0]['key']);
		$this->assertSame(['report-templates', 'report-templates', ['slug' => 'availability']], $objects->slugs);
	}//end testTheTemplateIsBoundToThePortalAndPeriodAndRenderedAsJson()

	public function testWithoutOpenRegisterTheRenderIsRefused(): void {
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('OpenRegister is not available');

		(new EngineAvailabilityDocument($this->container(objects: null, generator: null)))->document(portal: 'zuid', days: ['from' => '2025-11-01', 'until' => '2026-10-31']);
	}//end testWithoutOpenRegisterTheRenderIsRefused()

	public function testAnUninstalledTemplateIsRefused(): void {
		$objects = new class () {
			public function searchObjectsBySlug(object $target, array $filters): array {
				return [];
			}
		};
		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('The report template availability is not installed');

		(new EngineAvailabilityDocument($this->container(objects: $objects, generator: null)))->document(portal: 'zuid', days: ['from' => '2025-11-01', 'until' => '2026-10-31']);
	}//end testAnUninstalledTemplateIsRefused()
}//end class
