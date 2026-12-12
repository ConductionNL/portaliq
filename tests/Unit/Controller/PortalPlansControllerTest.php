<?php

/**
 * Portaliq Portal Plans Controller Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t02
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Controller\PortalPlansController;
use OCA\Portaliq\Service\Plans\PlanFiles;
use OCA\Portaliq\Service\Plans\PortalPlanService;
use OCA\Portaliq\Service\PortalPdfExport;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCP\AppFramework\Http\StreamResponse;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use OCA\Portaliq\Service\RequestedPortal;

/**
 * 401 without a session, the outcomes as statuses, only the allowed fields
 * reach the service, and the PDF is refused to a stranger.
 *
 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/specs/resident-plans/spec.md
 */
class PortalPlansControllerTest extends TestCase {

	/**
	 * The controller over doubles.
	 *
	 * @param array<string, mixed>|null $subject The session's subject.
	 * @param PortalPlanService $plans The plan rules.
	 * @param array<string, mixed> $params What the request carries.
	 * @param PortalPdfExport|null $pdf The renderer.
	 * @param PlanFiles|null $files The plan files.
	 * @param string $portalHeader The portal the site names in its header.
	 * @param PortalResolver|null $portals The portal resolver.
	 *
	 * @return PortalPlansController
	 */
	private function controller(?array $subject, PortalPlanService $plans, array $params=[], ?PortalPdfExport $pdf=null, ?PlanFiles $files=null, string $portalHeader='', ?PortalResolver $portals=null): PortalPlansController {
		$request = $this->createMock(IRequest::class);
		$request->method('getParams')->willReturn($params);
		$request->method('getHeader')->willReturnCallback(static fn (string $name): string => ($name === 'X-Portaliq-Portal' ? $portalHeader : ''));
		$request->method('getUploadedFile')->willReturn(['name' => 'Budgetplan.pdf', 'tmp_name' => '/tmp/x', 'error' => 0]);
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn($subject);
		if ($portals === null) {
			$portals = $this->createMock(PortalResolver::class);
			$portals->method('resolve')->willReturn(['slug' => 'zuid']);
		}

		return new PortalPlansController($request, $session, $plans, $portals, new RequestedPortal(), $pdf, $files);
	}//end controller()

	/**
	 * Without a session every route answers 401 and the service is not asked.
	 *
	 * @return void
	 */
	public function testWithoutASessionNothingIsAsked(): void {
		$plans = $this->createMock(PortalPlanService::class);
		$plans->expects($this->never())->method($this->anything());
		$controller = $this->controller(subject: null, plans: $plans);
		$this->assertInstanceOf(PortalProtected::class, $controller);
		$responses = [
			$controller->index(), $controller->templates(), $controller->start('t'), $controller->show('1'), $controller->update('1'), $controller->destroy('1'),
			$controller->addParticipants('1'), $controller->removeParticipant('1', 'x'), $controller->addAction('1'), $controller->updateAction('1', 'a'), $controller->pdf('1'),
			$controller->addFile('1'), $controller->file('1', 'f1'),
		];
		foreach ($responses as $response) {
			$this->assertSame(401, $response->getStatus());
		}
	}//end testWithoutASessionNothingIsAsked()

	/**
	 * The portal the site names in its header alone decides the templates offered.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t03
	 */
	public function testTheSiteHeaderNamesThePortalForTheTemplates(): void {
		$portals = $this->createMock(PortalResolver::class);
		$portals->method('resolve')->willReturnCallback(
			static fn (IRequest $request, ?string $portalSlug = null): ?array => ($portalSlug === 'zuid' ? ['slug' => 'zuid'] : null)
		);
		$plans = $this->createMock(PortalPlanService::class);
		$plans->expects($this->once())->method('templates')->with('zuid')->willReturn([]);

		$response = $this->controller(subject: ['subjectRef' => 'mark'], plans: $plans, portalHeader: 'zuid', portals: $portals)->templates();

		$this->assertSame(expected: 200, actual: $response->getStatus());
	}//end testTheSiteHeaderNamesThePortalForTheTemplates()

