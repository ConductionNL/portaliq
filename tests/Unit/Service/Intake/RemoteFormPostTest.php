<?php

/**
 * Tests for RemoteFormPost
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\RemoteFormPost;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The remote post is one JSON POST with an Idempotency-Key and a short timeout.
 */
class RemoteFormPostTest extends TestCase {

	private const URL = 'https://cloud.conduction.nl/index.php/apps/pipelinq/api/web-forms/demo-access/submit';

	public function testItPostsJsonWithAnIdempotencyKeyAndATimeout(): void {
		$response = $this->createMock(IResponse::class);
		$client   = $this->createMock(IClient::class);
		$client->expects($this->once())->method('post')->with(
			self::URL,
			$this->callback(function (array $options): bool {
				return $options['body'] === '{"name":"Sanne Één"}'
					&& $options['headers']['Content-Type'] === 'application/json'
					&& preg_match('/^[0-9a-f-]{36}$/', $options['headers']['Idempotency-Key']) === 1
					&& $options['timeout'] === RemoteFormPost::TIMEOUT
					&& $options['http_errors'] === false
					&& $options['allow_redirects'] === false;
			})
		)->willReturn($response);

		$post = new RemoteFormPost(clients: $this->clients(client: $client), logger: $this->createMock(LoggerInterface::class));

		$this->assertSame($response, $post->post(url: self::URL, body: ['name' => 'Sanne Één']));
	}//end testItPostsJsonWithAnIdempotencyKeyAndATimeout()

	public function testAPostThatDoesNotArriveIsNullAndLogged(): void {
		$client = $this->createMock(IClient::class);
		$client->method('post')->willThrowException(new RuntimeException('timed out'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains('timed out'));

		$post = new RemoteFormPost(clients: $this->clients(client: $client), logger: $logger);

		$this->assertNull($post->post(url: self::URL, body: []));
	}//end testAPostThatDoesNotArriveIsNullAndLogged()

	public function testEveryKeyIsAFreshUuid(): void {
		$first  = RemoteFormPost::newKey();
		$second = RemoteFormPost::newKey();

		$this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $first);
		$this->assertNotSame($first, $second);
	}//end testEveryKeyIsAFreshUuid()

	/**
	 * A client factory that hands out one client.
	 *
	 * @param IClient $client The client.
	 *
	 * @return IClientService
	 */
	private function clients(IClient $client): IClientService {
		$clients = $this->createMock(IClientService::class);
		$clients->method('newClient')->willReturn($client);

		return $clients;
	}//end clients()
}//end class
