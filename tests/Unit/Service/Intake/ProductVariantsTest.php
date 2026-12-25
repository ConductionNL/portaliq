<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\ProductVariants;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * A product's variants from the portal's catalogue, and the price of a chosen one.
 *
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
 */
#[CoversClass(ProductVariants::class)]
class ProductVariantsTest extends TestCase {
	private const FIELD = ['name' => 'soort', 'type' => 'productVariant', 'product' => 'parkeervergunning'];

	private const OTHER = [['id' => 'x', 'name' => 'X', 'price' => '1']];

	/**
	 * The catalogue rows: the parking permit on portal zuid, beside the same
	 * route on another portal and as a draft.
	 *
	 * @return array<int, mixed>
	 */
	private static function rows(): array {
		return [
			'junk',
			['uuid' => 'u-1', 'route' => 'parkeervergunning', 'portal' => 'other', 'status' => 'published', 'variants' => self::OTHER],
			['uuid' => 'u-2', 'route' => 'parkeervergunning', 'portal' => 'zuid', 'status' => 'draft', 'variants' => self::OTHER],
			[
				'uuid' => 'u-3',
				'route' => 'parkeervergunning',
				'portal' => 'zuid',
				'status' => 'published',
				'variants' => [
					['id' => 'first-car', 'name' => 'Eerste auto', 'price' => 62.4, 'per' => 'per jaar', 'description' => 'Voor uw eerste auto.'],
					['id' => 'second-car', 'name' => 'Tweede auto', 'price' => '124.80', 'currency' => 'eur', 'per' => 'per jaar'],
					['id' => 'first-car', 'name' => 'Duplicate', 'price' => '1'],
					['id' => 'free', 'name' => 'Gratis', 'price' => '0'],
					['id' => 'odd', 'name' => 'Odd', 'price' => '1.234'],
					['name' => 'No id', 'price' => '5'],
					['id' => 'usd', 'name' => 'Dollars', 'price' => '5', 'currency' => 'US'],
				],
			],
		];
	}//end rows()

	/**
	 * The service over the catalogue rows.
	 *
	 * @return ProductVariants
	 */
	private function variants(): ProductVariants {
		$reader = $this->createMock(originalClassName: ScopedCollectionReaderInterface::class);
		$reader->expects(matcher: $this->any())->method(constraint: 'readCollection')->willReturn(value: self::rows());

		return new ProductVariants(reader: $reader);
	}//end variants()

	/**
	 * Only the named product on the asked portal counts, published; unusable variants are left out.
	 *
	 * @return void
	 */
	public function testVariantsOfThePublishedProductOnThePortal(): void {
		$service  = $this->variants();
		$variants = $service->variantsOf(portal: 'zuid', product: 'parkeervergunning');

		$this->assertSame(expected: ['first-car', 'second-car'], actual: array_column(array: $variants, column_key: 'id'));
		$this->assertSame(expected: '62.40', actual: $variants[0]['amount']);
		$this->assertSame(expected: 'EUR', actual: $variants[1]['currency']);
		$this->assertSame(expected: $variants, actual: $service->variantsOf(portal: 'zuid', product: 'u-3'));
		$this->assertSame(expected: [], actual: $service->variantsOf(portal: 'zuid', product: 'u-1'));
		$this->assertSame(expected: [], actual: $service->variantsOf(portal: '', product: 'parkeervergunning'));
		$this->assertSame(expected: [], actual: $service->variantsOf(portal: 'zuid', product: ' '));
		$this->assertSame(expected: [], actual: ProductVariants::normalise(value: ['id' => 'a']));
		$this->assertSame(expected: [], actual: ProductVariants::normalise(value: 'nope'));
	}//end testVariantsOfThePublishedProductOnThePortal()

	/**
	 * The catalogue is read from opencatalogi's register 'publication'
	 * (lib/Settings/publication_register.json), never a register named
	 * after the app, which no opencatalogi release ships.
	 *
	 * @return void
	 */
	public function testTheCatalogueIsReadFromOpencatalogisPublicationRegister(): void {
		$reader = $this->createMock(originalClassName: ScopedCollectionReaderInterface::class);
		$reader->expects(matcher: $this->once())->method(constraint: 'readCollection')->with(
			$this->identicalTo(value: 'publication'),
			$this->identicalTo(value: 'publication'),
		)->willReturn(value: self::rows());

		(new ProductVariants(reader: $reader))->variantsOf(portal: 'zuid', product: 'parkeervergunning');
	}//end testTheCatalogueIsReadFromOpencatalogisPublicationRegister()

