<?php

/**
 * PageBootState tests.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Controller\PreferencesController;
use OCA\Portaliq\Controller\SetupController;
use OCA\Portaliq\Service\PageBootState;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

/**
 * What the app page carries for nextcloud-vue's shell.
 *
 * @covers \OCA\Portaliq\Service\PageBootState
 * @uses   \OCA\Portaliq\Controller\PreferencesController
 *
 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-004
 */
class PageBootStateTest extends TestCase {

	/**
	 * A preferences controller over the given stored user values of `medewerker`.
	 *
	 * @param array<string, string> $stored Stored key (with `pref_`) to value.
	 *
	 * @return PreferencesController
	 */
	private function preferences(array $stored): PreferencesController {
		$user = $this->createMock(originalClassName: IUser::class);
		$user->method('getUID')->willReturn('medewerker');
		$session = $this->createMock(originalClassName: IUserSession::class);
		$session->method('getUser')->willReturn($user);
		$config = $this->createMock(originalClassName: IConfig::class);
		$config->method('getUserKeys')->willReturn(array_keys($stored));
		$config->method('getUserValue')->willReturnCallback(
			static fn (string $uid, string $app, string $key, string $default): string => ($stored[$key] ?? $default)
		);

		return new PreferencesController(
			request: $this->createMock(originalClassName: IRequest::class),
			config: $config,
			userSession: $session
		);
	}//end preferences()

	/**
	 * A setup controller that answers the given status document.
	 *
	 * @param array $status The status document.
	 *
	 * @return SetupController
	 */
	private function setupAnswering(array $status): SetupController {
		$setup = $this->createMock(originalClassName: SetupController::class);
		$setup->method('status')->willReturn(new JSONResponse(data: $status));

		return $setup;
	}//end setupAnswering()

	/**
	 * Every stored preference is carried under its key without `pref_`; other user values and empty ones are not.
	 *
	 * @return void
	 */
	public function testItCarriesTheReadersPreferences(): void {
		$state = new PageBootState(
			preferences: $this->preferences(
				stored: [
					'pref_cnsavedviewmenu'  => '{"entries":[]}',
					'pref_columnsarticles'  => '["title"]',
					'pref_empty'            => '',
					'other_setting'         => 'x',
				]
			)
		);

		$carried = $state->userPreferences();

		$this->assertSame(
			expected: ['cnsavedviewmenu' => '{"entries":[]}', 'columnsarticles' => '["title"]'],
			actual: (array) $carried['values']
		);
	}//end testItCarriesTheReadersPreferences()

	/**
	 * No stored preferences carry an empty map, which JSON-encodes as an object.
	 *
	 * @return void
	 */
	public function testNoStoredPreferencesCarryAnEmptyObject(): void {
		$state = new PageBootState(preferences: $this->preferences(stored: []));

		$this->assertSame(expected: '{"values":{}}', actual: json_encode(value: $state->userPreferences()));
	}//end testNoStoredPreferencesCarryAnEmptyObject()

	/**
	 * An administrator's page carries the setup status as the endpoint answers it.
	 *
	 * @return void
	 */
	public function testAnAdministratorGetsTheSetupStatus(): void {
		$status = ['version' => 1, 'completed' => true, 'steps' => []];
		$state  = new PageBootState(preferences: $this->preferences(stored: []), setup: $this->setupAnswering(status: $status));

		$this->assertSame(expected: $status, actual: $state->setupStatus(admin: true));
	}//end testAnAdministratorGetsTheSetupStatus()

	/**
	 * Anybody else's page carries no setup status, so the shell asks as before.
	 *
	 * @return void
	 */
	public function testAnotherReaderGetsNoSetupStatus(): void {
		$setup = $this->createMock(originalClassName: SetupController::class);
		$setup->expects($this->never())->method('status');
		$state = new PageBootState(preferences: $this->preferences(stored: []), setup: $setup);

		$this->assertNull(actual: $state->setupStatus(admin: false));
	}//end testAnotherReaderGetsNoSetupStatus()

	/**
	 * The walkthrough preferences come through as the endpoint answers them.
	 *
	 * @return void
	 */
	public function testItCarriesTheWalkthroughPreferences(): void {
		$state = new PageBootState(preferences: $this->preferences(stored: ['pref_walkthroughcompletedversion' => '3']));

		$this->assertSame(expected: ['seen' => '3', 'progress' => null], actual: $state->walkthroughPreferences());
	}//end testItCarriesTheWalkthroughPreferences()

	/**
	 * Without a signed-in user both preference reads fail, so the page carries no walkthrough state.
	 *
	 * @return void
	 */
	public function testAFailedPreferenceReadCarriesNoWalkthroughPreferences(): void {
		$session = $this->createMock(originalClassName: IUserSession::class);
		$session->method('getUser')->willReturn(null);
		$preferences = new PreferencesController(
			request: $this->createMock(originalClassName: IRequest::class),
			config: $this->createMock(originalClassName: IConfig::class),
			userSession: $session
		);

		$this->assertNull((new PageBootState(preferences: $preferences))->walkthroughPreferences());
	}//end testAFailedPreferenceReadCarriesNoWalkthroughPreferences()

	/**
	 * A setup status that is not a document is not carried.
	 *
	 * @return void
	 */
	public function testASetupStatusThatIsNotADocumentIsNotCarried(): void {
		$response = $this->createMock(originalClassName: JSONResponse::class);
		$response->method('getData')->willReturn(new \stdClass());
		$setup = $this->createMock(originalClassName: SetupController::class);
		$setup->method('status')->willReturn($response);
		$state = new PageBootState(preferences: $this->preferences(stored: []), setup: $setup);

		$this->assertNull($state->setupStatus(admin: true));
	}//end testASetupStatusThatIsNotADocumentIsNotCarried()
}//end class
