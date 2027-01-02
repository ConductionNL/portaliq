<?php

/**
 * CollectionDetailActionKey: one row action as a card under a record's card,
 * kept fail-closed.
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

use OCA\Portaliq\Contribution\CollectionConfigNormaliser;
use OCA\Portaliq\Contribution\CollectionDetailActionKey;
use PHPUnit\Framework\TestCase;

/**
 * The detail action card.
 */
class CollectionDetailActionKeyTest extends TestCase {
	/**
	 * The pay card of board zuidwaard/PtInvoices.
	 */
	private const PAY = [
		'action'         => 'pay',
		'label'          => ' Pay ',
		'textTemplate'   => 'safely through iDEAL, you see the payment in this portal straight away',
		'buttonTemplate' => ' Pay {grossAmount:currency} with iDEAL ',
	];

	/**
	 * A well-formed card stays, trimmed.
	 *
	 * @return void
	 */
	public function testAWellFormedCardStays(): void {
		$normalised = (new CollectionDetailActionKey())->normalise(
			collection: ['fields' => ['grossAmount'], 'detailAction' => self::PAY]
		);
		$this->assertSame(
			expected: [
				'action'         => 'pay',
				'label'          => 'Pay',
				'textTemplate'   => 'safely through iDEAL, you see the payment in this portal straight away',
				'buttonTemplate' => 'Pay {grossAmount:currency} with iDEAL',
			],
			actual: $normalised['detailAction']
		);
	}//end testAWellFormedCardStays()

	/**
	 * A card may ask to show its form open; only a literal true counts.
	 *
	 * @return void
	 */
	public function testACardMayAskForItsFormOpen(): void {
		$key = new CollectionDetailActionKey();
		$open = $key->normalise(collection: ['fields' => ['grossAmount'], 'detailAction' => self::PAY + ['open' => true]]);
		$this->assertTrue(condition: $open['detailAction']['open']);
		foreach ([false, 'true', 1, []] as $declared) {
			$card = $key->normalise(collection: ['fields' => ['grossAmount'], 'detailAction' => self::PAY + ['open' => $declared]])['detailAction'];
			$this->assertArrayNotHasKey('open', $card);
		}
	}//end testACardMayAskForItsFormOpen()

	/**
	 * A card without a valid action or button text goes whole; a heading or
	 * line with a place, or too long, goes alone.
	 *
	 * @return void
	 */
	public function testASecondActionStaysUnderTheCard(): void {
		$declared = self::PAY + ['secondary' => ['action' => 'refuseContract', 'label' => 'Liever niet tekenen?', 'button' => 'Weiger met deze reden']];

		$card = (new CollectionDetailActionKey())->normalise(collection: ['fields' => ['grossAmount'], 'detailAction' => $declared])['detailAction'];

		$this->assertSame(
			expected: ['action' => 'refuseContract', 'button' => 'Weiger met deze reden', 'label' => 'Liever niet tekenen?'],
			actual: $card['secondary']
		);
	}//end testASecondActionStaysUnderTheCard()

	public function testAMalformedSecondActionGoesAndTheCardStays(): void {
		$key = new CollectionDetailActionKey();
		foreach ([
			['action' => 'refuse it', 'button' => 'Weiger'],
			['action' => 'refuseContract', 'button' => 'Weiger {reason}'],
			['action' => 'refuseContract'],
			'refuseContract',
		] as $secondary) {
			$card = $key->normalise(collection: ['fields' => ['grossAmount'], 'detailAction' => self::PAY + ['secondary' => $secondary]])['detailAction'];
			$this->assertSame('pay', $card['action']);
			$this->assertArrayNotHasKey('secondary', $card);
		}

		$noLine = $key->normalise(collection: ['fields' => ['grossAmount'], 'detailAction' => self::PAY + ['secondary' => ['action' => 'refuseContract', 'button' => 'Weiger', 'label' => 'Waarom {x}?']]]);
		$this->assertSame(['action' => 'refuseContract', 'button' => 'Weiger'], $noLine['detailAction']['secondary']);
	}//end testAMalformedSecondActionGoesAndTheCardStays()

