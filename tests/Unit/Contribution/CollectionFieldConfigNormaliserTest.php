<?php

/**
 * CollectionFieldConfigNormaliser: a collection's per-field labels and value
 * labels, kept only for fields the collection projects.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\CollectionFieldConfigNormaliser;
use PHPUnit\Framework\TestCase;

/**
 * The collection field configs.
 */
class CollectionFieldConfigNormaliserTest extends TestCase {
	/**
	 * A collection without field configs is left as it was.
	 *
	 * @return void
	 */
	public function testACollectionWithoutConfigsIsUntouched(): void {
		$collection = ['id' => 'cases', 'fields' => ['status']];
		$this->assertSame(expected: $collection, actual: (new CollectionFieldConfigNormaliser())->normalise(collection: $collection));
	}//end testACollectionWithoutConfigsIsUntouched()

	/**
	 * Configs for projected fields keep their label and value labels.
	 *
	 * @return void
	 */
	public function testProjectedFieldsKeepTheirConfig(): void {
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(
			collection: [
				'id'           => 'cases',
				'fields'       => ['status', 'type'],
				'fieldConfigs' => [
					'status' => ['label' => 'Status', 'valueLabels' => ['open' => 'Open', 'closed' => 'Afgerond'], 'widget' => 'count'],
					'type'   => ['label' => 'Soort'],
					'bsn'    => ['label' => 'BSN'],
				],
			]
		);
		$this->assertSame(
			expected: [
				'status' => ['label' => 'Status', 'valueLabels' => ['open' => 'Open', 'closed' => 'Afgerond']],
				'type'   => ['label' => 'Soort'],
			],
			actual: $normalised['fieldConfigs']
		);
	}//end testProjectedFieldsKeepTheirConfig()

	/**
	 * Without a field list every named field may carry a config.
	 *
	 * @return void
	 */
	public function testWithoutAFieldListEveryFieldMayHaveAConfig(): void {
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(collection: ['fieldConfigs' => ['anything' => ['label' => 'Iets']]]);
		$this->assertSame(expected: ['fieldConfigs' => ['anything' => ['label' => 'Iets']]], actual: $normalised);
	}//end testWithoutAFieldListEveryFieldMayHaveAConfig()

	/**
	 * Malformed configs are dropped, and the key goes when none survive.
	 *
	 * @return void
	 */
	public function testMalformedConfigsAreDropped(): void {
		$normaliser = new CollectionFieldConfigNormaliser();
		$this->assertSame(
			expected: ['id' => 'cases'],
			actual: $normaliser->normalise(
				collection: [
					'id'           => 'cases',
					'fieldConfigs' => [
						''       => ['label' => 'Empty name'],
						0        => ['label' => 'Numeric name'],
						'status' => 'Status',
						'note'   => ['label' => str_repeat('x', 201)],
						'other'  => ['label' => ['Other']],
					],
				]
			)
		);
		$this->assertSame(expected: ['id' => 'cases'], actual: $normaliser->normalise(collection: ['id' => 'cases', 'fieldConfigs' => 'status']));
	}//end testMalformedConfigsAreDropped()

	/**
	 * A blank label is kept as '': the field reads without a label, and the
	 * schema's title is not filled in for it (board ThemeOverview's address).
	 *
	 * @return void
	 */
	public function testABlankLabelIsKeptAsNoLabel(): void {
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(
			collection: ['fields' => ['adres', 'type'], 'fieldConfigs' => ['adres' => ['label' => ''], 'type' => ['label' => '   ']]]
		);
		$this->assertSame(expected: ['adres' => ['label' => ''], 'type' => ['label' => '']], actual: $normalised['fieldConfigs']);
	}//end testABlankLabelIsKeptAsNoLabel()

	/**
	 * A label of exactly 200 characters is kept as declared, untrimmed.
	 *
	 * @return void
	 */
	public function testALabelAtTheLimitIsKeptAsDeclared(): void {
		$label      = ' '.str_repeat('y', 199);
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(collection: ['fieldConfigs' => ['status' => ['label' => $label]]]);
		$this->assertSame(expected: $label, actual: $normalised['fieldConfigs']['status']['label']);
	}//end testALabelAtTheLimitIsKeptAsDeclared()

