<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Plans;

use OCA\Portaliq\Service\Plans\PlanFieldChanges;
use OCA\Portaliq\Service\Plans\PlanRules;
use OCA\Portaliq\Service\Plans\PortalPlanService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

/**
 * Validating a single-field edit of a shared plan.
 */
#[CoversClass(PlanFieldChanges::class)]
#[UsesClass(PlanRules::class)]
class PlanFieldChangesTest extends TestCase {
	/**
	 * Only the owner may change title, end date and status.
	 *
	 * @return void
	 */
	public function testOwnerOnlyFields(): void {
		$c = new PlanFieldChanges();

		foreach (['title', 'endDate', 'status'] as $field) {
			$this->assertSame(PortalPlanService::FORBIDDEN, $c->change([], ['editor' => 'u', 'isOwner' => false, 'field' => $field, 'value' => 'x', 'today' => '2026-05-01'])['status']);
		}
	}//end testOwnerOnlyFields()

	/**
	 * Goals, titles and notes are bounded strings.
	 *
	 * @return void
	 */
	public function testTextFields(): void {
		$c = new PlanFieldChanges();

		$this->assertSame(['goal' => 'x'], $c->change([], ['editor' => 'u', 'isOwner' => false, 'field' => 'goal', 'value' => ' x ', 'today' => '2026-05-01'])['data']);
		$this->assertSame(['goalDetail' => 'y'], $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'goalDetail', 'value' => 'y', 'today' => '2026-05-01'])['data']);
		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => false, 'field' => 'goal', 'value' => 5, 'today' => '2026-05-01'])['status']);
		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => false, 'field' => 'goal', 'value' => str_repeat('a', 2001), 'today' => '2026-05-01'])['status']);

		$this->assertSame(['title' => 'T'], $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'title', 'value' => ' T ', 'today' => '2026-05-01'])['data']);
		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'title', 'value' => '  ', 'today' => '2026-05-01'])['status']);
		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'title', 'value' => str_repeat('a', 201), 'today' => '2026-05-01'])['status']);

		$note = $c->change([], ['editor' => 'jan', 'isOwner' => false, 'field' => 'note', 'value' => ' hello ', 'today' => '2026-05-01']);
		$this->assertSame(PortalPlanService::OK, $note['status']);
		$this->assertSame('hello', $note['data']['note']['text']);
		$this->assertSame('jan', $note['data']['note']['editedBy']);
		$this->assertNotEmpty($note['data']['note']['editedAt']);
		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => false, 'field' => 'note', 'value' => str_repeat('a', 5001), 'today' => '2026-05-01'])['status']);
	}//end testTextFields()

	/**
	 * A changed end date resets the reminder; an unchanged one does not.
	 *
	 * @return void
	 */
	public function testEndDate(): void {
		$c = new PlanFieldChanges();

		$moved = $c->change(['endDate' => '2026-06-01T00:00:00+00:00'], ['editor' => 'u', 'isOwner' => true, 'field' => 'endDate', 'value' => '2026-07-01', 'today' => '2026-05-01']);
		$this->assertSame(['endDate' => '2026-07-01', 'endReminderSentAt' => null], $moved['data']);

		$same = $c->change(['endDate' => '2026-07-01T10:00:00+00:00'], ['editor' => 'u', 'isOwner' => true, 'field' => 'endDate', 'value' => '2026-07-01', 'today' => '2026-05-01']);
		$this->assertSame(['endDate' => '2026-07-01'], $same['data']);

		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'endDate', 'value' => 'soon', 'today' => '2026-05-01'])['status']);
		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'endDate', 'value' => '2026-07-01T10:00', 'today' => '2026-05-01'])['status']);
		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'endDate', 'value' => 20260701, 'today' => '2026-05-01'])['status']);
	}//end testEndDate()

	/**
	 * Status can only move to done; unknown fields are invalid.
	 *
	 * @return void
	 */
	public function testStatusAndUnknown(): void {
		$c = new PlanFieldChanges();

		$done = $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'status', 'value' => 'done', 'today' => '2026-05-01']);
		$this->assertSame('done', $done['data']['status']);
		$this->assertArrayHasKey('doneAt', $done['data']);
		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'status', 'value' => 'open', 'today' => '2026-05-01'])['status']);
		$this->assertSame(PortalPlanService::INVALID, $c->change([], ['editor' => 'u', 'isOwner' => true, 'field' => 'whatever', 'value' => 'x', 'today' => '2026-05-01'])['status']);
	}//end testStatusAndUnknown()
}//end class
