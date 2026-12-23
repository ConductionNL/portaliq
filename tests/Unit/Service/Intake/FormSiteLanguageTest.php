<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Service\Intake\FormSiteLanguage;
use OCP\IL10N;
use OCP\L10N\IFactory;
use PHPUnit\Framework\TestCase;

/**
 * A form mail is written in the portal's first language, Dutch when it names none.
 *
 * @covers \OCA\Portaliq\Service\Intake\FormSiteLanguage
 */
class FormSiteLanguageTest extends TestCase {

	/**
	 * The language the factory is asked for, for a given portal.
	 *
	 * @param array<string, mixed> $site The portal.
	 *
	 * @return string
	 */
	private function languageAskedFor(array $site): string {
		$asked   = '';
		$l10n    = $this->createMock(IL10N::class);
		$factory = $this->createMock(IFactory::class);
		$factory->method('get')->willReturnCallback(
			function (string $app, string $language) use (&$asked, $l10n): IL10N {
				$this->assertSame(AppIdentity::APP_ID, $app);
				$asked = $language;
				return $l10n;
			}
		);

		(new FormSiteLanguage($factory))->l10n($site);

		return $asked;
	}//end languageAskedFor()

	/**
	 * The portal's first language wins.
	 *
	 * @return void
	 */
	public function testFirstLocaleIsUsed(): void {
		$this->assertSame('en', $this->languageAskedFor(['locales' => ['en', 'nl']]));
	}//end testFirstLocaleIsUsed()

	/**
	 * A portal with no locales, or an empty first one, is written in Dutch.
	 *
	 * @return void
	 */
	public function testDutchWhenThePortalNamesNoLanguage(): void {
		$this->assertSame('nl', $this->languageAskedFor([]));
		$this->assertSame('nl', $this->languageAskedFor(['locales' => ['']]));
		$this->assertSame('nl', $this->languageAskedFor(['locales' => [42]]));
	}//end testDutchWhenThePortalNamesNoLanguage()
}//end class
