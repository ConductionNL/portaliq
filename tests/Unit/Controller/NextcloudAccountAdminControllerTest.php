<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\NextcloudAccountAdminController;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\Contracts\NextcloudAccountProvisionerInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * An admin gives an existing Nextcloud user an active `nextcloud`-mode
 * account from the Accounts page (NextcloudAccountAdminController): the HTTP twin of
 * `occ portaliq:account:provision`, behind `portal.provision`.
 *
 * @spec openspec/changes/client-portal-provisioned-accounts/specs/portal-nextcloud-account-login/spec.md
 */
class NextcloudAccountAdminControllerTest extends TestCase {

	public function testAnAnonymousCallerIsRefusedBeforeTheProvisionerIsAsked(): void {
		$provisioner = $this->createMock(NextcloudAccountProvisionerInterface::class);
		$provisioner->expects($this->never())->method('provision');

		$response = $this->controller(provisioner: $provisioner, allowed: true, user: null)
			->provision(portal: 'mijn-conduction', uid: 'ans');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
	}//end testAnAnonymousCallerIsRefusedBeforeTheProvisionerIsAsked()

	public function testAUserWithoutTheActionIsRefused(): void {
		$provisioner = $this->createMock(NextcloudAccountProvisionerInterface::class);
		$provisioner->expects($this->never())->method('provision');

		$response = $this->controller(provisioner: $provisioner, allowed: false, user: $this->user('ordinary'))
			->provision(portal: 'mijn-conduction', uid: 'ans');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(['error' => 'forbidden'], $response->getData());
	}//end testAUserWithoutTheActionIsRefused()

	public function testTheProvisionerGetsTheFieldsAndTheDisplayName(): void {
		$provisioner = $this->createMock(NextcloudAccountProvisionerInterface::class);
		$provisioner->expects($this->once())
			->method('provision')
			->with('portaliq', 'ans', 'mijn-conduction', 'client', '', 'ans@example.org', 'Ans de Vries', true)
			->willReturn(['subjectRef' => 'ans', 'status' => 'active', 'isNew' => true]);

		$response = $this->controller(provisioner: $provisioner, allowed: true, user: $this->user('admin'))
			->provision(portal: ' mijn-conduction ', uid: ' ans ', email: ' ans@example.org ', verifiedEmail: true, audience: '');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['subjectRef' => 'ans', 'status' => 'active', 'isNew' => true], $response->getData());
	}//end testTheProvisionerGetsTheFieldsAndTheDisplayName()

	public function testAVerifiedTickWithoutAnAddressIsRefused(): void {
		$provisioner = $this->createMock(NextcloudAccountProvisionerInterface::class);
		$provisioner->expects($this->never())->method('provision');

		$response = $this->controller(provisioner: $provisioner, allowed: true, user: $this->user('admin'))
			->provision(portal: 'mijn-conduction', uid: 'ans', verifiedEmail: true);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['error' => 'verified_needs_email'], $response->getData());
	}//end testAVerifiedTickWithoutAnAddressIsRefused()

	/**
	 * @return array<string, array{0: string, 1: int}>
	 */
	public static function refusals(): array {
		return [
			'unknown user'     => ['unknown_user', Http::STATUS_NOT_FOUND],
			'unknown portal'   => ['unknown_portal', Http::STATUS_NOT_FOUND],
			'conflict'         => ['conflict', Http::STATUS_CONFLICT],
			'not active'       => ['not_active', Http::STATUS_CONFLICT],
			'unavailable'      => ['unavailable', Http::STATUS_SERVICE_UNAVAILABLE],
			'mode not offered' => ['mode_not_offered', Http::STATUS_BAD_REQUEST],
		];
	}//end refusals()

	#[DataProvider('refusals')]
	public function testARefusalReachesTheAdminWithItsWordAndStatus(string $refusal, int $status): void {
		$provisioner = $this->createMock(NextcloudAccountProvisionerInterface::class);
		$provisioner->method('provision')->willReturn($refusal);

		$response = $this->controller(provisioner: $provisioner, allowed: true, user: $this->user('admin'))
			->provision(portal: 'mijn-conduction', uid: 'ans');

		$this->assertSame($status, $response->getStatus());
		$this->assertSame(['error' => $refusal], $response->getData());
	}//end testARefusalReachesTheAdminWithItsWordAndStatus()

	private function controller(NextcloudAccountProvisionerInterface $provisioner, bool $allowed, ?IUser $user): NextcloudAccountAdminController {
		$actionAuth = $this->createMock(ActionAuthServiceInterface::class);
		if ($allowed === false) {
			$actionAuth->method('requireAction')->willThrowException(new OCSForbiddenException('nope'));
		}

		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);

		$target = $this->createMock(IUser::class);
		$target->method('getDisplayName')->willReturn('Ans de Vries');
		$users = $this->createMock(IUserManager::class);
		$users->method('get')->willReturnCallback(static fn (string $uid): ?IUser => $uid === 'ans' ? $target : null);

		return new NextcloudAccountAdminController(
			request: $this->createMock(IRequest::class),
			provisioner: $provisioner,
			actionAuth: $actionAuth,
			userSession: $session,
			users: $users
		);
	}//end controller()

	private function user(string $uid): IUser {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn($uid);
		return $user;
	}//end user()
}//end class
