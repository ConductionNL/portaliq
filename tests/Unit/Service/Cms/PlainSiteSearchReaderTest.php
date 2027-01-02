<?php

/**
 * PlainSiteSearchReader: the anonymous reads of the plain site search.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 *
 * phpcs:disable CustomSniffs.Functions.NamedParameters
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainAnonymousRequest;
use OCA\Portaliq\Service\Cms\PlainSiteSearchReader;
use OCA\Portaliq\Service\InstanceLoopback;
use OCP\Http\Client\IResponse;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Cms\PlainSiteSearchReader
 */
class PlainSiteSearchReaderTest extends TestCase {

	/**
	 * The calls made.
	 *
	 * @var array<int, array{path: string, options: array<string, mixed>}>
	 */
	private array $calls = [];

	/**
	 * Each read carries the term and the limit, and no cookie or Authorization header.
	 *
	 * @return void
	 */
	public function testEachReadIsAnonymousAndCarriesTheTerm(): void {
		$reader = $this->reader(answers: [['status' => 200, 'body' => [['route' => '/a']]], ['status' => 200, 'body' => ['results' => []]]]);

		$read = $reader->read(endpoints: ['content' => '/index.php/x/search?portal=demo', 'subjects' => '/index.php/x/subjects'], term: 'afval & co');

		$this->assertSame(expected: ['content', 'subjects'], actual: array_keys($read['answers']));
		$this->assertSame(expected: [], actual: $read['failed']);
		$this->assertSame(expected: '/index.php/x/search?portal=demo&_search=afval%20%26%20co&_limit=20', actual: $this->calls[0]['path']);
		$this->assertSame(expected: '/index.php/x/subjects?_search=afval%20%26%20co&_limit=20', actual: $this->calls[1]['path']);
		$this->assertSame(expected: ['Accept' => 'application/json'], actual: $this->calls[0]['options']['headers']);
	}//end testEachReadIsAnonymousAndCarriesTheTerm()

	/**
	 * A failing read, a non-200 answer and a body that is not JSON list their source as failed.
	 *
	 * @return void
	 */
	public function testFailuresAreListedPerSource(): void {
		$reader = $this->reader(
			answers: [
				new RuntimeException('down'),
				['status' => 503, 'body' => []],
				['status' => 200, 'raw' => '<html>'],
				['status' => 200, 'body' => ['results' => []]],
			]
		);

		$read = $reader->read(endpoints: ['a' => '/a', 'b' => '/b', 'c' => '/c', 'd' => '/d'], term: 'x');

		$this->assertSame(expected: ['a', 'b', 'c'], actual: $read['failed']);
		$this->assertSame(expected: ['d'], actual: array_keys($read['answers']));
	}//end testFailuresAreListedPerSource()

	/**
	 * An endpoint on another origin, or one that climbs out of the path, is neither read nor failed.
	 *
	 * @return void
	 */
	public function testOnlyPathsOnThisOriginAreRead(): void {
		$reader = $this->reader(answers: []);

		$endpoints = ['a' => 'https://example.org/x', 'b' => '//example.org/x', 'c' => '/a/../b', 'd' => '', 'e' => '/a\\b'];
		$read      = $reader->read(endpoints: $endpoints, term: 'x');

		$this->assertSame(expected: ['answers' => [], 'failed' => []], actual: $read);
		$this->assertSame(expected: [], actual: $this->calls);
	}//end testOnlyPathsOnThisOriginAreRead()

	/**
	 * A reader over a loopback double that answers in order.
	 *
	 * @param array<int, mixed> $answers The answers, in order.
	 *
	 * @return PlainSiteSearchReader
	 */
	private function reader(array $answers): PlainSiteSearchReader {
		$loopback = $this->createMock(InstanceLoopback::class);
		$loopback->method('request')->willReturnCallback(
			function (string $method, string $path, array $options = []) use (&$answers): IResponse {
				$this->calls[] = ['path' => $path, 'options' => $options];
				$answer        = array_shift($answers);
				if ($answer instanceof \Throwable) {
					throw $answer;
				}

				$response = $this->createMock(IResponse::class);
				$response->method('getStatusCode')->willReturn($answer['status']);
				$response->method('getBody')->willReturn($answer['raw'] ?? json_encode($answer['body'] ?? null));

				return $response;
			}
		);

		return new PlainSiteSearchReader(new PlainAnonymousRequest($loopback));
	}//end reader()
}//end class
