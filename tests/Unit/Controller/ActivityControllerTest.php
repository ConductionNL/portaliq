<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ActivityController;
use OCA\Portaliq\Service\ActivityContributionService;
use OCA\Portaliq\Service\ActivityStore;
use OCA\Portaliq\Tests\Unit\Service\InMemoryActivityStore;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * The one staff endpoint portaliq keeps for activities, the contribution
 * raise: it guards first and maps each refusal. Create, open, close,
 * supervisors, roster and attendance moved to learniq.
 *
 * @spec openspec/changes/archive/2026-11-29-activity-staff-side-lives-in-learniq/tasks.md
 */
class ActivityControllerTest extends TestCase {
	use StaffActionDoubleTrait;

	/**
	 * The controller over a store and optional service doubles.
	 *
	 * @param InMemoryActivityStore $store The store.
	 * @param array<string, mixed> $params The request parameters.
	 * @param bool $signedIn Whether a Nextcloud user is signed in.
	 * @param ActivityContributionService|null $contributions The contribution raise double.
	 * @param bool $mayManage Whether the user holds portal.manage-activity.
	 *
	 * @return ActivityController
	 */
	private function controller(
		InMemoryActivityStore $store,
		array $params = [],
		bool $signedIn = true,
		?ActivityContributionService $contributions = null,
		bool $mayManage = true,
	): ActivityController {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(fn (string $key, $default = null) => ($params[$key] ?? $default));
		$request->method('getParams')->willReturn($params);

		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('staff-leerkracht-5a');
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($signedIn ? $user : null);

		return new ActivityController(
			$request,
			$session,
			($contributions ?? $this->createMock(ActivityContributionService::class)),
			$this->staffActionAuth(ActivityController::ACTION, $mayManage)
		);
	}//end controller()

	/**
	 * A store with the given activities.
	 *
	 * @param array<int, array<string, mixed>> $activities The activities.
	 *
	 * @return InMemoryActivityStore
	 */
	private function store(array $activities = []): InMemoryActivityStore {
		return new InMemoryActivityStore($this->createMock(ContainerInterface::class), $this->createMock(LoggerInterface::class), [ActivityStore::OFFER => $activities]);
	}//end store()

	/**
	 * Every method refuses without a Nextcloud user, before touching data.
	 *
	 * @return void
	 */
	public function testEveryMethodGuardsFirst(): void {
		$calls = [
			fn (ActivityController $c) => $c->contributions('a'),
		];
		foreach ($calls as $index => $call) {
			$store = $this->store([['id' => 'a', 'status' => 'draft', 'capacity' => 5]]);
			try {
				$call($this->controller($store, signedIn: false));
				$this->fail('call ' . $index . ' did not refuse');
			} catch (OCSForbiddenException $e) {
				$this->assertSame([], $store->saves, 'call ' . $index . ' wrote before the guard');
			}
		}
	}//end testEveryMethodGuardsFirst()

	/**
	 * A signed-in user without portal.manage-activity is refused by every
	 * method, before touching data (#1094).
	 *
	 * @return void
	 */
	public function testEveryMethodRefusesAUserWithoutTheAction(): void {
		$calls = [
			fn (ActivityController $c) => $c->contributions('a'),
		];
		foreach ($calls as $index => $call) {
			$store = $this->store([['id' => 'a', 'status' => 'draft', 'capacity' => 5]]);
			try {
				$call($this->controller($store, mayManage: false));
				$this->fail('call ' . $index . ' did not refuse');
			} catch (OCSForbiddenException $e) {
				$this->assertSame([], $store->saves, 'call ' . $index . ' wrote before the action check');
			}
		}
	}//end testEveryMethodRefusesAUserWithoutTheAction()

	/**
	 * The contribution raise (activity-offer-contract-fix) passes the request
	 * body to the service and maps each refusal to its status; no refusal
	 * writes anything here.
	 *
	 * @return void
	 */
	public function testContributionsMapsEachRefusal(): void {
		$params = ['amount' => 25, 'voluntary' => true, 'administrationId' => 'adm-school-1'];
		$expected = [
			'not_found' => Http::STATUS_NOT_FOUND,
			'payment_not_requested' => Http::STATUS_UNPROCESSABLE_ENTITY,
			'activity_unavailable' => Http::STATUS_BAD_GATEWAY,
			'invalid_charge' => Http::STATUS_BAD_REQUEST,
			'forbidden' => Http::STATUS_FORBIDDEN,
			'shillinq_unavailable' => Http::STATUS_SERVICE_UNAVAILABLE,
			'raise_failed' => Http::STATUS_BAD_GATEWAY,
		];

		foreach ($expected as $error => $status) {
			$contributions = $this->createMock(ActivityContributionService::class);
			$contributions->expects($this->once())->method('raise')->with('a', $params)->willReturn(['error' => $error]);
			$store = $this->store();

			$response = $this->controller($store, params: $params, contributions: $contributions)->contributions('a');

			$this->assertSame($status, $response->getStatus(), $error);
			$this->assertSame(['error' => $error], $response->getData());
			$this->assertSame([], $store->saves);
		}

		$contributions = $this->createMock(ActivityContributionService::class);
		$contributions->method('raise')->willReturn(['raised' => 1, 'skipped' => 0, 'failed' => 0, 'results' => []]);
		$ok = $this->controller($this->store(), params: $params, contributions: $contributions)->contributions('a');
		$this->assertSame(Http::STATUS_OK, $ok->getStatus());
		$this->assertSame(1, $ok->getData()['raised']);
	}//end testContributionsMapsEachRefusal()
}//end class
