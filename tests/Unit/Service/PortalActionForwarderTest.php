<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\InstanceLoopback;
use OCA\Portaliq\Service\PortalActionForwarder;
use OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer;
use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;
use OCP\Http\Client\IResponse;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * The endpoint rule every forward shares (contribution-pay-screen): an
 * instance-local path and an allowed method, nothing else.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-row-scoped-forward-must-prove-the-row-before-it-forwards
 */
class PortalActionForwarderTest extends TestCase {
	/**
	 * The forwarder with inert collaborators.
	 *
	 * @return PortalActionForwarder
	 */
	private function forwarder(): PortalActionForwarder {
		return new PortalActionForwarder(
			$this->createMock(IRequest::class),
			$this->createMock(InstanceLoopback::class),
			$this->createMock(SubjectAssertionIssuer::class),
		);
	}//end forwarder()

	/**
	 * An instance-local path with an allowed method may be forwarded; a URL,
	 * a protocol-relative path, a missing endpoint or an unknown method may not.
	 *
	 * @return void
	 */
	public function testOnlyAnInstanceLocalEndpointWithAnAllowedMethodIsForwardable(): void {
		$forwarder = $this->forwarder();

		$this->assertTrue($forwarder->isForwardable(action: ['endpoint' => '/apps/shillinq/api/portal/payments/initiate']));
		$this->assertTrue($forwarder->isForwardable(action: ['endpoint' => '/apps/filinq/api/portal/signing/sign', 'method' => 'patch']));
		$this->assertFalse($forwarder->isForwardable(action: ['endpoint' => 'https://evil.example/pay']));
		$this->assertFalse($forwarder->isForwardable(action: ['endpoint' => '//evil.example/pay']));
		$this->assertFalse($forwarder->isForwardable(action: ['endpoint' => '/x?next=https://evil.example']));
		$this->assertFalse($forwarder->isForwardable(action: ['endpoint' => 'apps/shillinq/pay']));
		$this->assertFalse($forwarder->isForwardable(action: []));
		$this->assertFalse($forwarder->isForwardable(action: ['endpoint' => '/apps/shillinq/pay', 'method' => 'TRACE']));
	}//end testOnlyAnInstanceLocalEndpointWithAnAllowedMethodIsForwardable()

	/**
	 * The forward goes through InstanceLoopback with the endpoint PATH, so a
	 * public address the server cannot reach falls back like every other
	 * self-call. The assertion travels; the client's Authorization does not.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/instance-loopback/spec.md#requirement-every-call-to-this-instance-goes-through-one-loopback-service
	 */
	public function testTheForwardGoesThroughTheInstanceLoopback(): void {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer client-token');
		$session = $this->createMock(SubjectAssertionIssuer::class);
		$session->method('issueAssertion')->willReturn('minted-assertion');
		$response = $this->createMock(IResponse::class);

		$loopback = $this->getMockBuilder(InstanceLoopback::class)
			->disableOriginalConstructor()
			->onlyMethods(['request'])
			->getMock();
		$loopback->expects($this->once())->method('request')->with(
			'PATCH',
			'/apps/filinq/api/portal/signing/sign',
			$this->callback(
				static fn (array $options): bool => $options['headers']['X-Portal-Subject'] === 'minted-assertion'
					&& isset($options['headers']['Authorization']) === false
					&& $options['body'] === '{"a":1}'
			)
		)->willReturn($response);

		$forwarder = new PortalActionForwarder($request, $loopback, $session);

		$this->assertSame(
			$response,
			$forwarder->forward(action: ['endpoint' => '/apps/filinq/api/portal/signing/sign', 'method' => 'patch'], subject: ['subjectRef' => 's-1'], whitelisted: ['a' => 1])
		);
	}//end testTheForwardGoesThroughTheInstanceLoopback()