	/**
	 * An unreadable catalogue offers nothing.
	 *
	 * @return void
	 */
	public function testAnUnreadableCatalogueOffersNothing(): void {
		$reader = $this->createMock(originalClassName: ScopedCollectionReaderInterface::class);
		$reader->expects(matcher: $this->any())->method(constraint: 'readCollection')->willThrowException(exception: new RuntimeException(message: 'down'));

		$this->assertSame(expected: [], actual: (new ProductVariants(reader: $reader))->optionsOf(portal: 'zuid', product: 'parkeervergunning'));
	}//end testAnUnreadableCatalogueOffersNothing()

	/**
	 * The options carry the id as value and the price as the board writes it.
	 *
	 * @return void
	 */
	public function testOptionsNameThePriceAsTheBoardWritesIt(): void {
		$options = $this->variants()->optionsOf(portal: 'zuid', product: 'parkeervergunning');

		$first = ['value' => 'first-car', 'label' => 'Eerste auto, € 62,40 per jaar', 'description' => 'Voor uw eerste auto.'];
		$this->assertSame(expected: $first, actual: $options[0]);
		$this->assertSame(expected: 'Tweede auto, € 124,80 per jaar', actual: $options[1]['label']);
		$this->assertSame(expected: 'USD 1.250,00', actual: ProductVariants::priceText(variant: ['amount' => '1250.00', 'currency' => 'USD', 'per' => '']));
	}//end testOptionsNameThePriceAsTheBoardWritesIt()

	/**
	 * The chosen variant's price is read from the stored answer under the
	 * binding's rename; no field leaves the case type's fee; an unknown or
	 * missing choice prices nothing.
	 *
	 * @return void
	 */
	public function testTheFeeOfTheChosenVariant(): void {
		$binding  = ['portal' => 'zuid', 'destination' => ['fields' => ['soort' => 'permitKind']]];
		$service  = $this->variants();
		$form     = ['fields' => ['junk', self::FIELD]];
		$second   = ['applies' => true, 'fee' => ['amount' => '124.80', 'currency' => 'EUR', 'description' => 'Tweede auto']];
		$none     = ['applies' => false, 'fee' => null];
		$unpriced = ['applies' => true, 'fee' => null];

		$chosen = ['permitKind' => 'second-car', 'soort' => 'first-car'];
		$this->assertSame(expected: $second, actual: $service->feeFor(form: $form, binding: $binding, object: $chosen));
		$this->assertSame(expected: $none, actual: $service->feeFor(form: ['fields' => [['name' => 'soort']]], binding: $binding, object: []));
		$this->assertSame(expected: $none, actual: $service->feeFor(form: null, binding: $binding, object: []));
		$this->assertSame(expected: $unpriced, actual: $service->feeFor(form: $form, binding: $binding, object: ['permitKind' => 'free']));
		$this->assertSame(expected: $unpriced, actual: $service->feeFor(form: $form, binding: $binding, object: []));

		$ownForm = ['fields' => [self::FIELD + ['property' => 'kind']]];
		$own     = $service->feeFor(form: $ownForm, binding: ['portal' => 'zuid'], object: ['kind' => 'first-car']);
		$plain = $service->feeFor(form: $form, binding: ['portal' => 'zuid'], object: ['soort' => 'first-car']);
		$this->assertSame(expected: '62.40', actual: $own['fee']['amount']);
		$this->assertSame(expected: '62.40', actual: $plain['fee']['amount']);
	}//end testTheFeeOfTheChosenVariant()

	/**
	 * An entry that is no list is left out, and so is one whose fields are
	 * not text or numbers; a numeric price is read as written.
	 *
	 * @return void
	 */
	public function testNormaliseSkipsNonListsAndNonTextFields(): void {
		$this->assertSame(
			expected: [['id' => 'a', 'name' => 'A', 'amount' => '12.50', 'currency' => 'EUR', 'per' => '', 'description' => '']],
			actual: ProductVariants::normalise(value: ['junk', ['id' => 'b', 'name' => ['B'], 'price' => '5'], ['id' => 'a', 'name' => 'A', 'price' => 12.5, 'description' => null]])
		);
	}//end testNormaliseSkipsNonListsAndNonTextFields()
}//end class
