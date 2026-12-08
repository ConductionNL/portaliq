<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Contribution\FormStepsNormaliser;
use OCA\Portaliq\Service\Intake\PortalFormBindingResolver;
use OCA\Portaliq\Service\PortalObjectReader;
use PHPUnit\Framework\TestCase;

/**
 * The reader's filter is trusted for the query, not for the answer: a row of
 * another portal or route, a row that is no row, and a binding naming only
 * part of its case type are passed over; an empty portal or route reads
 * nothing at all.
 */
class PortalFormBindingResolverScopeTest extends TestCase {

	/**
	 * A published binding of gemeente-x.
	 *
	 * @param array<string, mixed> $extra Fields that differ.
	 *
	 * @return array<string, mixed>
	 */
	private static function binding(array $extra = []): array {
		return $extra + [
			'portal' => 'gemeente-x',
			'route' => 'aanvragen/verhuizing',
			'status' => 'published',
			'typeRegister' => 'dossiq',
			'typeSchema' => 'zaaktype',
			'typeId' => 'verhuizing',
		];
	}//end binding()

	/**
	 * The resolver over a reader that answers `$rows` whatever it is asked.
	 *
	 * @param array<int, mixed> $rows The rows the reader answers.
	 * @param bool              $read Whether the reader may be asked at all.
	 *
	 * @return PortalFormBindingResolver
	 */
	private function resolver(array $rows, bool $read = true): PortalFormBindingResolver {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->expects($read ? $this->atLeastOnce() : $this->never())->method('readCollection')->willReturn($rows);

		return new PortalFormBindingResolver($reader, new FormStepsNormaliser());
	}//end resolver()

	public function testAnEmptyPortalOrRouteReadsNothing(): void {
		$resolver = $this->resolver(rows: [self::binding()], read: false);

		$this->assertNull($resolver->bindingFor(portal: '', route: 'aanvragen/verhuizing'));
		$this->assertNull($resolver->bindingFor(portal: 'gemeente-x', route: ''));
	}//end testAnEmptyPortalOrRouteReadsNothing()

	public function testARowOfAnotherPortalOrRouteIsPassedOver(): void {
		$own = self::binding(['id' => 'own']);
		$resolver = $this->resolver(rows: [
			'not-a-row',
			self::binding(['id' => 'foreign', 'portal' => 'gemeente-y']),
			self::binding(['id' => 'other-route', 'route' => 'aanvragen/kap']),
			$own,
		]);

		$this->assertSame($own, $resolver->bindingFor(portal: 'gemeente-x', route: 'aanvragen/verhuizing'));
	}//end testARowOfAnotherPortalOrRouteIsPassedOver()

	public function testOnlyTheOwnPortalsCompleteTriplesAreDeclared(): void {
		$resolver = $this->resolver(rows: [
			'not-a-row',
			self::binding(['portal' => 'gemeente-y', 'typeId' => 'elders']),
			self::binding(['typeSchema' => '']),
			self::binding(),
		]);

		$this->assertSame([['dossiq', 'zaaktype', 'verhuizing']], $resolver->declaredCaseTypes(portal: 'gemeente-x'));
	}//end testOnlyTheOwnPortalsCompleteTriplesAreDeclared()
}//end class
