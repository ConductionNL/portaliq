<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Controller\PortalActionsController;
use OCA\Portaliq\Service\Actions\PortalActionService;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * 401 without a session, the outcomes as statuses, and only the action
 * fields reach the service.
 *
 * @spec openspec/changes/archive/2026-11-25-personal-action-list/tasks.md#t02
 */
class PortalActionsControllerTest extends TestCase {

	private function controller(?array $subject, PortalActionService $actions, array $params=[]): PortalActionsController {
		$request = $this->createMock(IRequest::class);
		$request->method('getParams')->willReturn($params);
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn($subject);

		return new PortalActionsController($request, $session, $actions);
	}

	public function testWithoutASessionNothingIsAsked(): void {
		$actions = $this->createMock(PortalActionService::class);
		$actions->expects($this->never())->method($this->anything());
		$controller = $this->controller(subject: null, actions: $actions);
		$this->assertInstanceOf(PortalProtected::class, $controller);
		foreach ([$controller->index(), $controller->create(), $controller->update('a'), $controller->destroy('a'), $controller->history('a'), $controller->attach('a'), $controller->file('a')] as $response) {
			$this->assertSame(401, $response->getStatus());
		}
	}

	/**
	 * A bearer that names no subject is no session, and every outcome's
	 * answer is whole: `ok` for success, the outcome as the error otherwise,
	 * an unknown outcome a 500.
	 *
	 * @return void
	 */
	public function testANamelessSubjectIsNoSessionAndEveryAnswerIsWhole(): void {
		$actions = $this->createMock(PortalActionService::class);
		$actions->expects($this->never())->method($this->anything());
		$nameless = $this->controller(subject: ['subjectRef' => ''], actions: $actions)->index();
		$this->assertSame([401, ['authenticated' => false]], [$nameless->getStatus(), $nameless->getData()]);

		$actions = $this->createMock(PortalActionService::class);
		$actions->method('delete')->willReturnOnConsecutiveCalls('ok', 'forbidden', 'something-else');
		$controller = $this->controller(subject: ['subjectRef' => 'sanne'], actions: $actions);

		$this->assertSame([200, ['ok' => true]], [($r = $controller->destroy('a'))->getStatus(), $r->getData()]);
		$this->assertSame([403, ['error' => 'forbidden']], [($r = $controller->destroy('a'))->getStatus(), $r->getData()]);
		$this->assertSame([500, ['error' => 'something-else']], [($r = $controller->destroy('a'))->getStatus(), $r->getData()]);
	}

	public function testOutcomesBecomeStatuses(): void {
		$actions = $this->createMock(PortalActionService::class);
		$actions->method('delete')->willReturnOnConsecutiveCalls('ok', 'forbidden', 'not_found', 'invalid');
		$actions->method('history')->willReturn(null);
		$actions->method('file')->willReturn(null);
		$actions->method('create')->willReturn(['status' => 'ok', 'id' => 'a1']);
		$controller = $this->controller(subject: ['subjectRef' => 'sanne'], actions: $actions);

		$this->assertSame([200, 403, 404, 400], array_map(static fn ($r): int => $r->getStatus(), [$controller->destroy('a'), $controller->destroy('a'), $controller->destroy('a'), $controller->destroy('a')]));
		$this->assertSame(404, $controller->history('someone-elses')->getStatus());
		$this->assertSame(404, $controller->file('someone-elses')->getStatus());
		$created = $controller->create();
		$this->assertSame([201, ['id' => 'a1']], [$created->getStatus(), $created->getData()]);
	}

	public function testOnlyTheActionFieldsReachTheService(): void {
		$actions = $this->createMock(PortalActionService::class);
		$actions->expects($this->once())->method('update')
			->with(['subjectRef' => 'mark'], 'a1', ['status' => 'doing'], 'p1')
			->willReturn('ok');
		$controller = $this->controller(subject: ['subjectRef' => 'mark'], actions: $actions, params: ['status' => 'doing', 'owner' => 'mark', 'plan' => 'p1', 'editedBy' => 'x', 'id' => 'a1']);

		$this->assertSame(200, $controller->update('a1', 'p1')->getStatus());
	}

	/**
	 * The overview, a refused create, a history and an attach answer what the
	 * service said, for the resolved subject.
	 *
	 * @return void
	 */
	public function testTheSubjectsOverviewHistoryAndAttachAreAnswered(): void {
		$upload = ['name' => 'brief.pdf', 'tmp_name' => '/tmp/x', 'size' => 10];
		$actions = $this->createMock(PortalActionService::class);
		$actions->expects($this->once())->method('overview')->with(['subjectRef' => 'sanne'])->willReturn(['actions' => [['id' => 'a1']]]);
		$actions->expects($this->once())->method('create')->with(['subjectRef' => 'sanne'], ['title' => 'Bellen'])->willReturn(['status' => 'invalid']);
		$actions->expects($this->once())->method('history')->with(['subjectRef' => 'sanne'], 'a1', 'p1')->willReturn([['at' => 'today']]);
		$actions->expects($this->once())->method('attach')->with(['subjectRef' => 'sanne'], 'a1', $upload, 'p1')->willReturn('ok');

		$request = $this->createMock(IRequest::class);
		$request->method('getParams')->willReturn(['title' => 'Bellen', 'owner' => 'x']);
		$request->method('getUploadedFile')->with('file')->willReturn($upload);
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn(['subjectRef' => 'sanne']);
		$controller = new PortalActionsController($request, $session, $actions);

		$overview = $controller->index();
		$this->assertSame([200, ['actions' => [['id' => 'a1']]]], [$overview->getStatus(), $overview->getData()]);
		$refused = $controller->create();
		$this->assertSame([400, ['error' => 'invalid']], [$refused->getStatus(), $refused->getData()]);
		$history = $controller->history('a1', 'p1');
		$this->assertSame([200, ['history' => [['at' => 'today']]]], [$history->getStatus(), $history->getData()]);
		$attached = $controller->attach('a1', 'p1');
		$this->assertSame([200, ['ok' => true]], [$attached->getStatus(), $attached->getData()]);
	}
}
