<?php

/**
 * Mijn Zuiddrecht's "Met een account" card holds the e-mail and password fields
 * itself, as on board portaliq/SignIn, in the site file and in the example
 * set's change that sets the card on an installed portal.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @spec openspec/changes/signin-card-matches-board/specs/portal-sign-in-in-page/spec.md#scenario-the-account-card-of-mijn-zuiddrecht-holds-its-fields
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * The account card of Mijn Zuiddrecht signs in on the page.
 */
class ZuiddrechtAccountCardSignsInOnThePageTest extends TestCase {

	/**
	 * The fields a password card in the page needs, in Dutch.
	 *
	 * @var array<string, string>
	 */
	private const DUTCH = [
		'button' => 'Inloggen',
		'form' => 'password',
		'userLabel' => 'E-mailadres',
		'passwordLabel' => 'Wachtwoord',
		'lostPasswordLabel' => 'Wachtwoord vergeten',
	];

	/**
	 * A settings file under lib/Settings, decoded.
	 *
	 * @param string $path The path below lib/Settings.
	 *
	 * @return array<string, mixed> The decoded file.
	 */
	private static function settings(string $path): array {
		return json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/'.$path), true, 512, JSON_THROW_ON_ERROR);
	}//end settings()

	/**
	 * The site file's card has the form and its Dutch and English labels.
	 *
	 * @return void
	 */
	public function testTheSiteCardHoldsTheFields(): void {
		$auth = self::settings('sites/zuiddrecht.json')['portal']['authentication'];

		$this->assertSame(self::DUTCH, array_intersect_key($auth['modeLabels']['nextcloud'], self::DUTCH));
		$this->assertSame(
			['button' => 'Log in', 'userLabel' => 'E-mail address', 'passwordLabel' => 'Password', 'lostPasswordLabel' => 'Forgot your password'],
			array_intersect_key($auth['translations']['en']['modeLabels']['nextcloud'], array_flip(['button', 'userLabel', 'passwordLabel', 'lostPasswordLabel']))
		);
	}//end testTheSiteCardHoldsTheFields()

	/**
	 * The example set sets the same card on an installed portal: residents are
	 * admitted through their group, and self-registration stays off.
	 *
	 * @return void
	 */
	public function testTheExampleSetSetsTheSameCard(): void {
		$change = array_column(self::settings('example-sets/zuiddrecht.json')['changes'], null, 'key')['inloggen-met-account'];

		$this->assertSame(self::DUTCH, array_intersect_key($change['set']['authentication.modeLabels.nextcloud'], self::DUTCH));
		$this->assertSame('inwoners', $change['set']['authentication.registration.residentGroup']);
		$this->assertFalse($change['set']['authentication.registration.selfService']);
	}//end testTheExampleSetSetsTheSameCard()

	/**
	 * Zuiddrecht has self-registration off, so its card shows no "Account aanmaken" (Ruben, 29 Dec 2026).
	 *
	 * @return void
	 */
	public function testTheSiteFileTurnsSelfRegistrationOff(): void {
		$registration = self::settings('sites/zuiddrecht.json')['portal']['authentication']['registration'];

		$this->assertFalse($registration['selfService']);
		$this->assertSame('inwoners', $registration['residentGroup'], 'residents still sign in through their group');
	}//end testTheSiteFileTurnsSelfRegistrationOff()
}//end class
