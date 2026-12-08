<?php

/**
 * Portaliq Portal Intake Draft Controller Test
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
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use DateTimeImmutable;
use OCA\Portaliq\Controller\PortalIntakeDraftController;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\Intake\DraftLifetime;
use OCA\Portaliq\Service\Intake\FormRunDrafts;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Tests\Unit\Service\Intake\Fakes\JourneyRunFake;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\IL10N;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * The draft routes over the real FormRunDrafts and an in-memory run service.
 *
 * @covers \OCA\Portaliq\Controller\PortalIntakeDraftController
 * @uses   \OCA\Portaliq\Service\Intake\FormRunDrafts
 * @uses   \OCA\Portaliq\Service\Intake\DraftLifetime
 * @uses   \OCA\Portaliq\Service\Intake\VisibleAnswers
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenLocal
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenComparison
 * @uses   \OCA\Portaliq\Service\Intake\JsValue
 */
class PortalIntakeDraftControllerTest extends TestCase {

	/**
	 * The run service every controller of a test shares.
	 *
	 * @var JourneyRunFake
	 */
	private JourneyRunFake $runs;

	/**
	 * The portal slugs the resolver was asked for.
	 *
	 * @var array<int, string|null>
	 */
	private array $resolvedSlugs = [];

	/**
	 * A fresh run service.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->runs = new JourneyRunFake();
	}//end setUp()

	/**
	 * The controller for a visitor with this session.
	 *
	 * @param array<string, mixed>|null $subject    The session's subject, or null for anonymous.
	 * @param string                    $journeyRef The bound form's journey.
	 *
	 * @return PortalIntakeDraftController
	 */
	private function controller(?array $subject, string $journeyRef = 'journey-1', ?array $site = ['slug' => 'zuid']): PortalIntakeDraftController {
		$request = $this->createMock(originalClassName: IRequest::class);
		$request->method('getHeader')->willReturn(value: 'Bearer x');
		$portals = $this->createMock(originalClassName: PortalResolverInterface::class);
		$portals->method('resolve')->willReturnCallback(
			callback: function (IRequest $request, ?string $portalSlug = null) use ($site): ?array {
				$this->resolvedSlugs[] = $portalSlug;
				return $site;
			}
		);
		$bindings = $this->createMock(originalClassName: PortalFormBindingResolverInterface::class);
		$binding  = ['route' => 'melding', 'journeyRef' => $journeyRef, 'destination' => ['register' => 'dossiq', 'schema' => 'case']];
		$bindings->method('bindingFor')->willReturnCallback(
			callback: static function (string $portal, string $route) use ($binding): ?array {
				if ($route !== 'melding') {
					return null;
				}

				return $binding;
			}
		);
		$bindings->method('render')->willReturn(value: ['fields' => [['name' => 'title', 'type' => 'text']]]);
		$session = $this->createMock(originalClassName: PortalSessionServiceInterface::class);
		$session->method('resolveFromBearer')->willReturn(value: $subject);
		$l10n = $this->createMock(originalClassName: IL10N::class);
		$l10n->method('t')->willReturnArgument(argumentIndex: 0);
		$schemas = $this->createMock(originalClassName: PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn(value: []);
		$time = $this->createMock(originalClassName: ITimeFactory::class);
		$time->method('now')->willReturn(value: new DateTimeImmutable(datetime: '2026-11-29T10:00:00+00:00'));
		$lifetime = new DraftLifetime(schemas: $schemas, time: $time);
		$drafts   = new FormRunDrafts(container: $this->runs->container(), logger: new NullLogger(), lifetime: $lifetime);

		return new PortalIntakeDraftController(
			request: $request,
			portals: $portals,
			bindings: $bindings,
			session: $session,
			drafts: $drafts,
			l10n: $l10n
		);
	}//end controller()

	/**
	 * Saving answers a kept-until date and writes only the run: no case is committed.
	 *
	 * @return void
	 */
	public function testSaveCreatesNoCase(): void {
		$saved = $this->controller(subject: null)->save(route: 'melding', answers: ['title' => 'Losse stoeptegel']);

		$this->assertSame(expected: 200, actual: $saved->getStatus());
		$this->assertTrue(condition: $saved->getData()['saved']);
		$this->assertSame(expected: '2026-12-29', actual: $saved->getData()['keptUntil']);
		$this->assertSame(expected: 'code-1', actual: $saved->getData()['code']);
		$this->assertSame(expected: [], actual: $this->runs->committed);
		$this->assertCount(expectedCount: 1, haystack: $this->runs->runs);
	}//end testSaveCreatesNoCase()

	/**
	 * A wrong code, another visitor's code on another form, and an unknown form answer the same 404.
	 *
	 * @return void
	 */
	public function testWrongCodeAndForeignCodeLookIdentical(): void {
		$code = $this->controller(subject: null, journeyRef: 'journey-2')->save(route: 'melding', answers: ['title' => 'A'])->getData()['code'];

		$wrong   = $this->controller(subject: null)->resume(route: 'melding', code: 'nope');
		$foreign = $this->controller(subject: null)->resume(route: 'melding', code: $code);
		$noForm  = $this->controller(subject: null)->resume(route: 'elders', code: $code);

		foreach ([$wrong, $foreign, $noForm] as $response) {
			$this->assertSame(expected: 404, actual: $response->getStatus());
			$this->assertSame(expected: ['error' => 'draft_not_found', 'message' => 'We could not find answers for this code.'], actual: $response->getData());
		}

		$own = $this->controller(subject: null, journeyRef: 'journey-2')->resume(route: 'melding', code: $code);
		$this->assertSame(expected: ['title' => 'A'], actual: $own->getData()['draft']['answers']);
	}//end testWrongCodeAndForeignCodeLookIdentical()

	/**
	 * A signed-in resident reads only their own draft; without a session there is none to read.
	 *
	 * @return void
	 */
	public function testOnlyOwnDraftIsReturned(): void {
		$this->controller(subject: ['subjectRef' => 'bsn:999993653'])->save(route: 'melding', answers: ['title' => 'Mine']);
		$this->controller(subject: null)->save(route: 'melding', answers: ['title' => 'Anonymous']);

		$mine    = $this->controller(subject: ['subjectRef' => 'bsn:999993653'])->own(route: 'melding');
		$someone = $this->controller(subject: ['subjectRef' => 'bsn:111222333'])->own(route: 'melding');
		$nobody  = $this->controller(subject: null)->own(route: 'melding');

		$this->assertSame(expected: ['title' => 'Mine'], actual: $mine->getData()['draft']['answers']);
		$this->assertNull(actual: $someone->getData()['draft']);
		$this->assertSame(expected: 401, actual: $nobody->getStatus());
	}//end testOnlyOwnDraftIsReturned()

	/**
	 * A form that is not on the portal, or keeps no drafts, saves nothing.
	 *
	 * @return void
	 */
	public function testAFormWithoutDraftsSavesNothing(): void {
		$this->assertSame(expected: 404, actual: $this->controller(subject: null)->save(route: 'elders')->getStatus());
		$this->assertSame(expected: 409, actual: $this->controller(subject: null, journeyRef: '')->save(route: 'melding')->getStatus());
		$this->assertSame(expected: [], actual: $this->runs->runs);
	}//end testAFormWithoutDraftsSavesNothing()

	public function testOwnOnAnUnknownFormOrPortalIsNotFoundAndTheSlugIsPassedOn(): void {
		$subject = ['subjectRef' => 'bsn:999993653'];

		$unknownRoute  = $this->controller(subject: $subject)->own(route: 'elders', portal: 'zuid');
		$unknownPortal = $this->controller(subject: $subject, site: null)->own(route: 'melding');

		foreach ([$unknownRoute, $unknownPortal] as $response) {
			$this->assertSame(expected: [404, ['error' => 'form_not_found']], actual: [$response->getStatus(), $response->getData()]);
		}

		$this->assertSame(expected: ['zuid', null], actual: $this->resolvedSlugs);
	}//end testOwnOnAnUnknownFormOrPortalIsNotFoundAndTheSlugIsPassedOn()
}//end class
