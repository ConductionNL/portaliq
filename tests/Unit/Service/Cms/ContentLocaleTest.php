<?php

/**
 * Unit test for ContentLocale's collection filter.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\ContentLocale;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * A collection is served in one language, never a mix.
 */
#[CoversClass(ContentLocale::class)]
class ContentLocaleTest extends TestCase {

	/**
	 * When neither the requested nor the default locale has a row, the first
	 * row's language is served.
	 *
	 * @return void
	 */
	public function testWithNeitherLocaleTheFirstRowsLanguageIsServed(): void {
		$rows = [
			['id' => 'de-1', 'locale' => ' DE '],
			['id' => 'fr-1', 'locale' => 'fr'],
			['id' => 'de-2', 'locale' => 'de'],
		];

		$kept = (new ContentLocale())->filter(rows: $rows, locale: 'en', defaultLocale: 'nl');

		$this->assertSame(['de-1', 'de-2'], array_column($kept, 'id'));
		$this->assertSame([], (new ContentLocale())->filter(rows: [], locale: 'en', defaultLocale: 'nl'));
	}//end testWithNeitherLocaleTheFirstRowsLanguageIsServed()

	/**
	 * A locale that is not text marks the row as belonging to every language.
	 *
	 * @return void
	 */
	public function testANonTextLocaleIsUnmarked(): void {
		$rows = [
			['id' => 'any', 'locale' => ['nl']],
			['id' => 'en-1', 'locale' => 'en'],
			['id' => 'nl-1', 'locale' => 'nl'],
		];

		$kept = (new ContentLocale())->filter(rows: $rows, locale: 'en', defaultLocale: 'nl');

		$this->assertSame(['any', 'en-1'], array_column($kept, 'id'));
	}//end testANonTextLocaleIsUnmarked()
}//end class
