<?php

/**
 * Tests for the assertion-signed portal task seam client.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\InstanceLoopback;
use OCA\Portaliq\Service\InternalBaseUrl;
use OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer;
use OCA\Portaliq\Service\PortalTaskGateway;
use OCA\Portaliq\Tests\Unit\Service\Fixtures\FakeConnectException;
use OCP\App\IAppManager;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IURLGenerator;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The seam-client contract: every forward carries a freshly minted
 * `X-Portal-Subject` assertion and NEVER the client bearer, refusals are
 * relayed with their status, transport failure and an unmintable assertion
 * both degrade to null (the proxy's 502/unavailable), and availability is
 * openregister + a configured secret, both required.
 *
 * @covers \OCA\Portaliq\Service\PortalTaskGateway
 *
 * The gateway reaches openregister through a REAL `InstanceLoopback` here, so
 * the forwarded address is the one an instance would actually call. Code that
 * runs without being declared is risky, and `failOnRisky` turns that into a
 * red suite, so it is declared as used rather than covered: it is the
 * collaborator, and `InstanceLoopbackTest` is what covers it.
 *
 * @uses \OCA\Portaliq\Service\InstanceLoopback
 * @uses   \OCA\Portaliq\Service\SeamCall
 * @uses \OCA\Portaliq\Service\LoopbackRetry
 *
 * @spec openspec/changes/portal-task-delivery/specs/portal-task-delivery/spec.md#requirement-the-task-proxy-is-the-only-path-and-the-assertion-never-reaches-the-browser
 */
class PortalTaskGatewayTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'trust' => 'substantial', 'jti' => 'j1'];

	/**
	 * The assertion is minted server-side per forward, rides in
	 * X-Portal-Subject, and no Authorization header is ever attached.
	 */
	public function testForwardCarriesTheAssertionAndNeverABearer(): void {
		$captured = [];
		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturnCallback(
			function (string $url, array $options) use (&$captured) {
				$captured = ['url' => $url, 'options' => $options];

				return $this->response(status: 200, body: '{"results": [], "total": 0, "limit": 25, "offset": 0}');
			}
		);

		$gateway = $this->gateway(client: $client);
		$answer = $gateway->listTasks(subject: self::SUBJECT, limit: 25, offset: 0);

		$this->assertSame(200, $answer['status']);
		$this->assertSame([], $answer['body']['results']);
		// Route-resolved, so `index.php` is present on an instance without
		// pretty URLs (WOO-568) instead of the hard-coded bare path that the
		// webserver answered with a 404.
		$this->assertSame('https://cloud.example/index.php/apps/openregister/api/portal-tasks?limit=25&offset=0', $captured['url']);
		$this->assertSame('minted-assertion', $captured['options']['headers']['X-Portal-Subject']);
		$this->assertArrayNotHasKey('Authorization', $captured['options']['headers']);
		// The seam's named refusals must reach the proxy's mapping: relayed,
		// never thrown.
		$this->assertFalse($captured['options']['http_errors']);
	}//end testForwardCarriesTheAssertionAndNeverABearer()

	/**
	 * A named seam refusal is relayed with its status and body untouched.
	 */
	public function testANamedRefusalIsRelayed(): void {
		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturn($this->response(status: 404, body: '{"error": "No such task", "code": "no-such-task"}'));

		$answer = $this->gateway(client: $client)->getTask(subject: self::SUBJECT, uuid: 't-1');

		$this->assertSame(404, $answer['status']);
		$this->assertSame('no-such-task', $answer['body']['code']);
	}//end testANamedRefusalIsRelayed()

	/**
	 * Transport failure degrades to null — the proxy answers 502, and the
	 * transport detail never reaches the resident.
	 */
	public function testTransportFailureDegradesToNull(): void {
		$client = $this->createMock(IClient::class);
		$client->method('get')->willThrowException(new RuntimeException('connection refused'));

		$this->assertNull($this->gateway(client: $client)->listTasks(subject: self::SUBJECT));
	}//end testTransportFailureDegradesToNull()

	/**
	 * The gateway reaches openregister through InstanceLoopback: when the
	 * public address does not answer from inside the server (port mapping,
	 * reverse proxy), the list is fetched once more on 127.0.0.1 with the
	 * public Host, carrying the assertion and nothing of the client's own
	 * credentials. Before, every call failed with cURL error 7 and the
	 * resident read "Uw taken konden niet worden geladen".
	 *
	 * @spec openspec/specs/instance-loopback/spec.md#requirement-every-call-to-this-instance-goes-through-one-loopback-service
	 */
	public function testAnUnreachablePublicAddressFallsBackToTheLoopback(): void {
		$urls = [];
		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturnCallback(
			function (string $url, array $options) use (&$urls): IResponse {
				$urls[] = $url;
				if (str_starts_with($url, 'https://cloud.example') === true) {
					throw new FakeConnectException('cURL error 7: Failed to connect to cloud.example port 443', ['errno' => 7]);
				}

				$this->assertSame('cloud.example', $options['headers']['Host']);
				$this->assertSame('minted-assertion', $options['headers']['X-Portal-Subject']);
				$this->assertArrayNotHasKey('Authorization', $options['headers']);

				return $this->response(status: 200, body: '{"results": []}');
			}
		);

		$answer = $this->gateway(client: $client)->listTasks(subject: self::SUBJECT, limit: 5);

		$this->assertSame(200, $answer['status']);
		$this->assertSame(
			[
				'https://cloud.example/index.php/apps/openregister/api/portal-tasks?limit=5&offset=0',
				'http://127.0.0.1/index.php/apps/openregister/api/portal-tasks?limit=5&offset=0',
			],
			$urls
		);
	}//end testAnUnreachablePublicAddressFallsBackToTheLoopback()

	/**
	 * An unmintable assertion (no dedicated signing secret) degrades to null
	 * and performs NO forward at all: unconfigured refuses, it never sends an
	 * unsigned request.
	 */
	public function testAnUnmintableAssertionForwardsNothing(): void {
		$client = $this->createMock(IClient::class);
		$client->expects($this->never())->method('get');
		$client->expects($this->never())->method('post');

		$session = $this->createMock(SubjectAssertionIssuer::class);
		$session->method('issueAssertion')->willThrowException(new RuntimeException('no secret'));

		$this->assertNull($this->gateway(client: $client, session: $session)->listTasks(subject: self::SUBJECT));
	}//end testAnUnmintableAssertionForwardsNothing()

	/**
	 * A completion posts multipart: the answers ride as a JSON part, comment
	 * and outcome only when given, and the assertion header is on the POST too.
	 */
	public function testCompletionPostsMultipartWithTheAssertion(): void {
		$captured = [];
		$client = $this->createMock(IClient::class);
		$client->method('post')->willReturnCallback(
			function (string $url, array $options) use (&$captured) {
				$captured = ['url' => $url, 'options' => $options];

				return $this->response(status: 200, body: '{"uuid": "t-1", "status": "completed"}');
			}
		);

		$answer = $this->gateway(client: $client)->completeTask(
			subject: self::SUBJECT,
			uuid: 't-1',
			answers: ['field' => 'value'],
			comment: 'klaar',
			outcome: 'submitted'
		);

		$this->assertSame(200, $answer['status']);
		// Route-resolved, so `index.php` survives here too (WOO-568).
		$this->assertSame('https://cloud.example/index.php/apps/openregister/api/portal-tasks/t-1/complete', $captured['url']);
		$this->assertSame('minted-assertion', $captured['options']['headers']['X-Portal-Subject']);
		$parts = array_column($captured['options']['multipart'], 'contents', 'name');
		$this->assertSame('{"field":"value"}', $parts['answers']);
		$this->assertSame('klaar', $parts['comment']);
		$this->assertSame('submitted', $parts['outcome']);
	}//end testCompletionPostsMultipartWithTheAssertion()

	/**
	 * A readable upload becomes a `files[]` multipart part carrying its name
	 * and media type; an unreadable tmp path is skipped rather than sent.
	 */
	public function testACompletionAttachesReadableFilesAndSkipsUnreadableOnes(): void {
		$tmp = (string)tempnam(sys_get_temp_dir(), 'ptg');
		file_put_contents($tmp, 'evidence-bytes');

		$captured = [];
		$client = $this->createMock(IClient::class);
		$client->method('post')->willReturnCallback(
			function (string $url, array $options) use (&$captured) {
				$captured = ['url' => $url, 'options' => $options];

				return $this->response(status: 200, body: '{"uuid": "t-1"}');
			}
		);

		$answer = $this->gateway(client: $client)->completeTask(
			subject: self::SUBJECT,
			uuid: 't-1',
			files: [
				['name' => 'bewijs.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmp, 'size' => 14],
				['name' => 'ghost.pdf', 'type' => 'application/pdf', 'tmp_name' => '/nonexistent/ghost', 'size' => 1],
				['name' => 'no-path.pdf'],
			]
		);
		unlink($tmp);

		$this->assertSame(200, $answer['status']);
		$fileParts = array_values(array_filter(
			$captured['options']['multipart'],
			static fn (array $part): bool => $part['name'] === 'files[]'
		));
		$this->assertCount(1, $fileParts);
		$this->assertSame('bewijs.pdf', $fileParts[0]['filename']);
		$this->assertSame('application/pdf', $fileParts[0]['headers']['Content-Type']);
		$this->assertIsResource($fileParts[0]['contents']);
	}//end testACompletionAttachesReadableFilesAndSkipsUnreadableOnes()

	/**
	 * An upload that reports itself readable but will not open is skipped,
	 * not sent half-made.
	 */
	public function testAReadableUploadThatWillNotOpenIsSkipped(): void {
		stream_wrapper_register('ptgnoopen', UnopenableUploadStream::class);
		set_error_handler(static fn (int $errno, string $errstr): bool => str_contains($errstr, 'ptgnoopen://'), E_WARNING);

		$captured = [];
		$client   = $this->createMock(IClient::class);
		$client->method('post')->willReturnCallback(
			function (string $url, array $options) use (&$captured) {
				$captured = $options;

				return $this->response(status: 200, body: '{"uuid": "t-1"}');
			}
		);

		try {
			$this->assertTrue(is_readable('ptgnoopen://upload'), 'the wrapper must pass the readability check');
			$answer = $this->gateway(client: $client)->completeTask(
				subject: self::SUBJECT,
				uuid: 't-1',
				files: [['name' => 'locked.pdf', 'type' => 'application/pdf', 'tmp_name' => 'ptgnoopen://upload', 'size' => 1]]
			);
		} finally {
			restore_error_handler();
			stream_wrapper_unregister('ptgnoopen');
		}

		$this->assertSame(200, $answer['status']);
		$this->assertSame([], array_values(array_filter($captured['multipart'], static fn (array $part): bool => $part['name'] === 'files[]')));
	}//end testAReadableUploadThatWillNotOpenIsSkipped()

	/**
	 * A non-JSON (or empty) seam body degrades to an empty array while the
	 * status is still relayed — the proxy never chokes on a broken body.
	 */
	public function testANonJsonBodyDegradesToAnEmptyArray(): void {
		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturn($this->response(status: 500, body: '<html>boom</html>'));

		$answer = $this->gateway(client: $client)->getTask(subject: self::SUBJECT, uuid: 't-1');

		$this->assertSame(500, $answer['status']);
		$this->assertSame([], $answer['body']);

		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturn($this->response(status: 204, body: ''));

		$answer = $this->gateway(client: $client)->getTask(subject: self::SUBJECT, uuid: 't-1');
		$this->assertSame(204, $answer['status']);
		$this->assertSame([], $answer['body']);
	}//end testANonJsonBodyDegradesToAnEmptyArray()

	/**
	 * The list page clamps its bounds: a non-positive limit forwards as 1 and
	 * a negative offset as 0, so a hostile query never reaches the seam raw.
	 */
	public function testTheListPageClampsItsBounds(): void {
		$captured = [];
		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturnCallback(
			function (string $url, array $options) use (&$captured) {
				$captured['url'] = $url;

				return $this->response(status: 200, body: '{"results": []}');
			}
		);

		$this->gateway(client: $client)->listTasks(subject: self::SUBJECT, limit: 0, offset: -5);

		$this->assertStringEndsWith('portal-tasks?limit=1&offset=0', $captured['url']);
	}//end testTheListPageClampsItsBounds()

	/**
	 * Every seam URL comes from the route table, so `index.php` rides along on
	 * an instance without pretty URLs — index, show and complete alike. This is
	 * the whole of WOO-568: the gateway used to put a hard-coded
	 * `/apps/openregister/api/portal-tasks` through `getAbsoluteURL()`, which
	 * never adds `index.php`, and the seam answered 404 while
	 * `contributions.tasks.enabled` said true.
	 */
	public function testEverySeamUrlIsRouteResolvedSoIndexPhpSurvives(): void {
		$urls = [];
		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturnCallback(
			function (string $url) use (&$urls) {
				$urls[] = $url;

				return $this->response(status: 200, body: '{}');
			}
		);
		$client->method('post')->willReturnCallback(
			function (string $url) use (&$urls) {
				$urls[] = $url;

				return $this->response(status: 200, body: '{}');
			}
		);

		$gateway = $this->gateway(client: $client);
		$gateway->listTasks(subject: self::SUBJECT, limit: 10, offset: 20);
		$gateway->getTask(subject: self::SUBJECT, uuid: 't-1');
		$gateway->completeTask(subject: self::SUBJECT, uuid: 't-1', answers: [], comment: null, outcome: 'submitted');

		$this->assertSame(
			[
				'https://cloud.example/index.php/apps/openregister/api/portal-tasks?limit=10&offset=20',
				'https://cloud.example/index.php/apps/openregister/api/portal-tasks/t-1',
				'https://cloud.example/index.php/apps/openregister/api/portal-tasks/t-1/complete',
			],
			$urls
		);
	}//end testEverySeamUrlIsRouteResolvedSoIndexPhpSurvives()

	/**
	 * A route table that does not know the seam (openregister absent, or older
	 * than the portal-task routes) yields an EMPTY path from linkToRoute(), not
	 * an exception; that degrades to null with a warning — the same
	 * fail-soft posture as a transport failure, never an exception thrown into
	 * the proxy, and never an unresolved URL put on the wire.
	 */
	public function testAnUnknownSeamRouteDegradesToNullWithoutCallingTheClient(): void {
		$client = $this->createMock(IClient::class);
		$client->expects($this->never())->method('get');
		$client->expects($this->never())->method('post');

		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())
			->method('warning')
			->with($this->stringContains('openregister.portalTask.index'));

		$gateway = $this->gateway(client: $client, logger: $logger, routeTableKnowsTheSeam: false);

		$this->assertNull($gateway->listTasks(subject: self::SUBJECT));
	}//end testAnUnknownSeamRouteDegradesToNullWithoutCallingTheClient()

	/**
	 * Availability requires BOTH openregister and a configured signing secret.
	 */
	public function testAvailabilityNeedsOpenregisterAndTheSecret(): void {
		$this->assertTrue($this->gateway()->isAvailable());
		$this->assertFalse($this->gateway(openregisterInstalled: false)->isAvailable());

		$session = $this->createMock(SubjectAssertionIssuer::class);
		$session->method('isConfigured')->willReturn(false);
		$this->assertFalse($this->gateway(session: $session)->isAvailable());
	}//end testAvailabilityNeedsOpenregisterAndTheSecret()

	/**
	 * An openregister that is installed but whose route table does not know
	 * the seam (older than the portal-task routes) must read as UNAVAILABLE:
	 * every relay would degrade to null, so announcing the tile would put a
	 * permanently failing "Mijn taken" in front of the resident.
	 */
	public function testAvailabilityAlsoNeedsARoutableSeam(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains('openregister.portalTask.index'));

		$this->assertFalse($this->gateway(logger: $logger, routeTableKnowsTheSeam: false)->isAvailable());
	}//end testAvailabilityAlsoNeedsARoutableSeam()

	/**
	 * A raise needs the seam to be available at all.
	 */
	public function testCanRaiseIsFalseWhenTheSeamIsUnavailable(): void {
		$this->assertFalse($this->gateway(openregisterInstalled: false)->canRaise());
	}//end testCanRaiseIsFalseWhenTheSeamIsUnavailable()

	/**
	 * An openregister whose route table lacks the create route answers a raise
	 * unavailable and says so in the log; with the route it can raise.
	 */
	public function testCanRaiseNeedsTheCreateRoute(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with($this->stringContains('Partner asks announced unavailable'));

		$this->assertFalse($this->gateway(logger: $logger, routeTableKnowsCreate: false)->canRaise());
		$this->assertTrue($this->gateway()->canRaise());
	}//end testCanRaiseNeedsTheCreateRoute()

	/**
	 * A task with no addressee is not raised and no call is made.
	 */
	public function testCreateTaskWithoutASubjectRefForwardsNothing(): void {
		$client = $this->createMock(IClient::class);
		$client->expects($this->never())->method('post');

		$this->assertNull($this->gateway(client: $client)->createTask(handler: self::SUBJECT, subjectRef: '', task: ['title' => 'x']));
	}//end testCreateTaskWithoutASubjectRefForwardsNothing()

	/**
	 * A raised task posts the addressee and the task as JSON, as the handler.
	 */
	public function testCreateTaskPostsTheAddresseeAndTheTask(): void {
		$captured = [];
		$client = $this->createMock(IClient::class);
		$client->method('post')->willReturnCallback(
			function (string $url, array $options) use (&$captured) {
				$captured = ['url' => $url, 'options' => $options];

				return $this->response(status: 201, body: '{"uuid": "t-9"}');
			}
		);

		$answer = $this->gateway(client: $client)->createTask(handler: self::SUBJECT, subjectRef: 'partner-1', task: ['title' => 'Stuur de akte']);

		$this->assertSame(201, $answer['status']);
		$this->assertSame('t-9', $answer['body']['uuid']);
		$this->assertSame('https://cloud.example/index.php/apps/openregister/api/portal-tasks/create', $captured['url']);
		$this->assertSame('minted-assertion', $captured['options']['headers']['X-Portal-Subject']);
		$parts = array_column($captured['options']['multipart'], 'contents', 'name');
		$this->assertSame('partner-1', $parts['subjectRef']);
		$this->assertSame('{"title":"Stuur de akte"}', $parts['task']);
	}//end testCreateTaskPostsTheAddresseeAndTheTask()

	/**
	 * Build the gateway around a mocked transport.
	 *
	 * @param IClient|null $client The HTTP client mock.
	 * @param SubjectAssertionIssuer|null $session The session/minter mock.
	 * @param bool $openregisterInstalled Whether openregister reads as installed.
	 * @param LoggerInterface|null $logger The logger mock, when a test asserts on it.
	 * @param bool $routeTableKnowsTheSeam Whether linkToRoute() resolves the seam
	 *                                     routes (false = openregister absent or
	 *                                     older than the seam).
	 * @param bool $routeTableKnowsCreate Whether the create route resolves.
	 */
	private function gateway(
		?IClient $client = null,
		?SubjectAssertionIssuer $session = null,
		bool $openregisterInstalled = true,
		?LoggerInterface $logger = null,
		bool $routeTableKnowsTheSeam = true,
		bool $routeTableKnowsCreate = true,
	): PortalTaskGateway {
		$clientService = $this->createMock(IClientService::class);
		$clientService->method('newClient')->willReturn($client ?? $this->createMock(IClient::class));

		if ($session === null) {
			$session = $this->createMock(SubjectAssertionIssuer::class);
			$session->method('issueAssertion')->willReturn('minted-assertion');
			$session->method('isConfigured')->willReturn(true);
		}

		$urlGenerator = $this->createMock(IURLGenerator::class);
		// The route table as Nextcloud renders it on an instance WITHOUT pretty
		// URLs — `/index.php` in front. That is the default of
		// nextcloud-docker-dev and of many installations, and it is the case the
		// old hard-coded path got wrong (WOO-568): `getAbsoluteURL()` on a bare
		// path never adds `index.php`, so the seam call hit the webserver's 404.
		if ($routeTableKnowsTheSeam === true) {
			$urlGenerator->method('linkToRoute')->willReturnCallback(
				static function (string $route, array $arguments = []) use ($routeTableKnowsCreate): string {
					if ($route === 'openregister.portalTask.create') {
						return ($routeTableKnowsCreate === true) ? '/index.php/apps/openregister/api/portal-tasks/create' : '';
					}

					$uuid = (string)($arguments['uuid'] ?? '');
					unset($arguments['uuid']);
					$path = match ($route) {
						'openregister.portalTask.index' => '/apps/openregister/api/portal-tasks',
						'openregister.portalTask.show' => '/apps/openregister/api/portal-tasks/' . $uuid,
						'openregister.portalTask.complete' => '/apps/openregister/api/portal-tasks/' . $uuid . '/complete',
						default => '',
					};

					if ($arguments === []) {
						return '/index.php' . $path;
					}

					return '/index.php' . $path . '?' . http_build_query($arguments);
				}
			);
		} else {
			// Nextcloud's router does not throw for an unknown route name — it
			// logs and returns '' (OC\Route\Router::generate() swallows
			// RouteNotFoundException; verified on 35.0.0-dev). The gateway must
			// not turn that into a call to the instance root.
			$urlGenerator->method('linkToRoute')->willReturn('');
		}

		$urlGenerator->method('getAbsoluteURL')->willReturnCallback(
			static fn (string $path) => 'https://cloud.example' . $path
		);

		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('isInstalled')->willReturn($openregisterInstalled);

		return new PortalTaskGateway(
			new InstanceLoopback($clientService, $urlGenerator, $this->createMock(InternalBaseUrl::class), $this->createMock(LoggerInterface::class)),
			$urlGenerator,
			$session,
			$appManager,
			$logger ?? $this->createMock(LoggerInterface::class)
		);
	}//end gateway()

	/**
	 * A canned IResponse.
	 *
	 * @param int $status The HTTP status.
	 * @param string $body The JSON body.
	 */
	private function response(int $status, string $body): IResponse {
		$response = $this->createMock(IResponse::class);
		$response->method('getStatusCode')->willReturn($status);
		$response->method('getBody')->willReturn($body);

		return $response;
	}//end response()
}//end class

/**
 * A stream that says it is a readable file and then refuses to open.
 */
final class UnopenableUploadStream {
	/**
	 * The stream context PHP sets.
	 *
	 * @var resource|null
	 */
	public $context;

	/**
	 * Refuse to open.
	 *
	 * @return bool
	 */
	public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool {
		return false;
	}//end stream_open()

	/**
	 * A readable regular file.
	 *
	 * @return array<string, int>
	 */
	public function url_stat(string $path, int $flags): array {
		return ['mode' => 0100444, 'size' => 1];
	}//end url_stat()
}//end class
