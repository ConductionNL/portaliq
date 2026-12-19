<?php

/**
 * Closing an active portal account from the admin app.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
 *
 * @author    Conduction Development Team <dev@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PortalAccountAdminController;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\ActionAuthService;
use OCA\Portaliq\Service\Identity\PortalIdentityMailer;
use OCA\Portaliq\Service\Identity\PortalInvitationService;
use OCA\Portaliq\Service\PortalAccountService;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * A clerk with `portal.provision` closes an active account with a reason,
 * and every live session of it is revoked; anyone else is refused.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class PortalAccountCloseTest extends TestCase {

	public function testAClerkWithoutTheActionIsRefused(): void {
		$accounts = $this->accounts();
		$accounts->expects($this->never())->method('closeActive');
		$sessions = $this->createMock(PortalSessionServiceInterface::class);
		$sessions->expects($this->never())->method('revokeAllForOrganisation');

		$response = $this->controller($accounts, $sessions, allowed: false)->close(subjectRef: 'subject-1', reason: 'Test account');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());

	}//end testAClerkWithoutTheActionIsRefused()

	public function testClosingWithoutAReasonIsRefused(): void {
		$accounts = $this->accounts();
		$accounts->expects($this->never())->method('closeActive');

		$response = $this->controller($accounts, $this->createMock(PortalSessionServiceInterface::class))->close(subjectRef: 'subject-1', reason: '   ');

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['error' => 'reason_required'], $response->getData());

	}//end testClosingWithoutAReasonIsRefused()

	public function testAnAccountThatIsNotActiveIsRefused(): void {
		$accounts = $this->accounts();
		$accounts->method('closeActive')->willReturn(null);
		$sessions = $this->createMock(PortalSessionServiceInterface::class);
		$sessions->expects($this->never())->method('revokeAllForOrganisation');

		$response = $this->controller($accounts, $sessions)->close(subjectRef: 'subject-1', reason: 'Test account');

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['error' => 'not_active'], $response->getData());

	}//end testAnAccountThatIsNotActiveIsRefused()

	public function testAnActiveAccountIsClosedAndSignedOutEverywhere(): void {
		$accounts = $this->accounts();
		$accounts->expects($this->once())
			->method('closeActive')
			->with('subject-1', 'Test account')
			->willReturn(['subjectRef' => 'subject-1', 'organisation' => 'conduction', 'status' => 'active']);
		$sessions = $this->createMock(PortalSessionServiceInterface::class);
		$sessions->expects($this->once())
			->method('revokeAllForOrganisation')
			->with('conduction', 'clerk-anna', 'subject-1')
			->willReturn(['revoked' => 2, 'failed' => 0, 'complete' => true]);

		$response = $this->controller($accounts, $sessions)->close(subjectRef: 'subject-1', reason: 'Test account');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['status' => 'void', 'sessionsRevoked' => 2], $response->getData());

	}//end testAnActiveAccountIsClosedAndSignedOutEverywhere()

	/**
	 * The account service with closeActive mocked.
	 *
	 * @return PortalAccountService&MockObject
	 */
	private function accounts(): PortalAccountService {
		return $this->getMockBuilder(PortalAccountService::class)
			->disableOriginalConstructor()
			->onlyMethods(['closeActive'])
			->getMock();
	}//end accounts()

	/**
	 * The controller for a clerk, with or without the provision action.
	 *
	 * @param PortalAccountService          $accounts The account service.
	 * @param PortalSessionServiceInterface $sessions The session service.
	 * @param bool                          $allowed  Whether the clerk holds the action.
	 *
	 * @return PortalAccountAdminController
	 */
	private function controller(PortalAccountService $accounts, PortalSessionServiceInterface $sessions, bool $allowed = true): PortalAccountAdminController {
		$actionAuth = $this->getMockBuilder(ActionAuthService::class)
			->disableOriginalConstructor()
			->onlyMethods(['requireAction'])
			->getMock();
		if ($allowed === false) {
			$actionAuth->method('requireAction')->willThrowException(new OCSForbiddenException('nope'));
		}

		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('clerk-anna');
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);

		return new PortalAccountAdminController(
			$this->createMock(IRequest::class),
			$accounts,
			$actionAuth,
			$session,
			$this->createMock(PortalInvitationService::class),
			$this->createMock(PortalIdentityMailer::class),
			null,
			$sessions
		);
	}//end controller()

}//end class
