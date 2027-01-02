<?php

/**
 * PublicationReportOutcome: the outcome codes of a publication error report.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Publication
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Publication;

use OCA\Portaliq\Service\Publication\PublicationReportOutcome;
use OCA\Portaliq\Service\Publication\PublicationReportService;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The codes are distinct and the service still answers with the same ones.
 */
class PublicationReportOutcomeTest extends TestCase {
	/**
	 * Every outcome code is different from the others.
	 *
	 * @return void
	 */
	public function testEveryOutcomeCodeIsDistinct(): void {
		$codes = array_values((new ReflectionClass(PublicationReportOutcome::class))->getConstants());

		$this->assertCount(expectedCount: 8, haystack: $codes);
		$this->assertSame(expected: $codes, actual: array_values(array_unique($codes)));
	}//end testEveryOutcomeCodeIsDistinct()

	/**
	 * The service's own constants are the same codes, so callers of either agree.
	 *
	 * @return void
	 */
	public function testTheServiceConstantsAreTheSameCodes(): void {
		foreach ((new ReflectionClass(PublicationReportOutcome::class))->getConstants() as $name => $code) {
			$this->assertSame(expected: $code, actual: constant(PublicationReportService::class . '::' . $name), message: $name);
		}
	}//end testTheServiceConstantsAreTheSameCodes()
}//end class
