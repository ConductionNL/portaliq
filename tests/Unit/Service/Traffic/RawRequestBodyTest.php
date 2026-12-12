<?php

/**
 * Unit tests for RawRequestBody.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Traffic;

use OCA\Portaliq\Kernel\Contracts\RawRequestBodyInterface;
use OCA\Portaliq\Service\Traffic\RawRequestBody;
use OCA\Portaliq\Tests\Unit\Support\FunctionShadow;
use PHPUnit\Framework\TestCase;

/**
 * Without a request (the CLI input stream is empty) the body is the empty
 * string at any cap, never null: only a body longer than the cap is refused.
 *
 * @covers \OCA\Portaliq\Service\Traffic\RawRequestBody
 */
class RawRequestBodyTest extends TestCase {

	/**
	 * An empty input stream reads as the empty body, also with a cap of zero.
	 *
	 * @return void
	 */
	public function testAnEmptyInputStreamIsAnEmptyBody(): void {
		$body = new RawRequestBody();

		$this->assertInstanceOf(RawRequestBodyInterface::class, $body);
		$this->assertSame('', $body->read(max: 65536));
		$this->assertSame('', $body->read(max: 0));
	}//end testAnEmptyInputStreamIsAnEmptyBody()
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
	 * A body one byte over the cap is refused; one at the cap is returned whole.
	 *
	 * @return void
	 */
	public function testABodyOverTheCapIsRefused(): void {
		FunctionShadow::answer('fopen', static function (string $path, string $mode): mixed {
			$stream = \fopen('php://memory', 'w+b');
			\fwrite($stream, 'abcd');
			\rewind($stream);
			return $stream;
		});

		$this->assertNull((new RawRequestBody())->read(3));
		$this->assertSame('abcd', (new RawRequestBody())->read(4));
	}//end testABodyOverTheCapIsRefused()

	/**
	 * An input stream that does not open, or does not read, is the empty body.
	 *
	 * @return void
	 */
	public function testAnUnreadableInputStreamIsAnEmptyBody(): void {
		FunctionShadow::answer('fopen', static fn (string $path, string $mode): mixed => false);
		$this->assertSame('', (new RawRequestBody())->read(10));

		FunctionShadow::answer('fopen', static fn (string $path, string $mode): mixed => \fopen('php://memory', 'rb'));
		FunctionShadow::answer('stream_get_contents', static fn (mixed $stream, ?int $length = null): mixed => false);
		$this->assertSame('', (new RawRequestBody())->read(10));
	}//end testAnUnreadableInputStreamIsAnEmptyBody()
}//end class
