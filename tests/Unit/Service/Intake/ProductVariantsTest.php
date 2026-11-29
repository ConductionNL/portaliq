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
 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t06
 */
#[CoversClass(ProductVariants::class)]
class ProductVariantsTest extends TestCase {
	private const FIELD = ['name' => 'soort', 'type' => 'productVariant', 'product' => 'parkeervergunning'];

	/**
	 * The service over a catalogue holding the parking permit on portal zuid.
	 *
	 * @param array<int, mixed>|null $rows The catalogue rows, the default set when null.
	 *
	 * @return ProductVariants
	 */
	private function variants(?array $rows = null): ProductVariants {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturn($rows ?? [
			'junk',
			['uuid' => 'u-1', 'route' => 'parkeervergunning', 'portal' => 'other', 'status' => 'published', 'variants' => [['id' => 'x', 'name' => 'X', 'price' => '1']]],
			['uuid' => 'u-2', 'route' => 'parkeervergunning', 'portal' => 'zuid', 'status' => 'draft', 'variants' => [['id' => 'x', 'name' => 'X', 'price' => '1']]],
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
		]);

		return new ProductVariants(reader: $reader);
	}//end variants()

	/**
	 * Only the named product on the asked portal counts, published; unusable variants are left out.
	 *
	 * @return void
	 */
	public function testVariantsOfThePublishedProductOnThePortal(): void {
		$variants = $this->variants()->variantsOf('zuid', 'parkeervergunning');

		$this->assertSame(['first-car', 'second-car'], array_column($variants, 'id'));
		$this->assertSame('62.40', $variants[0]['amount']);
		$this->assertSame('EUR', $variants[1]['currency']);
		$this->assertSame($variants, $this->variants()->variantsOf('zuid', 'u-3'));
		$this->assertSame([], $this->variants()->variantsOf('zuid', 'u-1'));
		$this->assertSame([], $this->variants()->variantsOf('', 'parkeervergunning'));
		$this->assertSame([], $this->variants()->variantsOf('zuid', ' '));
		$this->assertSame([], ProductVariants::normalise(['id' => 'a']));
		$this->assertSame([], ProductVariants::normalise('nope'));
	}//end testVariantsOfThePublishedProductOnThePortal()

	/**
	 * An unreadable catalogue offers nothing.
	 *
	 * @return void
	 */
	public function testAnUnreadableCatalogueOffersNothing(): void {
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willThrowException(new RuntimeException('down'));

		$this->assertSame([], (new ProductVariants(reader: $reader))->optionsOf('zuid', 'parkeervergunning'));
	}//end testAnUnreadableCatalogueOffersNothing()

	/**
	 * The options carry the id as value and the price as the board writes it.
	 *
	 * @return void
	 */
	public function testOptionsNameThePriceAsTheBoardWritesIt(): void {
		$options = $this->variants()->optionsOf('zuid', 'parkeervergunning');

		$this->assertSame(['value' => 'first-car', 'label' => 'Eerste auto, € 62,40 per jaar', 'description' => 'Voor uw eerste auto.'], $options[0]);
		$this->assertSame('Tweede auto, € 124,80 per jaar', $options[1]['label']);
		$this->assertSame('USD 1.250,00', ProductVariants::priceText(['amount' => '1250.00', 'currency' => 'USD', 'per' => '']));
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
		$variants = $this->variants();

		$this->assertSame(
			['applies' => true, 'fee' => ['amount' => '124.80', 'currency' => 'EUR', 'description' => 'Tweede auto']],
			$variants->feeFor(['fields' => ['junk', self::FIELD]], $binding, ['permitKind' => 'second-car', 'soort' => 'first-car'])
		);
		$this->assertSame(['applies' => false, 'fee' => null], $variants->feeFor(['fields' => [['name' => 'soort']]], $binding, []));
		$this->assertSame(['applies' => false, 'fee' => null], $variants->feeFor(null, $binding, []));
		$this->assertSame(['applies' => true, 'fee' => null], $variants->feeFor(['fields' => [self::FIELD]], $binding, ['permitKind' => 'free']));
		$this->assertSame(['applies' => true, 'fee' => null], $variants->feeFor(['fields' => [self::FIELD]], $binding, []));

		$own = $variants->feeFor(['fields' => [self::FIELD + ['property' => 'kind']]], ['portal' => 'zuid'], ['kind' => 'first-car']);
		$this->assertSame('62.40', $own['fee']['amount']);
		$plain = $variants->feeFor(['fields' => [self::FIELD]], ['portal' => 'zuid'], ['soort' => 'first-car']);
		$this->assertSame('62.40', $plain['fee']['amount']);
	}//end testTheFeeOfTheChosenVariant()
}//end class