	public function testTheLineMayNameAProjectedField(): void {
		$key = new CollectionDetailActionKey();

		$card = $key->normalise(collection: ['fields' => ['grossAmount', 'clientName'], 'detailAction' => ['textTemplate' => 'Je tekent namens {clientName}.'] + self::PAY])['detailAction'];
		$this->assertSame('Je tekent namens {clientName}.', $card['textTemplate']);

		$hidden = $key->normalise(collection: ['fields' => ['grossAmount'], 'detailAction' => ['textTemplate' => 'Je tekent namens {bsn}.'] + self::PAY])['detailAction'];
		$this->assertArrayNotHasKey('textTemplate', $hidden, 'a place naming a field the collection does not project drops the line');
		$this->assertSame('pay', $hidden['action']);
	}//end testTheLineMayNameAProjectedField()

	/**
	 * The card's words in another language stay, each part held to the rules of the main language.
	 *
	 * @return void
	 */
	public function testTheCardKeepsItsWordsPerLanguage(): void {
		$key      = new CollectionDetailActionKey();
		$declared = self::PAY + [
			'labels' => [
				'en'      => [
					'label'          => 'Sign',
					'textTemplate'   => 'You sign for {clientName}.',
					'buttonTemplate' => 'Sign now',
					'secondary'      => ['label' => 'Rather not sign?', 'button' => 'Refuse with this reason', 'action' => 'ignored'],
				],
				'de'      => ['label' => 'Unterschreiben', 'textTemplate' => 'Du unterschreibst fuer {bsn}.'],
				'English' => ['label' => 'Not a language code'],
				'fr'      => ['label' => ''],
			],
		];

		$card = $key->normalise(collection: ['fields' => ['grossAmount', 'clientName'], 'detailAction' => $declared])['detailAction'];

		$this->assertSame(
			expected: [
				'en' => [
					'label'          => 'Sign',
					'textTemplate'   => 'You sign for {clientName}.',
					'buttonTemplate' => 'Sign now',
					'secondary'      => ['label' => 'Rather not sign?', 'button' => 'Refuse with this reason'],
				],
				'de' => ['label' => 'Unterschreiben'],
			],
			actual: $card['labels']
		);
		$this->assertArrayNotHasKey('labels', $key->normalise(collection: ['fields' => ['grossAmount'], 'detailAction' => self::PAY + ['labels' => 'en']])['detailAction']);
	}//end testTheCardKeepsItsWordsPerLanguage()

	public function testAMalformedCardGoes(): void {
		$key = new CollectionDetailActionKey();
		foreach ([
			['action' => 'pay now'] + self::PAY,
			['action' => 4] + self::PAY,
			['buttonTemplate' => 'Pay {bsn}'] + self::PAY,
			['buttonTemplate' => 'Pay {grossAmount:html}'] + self::PAY,
			['buttonTemplate' => ' '] + self::PAY,
			'pay',
		] as $declared) {
			$this->assertArrayNotHasKey(
				key: 'detailAction',
				array: $key->normalise(collection: ['fields' => ['grossAmount'], 'detailAction' => $declared])
			);
		}

		$card = $key->normalise(
			collection: [
				'fields'       => ['grossAmount'],
				'detailAction' => ['label' => 'Pay {grossAmount}', 'textTemplate' => str_repeat('a', 201)] + self::PAY,
			]
		)['detailAction'];
		$this->assertSame(expected: ['action', 'buttonTemplate'], actual: array_keys($card));
	}//end testAMalformedCardGoes()

	/**
	 * A collection without the key is left as it is.
	 *
	 * @return void
	 */
	public function testNoKeyNoChange(): void {
		$this->assertSame(
			expected: ['id' => 'salesInvoices'],
			actual: (new CollectionDetailActionKey())->normalise(collection: ['id' => 'salesInvoices'])
		);
	}//end testNoKeyNoChange()
}//end class