	/**
	 * An action that declares `clientRole` has the role it required minted into the assertion; one that does not, asks for none.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/signing-role-in-assertion/specs/portal-contribution-contract/spec.md
	 */
	public function testTheRequiredClientRoleIsMintedIntoTheAssertion(): void {
		$roles = [];
		$session = $this->createMock(SubjectAssertionIssuer::class);
		$session->method('issueAssertion')->willReturnCallback(
			function (array $subject, string $scopeClaim = '', string $scopeValue = '', string $clientRole = '') use (&$roles): string {
				$roles[] = $clientRole;
				return 'minted-assertion';
			}
		);
		$loopback = $this->getMockBuilder(InstanceLoopback::class)
			->disableOriginalConstructor()
			->onlyMethods(['request'])
			->getMock();
		$loopback->method('request')->willReturn($this->createMock(IResponse::class));

		$forwarder = new PortalActionForwarder($this->createMock(IRequest::class), $loopback, $session);
		$forwarder->forward(action: ['endpoint' => '/apps/pipelinq/api/portal/contract/sign', 'clientRole' => 'administrator'], subject: ['subjectRef' => 's-1'], whitelisted: []);
		$forwarder->forward(action: ['endpoint' => '/apps/pipelinq/api/portal/other'], subject: ['subjectRef' => 's-1'], whitelisted: []);

		$this->assertSame(['administrator', ''], $roles);
	}//end testTheRequiredClientRoleIsMintedIntoTheAssertion()

