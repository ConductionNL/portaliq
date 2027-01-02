<?php

/**
 * Unit tests for the PublicationReportController.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-29-publication-error-reports-and-withheld-notices/tasks.md#2-error-reports
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PublicationReportController;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Tests\Unit\Service\Publication\PublicationReportFixture;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\BruteForceProtection;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * REQ-PER-001 and REQ-PER-002 through the route: off answers 404, a report
 * reaches every member of the owner group, a draft, a long description and
 * a flood store nothing, and no address is kept.
 *
 * @covers \OCA\Portaliq\Controller\PublicationReportController
 * @covers \OCA\Portaliq\Service\Publication\PublicationReportService
 * @uses   \OCA\Portaliq\Service\Publication\PublicPublicationRead
 * @uses   \OCA\Portaliq\Service\Publication\PublicationReportSwitch
 *
 * @spec openspec/specs/portal-federated-search/spec.md#requirement-a-report-reaches-the-named-owner-req-per-002
 */
class PublicationReportControllerTest extends TestCase {
	/**
	 * A published publication's id.
	 */
	private const PUBLISHED = '7f3c2a9e-1b4d-4e8a-9c2f-5d6e7a8b9c0d';

	/**
	 * A draft publication's id: the anonymous read answers 404 for it.
	 */
	private const DRAFT = '0a1b2c3d-0000-4000-8000-000000000001';

	/**
	 * The recorded boundaries.
	 *
	 * @var PublicationReportFixture
	 */
	private PublicationReportFixture $fixture;

	/**
	 * The body fields the next create call reads.
	 *
	 * @var array<string, mixed>
	 */
	private array $params = [];

	/**
	 * Fresh boundaries, with one published publication.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->fixture = new PublicationReportFixture(test: $this);
		$this->fixture->publications[self::PUBLISHED] = [200, ['id' => self::PUBLISHED, 'title' => 'Besluit parkeerbeleid']];
	}//end setUp()

	/**
	 * The controller for a portal, with an optional signed-in user.
	 *
	 * @param array<string, mixed>|null $portal The portal the resolver answers.
	 * @param string                    $userId The signed-in user, '' for none.
	 *
	 * @return PublicationReportController
	 */
	private function controller(?array $portal, string $userId=''): PublicationReportController {
		$portals = $this->createMock(PortalResolverInterface::class);
		$portals->method('resolve')->willReturn($portal);

		$session = $this->createMock(IUserSession::class);
		$user    = null;
		if ($userId !== '') {
			$user = $this->createMock(IUser::class);
			$user->method('getUID')->willReturn($userId);
		}

		$session->method('getUser')->willReturn($user);

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);