	/**
	 * A known display format and a template with `{value}` are kept; an
	 * unknown format and a template without the value are dropped.
	 *
	 * @return void
	 */
	public function testAFormatAndATemplateAreKeptWhenTheyHold(): void {
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(
			collection: [
				'fieldConfigs' => [
					'kenteken' => ['label' => 'Kenteken', 'format' => 'nl-licence-plate'],
					'uren'     => ['template' => 'Nog {value} bezoekersuren over'],
					'leges'    => ['label' => 'Te betalen', 'format' => 'eur'],
					'adres'    => ['label' => 'Adres', 'format' => 'address'],
					'iban'     => ['label' => 'Rekening', 'format' => 'iban', 'template' => '{value} · {ibanHolder}'],
					'feiten'   => ['format' => 'facts'],
					'antwoord' => ['label' => 'Eerste antwoord', 'format' => 'date'],
					'hoortBij' => ['format' => 'links'],
					'other'    => ['label' => 'X', 'format' => 'html', 'template' => 'no value here'],
				],
			]
		);
		$this->assertSame(
			expected: [
				'kenteken' => ['label' => 'Kenteken', 'format' => 'nl-licence-plate'],
				'uren'     => ['template' => 'Nog {value} bezoekersuren over'],
				'leges'    => ['label' => 'Te betalen', 'format' => 'eur'],
				'adres'    => ['label' => 'Adres', 'format' => 'address'],
				'iban'     => ['label' => 'Rekening', 'format' => 'iban', 'template' => '{value} · {ibanHolder}'],
				'feiten'   => ['format' => 'facts'],
				'antwoord' => ['label' => 'Eerste antwoord', 'format' => 'date'],
				'hoortBij' => ['format' => 'links'],
				'other'    => ['label' => 'X'],
			],
			actual: $normalised['fieldConfigs']
		);
	}//end testAFormatAndATemplateAreKeptWhenTheyHold()

	/**
	 * A template of exactly 200 characters is kept, one character longer is dropped.
	 *
	 * @return void
	 */
	public function testATemplateAtTheLimitIsKept(): void {
		$template   = '{value}'.str_repeat('z', 193);
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(
			collection: ['fieldConfigs' => ['uren' => ['template' => $template], 'te' => ['label' => 'Te lang', 'template' => $template.'z']]]
		);
		$this->assertSame(expected: ['uren' => ['template' => $template], 'te' => ['label' => 'Te lang']], actual: $normalised['fieldConfigs']);
	}//end testATemplateAtTheLimitIsKept()

	/**
	 * A line field keeps its well-formed columns and totals; a malformed
	 * entry goes, and without a column the field is no table.
	 *
	 * @return void
	 */
	public function testALineFieldKeepsItsColumnsAndTotals(): void {
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(
			collection: [
				'fields'       => ['invoiceLines', 'other'],
				'fieldConfigs' => [
					'invoiceLines' => [
						'format'  => 'lines',
						'columns' => [
							['field' => 'itemName', 'label' => 'Description'],
							['field' => 'netPrice', 'label' => 'Price', 'render' => 'currency', 'emphasis' => true],
							['field' => 'x y', 'label' => 'Bad'],
							'itemName',
							['field' => 'quantity', 'render' => 'script'],
						],
						'totals'  => [
							['field' => 'grossAmount', 'label' => 'Total', 'emphasis' => true],
						],
					],
					'other'        => ['format' => 'lines', 'columns' => 'itemName', 'label' => 'Other'],
				],
			]
		);
		$this->assertSame(
			expected: [
				'invoiceLines' => [
					'format'  => 'lines',
					'columns' => [
						['field' => 'itemName', 'label' => 'Description'],
						['field' => 'netPrice', 'label' => 'Price', 'render' => 'currency'],
						['field' => 'quantity'],
					],
					'totals'  => [
						['field' => 'grossAmount', 'label' => 'Total', 'emphasis' => true],
					],
				],
				'other'        => ['label' => 'Other'],
			],
			actual: $normalised['fieldConfigs']
		);
	}//end testALineFieldKeepsItsColumnsAndTotals()

