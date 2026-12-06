<?php

/**
 * RecordBlockNormaliser::richTextBlock: markdown, else a template filled from the record, else nothing.
 *
 * @category Test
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
 * @spec openspec/changes/archive/2026-10-07-contribution-record-page/tasks.md#T1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\RecordBlockNormaliser;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Normalises a richText block.
 */
#[CoversClass(RecordBlockNormaliser::class)]
final class RecordBlockRichTextTest extends TestCase {

	/**
	 * Markdown wins and is kept as it is.
	 *
	 * @return void
	 */
	public function testMarkdownIsKept(): void {
		$entry = (new RecordBlockNormaliser())->richTextBlock(block: ['type' => 'richText', 'markdown' => '# Hoi', 'template' => '{x}']);

		$this->assertSame(expected: ['type' => 'richText', 'markdown' => '# Hoi'], actual: $entry);
	}//end testMarkdownIsKept()

	/**
	 * Without markdown a template is kept with its non-empty whenEmpty texts by field.
	 *
	 * @return void
	 */
	public function testATemplateKeepsItsWhenEmptyTexts(): void {
		$entry = (new RecordBlockNormaliser())->richTextBlock(block: [
			'type'      => 'richText',
			'template'  => 'Uw zaak {title}',
			'whenEmpty' => ['title' => 'zonder titel', 'note' => '', 3 => 'x', 'other' => ['y']],
		]);

		$this->assertSame(expected: ['type' => 'richText', 'template' => 'Uw zaak {title}', 'whenEmpty' => ['title' => 'zonder titel']], actual: $entry);
	}//end testATemplateKeepsItsWhenEmptyTexts()

	/**
	 * A template keeps the names in `marks` and drops anything else.
	 *
	 * @return void
	 */
	public function testATemplateKeepsItsMarks(): void {
		$entry = (new RecordBlockNormaliser())->richTextBlock(block: [
			'template' => 'Je gemiddelde is {value}.',
			'marks'    => ['value', 'not a name', 3, 'markNeeded'],
		]);

		$this->assertSame(expected: ['type' => 'richText', 'template' => 'Je gemiddelde is {value}.', 'marks' => ['value', 'markNeeded']], actual: $entry);
		$this->assertArrayNotHasKey(key: 'marks', array: (new RecordBlockNormaliser())->richTextBlock(block: ['template' => '{x}', 'marks' => 'value']));
	}//end testATemplateKeepsItsMarks()

	/**
	 * A template keeps the names in `months` and drops anything else.
	 *
	 * @return void
	 */
	public function testATemplateKeepsItsMonths(): void {
		$entry = (new RecordBlockNormaliser())->richTextBlock(block: [
			'template' => 'Klant sinds {customerSince}',
			'months'   => ['customerSince', 'not a name', 7],
		]);

		$this->assertSame(expected: ['type' => 'richText', 'template' => 'Klant sinds {customerSince}', 'months' => ['customerSince']], actual: $entry);
		$this->assertArrayNotHasKey(key: 'months', array: (new RecordBlockNormaliser())->richTextBlock(block: ['template' => '{x}', 'months' => 'x']));
	}//end testATemplateKeepsItsMonths()

	/**
	 * A template without whenEmpty texts carries none; no markdown and no template is nothing.
	 *
	 * @return void
	 */
	public function testNoTextIsNothing(): void {
		$normaliser = new RecordBlockNormaliser();

		$this->assertSame(expected: ['type' => 'richText', 'template' => '{x}'], actual: $normaliser->richTextBlock(block: ['template' => '{x}']));
		$this->assertNull(actual: $normaliser->richTextBlock(block: ['markdown' => '', 'template' => '  ']));
		$this->assertNull(actual: $normaliser->richTextBlock(block: []));
	}//end testNoTextIsNothing()
}//end class