	/**
	 * Outcomes become statuses, and an unknown plan reads the same as someone else's.
	 *
	 * @return void
	 */
	public function testOutcomesBecomeStatuses(): void {
		$plans = $this->createMock(PortalPlanService::class);
		$plans->method('detail')->willReturn(null);
		$plans->method('delete')->willReturnOnConsecutiveCalls('ok', 'forbidden', 'not_found', 'failed');
		$plans->method('start')->willReturnOnConsecutiveCalls(['status' => 'ok', 'id' => 'p1'], ['status' => 'forbidden', 'id' => ''], ['status' => 'invalid', 'id' => '']);
		$controller = $this->controller(subject: ['subjectRef' => 'sanne', 'organisation' => 'o'], plans: $plans);
		$this->assertSame(404, $controller->show('someone-elses')->getStatus());
		$this->assertSame([200, 403, 404, 500], array_map(static fn ($r): int => $r->getStatus(), [$controller->destroy('1'), $controller->destroy('1'), $controller->destroy('1'), $controller->destroy('1')]));
		$created = $controller->start('t1', '', ['c1']);
		$this->assertSame(201, $created->getStatus());
		$this->assertSame(['id' => 'p1'], $created->getData());
		$this->assertSame(403, $controller->start('t1', '', ['nobody'])->getStatus());
		$this->assertSame(400, $controller->start('', '')->getStatus());
	}//end testOutcomesBecomeStatuses()

	/**
	 * Only the allowed fields reach the service: an owner or a plan cannot be set from the request.
	 *
	 * @return void
	 */
	public function testOnlyAllowedFieldsReachTheService(): void {
		$seen = [];
		$plans = $this->createMock(PortalPlanService::class);
		$plans->method('update')->willReturnCallback(function (array $subject, string $id, array $changes) use (&$seen): string {
			$seen['plan'] = $changes;
			return 'ok';
		});
		$plans->method('updateAction')->willReturnCallback(function (array $subject, string $id, string $actionId, array $data) use (&$seen): string {
			$seen['action'] = $data;
			return 'ok';
		});
		$params = ['goal' => 'g', 'owner' => 'mark', 'participants' => ['mark'], 'plan' => 'other', 'status' => 'done', 'id' => 'x', 'portal' => 'zuid'];
		$controller = $this->controller(subject: ['subjectRef' => 'sanne', 'organisation' => 'o'], plans: $plans, params: $params);
		$controller->update('p1');
		$controller->updateAction('p1', 'a1');
		$this->assertSame(['goal' => 'g', 'status' => 'done'], $seen['plan']);
		$this->assertSame(['status' => 'done'], $seen['action']);
	}//end testOnlyAllowedFieldsReachTheService()

