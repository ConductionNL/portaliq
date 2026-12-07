<?php

/**
 * An endpoint form on a page keeps its `files` declaration (an-endpoint-form-may-carry-files).
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Contribution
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
 * @spec openspec/changes/an-endpoint-form-may-carry-files/specs/portal-contribution-contract/spec.md#requirement-an-endpoint-form-may-carry-the-files-the-resident-adds
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\RowActionFiles;
use OCA\Portaliq\Contribution\RowActionInputs;
use PHPUnit\Framework\TestCase;

/**
 * The `files` of an endpoint form.
 *
 * @covers \OCA\Portaliq\Contribution\RowActionInputs
 * @covers \OCA\Portaliq\Contribution\RowActionFiles
 * @uses   \OCA\Portaliq\Contribution\RowActionResolver
 */
class EndpointFormFilesTest extends TestCase {
	/**
	 * The day-of-hours endpoint form.
	 *
	 * @param mixed $files The declared `files`.
	 *
	 * @return array<string, mixed>
	 */
	private static function dayForm(mixed $files): array {
		return [
			'id' => 'writeHourDay',
			'type' => 'endpoint-forward',
			'endpoint' => '/apps/learniq/api/portal/hour-weeks/day',
			'method' => 'POST',
			'fields' => ['date', 'description'],
			'files' => $files,
			'confirmText' => 'Weet je het zeker?',
		];
	}//end dayForm()

	/**
	 * A page-level endpoint form keeps its files and their label, and still loses the row-action keys.
	 *
	 * @return void
	 */
	public function testAnEndpointFormKeepsItsFilesAndLabel(): void {
		$action = (new RowActionInputs())->normaliseAction(
			action: self::dayForm(files: ['field' => 'photo', 'max' => 1, 'maxBytes' => 10485760, 'label' => ' Foto van het bord '])
		);

		$this->assertSame(
			expected: ['field' => 'photo', 'max' => 1, 'maxBytes' => 10485760, 'label' => 'Foto van het bord'],
			actual: $action['files']
		);
		$this->assertArrayNotHasKey(key: 'confirmText', array: $action);
	}//end testAnEndpointFormKeepsItsFilesAndLabel()

	/**
	 * A file field that is one of the form's text fields, a malformed declaration, or a create action keeps no files.
	 *
	 * @return void
	 */
	public function testFilesThatDoNotFitAreDropped(): void {
		$inputs = new RowActionInputs();
		foreach ([['field' => 'description'], ['field' => '../x'], 'photo', null] as $declared) {
			$this->assertArrayNotHasKey(key: 'files', array: $inputs->normaliseAction(action: self::dayForm(files: $declared)));
		}

		$create = self::dayForm(files: ['field' => 'photo']);
		$create['type'] = 'create';
		$this->assertArrayNotHasKey(key: 'files', array: $inputs->normaliseAction(action: $create));
	}//end testFilesThatDoNotFitAreDropped()

	/**
	 * A label that is blank or too long is left out; the bounds stay.
	 *
	 * @return void
	 */
	public function testABlankOrLongLabelIsLeftOut(): void {
		$files = new RowActionFiles();
		foreach (['  ', str_repeat('x', 201), 7] as $label) {
			$action = $files->normalise(action: self::dayForm(files: ['field' => 'photo', 'label' => $label]), whitelist: ['date', 'description']);
			$this->assertSame(
				expected: ['field' => 'photo', 'max' => RowActionFiles::DEFAULT_MAX, 'maxBytes' => RowActionFiles::DEFAULT_MAX_BYTES],
				actual: $action['files']
			);
		}
	}//end testABlankOrLongLabelIsLeftOut()
}//end class
