<?php

/**
 * TaskAnswerRequest: the answers and uploaded files of a task answer request.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\TaskAnswerRequest;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The task answer request reader.
 */
class TaskAnswerRequestTest extends TestCase {
	/**
	 * A reader over a request with the given answers parameter and uploads.
	 *
	 * @param mixed $answers The `answers` parameter.
	 * @param mixed $file    The `file` upload.
	 * @param mixed $files   The `files` upload.
	 *
	 * @return TaskAnswerRequest
	 */
	private function reader(mixed $answers=null, mixed $file=null, mixed $files=null): TaskAnswerRequest {
		$request = $this->createMock(originalClassName: IRequest::class);
		$request->method('getParam')->willReturn($answers);
		$request->method('getUploadedFile')->willReturnMap([['file', $file], ['files', $files]]);
		return new TaskAnswerRequest(request: $request);
	}//end reader()

	/**
	 * Answers sent as an array or as a JSON string are read; anything else is empty.
	 *
	 * @return void
	 */
	public function testAnswersFromArrayJsonOrNothing(): void {
		$this->assertSame(expected: ['q1' => 'yes'], actual: $this->reader(answers: ['q1' => 'yes'])->answers());
		$this->assertSame(expected: ['q1' => 'yes'], actual: $this->reader(answers: '{"q1":"yes"}')->answers());
		$this->assertSame(expected: [], actual: $this->reader(answers: '{broken')->answers());
		$this->assertSame(expected: [], actual: $this->reader(answers: '')->answers());
		$this->assertSame(expected: [], actual: $this->reader(answers: '"text"')->answers());
		$this->assertSame(expected: [], actual: $this->reader(answers: null)->answers());
	}//end testAnswersFromArrayJsonOrNothing()

	/**
	 * A single `file` upload is returned as one upload.
	 *
	 * @return void
	 */
	public function testSingleFileUpload(): void {
		$file = ['name' => 'a.pdf', 'type' => 'application/pdf', 'tmp_name' => '/tmp/a', 'size' => 3];
		$this->assertSame(expected: [$file], actual: $this->reader(file: $file)->uploads());
		$this->assertSame(expected: [], actual: $this->reader(file: ['name' => 'x'])->uploads());
		$this->assertSame(expected: [], actual: $this->reader(file: ['tmp_name' => ['a']])->uploads());
	}//end testSingleFileUpload()

	/**
	 * Several `files` uploads are listed one by one, with defaults for what is missing.
	 *
	 * @return void
	 */
	public function testManyFilesUploads(): void {
		$files = [
			'name' => ['a.txt'],
			'type' => ['text/plain'],
			'tmp_name' => ['/tmp/a', '/tmp/b'],
			'size' => [1],
		];
		$expected = [
			['name' => 'a.txt', 'type' => 'text/plain', 'tmp_name' => '/tmp/a', 'size' => 1],
			['name' => 'upload', 'type' => 'application/octet-stream', 'tmp_name' => '/tmp/b', 'size' => 0],
		];
		$this->assertSame(expected: $expected, actual: $this->reader(files: $files)->uploads());
	}//end testManyFilesUploads()

	/**
	 * A `files` field that holds one file is read as one upload; junk is ignored.
	 *
	 * @return void
	 */
	public function testFilesFieldHoldingOneFileOrJunk(): void {
		$one = ['name' => 'a', 'type' => 't', 'tmp_name' => '/tmp/a', 'size' => 2];
		$this->assertSame(expected: [$one], actual: $this->reader(files: $one)->uploads());
		$this->assertSame(expected: [], actual: $this->reader(files: 'junk')->uploads());
		$this->assertSame(expected: [], actual: $this->reader(files: ['name' => 'a'])->uploads());
	}//end testFilesFieldHoldingOneFileOrJunk()

	/**
	 * The single upload and the list come back together, single first.
	 *
	 * @return void
	 */
	public function testSingleAndManyUploadsAreMerged(): void {
		$file = ['name' => 'one', 'type' => 't', 'tmp_name' => '/tmp/one', 'size' => 1];
		$files = ['name' => ['two'], 'type' => ['t'], 'tmp_name' => ['/tmp/two'], 'size' => [2]];
		$uploads = $this->reader(file: $file, files: $files)->uploads();
		$this->assertSame(expected: ['/tmp/one', '/tmp/two'], actual: array_column(array: $uploads, column_key: 'tmp_name'));
	}//end testSingleAndManyUploadsAreMerged()
}//end class
