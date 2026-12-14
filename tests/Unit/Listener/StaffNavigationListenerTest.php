<?php

/**
 * Unit tests for StaffNavigationListener.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Listener
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\Portaliq\Listener\StaffNavigationListener;
use OCA\Portaliq\Service\StaffNavigation;
use OCP\EventDispatcher\Event;
use OCP\INavigationManager;
use OCP\Navigation\Events\LoadAdditionalEntriesEvent;
use PHPUnit\Framework\TestCase;

/**
 * Tests for StaffNavigationListener.
 */
class StaffNavigationListenerTest extends TestCase {

	/**
	 * Reading the menu asks StaffNavigation to add the entry to Nextcloud's navigation.
	 *
	 * @return void
	 */
	public function testTheMenuBeingReadAddsTheStaffEntry(): void {
		$navigation = $this->createMock(originalClassName: INavigationManager::class);
		$staff      = $this->createMock(originalClassName: StaffNavigation::class);
		$staff->expects($this->once())
			->method('register')
			->with($navigation)
			->willReturn(true);

		(new StaffNavigationListener(staffNavigation: $staff, navigation: $navigation))
			->handle(event: new LoadAdditionalEntriesEvent());
	}//end testTheMenuBeingReadAddsTheStaffEntry()

	/**
	 * Any other event leaves the navigation alone and asks nothing.
	 *
	 * @return void
	 */
	public function testAnotherEventDoesNothing(): void {
		$staff = $this->createMock(originalClassName: StaffNavigation::class);
		$staff->expects($this->never())->method('register');

		(new StaffNavigationListener(staffNavigation: $staff, navigation: $this->createMock(originalClassName: INavigationManager::class)))
			->handle(event: new Event());
	}//end testAnotherEventDoesNothing()

	/**
	 * The app registers the listener for the lazy menu event and no longer builds the entry in boot().
	 *
	 * @return void
	 */
	public function testTheEntryIsRegisteredLazilyNotInBoot(): void {
		$source = (string) file_get_contents(__DIR__.'/../../../lib/AppInfo/Application.php');

		$this->assertStringContainsString(
			needle: 'registerEventListener(LoadAdditionalEntriesEvent::class, StaffNavigationListener::class)',
			haystack: $source
		);
		$this->assertStringNotContainsString(needle: 'StaffNavigation::class)->register', haystack: $source);
	}//end testTheEntryIsRegisteredLazilyNotInBoot()
}//end class
