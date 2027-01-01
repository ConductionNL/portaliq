<?php

/**
 * Tests for the last step of the portal's own password reset.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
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
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\PasswordSet;
use OCA\Portaliq\Service\Identity\PasswordSetAttempt;
use OCP\HintException;
use OCP\IUser;
use OCP\IUserManager;
use OCP\Security\VerificationToken\InvalidTokenException;
use OCP\Security\VerificationToken\IVerificationToken;
use PHPUnit\Framework\TestCase;

/**
 * A good link sets the password once; a bad link or a refused password does not.
 *
 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-ways-in/spec.md
 */
class PasswordSetTest extends TestCase {

	/**
	 * The service over a user and a token check.
	 *
	 * @param IUser|null         $user   The account, null for an unknown one.
	 * @param IVerificationToken $tokens The token store.
	 *
	 * @return PasswordSet
	 */
	private function service(?IUser $user, IVerificationToken $tokens): PasswordSet {
		$users = $this->createMock(IUserManager::class);
		$users->method('get')->willReturn($user);

		return new PasswordSet(users: $users, tokens: $tokens);
	}//end service()

	/**
	 * A user with an address.
	 *
	 * @return IUser
	 */
	private function user(): IUser {
		$user = $this->createMock(IUser::class);
		$user->method('getEMailAddress')->willReturn('fenna@example.org');

		return $user;
	}//end user()

	/**
	 * A good token sets the password and uses the token up.
	 *
	 * @return void
	 */
	public function testAGoodLinkSetsThePasswordAndUsesTheTokenUp(): void {
		$user = $this->user();
		$user->expects($this->once())->method('setPassword')->with('new-secret')->willReturn(true);
		$tokens = $this->createMock(IVerificationToken::class);
		$tokens->expects($this->once())->method('check')->with('tok', $user, 'lostpassword', 'fenna@example.org', true);
		$tokens->expects($this->once())->method('delete')->with('tok', $user, 'lostpassword');

		$this->assertSame(PasswordSet::DONE, $this->service(user: $user, tokens: $tokens)->apply(attempt: new PasswordSetAttempt(userId: 'fenna', token: 'tok', password: 'new-secret')));
	}//end testAGoodLinkSetsThePasswordAndUsesTheTokenUp()

	/**
	 * An unknown account or an empty token or password is invalid, and nothing is checked.
	 *
	 * @return void
	 */
	public function testAnUnknownAccountOrEmptyInputIsInvalid(): void {
		$tokens = $this->createMock(IVerificationToken::class);
		$tokens->expects($this->never())->method('check');

		$this->assertSame(PasswordSet::INVALID, $this->service(user: null, tokens: $tokens)->apply(attempt: new PasswordSetAttempt(userId: 'nobody', token: 'tok', password: 'x')));
		$this->assertSame(PasswordSet::INVALID, $this->service(user: $this->user(), tokens: $tokens)->apply(attempt: new PasswordSetAttempt(userId: 'fenna', token: '', password: 'x')));
		$this->assertSame(PasswordSet::INVALID, $this->service(user: $this->user(), tokens: $tokens)->apply(attempt: new PasswordSetAttempt(userId: 'fenna', token: 'tok', password: '')));
	}//end testAnUnknownAccountOrEmptyInputIsInvalid()

	/**
	 * A rejected token is invalid and the password is not touched.
	 *
	 * @return void
	 */
	public function testARejectedTokenIsInvalidAndSetsNothing(): void {
		$user = $this->user();
		$user->expects($this->never())->method('setPassword');
		$tokens = $this->createMock(IVerificationToken::class);
		$tokens->method('check')->willThrowException(new InvalidTokenException(InvalidTokenException::TOKEN_EXPIRED));
		$tokens->expects($this->never())->method('delete');

		$this->assertSame(PasswordSet::INVALID, $this->service(user: $user, tokens: $tokens)->apply(attempt: new PasswordSetAttempt(userId: 'fenna', token: 'old', password: 'new-secret')));
	}//end testARejectedTokenIsInvalidAndSetsNothing()

	/**
	 * A password the platform refuses leaves the token usable for another try.
	 *
	 * @return void
	 */
	public function testARefusedPasswordKeepsTheToken(): void {
		$user = $this->user();
		$user->method('setPassword')->willThrowException(new HintException('too short'));
		$tokens = $this->createMock(IVerificationToken::class);
		$tokens->expects($this->never())->method('delete');

		$this->assertSame(PasswordSet::REFUSED, $this->service(user: $user, tokens: $tokens)->apply(attempt: new PasswordSetAttempt(userId: 'fenna', token: 'tok', password: '1')));

		$other = $this->user();
		$other->method('setPassword')->willReturn(false);
		$this->assertSame(PasswordSet::REFUSED, $this->service(user: $other, tokens: $tokens)->apply(attempt: new PasswordSetAttempt(userId: 'fenna', token: 'tok', password: '1')));
	}//end testARefusedPasswordKeepsTheToken()
}//end class
