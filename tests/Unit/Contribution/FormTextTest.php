<?php

/**
 * FormText: the declared texts a form keeps.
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
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-word-its-own-confirmation-req-smf-022
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\FormText;
use PHPUnit\Framework\TestCase;

/**
 * The form text.
 */
class FormTextTest extends TestCase {
	/**
	 * A text is kept and trimmed.
	 *
	 * @return void
	 */
	public function testATextIsKeptAndTrimmed(): void {
		$this->assertSame(expected: 'Thanks', actual: (new FormText())->clean(value: "  Thanks \n"));
	}//end testATextIsKeptAndTrimmed()

	/**
	 * A value that is not text gives an empty string.
	 *
	 * @return void
	 */
	public function testAValueThatIsNotTextGivesAnEmptyString(): void {
		$text = new FormText();

		$this->assertSame(expected: '', actual: $text->clean(value: 12));
		$this->assertSame(expected: '', actual: $text->clean(value: null));
		$this->assertSame(expected: '', actual: $text->clean(value: ['Thanks']));
	}//end testAValueThatIsNotTextGivesAnEmptyString()

	/**
	 * 2000 characters are kept, 2001 are refused whole rather than cut.
	 *
	 * @return void
	 */
	public function testTheLimitIs2000Characters(): void {
		$text = new FormText();

		$this->assertSame(expected: 2000, actual: mb_strlen($text->clean(value: str_repeat('é', 2000))));
		$this->assertSame(expected: '', actual: $text->clean(value: str_repeat('é', 2001)));
	}//end testTheLimitIs2000Characters()
}//end class