	/**
	 * A column keeps its word for a line without a value; an empty or
	 * non-text one goes, and a total never carries one.
	 *
	 * @return void
	 */
	public function testALineColumnKeepsItsEmptyText(): void {
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(
			collection: [
				'fieldConfigs' => [
					'apps' => [
						'format'  => 'lines',
						'columns' => [
							['field' => 'updateVersion', 'label' => 'Beschikbaar', 'emptyText' => 'geen'],
							['field' => 'usage', 'emptyText' => ''],
							['field' => 'name', 'emptyText' => ['geen']],
						],
						'totals'  => [
							['field' => 'total', 'emptyText' => 'geen'],
						],
					],
				],
			]
		);
		$this->assertSame(
			expected: [
				'format'  => 'lines',
				'columns' => [
					['field' => 'updateVersion', 'label' => 'Beschikbaar', 'emptyText' => 'geen'],
					['field' => 'usage'],
					['field' => 'name'],
				],
				'totals'  => [
					['field' => 'total'],
				],
			],
			actual: $normalised['fieldConfigs']['apps']
		);
	}//end testALineColumnKeepsItsEmptyText()

	/**
	 * A link column keeps its address and word; a total asking for a link
	 * reads as text.
	 *
	 * @return void
	 */
	public function testALinkColumnKeepsItsAddressAndATotalNeverLinks(): void {
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(
			collection: [
				'fieldConfigs' => [
					'apps' => [
						'format'  => 'lines',
						'columns' => [
							['field' => 'appId', 'label' => 'Actie', 'render' => 'link', 'href' => 'https://apps.nextcloud.com/apps/{value}', 'text' => 'Details'],
							['field' => 'name', 'render' => 'link', 'href' => 'javascript:{value}', 'text' => 'x'],
						],
						'totals'  => [
							['field' => 'total', 'render' => 'link', 'href' => '/a/{value}', 'text' => 'x'],
						],
					],
				],
			]
		);
		$this->assertSame(
			expected: [
				'format'  => 'lines',
				'columns' => [
					['field' => 'appId', 'label' => 'Actie', 'render' => 'link', 'href' => 'https://apps.nextcloud.com/apps/{value}', 'text' => 'Details'],
					['field' => 'name', 'render' => 'text'],
				],
				'totals'  => [
					['field' => 'total', 'render' => 'text'],
				],
			],
			actual: $normalised['fieldConfigs']['apps']
		);
	}//end testALinkColumnKeepsItsAddressAndATotalNeverLinks()

	/**
	 * A chip column keeps its words and its known tones per value; an unknown
	 * tone goes, and a column of another render keeps neither.
	 *
	 * @return void
	 */
	public function testAChipColumnKeepsItsWordsAndKnownTones(): void {
		$normalised = (new CollectionFieldConfigNormaliser())->normalise(
			collection: [
				'fieldConfigs' => [
					'apps' => [
						'format'  => 'lines',
						'columns' => [
							['field' => 'name', 'label' => 'App', 'tones' => ['x' => 'success']],
							[
								'field'       => 'enabled',
								'label'       => 'Status',
								'render'      => 'chip',
								'valueLabels' => ['true' => 'Actief', 'false' => 'Uit'],
								'tones'       => ['true' => 'success', 'false' => 'neutral', 'other' => 'purple'],
							],
						],
					],
				],
			]
		);
		$this->assertSame(
			expected: [
				['field' => 'name', 'label' => 'App'],
				[
					'field'       => 'enabled',
					'label'       => 'Status',
					'render'      => 'chip',
					'valueLabels' => ['true' => 'Actief', 'false' => 'Uit'],
					'tones'       => ['true' => 'success', 'false' => 'neutral'],
				],
			],
			actual: $normalised['fieldConfigs']['apps']['columns']
		);
	}//end testAChipColumnKeepsItsWordsAndKnownTones()
}//end class
