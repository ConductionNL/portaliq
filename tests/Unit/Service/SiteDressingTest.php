<?php

/**
 * SiteDressing: the reader's language the site shell carries, and the parts that stay null when unwired.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\SiteDressing;
use OCP\IUser;
use OCP\IUserSession;
use OCP\L10N\IFactory;
use PHPUnit\Framework\TestCase;

/**
 * The site shell's optional dressing.
 */
class SiteDressingTest extends TestCase {
	/**
	 * Without a session or a language factory the language cannot be read here.
	 *
	 * @return void
	 */
	public function testLanguageIsNullWhenNothingIsWired(): void {
		$this->assertNull(actual: (new SiteDressing())->userLanguage());
	}//end testLanguageIsNullWhenNothingIsWired()

	/**
	 * A session without a language factory still cannot read a language.
	 *
	 * @return void
	 */
	public function testLanguageIsNullWithoutALanguageFactory(): void {
		$session = $this->createMock(originalClassName: IUserSession::class);
		$session->expects($this->never())->method('getUser');

		$this->assertNull(actual: (new SiteDressing(userSession: $session))->userLanguage());
	}//end testLanguageIsNullWithoutALanguageFactory()

	/**
	 * A signed-out reader has the empty language, and the factory is not asked.
	 *
	 * @return void
	 */
	public function testSignedOutReaderHasTheEmptyLanguage(): void {
		$session = $this->createMock(originalClassName: IUserSession::class);
		$session->method('getUser')->willReturn(value: null);
		$factory = $this->createMock(originalClassName: IFactory::class);
		$factory->expects($this->never())->method('getUserLanguage');

		$dressing = new SiteDressing(userSession: $session, l10nFactory: $factory);

		$this->assertSame(expected: '', actual: $dressing->userLanguage());
	}//end testSignedOutReaderHasTheEmptyLanguage()

	/**
	 * A signed-in reader gets the language the factory reads for them.
	 *
	 * @return void
	 */
	public function testSignedInReaderGetsTheirNextcloudLanguage(): void {
		$user    = $this->createMock(originalClassName: IUser::class);
		$session = $this->createMock(originalClassName: IUserSession::class);
		$session->method('getUser')->willReturn(value: $user);
		$factory = $this->createMock(originalClassName: IFactory::class);
		$factory->expects($this->once())->method('getUserLanguage')->with($user)->willReturn(value: 'nl');

		$dressing = new SiteDressing(userSession: $session, l10nFactory: $factory);

		$this->assertSame(expected: 'nl', actual: $dressing->userLanguage());
	}//end testSignedInReaderGetsTheirNextcloudLanguage()

	/**
	 * The organisation and house style stay null when they are not wired.
	 *
	 * @return void
	 */
	public function testUnwiredPartsStayNull(): void {
		$dressing = new SiteDressing();

		$this->assertNull(actual: $dressing->organisation);
		$this->assertNull(actual: $dressing->houseStyle);
	}//end testUnwiredPartsStayNull()
}//end class
