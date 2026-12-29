<?php

/**
 * PlanOutcomeAnswer: the answer for each PortalPlanService outcome.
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
 * @spec exclude Test of a shared answer helper; the helper's @spec exclusion applies.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PlanOutcomeAnswer;
use OCA\Portaliq\Kernel\Contracts\PortalPlanServiceInterface;
use OCP\AppFramework\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The plan outcome answer.
 */
class PlanOutcomeAnswerTest extends TestCase {
	/**
	 * Each outcome with its status and body.
	 *
	 * @return array<string, array{0: string, 1: int, 2: array<string, mixed>}>
	 */
	public static function outcomes(): array {
		return [
			'ok' => [PortalPlanServiceInterface::OK, Http::STATUS_OK, ['ok' => true]],
			'not found' => [PortalPlanServiceInterface::NOT_FOUND, Http::STATUS_NOT_FOUND, ['error' => PortalPlanServiceInterface::NOT_FOUND]],
			'forbidden' => [PortalPlanServiceInterface::FORBIDDEN, Http::STATUS_FORBIDDEN, ['error' => PortalPlanServiceInterface::FORBIDDEN]],
			'invalid' => [PortalPlanServiceInterface::INVALID, Http::STATUS_BAD_REQUEST, ['error' => PortalPlanServiceInterface::INVALID]],
			'unknown' => ['surprise', Http::STATUS_INTERNAL_SERVER_ERROR, ['error' => 'surprise']],
		];
	}//end outcomes()

	/**
	 * An outcome is answered with its status, and a failure names the outcome.
	 *
	 * @param string               $result The service outcome.
	 * @param int                  $status The expected HTTP status.
	 * @param array<string, mixed> $body   The expected body.
	 *
	 * @return void
	 */
	#[DataProvider('outcomes')]
	public function testAnOutcomeIsAnsweredWithItsStatusAndBody(string $result, int $status, array $body): void {
		$answer = (new PlanOutcomeAnswer())->for(result: $result);

		$this->assertSame(expected: $status, actual: $answer->getStatus());
		$this->assertSame(expected: $body, actual: $answer->getData());
	}//end testAnOutcomeIsAnsweredWithItsStatusAndBody()
}//end class
