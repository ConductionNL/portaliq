<?php

/**
 * MessageThreadAnswers: the answers the guardian and staff message controllers share.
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
 * @spec exclude Test of shared message answers; the @spec of each route covers what it does.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\MessageThreadAnswers;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use PHPUnit\Framework\TestCase;

/**
 * A created thread answers with its id or 403; a thread write answers 204 or 404.
 */
class MessageThreadAnswersTest extends TestCase {
	/**
	 * A controller-like object that exposes the trait.
	 *
	 * @return object
	 */
	private static function answers(): object {
		return new class {
			use MessageThreadAnswers;

			/**
			 * The trait's created-thread answer, made callable.
			 *
			 * @param string|null $id The new thread's id.
			 *
			 * @return JSONResponse
			 */
			public function created(?string $id): JSONResponse {
				return $this->createdThread(id: $id);
			}//end created()

			/**
			 * The trait's write answer, made callable.
			 *
			 * @param bool $done Whether it was done.
			 *
			 * @return JSONResponse
			 */
			public function written(bool $done): JSONResponse {
				return $this->doneOrNotFound(done: $done);
			}//end written()
		};
	}//end answers()

	/**
	 * A created thread answers with its id.
	 *
	 * @return void
	 */
	public function testACreatedThreadAnswersWithItsId(): void {
		$response = self::answers()->created(id: 't-1');

		$this->assertSame(expected: Http::STATUS_OK, actual: $response->getStatus());
		$this->assertSame(expected: ['id' => 't-1'], actual: $response->getData());
	}//end testACreatedThreadAnswersWithItsId()

	/**
	 * A refused thread answers 403.
	 *
	 * @return void
	 */
	public function testARefusedThreadAnswers403(): void {
		$response = self::answers()->created(id: null);

		$this->assertSame(expected: Http::STATUS_FORBIDDEN, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'forbidden'], actual: $response->getData());
	}//end testARefusedThreadAnswers403()

	/**
	 * A write that was done answers 204 with no body.
	 *
	 * @return void
	 */
	public function testADoneWriteAnswers204(): void {
		$response = self::answers()->written(done: true);

		$this->assertSame(expected: Http::STATUS_NO_CONTENT, actual: $response->getStatus());
		$this->assertSame(expected: [], actual: $response->getData());
	}//end testADoneWriteAnswers204()

	/**
	 * A write on a thread that is not the caller's answers 404.
	 *
	 * @return void
	 */
	public function testAWriteOnAStrangersThreadAnswers404(): void {
		$response = self::answers()->written(done: false);

		$this->assertSame(expected: Http::STATUS_NOT_FOUND, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'not_found'], actual: $response->getData());
	}//end testAWriteOnAStrangersThreadAnswers404()
}//end class
