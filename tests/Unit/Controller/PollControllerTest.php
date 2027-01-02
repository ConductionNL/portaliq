<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PollController;
use OCA\Portaliq\Service\PollDraft;
use OCA\Portaliq\Service\PollService;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCP\AppFramework\Http;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

/**
 * parent-polls: staff creates against their own uid, a caller with no
 * session creates and answers nothing, and every subject-facing call is
 * scoped by the resolved bearer, never the request.
 *
 * @spec openspec/specs/parent-polls/spec.md
 */
class PollControllerTest extends TestCase {
	use StaffActionDoubleTrait;

	/**
	 * The doubles the controller under test is built from.
	 *
	 * @var array<string, mixed>
	 */
	private array $doubles = [];

	public function testAStaffMemberCreatesAsThemselves(): void {
		$controller = $this->controller(user: $this->user('clerk-anna'), subject: null);
		$this->doubles['polls']->expects($this->once())
			->method('create')
			->with($this->callback(static fn (PollDraft $draft): bool => $draft->question === 'Welke datum?'
				&& $draft->audience === 'parent'
				&& $draft->organisation === 'gemeente-x'
				&& $draft->createdBy === 'clerk-anna'))
			->willReturn(['poll' => ['question' => 'Welke datum?']]);

		$response = $controller->create(question: 'Welke datum?', audience: 'parent', organisation: 'gemeente-x');

		$this->assertSame(expected: Http::STATUS_OK, actual: $response->getStatus());

	}//end testAStaffMemberCreatesAsThemselves()

	public function testACallerWithNoStaffSessionCreatesNothing(): void {
		$controller = $this->controller(user: null, subject: null);
		$this->doubles['polls']->expects($this->never())->method('create');

		$this->assertSame(expected: Http::STATUS_UNAUTHORIZED, actual: $controller->create(question: 'Welke datum?')->getStatus());

	}//end testACallerWithNoStaffSessionCreatesNothing()

