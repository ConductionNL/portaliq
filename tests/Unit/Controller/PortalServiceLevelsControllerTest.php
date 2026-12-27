<?php

/**
 * Unit tests for PortalServiceLevelsController
 *
 * @category Tests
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
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Controller\PortalServiceLevelsController;
use OCA\Portaliq\Controller\ProvenTimelineObject;
use OCA\Portaliq\Controller\TimelineProofCollections;
use OCA\Portaliq\Controller\TimelineProofReads;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Service\PortalTimelineReader;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * An organisation's month against its service levels reaches the portal only
 * after the scoped read proved the record is the caller's own organisation.
 *
 * @covers \OCA\Portaliq\Controller\PortalServiceLevelsController
 *
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md
 */
class PortalServiceLevelsControllerTest extends TestCase {

	private const SUBJECT = ['subjectRef' => 'contact-1', 'audience' => 'client', 'organisation' => 'org-zuiddrecht', 'trust' => 'substantial'];

	private const COLLECTION = [
		'id' => 'clientOrganisation',
		'register' => 'pipelinq',
		'schema' => 'client',
		'scopeField' => 'id',
		'scopeClaim' => 'clientId',
		'minTrust' => 'low',
		'fields' => ['name'],
		'serviceLevels' => ['label' => 'De maand tegen de afspraken', 'provider' => 'clientServiceLevels'],
	];

	/**
	 * The provider double of the last controller built.
	 *
	 * @var PortalTimelineReader|null
	 */
	private ?PortalTimelineReader $providers = null;

	/**
	 * The organisation's month against the targets is served under its label,
	 * held to the row's keys, from the provider the contribution declared.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-the-month-against-the-targets-is-served
	 */
	public function testTheOrganisationsMonthIsServedUnderItsLabel(): void {
		$controller = $this->controller();
		$this->providers->expects($this->once())
			->method('entries')
			->with($this->equalTo('pipelinq'), $this->equalTo('clientServiceLevels'), $this->equalTo('org-zuiddrecht'))
			->willReturn(
				[
					['kind' => 'firstResponse', 'label' => 'Eerste reactie', 'month' => '2026-12', 'target' => 'PT4H', 'average' => 'PT1H40M', 'measured' => 12, 'margin' => 'PT2H20M', 'internal' => 'x'],
					'not a row',
				]
			);

		$response = $controller->show(register: 'pipelinq', schema: 'client', id: 'org-zuiddrecht');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(
			[
				'label' => 'De maand tegen de afspraken',
				'serviceLevels' => [['kind' => 'firstResponse', 'label' => 'Eerste reactie', 'month' => '2026-12', 'target' => 'PT4H', 'average' => 'PT1H40M', 'measured' => 12, 'margin' => 'PT2H20M']],
			],
			$response->getData()
		);
	}//end testTheOrganisationsMonthIsServedUnderItsLabel()

	/**
	 * Another organisation's record is one 404 and the provider is never asked.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-another-organisations-figures-are-not-served
	 */
	public function testAnotherOrganisationsRecordIsA404WithoutAskingTheProvider(): void {
		$controller = $this->controller(owned: null);
		$this->providers->expects($this->never())->method('entries');

		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->show(register: 'pipelinq', schema: 'client', id: 'org-noorderwaard')->getStatus());
	}//end testAnotherOrganisationsRecordIsA404WithoutAskingTheProvider()

	/**
	 * Without a session there is no answer, and the provider is never asked.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-another-organisations-figures-are-not-served
	 */
	public function testNoSessionIsA401(): void {
		$controller = $this->controller(subject: null);
		$this->providers->expects($this->never())->method('entries');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->show(register: 'pipelinq', schema: 'client', id: 'org-zuiddrecht')->getStatus());
	}//end testNoSessionIsA401()

	/**
	 * Figures that could not be read are a 502, and a collection that
	 * declares no service levels has none.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-figures-that-could-not-be-read
	 */
	public function testAFailedReadIsA502AndNoDeclarationIsA404(): void {
		$failing = $this->controller();
		$this->providers->method('entries')->willReturn(null);
		$failed = $failing->show(register: 'pipelinq', schema: 'client', id: 'org-zuiddrecht');
		$this->assertSame([Http::STATUS_BAD_GATEWAY, ['error' => 'service_levels_unavailable']], [$failed->getStatus(), $failed->getData()]);

		$collection = self::COLLECTION;
		unset($collection['serviceLevels']);
		$none = $this->controller(collection: $collection);
		$this->providers->expects($this->never())->method('entries');
		$this->assertSame(Http::STATUS_NOT_FOUND, $none->show(register: 'pipelinq', schema: 'client', id: 'org-zuiddrecht')->getStatus());
	}//end testAFailedReadIsA502AndNoDeclarationIsA404()

	/**
	 * The controller over doubles.
	 *
	 * @param array<string, mixed>|null $subject    The subject behind the bearer.
	 * @param array<string, mixed>      $collection The collection the subject may read.
	 * @param array<string, mixed>|null $owned      What the scoped read finds.
	 *
	 * @return PortalServiceLevelsController
	 */
	private function controller(?array $subject = self::SUBJECT, array $collection = self::COLLECTION, ?array $owned = ['id' => 'org-zuiddrecht']): PortalServiceLevelsController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$request->method('getParam')->willReturnCallback(
			static fn (string $key, mixed $default = null): mixed => match ($key) {
				'collection' => 'clientOrganisation',
				default => $default,
			}
		);

		$registry = $this->getMockBuilder(PortalContributionRegistry::class)->disableOriginalConstructor()->onlyMethods(['aggregateFor'])->getMock();
		$registry->method('aggregateFor')->willReturn(['contributions' => [['app' => 'pipelinq', 'collections' => [$collection]]]]);

		$session = $this->getMockBuilder(PortalSessionService::class)->disableOriginalConstructor()->onlyMethods(['resolveFromBearer'])->getMock();
		$session->method('resolveFromBearer')->willReturn($subject);

		$reader = $this->getMockBuilder(PortalObjectReader::class)->disableOriginalConstructor()->onlyMethods(['readObject'])->getMock();
		$reader->method('readObject')->willReturn($owned);

		$this->providers = $this->getMockBuilder(PortalTimelineReader::class)->disableOriginalConstructor()->onlyMethods(['entries'])->getMock();

		return new PortalServiceLevelsController(
			$request,
			new ProvenTimelineObject(new TimelineProofCollections($registry, $session), new TimelineProofReads($reader, null)),
			$this->providers
		);
	}//end controller()
}//end class