		return new PublicationReportController(
			request: $this->request(),
			reports: $this->fixture->service(),
			portals: $portals,
			userSession: $session,
			l10n: $l10n
		);
	}//end controller()

	/**
	 * Reports off: 404, nothing stored, and the public read is not even asked.
	 *
	 * @return void
	 */
	public function testOffAnswers404(): void {
		$controller = $this->controller(portal: PublicationReportFixture::portal(overrides: ['publicationErrorReports' => false]));

		$response = $this->withParams(controller: $controller, params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Bijlage 2 is de conceptversie'])->create();

		$this->assertSame(expected: Http::STATUS_NOT_FOUND, actual: $response->getStatus());
		$this->assertSame(expected: [], actual: $this->fixture->created);
		$this->assertSame(expected: [], actual: $this->fixture->paths);
	}//end testOffAnswers404()

	/**
	 * An unknown portal answers the same 404.
	 *
	 * @return void
	 */
	public function testAnUnknownPortalAnswers404(): void {
		$response = $this->withParams(controller: $this->controller(portal: null), params: ['portal' => 'nergens', 'publication' => self::PUBLISHED, 'description' => 'Fout'])->create();

		$this->assertSame(expected: Http::STATUS_NOT_FOUND, actual: $response->getStatus());
		$this->assertSame(expected: [], actual: $this->fixture->created);
	}//end testAnUnknownPortalAnswers404()

	/**
	 * A report on a public publication is stored as `new` and each member of
	 * the owner group gets a notification naming it.
	 *
	 * @return void
	 */
	public function testAReportReachesTheOwnerGroup(): void {
		$response = $this->withParams(controller: $this->controller(portal: PublicationReportFixture::portal()), params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Bijlage 2 is de conceptversie', 'document' => 'Bijlage 2', 'contactEmail' => 'h.bakker@example.nl'])->create();

		$this->assertSame(expected: Http::STATUS_CREATED, actual: $response->getStatus());
		$this->assertSame(expected: 'Thank you. Your report was sent to the people who publish this.', actual: $response->getData()['message']);
		$this->assertCount(expectedCount: 1, haystack: $this->fixture->created);
		[$register, $schema, $data] = $this->fixture->created[0];
		$this->assertSame(expected: ['portaliq', 'publicationErrorReport'], actual: [$register, $schema]);
		$this->assertSame(expected: 'new', actual: $data['status']);
		$this->assertSame(expected: '2026-10-02T10:00:00+00:00', actual: $data['receivedAt']);
		$this->assertSame(expected: 'Besluit parkeerbeleid', actual: $data['publicationTitle']);
		$this->assertSame(expected: 'Bijlage 2', actual: $data['document']);

		$this->assertSame(
			expected: [
				['anna', 'publication_error_report', ['id' => 'report-1', 'portal' => 'Zuiddrecht', 'title' => 'Besluit parkeerbeleid'], 'publicationErrorReport', 'report-1'],
				['bram', 'publication_error_report', ['id' => 'report-1', 'portal' => 'Zuiddrecht', 'title' => 'Besluit parkeerbeleid'], 'publicationErrorReport', 'report-1'],
			],
			actual: $this->fixture->notified
		);
	}//end testAReportReachesTheOwnerGroup()

	/**
	 * An owner that is a user is notified alone.
	 *
	 * @return void
	 */
	public function testAUserOwnerIsNotifiedAlone(): void {
		$this->withParams(controller: $this->controller(portal: PublicationReportFixture::portal(overrides: ['publicationErrorReportOwner' => 'carla'])), params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Verkeerde datum'])->create();

		$this->assertSame(expected: ['carla'], actual: array_column($this->fixture->notified, 0));
	}//end testAUserOwnerIsNotifiedAlone()

	/**
	 * A publication the anonymous read does not return (a draft) answers 404,
	 * is throttled like a probe, and stores and notifies nothing.
	 *
	 * @return void
	 */
	public function testADraftIsRefusedAndNothingStored(): void {
		$response = $this->withParams(controller: $this->controller(portal: PublicationReportFixture::portal()), params: ['portal' => 'zuiddrecht', 'publication' => self::DRAFT, 'description' => 'Fout in concept'])->create();

		$this->assertSame(expected: Http::STATUS_NOT_FOUND, actual: $response->getStatus());
		$this->assertSame(expected: [self::DRAFT], actual: $this->fixture->paths);
		$this->assertSame(expected: [], actual: $this->fixture->created);
		$this->assertSame(expected: [], actual: $this->fixture->notified);
		$this->assertSame(expected: ['action' => 'portaliq-publication-report'], actual: $response->getThrottleMetadata());
	}//end testADraftIsRefusedAndNothingStored()

	/**
	 * A description over 2000 characters is refused; 2000 is accepted.
	 *
	 * @return void
	 */
	public function testATooLongDescriptionIsRefused(): void {
		$controller = $this->controller(portal: PublicationReportFixture::portal());

		$tooLong = $this->withParams(controller: $controller, params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => str_repeat('é', 2001)])->create();
		$this->assertSame(expected: Http::STATUS_REQUEST_ENTITY_TOO_LARGE, actual: $tooLong->getStatus());
		$this->assertSame(expected: [], actual: $this->fixture->created);

		$atTheLimit = $this->withParams(controller: $controller, params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => str_repeat('é', 2000)])->create();
		$this->assertSame(expected: Http::STATUS_CREATED, actual: $atTheLimit->getStatus());
	}//end testATooLongDescriptionIsRefused()

	/**
	 * An empty description or a malformed address is a 400 and stores nothing.
	 *
	 * @return void
	 */
	public function testAnEmptyDescriptionOrABadAddressIsRefused(): void {
		$controller = $this->controller(portal: PublicationReportFixture::portal());

		$this->assertSame(expected: Http::STATUS_BAD_REQUEST, actual: $this->withParams(controller: $controller, params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => '   '])->create()->getStatus());
		$this->assertSame(
			expected: Http::STATUS_BAD_REQUEST,
			actual: $this->withParams(controller: $controller, params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Fout', 'contactEmail' => 'geen-adres'])->create()->getStatus()
		);
		$this->assertSame(expected: [], actual: $this->fixture->created);
	}//end testAnEmptyDescriptionOrABadAddressIsRefused()

	/**
	 * A description that is not a string reads as empty, so the report is refused and nothing is stored.
	 *
	 * @return void
	 */
	public function testANonStringDescriptionIsRefused(): void {
		$controller = $this->controller(portal: PublicationReportFixture::portal());
		$params     = ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => ['Fout']];

		$this->assertSame(expected: Http::STATUS_BAD_REQUEST, actual: $this->withParams(controller: $controller, params: $params)->create()->getStatus());
		$this->assertSame(expected: [], actual: $this->fixture->created);
	}//end testANonStringDescriptionIsRefused()

	/**
	 * A number sent for a text field is stored as its string form, as the old `string` parameters bound it.
	 *
	 * @return void
	 */
	public function testANumberForATextFieldReadsAsItsString(): void {
		$controller = $this->controller(portal: PublicationReportFixture::portal());
		$params     = ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Bijlage 2 is de conceptversie', 'document' => 2, 'contactEmail' => 'h.bakker@example.nl'];

		$this->assertSame(expected: Http::STATUS_CREATED, actual: $this->withParams(controller: $controller, params: $params)->create()->getStatus());
		$this->assertSame(expected: '2', actual: $this->fixture->created[0][2]['document']);
	}//end testANumberForATextFieldReadsAsItsString()

	/**
	 * The stored report holds the declared fields and nothing of the request:
	 * no IP address, no user agent.
	 *
	 * @return void
	 */
	public function testNoIpAddressIsStored(): void {
		$this->withParams(controller: $this->controller(portal: PublicationReportFixture::portal()), params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Naam niet gelakt', 'contactEmail' => 'h.bakker@example.nl'])->create();

		$this->assertSame(
			expected: ['portal', 'publication', 'publicationTitle', 'document', 'description', 'contactEmail', 'reportOwner', 'status', 'receivedAt'],
			actual: array_keys($this->fixture->created[0][2])
		);
	}//end testNoIpAddressIsStored()

	/**
	 * A report carries the portal's owner of error reports as it came in, the
	 * one the contact e-mail's read rule admits: a group owner here, and a
	 * user owner as the user (REQ-PER-002, visible to the owner only).
	 *
	 * @return void
	 */
	public function testAReportIsStampedWithItsOwner(): void {
		$this->withParams(controller: $this->controller(portal: PublicationReportFixture::portal()), params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Bijlage 2 is de conceptversie', 'contactEmail' => 'h.bakker@example.nl'])->create();
		$this->assertSame(expected: 'woo-redactie', actual: $this->fixture->created[0][2]['reportOwner']);
		$this->assertSame(expected: 'h.bakker@example.nl', actual: $this->fixture->created[0][2]['contactEmail']);

		$this->withParams(controller: $this->controller(portal: PublicationReportFixture::portal(overrides: ['publicationErrorReportOwner' => 'carla'])), params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Fout'])->create();
		$last = $this->fixture->created[array_key_last($this->fixture->created)];
		$this->assertSame(expected: 'carla', actual: $last[2]['reportOwner']);
	}//end testAReportIsStampedWithItsOwner()

	/**
	 * One publication takes ten reports an hour from all addresses; the
	 * eleventh is a 429 and is not stored.
	 *
	 * @return void
	 */
	public function testAPublicationTakesTenReportsAnHour(): void {
		$controller = $this->controller(portal: PublicationReportFixture::portal());
		for ($i = 0; $i < 10; $i++) {
			$this->withParams(controller: $controller, params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Fout ' . $i])->create();
		}

		$eleventh = $this->withParams(controller: $controller, params: ['portal' => 'zuiddrecht', 'publication' => self::PUBLISHED, 'description' => 'Fout 11'])->create();

		$this->assertSame(expected: Http::STATUS_TOO_MANY_REQUESTS, actual: $eleventh->getStatus());
		$this->assertCount(expectedCount: 10, haystack: $this->fixture->created);
	}//end testAPublicationTakesTenReportsAnHour()

	/**
	 * The public route is public, CSRF-free, rate limited per address and
	 * brute-force protected; closing needs a signed-in user.
	 *
	 * @return void
	 */
	public function testTheRouteIsRateLimited(): void {
		$create = new ReflectionMethod(PublicationReportController::class, 'create');
		$names  = array_map(static fn ($attribute): string => $attribute->getName(), $create->getAttributes());
		$this->assertSame(
			expected: [PublicPage::class, NoCSRFRequired::class, AnonRateLimit::class, BruteForceProtection::class],
			actual: $names
		);
		$limit = $create->getAttributes(AnonRateLimit::class)[0]->getArguments();
		$this->assertSame(expected: ['limit' => 5, 'period' => 60], actual: $limit);

		$close = new ReflectionMethod(PublicationReportController::class, 'close');
		$this->assertSame(
			expected: [NoAdminRequired::class],
			actual: array_map(static fn ($attribute): string => $attribute->getName(), $close->getAttributes())
		);
	}//end testTheRouteIsRateLimited()

	/**
	 * A member of the owner group closes a report; the portal is the
	 * boundary the writer checks, and the close is stamped.
	 *
	 * @return void
	 */
	public function testTheOwnerClosesAReport(): void {
		$this->fixture->rows = [['id' => 'report-7', 'portal' => 'zuiddrecht', 'status' => 'new']];

		$response = $this->controller(portal: PublicationReportFixture::portal(), userId: 'bram')
			->close(id: 'report-7', portal: 'zuiddrecht', status: 'handled');

		$this->assertSame(expected: Http::STATUS_OK, actual: $response->getStatus());
		$this->assertSame(
			expected: [['portal', 'zuiddrecht', 'report-7', ['status' => 'handled', 'closedAt' => '2026-10-02T10:00:00+00:00', 'closedBy' => 'bram']]],
			actual: $this->fixture->updated
		);
	}//end testTheOwnerClosesAReport()

	/**
	 * Someone outside the owner group, or nobody signed in, cannot close, and
	 * an unknown status is a 400; none of them writes.
	 *
	 * @return void
	 */
	public function testOnlyTheOwnerClosesAndOnlyAsHandledOrNotApplicable(): void {
		$this->fixture->rows = [['id' => 'report-7', 'portal' => 'zuiddrecht', 'status' => 'new']];

		$this->assertSame(
			expected: Http::STATUS_FORBIDDEN,
			actual: $this->controller(portal: PublicationReportFixture::portal(), userId: 'carla')->close(id: 'report-7', portal: 'zuiddrecht', status: 'handled')->getStatus()
		);
		$this->assertSame(
			expected: Http::STATUS_FORBIDDEN,
			actual: $this->controller(portal: PublicationReportFixture::portal())->close(id: 'report-7', portal: 'zuiddrecht', status: 'handled')->getStatus()
		);
		$this->assertSame(
			expected: Http::STATUS_BAD_REQUEST,
			actual: $this->controller(portal: PublicationReportFixture::portal(), userId: 'anna')->close(id: 'report-7', portal: 'zuiddrecht', status: 'deleted')->getStatus()
		);
		$this->assertSame(expected: [], actual: $this->fixture->updated);
	}//end testOnlyTheOwnerClosesAndOnlyAsHandledOrNotApplicable()

	/**
	 * A report the store did not take answers 502, and a call without a
	 * portal slug lets the resolver pick the portal from the request.
	 *
	 * @return void
	 */
	public function testAReportThatIsNotStoredAnswers502(): void {
		$reports = $this->getMockBuilder(\OCA\Portaliq\Service\Publication\PublicationReportService::class)
			->disableOriginalConstructor()
			->onlyMethods(['submit'])
			->getMock();
		$reports->expects($this->once())->method('submit')->willReturn(['outcome' => \OCA\Portaliq\Service\Publication\PublicationReportService::FAILED]);
		$portals = $this->createMock(PortalResolverInterface::class);
		$portals->expects($this->once())->method('resolve')->with($this->anything(), null)->willReturn(PublicationReportFixture::portal());
		$controller = new PublicationReportController(
			request: $this->request(),
			reports: $reports,
			portals: $portals,
			userSession: $this->createMock(IUserSession::class),
			l10n: $this->createMock(IL10N::class)
		);

		$response = $this->withParams(controller: $controller, params: ['publication' => self::PUBLISHED, 'description' => 'Fout'])->create();

		$this->assertSame(expected: Http::STATUS_BAD_GATEWAY, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'not_stored'], actual: $response->getData());
	}//end testAReportThatIsNotStoredAnswers502()

	/**
	 * A report of another portal is not found: the writer refuses it.
	 *
	 * @return void
	 */
	public function testAnotherPortalsReportIsNotFound(): void {
		$this->fixture->rows = [['id' => 'report-7', 'portal' => 'elders', 'status' => 'new']];

		$response = $this->controller(portal: PublicationReportFixture::portal(), userId: 'anna')
			->close(id: 'report-7', portal: 'zuiddrecht', status: 'not-applicable');

		$this->assertSame(expected: Http::STATUS_NOT_FOUND, actual: $response->getStatus());
	}//end testAnotherPortalsReportIsNotFound()

	/**
	 * A request whose body fields are whatever the next create call was given.
	 *
	 * @return IRequest
	 */
	private function request(): IRequest {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(fn (string $key, mixed $default = null): mixed => ($this->params[$key] ?? $default));
		return $request;
	}//end request()

	/**
	 * Give the next create call these body fields, as the route's request would.
	 *
	 * @param PublicationReportController $controller The controller to call.
	 * @param array<string, mixed>        $params     The body fields.
	 *
	 * @return PublicationReportController The same controller.
	 */
	private function withParams(PublicationReportController $controller, array $params): PublicationReportController {
		$this->params = $params;
		return $controller;
	}//end withParams()
}//end class
