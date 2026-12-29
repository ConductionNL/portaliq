<?php

/**
 * Tests that every public content route carries an anonymous rate limit.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\AppInfo
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://portaliq.conduction.nl
 *
 * @spec openspec/specs/portal-headless-content-api/spec.md#requirement-the-anonymous-read-path-must-be-throttled
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\AppInfo;

use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\PublicPage;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * Nextcloud's rate-limit middleware reads the `AnonRateLimit` attribute off the
 * routed controller method before the method runs, so a route that carries it
 * is refused over the limit whether or not its answer would come from the
 * cache. These tests pin that every public content route carries a real limit.
 */
class ContentRateLimitWiringTest extends TestCase {
	/**
	 * The public routes under /api/content, as controller class and method.
	 *
	 * @return array<int, array{0: string, 1: string}> Class and method per route.
	 */
	private function contentRoutes(): array {
		$declaration = require __DIR__ . '/../../../appinfo/routes.php';
		$found = [];
		foreach ($declaration['routes'] as $route) {
			if (str_starts_with((string)($route['url'] ?? ''), '/api/content/') === false
				|| str_starts_with((string)($route['url'] ?? ''), '/api/v1/') === true
			) {
				continue;
			}

			[$controller, $method] = explode('#', (string)$route['name']);
			$class = 'OCA\\Portaliq\\Controller\\' . ucfirst($controller) . 'Controller';
			$found[$class . '::' . $method] = [$class, $method];
		}

		return array_values($found);
	}//end contentRoutes()

	/**
	 * The route table has content routes, so the checks below are not vacuous.
	 *
	 * @return void
	 */
	public function testTheRouteTableHoldsTheContentRoutes(): void {
		$this->assertGreaterThanOrEqual(8, count($this->contentRoutes()));
	}//end testTheRouteTableHoldsTheContentRoutes()

	/**
	 * Every public content route is throttled per source with a positive limit.
	 *
	 * @return void
	 */
	public function testEveryPublicContentRouteCarriesAnAnonymousRateLimit(): void {
		$checked = 0;
		foreach ($this->contentRoutes() as [$class, $method]) {
			$this->assertTrue(class_exists($class), $class);
			$reflection = new ReflectionMethod($class, $method);
			if ($reflection->getAttributes(PublicPage::class) === []) {
				continue;
			}

			$limits = $reflection->getAttributes(AnonRateLimit::class);
			$this->assertCount(1, $limits, $class . '::' . $method . ' is public and must be rate limited');
			$arguments = $limits[0]->getArguments();
			$this->assertGreaterThan(0, $arguments['limit'] ?? 0, $class . '::' . $method);
			$this->assertGreaterThan(0, $arguments['period'] ?? 0, $class . '::' . $method);
			$checked++;
		}

		$this->assertGreaterThanOrEqual(8, $checked, 'the public content routes were found and checked');
	}//end testEveryPublicContentRouteCarriesAnAnonymousRateLimit()
}//end class