	/**
	 * When no address answers, the forward degrades to null as before.
	 *
	 * @return void
	 */
	/**
	 * A row action that declares `files` forwards its uploads multipart beside the fields (REQ-RAF-001).
	 *
	 * @return void
	 */
	public function testFilesGoMultipartBesideTheFields(): void {
		$tmp = tempnam(sys_get_temp_dir(), 'raf');
		file_put_contents($tmp, 'scan bytes');
		$session = $this->createMock(SubjectAssertionIssuer::class);
		$session->method('issueAssertion')->willReturn('minted-assertion');
		$seen = [];

		$loopback = $this->getMockBuilder(InstanceLoopback::class)
			->disableOriginalConstructor()
			->onlyMethods(['request'])
			->getMock();
		$loopback->expects($this->once())->method('request')->willReturnCallback(
			function (string $method, string $path, array $options) use (&$seen): IResponse {
				$seen = $options;
				return $this->createMock(IResponse::class);
			}
		);

		$forwarder = new PortalActionForwarder($this->createMock(IRequest::class), $loopback, $session);
		$forwarder->forward(
			action: ['endpoint' => '/apps/dossiq/api/portal/woo/answer', 'files' => ['field' => 'attachments', 'max' => 5, 'maxBytes' => 1000]],
			subject: ['subjectRef' => 's-1'],
			whitelisted: ['answer' => 'Zie bijlage', 'requestId' => 'r-1', 'extra' => ['a' => 1]],
			files: [['name' => 'scan.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmp, 'size' => 10]]
		);
		unlink($tmp);

		$this->assertArrayNotHasKey('body', $seen);
		$this->assertArrayNotHasKey('Content-Type', $seen['headers']);
		$this->assertSame('minted-assertion', $seen['headers']['X-Portal-Subject']);
		$this->assertSame(['answer', 'requestId', 'extra', 'attachments[]'], array_column($seen['multipart'], 'name'));
		$this->assertSame('{"a":1}', $seen['multipart'][2]['contents']);
		$this->assertSame('scan.pdf', $seen['multipart'][3]['filename']);
		$this->assertSame('application/pdf', $seen['multipart'][3]['headers']['Content-Type']);
		$this->assertIsResource($seen['multipart'][3]['contents']);
	}//end testFilesGoMultipartBesideTheFields()

	/**
	 * A file that cannot be opened is left out of the multipart body instead of being sent empty (REQ-RAF-001).
	 *
	 * @return void
	 */
	public function testAnUnreadableFileIsLeftOutOfTheMultipartBody(): void {
		$tmp = tempnam(sys_get_temp_dir(), 'raf');
		file_put_contents($tmp, 'scan bytes');
		$seen = [];
		$loopback = $this->getMockBuilder(InstanceLoopback::class)
			->disableOriginalConstructor()
			->onlyMethods(['request'])
			->getMock();
		$loopback->method('request')->willReturnCallback(
			function (string $method, string $path, array $options) use (&$seen): IResponse {
				$seen = $options;
				return $this->createMock(IResponse::class);
			}
		);

		$forwarder = new PortalActionForwarder($this->createMock(IRequest::class), $loopback, $this->createMock(SubjectAssertionIssuer::class));
		$forwarder->forward(
			action: ['endpoint' => '/apps/dossiq/api/portal/woo/answer', 'files' => ['field' => 'attachments', 'max' => 5, 'maxBytes' => 1000]],
			subject: [],
			whitelisted: ['answer' => 'Zie bijlage'],
			files: [
				['name' => 'gone.pdf', 'type' => 'application/pdf', 'tmp_name' => '/nonexistent/raf-upload', 'size' => 10],
				['name' => 'blank.pdf', 'type' => 'application/pdf', 'tmp_name' => '', 'size' => 10],
				['name' => 'scan.pdf', 'type' => 'application/pdf', 'tmp_name' => $tmp, 'size' => 10],
			]
		);
		unlink($tmp);

		$this->assertSame(['answer', 'attachments[]'], array_column($seen['multipart'], 'name'));
		$this->assertSame('scan.pdf', $seen['multipart'][1]['filename']);
	}//end testAnUnreadableFileIsLeftOutOfTheMultipartBody()

	/**
	 * Without files, or on an action without `files`, the forward stays JSON.
	 *
	 * @return void
	 */
	public function testWithoutFilesTheForwardStaysJson(): void {
		$seen = [];
		$loopback = $this->getMockBuilder(InstanceLoopback::class)
			->disableOriginalConstructor()
			->onlyMethods(['request'])
			->getMock();
		$loopback->method('request')->willReturnCallback(
			function (string $method, string $path, array $options) use (&$seen): IResponse {
				$seen[] = $options;
				return $this->createMock(IResponse::class);
			}
		);
		$forwarder = new PortalActionForwarder($this->createMock(IRequest::class), $loopback, $this->createMock(SubjectAssertionIssuer::class));

		$forwarder->forward(action: ['endpoint' => '/apps/x/api/y', 'files' => ['field' => 'attachments']], subject: [], whitelisted: ['a' => 1]);
		$forwarder->forward(action: ['endpoint' => '/apps/x/api/y'], subject: [], whitelisted: ['a' => 1], files: [['name' => 'n', 'type' => 't', 'tmp_name' => '/nonexistent', 'size' => 1]]);

		foreach ($seen as $options) {
			$this->assertSame('{"a":1}', $options['body']);
			$this->assertArrayNotHasKey('multipart', $options);
		}
	}//end testWithoutFilesTheForwardStaysJson()

	public function testAForwardThatReachesNoAddressDegradesToNull(): void {
		$loopback = $this->getMockBuilder(InstanceLoopback::class)
			->disableOriginalConstructor()
			->onlyMethods(['request'])
			->getMock();
		$loopback->method('request')->willThrowException(new RuntimeException('cURL error 7: refused'));

		$forwarder = new PortalActionForwarder($this->createMock(IRequest::class), $loopback, $this->createMock(SubjectAssertionIssuer::class));

		$this->assertNull($forwarder->forward(action: ['endpoint' => '/apps/x/api/y'], subject: [], whitelisted: []));
	}//end testAForwardThatReachesNoAddressDegradesToNull()

	/**
	 * The submission key the browser made rides along to the domain app; a
	 * value that is not a plain token is left out (REQ-AFS-001).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-repeated-submission-carries-the-same-key-req-afs-001
	 */
	public function testTheSubmissionKeyIsRelayedAndAMalformedOneIsDropped(): void {
		foreach (['0f8fad5b-d9cb-469f-a165-70867728950e' => true, 'not a key; drop table' => false] as $key => $relayed) {
			$request = $this->createMock(IRequest::class);
			$request->method('getHeader')->willReturnCallback(
				static fn (string $name): string => $name === PortalActionForwarder::SUBMISSION_HEADER ? $key : ''
			);
			$seen = [];
			$loopback = $this->getMockBuilder(InstanceLoopback::class)
				->disableOriginalConstructor()
				->onlyMethods(['request'])
				->getMock();
			$loopback->method('request')->willReturnCallback(
				function (string $method, string $path, array $options) use (&$seen): IResponse {
					$seen = $options['headers'];
					return $this->createMock(IResponse::class);
				}
			);

			$forwarder = new PortalActionForwarder($request, $loopback, $this->createMock(SubjectAssertionIssuer::class));
			$forwarder->forward(action: ['endpoint' => '/apps/x/api/y'], subject: [], whitelisted: []);

			if ($relayed === true) {
				$this->assertSame($key, $seen[PortalActionForwarder::SUBMISSION_HEADER] ?? null);
			} else {
				$this->assertArrayNotHasKey(PortalActionForwarder::SUBMISSION_HEADER, $seen);
			}
		}
	}//end testTheSubmissionKeyIsRelayedAndAMalformedOneIsDropped()

	/**
	 * A timeout answers 504 `forward_timeout`; any other transport failure 502.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-forward-that-times-out-says-the-request-may-still-be-processing-req-afs-002
	 */
	public function testATimeoutIsToldApartFromAFailure(): void {
		foreach (['cURL error 28: Operation timed out' => 504, 'cURL error 7: refused' => 502] as $message => $status) {
			$loopback = $this->getMockBuilder(InstanceLoopback::class)
				->disableOriginalConstructor()
				->onlyMethods(['request'])
				->getMock();
			$loopback->method('request')->willThrowException(new RuntimeException($message));

			$forwarder = new PortalActionForwarder($this->createMock(IRequest::class), $loopback, $this->createMock(SubjectAssertionIssuer::class));

			$this->assertNull($forwarder->forward(action: ['endpoint' => '/apps/x/api/y'], subject: [], whitelisted: []));
			$this->assertSame($status === 504, $forwarder->lastForwardTimedOut());
			$this->assertSame($status, $forwarder->failureResponse()->getStatus());
		}
	}//end testATimeoutIsToldApartFromAFailure()

	/**
	 * The body a resident sends must reach the domain endpoint. Nextcloud's
	 * real request declares getContent() protected, so calling it threw
	 * "Call to protected method" and every forwarded action answered 500 (found
	 * by the Woo journey e2e: "Bewaar in mijn dossier" never saved). The raw
	 * body is read from the input stream when getContent() is not callable.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-row-scoped-forward-must-prove-the-row-before-it-forwards
	 */
	public function testTheRawBodyIsRelayedWhenTheRequestHidesGetContent(): void {
		$forwarder = new class(
			$this->createMock(IRequest::class),
			$this->createMock(InstanceLoopback::class),
			$this->createMock(SubjectAssertionIssuer::class),
		) extends PortalActionForwarder {
			protected function rawInput(): string {
				return '{"collectionId":"c-1"}';
			}

			public function body(): string {
				return $this->requestBody();
			}
		};

		$this->assertSame('{"collectionId":"c-1"}', $forwarder->body());
	}//end testTheRawBodyIsRelayedWhenTheRequestHidesGetContent()

	/**
	 * A response body is decoded to its JSON object; an empty, non-string or
	 * non-JSON body decodes to nothing.
	 *
	 * @return void
	 */
	public function testAResponseBodyDecodesToItsObjectOrToNothing(): void {
		$cases = [
			['{"ok":true,"id":"r-1"}', ['ok' => true, 'id' => 'r-1']],
			['', []],
			['not json', []],
			['"a string"', []],
		];
		foreach ($cases as [$body, $expected]) {
			$response = $this->createMock(IResponse::class);
			$response->method('getBody')->willReturn($body);
			$this->assertSame($expected, $this->forwarder()->decodeBody($response), 'body: '.$body);
		}

		$stream = $this->createMock(IResponse::class);
		$stream->method('getBody')->willReturn(fopen('php://memory', 'rb'));
		$this->assertSame([], $this->forwarder()->decodeBody($stream));
	}//end testAResponseBodyDecodesToItsObjectOrToNothing()

	/**
	 * A request that offers getContent() relays that content; one whose
	 * content is not a string falls back to the raw input stream.
	 *
	 * @return void
	 */
	public function testTheRequestContentIsRelayedWhenTheRequestOffersIt(): void {
		$this->assertSame('{"from":"request"}', $this->bodyOf(content: '{"from":"request"}'));
		$this->assertSame('raw', $this->bodyOf(content: fopen('php://memory', 'rb')));
	}//end testTheRequestContentIsRelayedWhenTheRequestOffersIt()

	/**
	 * The body a forwarder over a request answering this content relays.
	 *
	 * @param mixed $content What the request's getContent() answers.
	 *
	 * @return string
	 */
	private function bodyOf(mixed $content): string {
		$request = $this->createMock(ContentRequest::class);
		$request->method('getContent')->willReturn($content);

		$forwarder = new class(
			$request,
			$this->createMock(InstanceLoopback::class),
			$this->createMock(SubjectAssertionIssuer::class),
		) extends PortalActionForwarder {
			protected function rawInput(): string {
				return 'raw';
			}

			public function body(): string {
				return $this->requestBody();
			}
		};

		return $forwarder->body();
	}//end bodyOf()

	/**
	 * Clear the function answers.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		FunctionShadow::reset();
		parent::tearDown();
	}//end tearDown()

	/**
	 * A forwarder whose own input-stream and file readers are callable.
	 *
	 * @return PortalActionForwarder
	 */
	private function readers(): PortalActionForwarder {
		return new class(
			$this->createMock(IRequest::class),
			$this->createMock(InstanceLoopback::class),
			$this->createMock(SubjectAssertionIssuer::class),
		) extends PortalActionForwarder {
			public function input(): string {
				return $this->rawInput();
			}

			public function handle(string $path): mixed {
				return $this->open(path: $path);
			}
		};
	}//end readers()

	/**
	 * The input stream is read as it is, and a failed read is the empty body.
	 *
	 * @return void
	 */
	public function testTheInputStreamIsReadAndAFailedReadIsEmpty(): void {
		FunctionShadow::answer('file_get_contents', static fn (string $path): mixed => $path === 'php://input' ? '{"a":1}' : \file_get_contents($path));
		$this->assertSame('{"a":1}', $this->readers()->input());

		FunctionShadow::answer('file_get_contents', static fn (string $path): mixed => false);
		$this->assertSame('', $this->readers()->input());
	}//end testTheInputStreamIsReadAndAFailedReadIsEmpty()

	/**
	 * A readable upload that still fails to open is left out (null), not sent empty.
	 *
	 * @return void
	 */
	public function testAReadableUploadThatFailsToOpenIsNull(): void {
		$path = (string)tempnam(sys_get_temp_dir(), 'pq-fwd');
		try {
			$this->assertIsResource($this->readers()->handle($path));

			FunctionShadow::answer('fopen', static fn (string $file, string $mode): mixed => false);
			$this->assertNull($this->readers()->handle($path));
		} finally {
			unlink($path);
		}
	}//end testAReadableUploadThatFailsToOpenIsNull()
}//end class

/**
 * A request that offers its raw content, as Nextcloud's own Request does.
 */
interface ContentRequest extends IRequest {

	/**
	 * The raw request content.
	 *
	 * @return mixed
	 */
	public function getContent(): mixed;
}//end interface
