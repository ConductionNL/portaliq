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

use OCA\Portaliq\Controller\PortalAccountCloseController;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\Identity\PortalAccountCloseHandler;
use OCA\Portaliq\Service\Identity\PortalAccountCloser;
use OCA\Portaliq\Service\Identity\PortalAccountContactLink;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\StaffClerk;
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

	public function testAnAnonymousCallerIsRefused(): void {
		$closer = $this->closer();
		$closer->expects($this->never())->method('closeActive');

		$response = $this->controller(closer: $closer, user: null)->close(subjectRef: 'subject-1', reason: 'Test account');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());

	}//end testAnAnonymousCallerIsRefused()

	public function testAClerkWithoutTheActionIsRefused(): void {
		$closer = $this->closer();
		$closer->expects($this->never())->method('closeActive');

		$response = $this->controller(closer: $closer, user: $this->user(), allowed: false)->close(subjectRef: 'subject-1', reason: 'Test account');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(['error' => 'forbidden'], $response->getData());

	}//end testAClerkWithoutTheActionIsRefused()

	public function testClosingWithoutAReasonIsRefused(): void {
		$closer = $this->closer();
		$closer->expects($this->never())->method('closeActive');

		$response = $this->controller(closer: $closer, user: $this->user())->close(subjectRef: 'subject-1', reason: '   ');

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['error' => 'reason_required'], $response->getData());

	}//end testClosingWithoutAReasonIsRefused()

	public function testAnAccountThatIsNotActiveIsRefused(): void {
		$closer = $this->closer();
		$closer->method('closeActive')->willReturn(null);

		$response = $this->controller(closer: $closer, user: $this->user())->close(subjectRef: 'subject-1', reason: 'Test account');

		$this->assertSame(Http::STATUS_BAD_REQUEST, $response->getStatus());
		$this->assertSame(['error' => 'not_active'], $response->getData());

	}//end testAnAccountThatIsNotActiveIsRefused()

	public function testAnActiveAccountIsClosedAndSaysHowManySessionsEnded(): void {
		$closer = $this->closer();
		$closer->expects($this->once())
			->method('closeActive')
			->with('subject-1', 'Test account')
			->willReturn(['subjectRef' => 'subject-1', 'organisation' => 'conduction']);
		$closer->expects($this->once())
			->method('revokeSessions')
			->with(['subjectRef' => 'subject-1', 'organisation' => 'conduction'], 'clerk-anna')
			->willReturn(2);

		$response = $this->controller(closer: $closer, user: $this->user())->close(subjectRef: 'subject-1', reason: 'Test account');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['status' => 'void', 'sessionsRevoked' => 2], $response->getData());

	}//end testAnActiveAccountIsClosedAndSaysHowManySessionsEnded()

	public function testTheCloserRevokesTheSessionsOfTheAccountItClosed(): void {
		$accounts = $this->getMockBuilder(PortalAccountService::class)
			->disableOriginalConstructor()
			->onlyMethods(['findBySubjectRef', 'withdraw'])
			->getMock();
		$accounts->method('findBySubjectRef')->willReturn(['subjectRef' => 'subject-1', 'organisation' => 'conduction', 'status' => 'active']);
		$accounts->expects($this->once())->method('withdraw')->willReturn(true);
		$sessions = $this->createMock(PortalSessionServiceInterface::class);
		$sessions->expects($this->once())
			->method('revokeAllForOrganisation')
			->with('conduction', 'clerk-anna', 'subject-1')
			->willReturn(['revoked' => 3, 'failed' => 0, 'complete' => true]);

		$closer = new PortalAccountCloser(accounts: $accounts, sessions: $sessions);
		$closed = $closer->closeActive(subjectRef: 'subject-1', reason: 'Test account');

		$this->assertSame(3, $closer->revokeSessions(account: $closed, closedBy: 'clerk-anna'));

	}//end testTheCloserRevokesTheSessionsOfTheAccountItClosed()

	public function testTheCloserUnlinksTheContactBeforeItClosesTheAccount(): void {
		$calls = [];
		$accounts = $this->getMockBuilder(PortalAccountService::class)
			->disableOriginalConstructor()
			->onlyMethods(['findBySubjectRef', 'withdraw'])
			->getMock();
		$accounts->method('findBySubjectRef')->willReturn(['subjectRef' => 'subject-1', 'organisation' => 'conduction', 'status' => 'active']);
		$accounts->method('withdraw')->willReturnCallback(
			static function () use (&$calls): bool {
				$calls[] = 'withdraw';
				return true;
			}
		);
		$link = $this->createMock(PortalAccountContactLink::class);
		$link->expects($this->once())->method('unlink')->with('subject-1')->willReturnCallback(
			static function () use (&$calls): string {
				$calls[] = 'unlink';
				return '';
			}
		);

		$closer = new PortalAccountCloser(accounts: $accounts, sessions: $this->createMock(PortalSessionServiceInterface::class), link: $link);

		$this->assertNotNull($closer->closeActive(subjectRef: 'subject-1', reason: 'Test account'));
		$this->assertSame(['unlink', 'withdraw'], $calls, 'a closed account is read as absent, so it is unlinked first');
	}//end testTheCloserUnlinksTheContactBeforeItClosesTheAccount()

	public function testTheHandlerRefusesOnItsOwnWithoutAClerk(): void {
		$closer = $this->closer();
		$closer->expects($this->never())->method('closeActive');
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn(null);
		$handler = new PortalAccountCloseHandler(clerk: new StaffClerk(userSession: $session, actionAuth: $this->createMock(ActionAuthServiceInterface::class)), closer: $closer);

		$answer = $handler->close(subjectRef: 'subject-1', reason: 'Test account');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $answer['status']);
		$this->assertSame(['error' => 'not_authenticated'], $answer['data']);

	}//end testTheHandlerRefusesOnItsOwnWithoutAClerk()

	public function testTheCloserClosesNothingWithoutASubjectAndRevokesNothingWithoutAnOrganisation(): void {
		$accounts = $this->getMockBuilder(PortalAccountService::class)
			->disableOriginalConstructor()
			->onlyMethods(['findBySubjectRef', 'withdraw'])
			->getMock();
		$accounts->expects($this->never())->method('findBySubjectRef');
		$accounts->expects($this->never())->method('withdraw');
		$sessions = $this->createMock(PortalSessionServiceInterface::class);
		$sessions->expects($this->never())->method('revokeAllForOrganisation');
		$closer = new PortalAccountCloser(accounts: $accounts, sessions: $sessions);

		$this->assertNull($closer->closeActive(subjectRef: '', reason: 'Test account'));
		$this->assertSame(0, $closer->revokeSessions(account: ['subjectRef' => 'subject-1'], closedBy: 'clerk-anna'));

	}//end testTheCloserClosesNothingWithoutASubjectAndRevokesNothingWithoutAnOrganisation()

	/**
	 * The closer with closeActive and revokeSessions mocked.
	 *
	 * @return PortalAccountCloser&MockObject
	 */
	private function closer(): PortalAccountCloser {
		return $this->getMockBuilder(PortalAccountCloser::class)
			->disableOriginalConstructor()
			->onlyMethods(['closeActive', 'revokeSessions'])
			->getMock();
	}//end closer()

	/**
	 * A clerk with a user id.
	 *
	 * @return IUser
	 */
	private function user(): IUser {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('clerk-anna');
		return $user;
	}//end user()

	/**
	 * The controller over the real handler and clerk resolver.
	 *
	 * @param PortalAccountCloser $closer  The closer.
	 * @param IUser|null          $user    The signed-in user, or none.
	 * @param bool                $allowed Whether the user holds the provision action.
	 *
	 * @return PortalAccountCloseController
	 */
	private function controller(PortalAccountCloser $closer, ?IUser $user, bool $allowed = true): PortalAccountCloseController {
		$actionAuth = $this->createMock(ActionAuthServiceInterface::class);
		if ($allowed === false) {
			$actionAuth->method('requireAction')->willThrowException(new OCSForbiddenException('nope'));
		}

		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);

		$handler = new PortalAccountCloseHandler(clerk: new StaffClerk(userSession: $session, actionAuth: $actionAuth), closer: $closer);

		return new PortalAccountCloseController(request: $this->createMock(IRequest::class), handler: $handler);
	}//end controller()

}//end class