	/**
	 * A signed-in user without portal.create-poll is refused with 403 and
	 * no poll is created (#1094).
	 *
	 * @return void
	 */
	public function testAUserWithoutTheActionCreatesNothing(): void {
		$controller = $this->controller(user: $this->user('clerk-bob'), subject: null, mayCreate: false);
		$this->doubles['polls']->expects($this->never())->method('create');

		$response = $controller->create(question: 'Welke datum?', audience: 'parent', organisation: 'gemeente-x');

		$this->assertSame(expected: Http::STATUS_FORBIDDEN, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'forbidden'], actual: $response->getData());

	}//end testAUserWithoutTheActionCreatesNothing()

	public function testAPortalSubjectListsTheirOwnPolls(): void {
		$controller = $this->controller(user: null, subject: ['audience' => 'parent', 'organisation' => 'gemeente-x', 'subjectRef' => 'guardian-1']);
		$this->doubles['polls']->expects($this->once())
			->method('forSubject')
			->with($this->equalTo(value: ['audience' => 'parent', 'organisation' => 'gemeente-x', 'subjectRef' => 'guardian-1']))
			->willReturn([]);

		$this->assertSame(expected: Http::STATUS_OK, actual: $controller->index()->getStatus());

	}//end testAPortalSubjectListsTheirOwnPolls()

	public function testACallerWithNoSessionListsNothing(): void {
		$controller = $this->controller(user: null, subject: null);
		$this->doubles['polls']->expects($this->never())->method('forSubject');

		$this->assertSame(expected: Http::STATUS_UNAUTHORIZED, actual: $controller->index()->getStatus());

	}//end testACallerWithNoSessionListsNothing()

	public function testAClosedPollAnswersForbidden(): void {
		$controller = $this->controller(user: null, subject: ['audience' => 'parent', 'organisation' => 'gemeente-x', 'subjectRef' => 'guardian-1']);
		$this->doubles['polls']->method('respond')->willReturn(['error' => 'closed']);

		$this->assertSame(expected: Http::STATUS_FORBIDDEN, actual: $controller->respond(id: 'poll-1', optionId: 'a')->getStatus());

	}//end testAClosedPollAnswersForbidden()

	public function testAnUnknownOptionAnswersUnprocessable(): void {
		$controller = $this->controller(user: null, subject: ['audience' => 'parent', 'organisation' => 'gemeente-x', 'subjectRef' => 'guardian-1']);
		$this->doubles['polls']->method('respond')->willReturn(['error' => 'unknown_option']);

		$this->assertSame(expected: Http::STATUS_UNPROCESSABLE_ENTITY, actual: $controller->respond(id: 'poll-1', optionId: 'z')->getStatus());

	}//end testAnUnknownOptionAnswersUnprocessable()

	/**
	 * A refused create answers 422 for too few options and 400 otherwise,
	 * with the service's refusal as the body.
	 *
	 * @return void
	 */
	public function testARefusedCreateAnswersItsStatus(): void {
		$controller = $this->controller(user: $this->user('clerk-anna'), subject: null);
		$this->doubles['polls']->method('create')->willReturnOnConsecutiveCalls(['error' => 'needs_two_options'], ['error' => 'bad_audience']);

		$tooFew = $controller->create(question: 'Welke datum?');
		$this->assertSame(expected: Http::STATUS_UNPROCESSABLE_ENTITY, actual: $tooFew->getStatus());
		$this->assertSame(expected: ['error' => 'needs_two_options'], actual: $tooFew->getData());
		$this->assertSame(expected: Http::STATUS_BAD_REQUEST, actual: $controller->create(question: 'Welke datum?')->getStatus());

	}//end testARefusedCreateAnswersItsStatus()

	/**
	 * A caller with no session answers nothing.
	 *
	 * @return void
	 */
	public function testACallerWithNoSessionAnswersNothing(): void {
		$controller = $this->controller(user: null, subject: null);
		$this->doubles['polls']->expects($this->never())->method('respond');

		$response = $controller->respond(id: 'poll-1', optionId: 'a');
		$this->assertSame(expected: Http::STATUS_UNAUTHORIZED, actual: $response->getStatus());
		$this->assertSame(expected: ['authenticated' => false], actual: $response->getData());

	}//end testACallerWithNoSessionAnswersNothing()

	/**
	 * An answer is recorded for the resolved subject and returned.
	 *
	 * @return void
	 */
	public function testAnAnswerIsRecordedForTheSubject(): void {
		$subject = ['audience' => 'parent', 'organisation' => 'gemeente-x', 'subjectRef' => 'guardian-1'];
		$controller = $this->controller(user: null, subject: $subject);
		$this->doubles['polls']->expects($this->once())->method('respond')
			->with($this->equalTo(value: 'poll-1'), $this->equalTo(value: 'a'), $this->equalTo(value: $subject))
			->willReturn(['response' => ['optionId' => 'a']]);

		$response = $controller->respond(id: 'poll-1', optionId: 'a');
		$this->assertSame(expected: Http::STATUS_OK, actual: $response->getStatus());
		$this->assertSame(expected: ['response' => ['optionId' => 'a']], actual: $response->getData());

	}//end testAnAnswerIsRecordedForTheSubject()

	/**
	 * A missing poll answers 404 and any other refusal 400.
	 *
	 * @return void
	 */
	public function testAMissingPollAnswersNotFoundAndOtherRefusalsBadRequest(): void {
		$controller = $this->controller(user: null, subject: ['audience' => 'parent', 'organisation' => 'gemeente-x', 'subjectRef' => 'guardian-1']);
		$this->doubles['polls']->method('respond')->willReturnOnConsecutiveCalls(['error' => 'not_found'], ['error' => 'invalid']);

		$this->assertSame(expected: Http::STATUS_NOT_FOUND, actual: $controller->respond(id: 'poll-9', optionId: 'a')->getStatus());
		$this->assertSame(expected: Http::STATUS_BAD_REQUEST, actual: $controller->respond(id: 'poll-1', optionId: '')->getStatus());

	}//end testAMissingPollAnswersNotFoundAndOtherRefusalsBadRequest()

	/**
	 * The controller over doubles, all of which can only answer methods the
	 * real classes have.
	 *
	 * @param IUser|null $user The staff user, or null.
	 * @param array<string, mixed>|null $subject The portal subject, or null.
	 * @param bool $mayCreate Whether the staff user holds portal.create-poll.
	 *
	 * @return PollController
	 */
	private function controller(?IUser $user, ?array $subject, bool $mayCreate = true): PollController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');

		$polls = $this->getMockBuilder(PollService::class)
			->disableOriginalConstructor()
			->onlyMethods(['create', 'forSubject', 'respond'])
			->getMock();

		$session = $this->getMockBuilder(BearerSessionResolver::class)
			->disableOriginalConstructor()
			->onlyMethods(['resolveFromBearer'])
			->getMock();
		$session->method('resolveFromBearer')->willReturn($subject);

		$userSession = $this->createMock(IUserSession::class);
		$userSession->method('getUser')->willReturn($user);

		$this->doubles = ['polls' => $polls];

		return new PollController($request, $polls, $session, $userSession, $this->staffActionAuth(PollController::ACTION, $mayCreate));
	}//end controller()

	/**
	 * A user double with a uid.
	 *
	 * @param string $uid The user id.
	 *
	 * @return IUser
	 */
	private function user(string $uid): IUser {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn($uid);

		return $user;
	}//end user()

}//end class
