<?php

/**
 * PlanOutcomeResponses: the answer of a create, and of a refused one.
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
 * @spec exclude Test of a shared response helper; the @spec of each route covers what it answers.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PlanOutcomeResponses;
use OCA\Portaliq\Kernel\Contracts\PortalPlanServiceInterface;
use OCP\AppFramework\Http;
use PHPUnit\Framework\TestCase;

/**
 * A create answers 201 with the new id, and a refusal answers as the outcome says.
 */
class PlanOutcomeResponsesTest extends TestCase {
	/**
	 * An object that exposes the trait's create answer.
	 *
	 * @return object
	 */
	private static function responder(): object {
		return new class () {
			use PlanOutcomeResponses;

			/**
			 * The create answer for a service result.
			 *
			 * @param array{status: string, id?: string} $result The service result.
			 *
			 * @return \OCP\AppFramework\Http\JSONResponse
			 */
			public function respond(array $result): \OCP\AppFramework\Http\JSONResponse {
				return $this->created(result: $result);
			}//end respond()

			/**
			 * The allowed request fields.
			 *
			 * @param array<string, mixed> $params  The request parameters.
			 * @param array<int, string>   $allowed The allowed field names.
			 *
			 * @return array<string, mixed>
			 */
			public function fields(array $params, array $allowed): array {
				$this->request = new class ($params) {
					/**
					 * Constructor.
					 *
					 * @param array<string, mixed> $params The request parameters.
					 */
					public function __construct(private readonly array $params) {
					}//end __construct()

					/**
					 * The request parameters.
					 *
					 * @return array<string, mixed>
					 */
					public function getParams(): array {
						return $this->params;
					}//end getParams()
				};

				return $this->sent(allowed: $allowed);
			}//end fields()

			/**
			 * The request the trait reads.
			 *
			 * @var object
			 */
			private object $request;
		};
	}//end responder()

	/**
	 * A successful create answers 201 with the new id.
	 *
	 * @return void
	 */
	public function testACreateAnswers201WithTheNewId(): void {
		$response = self::responder()->respond(['status' => PortalPlanServiceInterface::OK, 'id' => 'p-1']);

		$this->assertSame(expected: Http::STATUS_CREATED, actual: $response->getStatus());
		$this->assertSame(expected: ['id' => 'p-1'], actual: $response->getData());
	}//end testACreateAnswers201WithTheNewId()

	/**
	 * A refused create answers the outcome's own status and carries no id.
	 *
	 * @return void
	 */
	public function testARefusedCreateAnswersTheOutcome(): void {
		$response = self::responder()->respond(['status' => PortalPlanServiceInterface::NOT_FOUND]);

		$this->assertSame(expected: Http::STATUS_NOT_FOUND, actual: $response->getStatus());
		$this->assertArrayNotHasKey(key: 'id', array: (array)$response->getData());
	}//end testARefusedCreateAnswersTheOutcome()

	/**
	 * Only the fields a route allows are taken from the request.
	 *
	 * @return void
	 */
	public function testOnlyTheAllowedRequestFieldsAreTaken(): void {
		$taken = self::responder()->fields(['title' => 'a', 'id' => 'x', 'done' => true], ['title', 'done']);

		$this->assertSame(expected: ['title' => 'a', 'done' => true], actual: $taken);
	}//end testOnlyTheAllowedRequestFieldsAreTaken()
}//end class
