<?php

/**
 * ReceiptPdfStatus: the statuses of rendering a submission receipt as a PDF.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Kernel\Contracts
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

namespace OCA\Portaliq\Tests\Unit\Kernel\Contracts;

use OCA\Portaliq\Kernel\Contracts\ReceiptPdfStatus;
use OCA\Portaliq\Kernel\Contracts\SubmissionReceiptServiceInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * The codes are distinct and the interface still answers with the same ones.
 */
class ReceiptPdfStatusTest extends TestCase {
	/**
	 * Every status code is different from the others.
	 *
	 * @return void
	 */
	public function testEveryStatusCodeIsDistinct(): void {
		$codes = array_values((new ReflectionClass(ReceiptPdfStatus::class))->getConstants());

		$this->assertCount(expectedCount: 4, haystack: $codes);
		$this->assertSame(expected: $codes, actual: array_values(array_unique($codes)));
	}//end testEveryStatusCodeIsDistinct()

	/**
	 * The interface's constants are the same codes, so callers of either agree.
	 *
	 * @return void
	 */
	public function testTheInterfaceConstantsAreTheSameCodes(): void {
		foreach ((new ReflectionClass(ReceiptPdfStatus::class))->getConstants() as $name => $code) {
			$this->assertSame(expected: $code, actual: constant(SubmissionReceiptServiceInterface::class . '::RECEIPT_' . $name), message: $name);
		}
	}//end testTheInterfaceConstantsAreTheSameCodes()
}//end class