	/**
	 * The PDF is refused to a stranger, and answers 503 when OpenRegister cannot render.
	 *
	 * @return void
	 */
	public function testThePdf(): void {
		$plans = $this->createMock(PortalPlanService::class);
		$plans->method('pdfRows')->willReturnOnConsecutiveCalls(null, ['title' => 'Plan', 'columns' => [], 'rows' => []], ['title' => 'Plan', 'columns' => [], 'rows' => []]);
		$subject = ['subjectRef' => 'sanne', 'organisation' => 'o'];
		$this->assertSame(404, $this->controller(subject: $subject, plans: $plans)->pdf('stranger')->getStatus());
		$this->assertSame(503, $this->controller(subject: $subject, plans: $plans)->pdf('p1')->getStatus(), 'no renderer');
		$pdf = $this->createMock(PortalPdfExport::class);
		$pdf->method('available')->willReturn(true);
		$pdf->method('render')->willReturn('%PDF-1.4 plan');
		$response = $this->controller(subject: $subject, plans: $plans, pdf: $pdf)->pdf('p1');
		$this->assertInstanceOf(\OCA\Portaliq\Http\PdfDownloadResponse::class, $response);
		$this->assertSame('plan.pdf', $response->fileName());
	}//end testThePdf()
	/**
	 * A file upload hands the upload and the version it follows to the plan
	 * files, and a file the plan does not list reads as not found.
	 *
	 * @return void
	 */
	public function testPlanFiles(): void {
		$plans = $this->createMock(PortalPlanService::class);
		$files = $this->createMock(PlanFiles::class);
		$seen  = [];
		$files->method('add')->willReturnCallback(function (array $subject, string $id, ?array $uploaded, string $previousVersion) use (&$seen): string {
			$seen = [$id, $uploaded['name'], $previousVersion];
			return 'invalid';
		});
		$files->method('open')->willReturnOnConsecutiveCalls(null, new StreamResponse('php://memory'));
		$controller = $this->controller(subject: ['subjectRef' => 'mark', 'organisation' => 'o'], plans: $plans, files: $files);

		$this->assertSame(400, $controller->addFile('p1', 'f1')->getStatus());
		$this->assertSame(['p1', 'Budgetplan.pdf', 'f1'], $seen);
		$this->assertSame(404, $controller->file('p1', 'f9')->getStatus());
		$this->assertInstanceOf(StreamResponse::class, $controller->file('p1', 'f1'));
		$this->assertSame(500, $this->controller(subject: ['subjectRef' => 'mark'], plans: $plans)->addFile('p1')->getStatus(), 'no file service');
	}//end testPlanFiles()
	/**
	 * With a session the overview, a found plan and the participant and
	 * action routes reach the service with the subject and the plan, and
	 * their outcomes become statuses.
	 *
	 * @return void
	 */
	public function testTheSignedInRoutesAskTheService(): void {
		$subject = ['subjectRef' => 'sanne', 'organisation' => 'o'];
		$plans   = $this->createMock(PortalPlanService::class);
		$plans->expects($this->once())->method('overview')->with($subject, $this->matchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/'))->willReturn(['plans' => ['p1']]);
		$plans->method('detail')->willReturn(['id' => 'p1', 'goal' => 'Werk']);
		$plans->expects($this->once())->method('addParticipants')->with($subject, 'p1', ['c1', 'c2'])->willReturn('ok');
		$plans->expects($this->once())->method('removeParticipant')->with($subject, 'p1', 'mark')->willReturn('forbidden');
		$plans->expects($this->once())->method('addAction')->with($subject, 'p1', ['title' => 'Bellen'])->willReturn('invalid');
		$controller = $this->controller(subject: $subject, plans: $plans, params: ['title' => 'Bellen', 'owner' => 'mark']);

		$index = $controller->index();
		$this->assertSame(200, $index->getStatus());
		$this->assertSame(['plans' => ['p1']], $index->getData());
		$shown = $controller->show('p1');
		$this->assertSame(200, $shown->getStatus());
		$this->assertSame(['id' => 'p1', 'goal' => 'Werk'], $shown->getData());
		$this->assertSame(200, $controller->addParticipants('p1', ['x' => 'c1', 'y' => 'c2'])->getStatus());
		$this->assertSame(403, $controller->removeParticipant('p1', 'mark')->getStatus());
		$this->assertSame(400, $controller->addAction('p1')->getStatus());
	}//end testTheSignedInRoutesAskTheService()

	/**
	 * A render that fails, or that is too large, answers 502.
	 *
	 * @return void
	 */
	public function testAFailedPdfRenderAnswersBadGateway(): void {
		$plans = $this->createMock(PortalPlanService::class);
		$plans->method('pdfRows')->willReturn(['title' => 'Plan', 'columns' => [], 'rows' => []]);
		$pdf = $this->createMock(PortalPdfExport::class);
		$pdf->method('available')->willReturn(true);
		$pdf->method('render')->willReturnOnConsecutiveCalls(null, PortalPdfExport::TOO_LARGE);
		$controller = $this->controller(subject: ['subjectRef' => 'sanne', 'organisation' => 'o'], plans: $plans, pdf: $pdf);

		foreach ([1, 2] as $attempt) {
			$response = $controller->pdf('p1');
			$this->assertSame(502, $response->getStatus());
			$this->assertSame(['error' => 'pdf_failed'], $response->getData());
		}
	}//end testAFailedPdfRenderAnswersBadGateway()
}//end class
