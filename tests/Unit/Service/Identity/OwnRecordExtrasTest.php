<?php

/**
 * Tests for OwnRecordExtras: the family and contact parts of a resident's
 * own details (board frankendesk/PtMyData).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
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

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\OwnRecordExtras;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Identity\OwnRecordExtras
 *
 * @spec openspec/specs/registered-details/spec.md#requirement-a-residents-own-record-may-be-drawn-as-the-record-page-req-ird-007
 */
class OwnRecordExtrasTest extends TestCase {

	private const BRP = 'OCA\\OpenRegister\\Service\\Integration\\Providers\\BrpPersonProvider';

	/**
	 * What lookupFamily was asked.
	 *
	 * @var array<int, mixed>
	 */
	private array $asked = [];

	public function testTheFamilyIsNameRelationAndBirthYearOnly(): void {
		$extras = $this->extras(answer: [
			'results' => [
				['reference' => 'abc', 'name' => 'Ava Lindqvist', 'relation' => 'child', 'birthYear' => 2014, 'sameAddress' => true],
				['reference' => 'def', 'name' => ' ', 'relation' => 'partner', 'birthYear' => 1986, 'sameAddress' => false],
			],
			'total' => 2,
		]);

		$family = $extras->family(bsn: '999903731');

		$this->assertSame([['name' => 'Ava Lindqvist', 'relation' => 'child', 'birthYear' => 2014]], $family);
		$this->assertSame(['999903731', ['partner', 'child'], false], $this->asked);
	}//end testTheFamilyIsNameRelationAndBirthYearOnly()

	public function testAnUnavailableSourceOrNoProviderGivesNoFamily(): void {
		$this->assertSame([], $this->extras(answer: ['unavailable' => true, 'cause' => 'down', 'results' => []])->family(bsn: '999903731'));

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('no openregister'));
		$this->assertSame([], (new OwnRecordExtras(container: $container))->family(bsn: '999903731'));
	}//end testAnUnavailableSourceOrNoProviderGivesNoFamily()

	/**
	 * A provider without lookupFamily (an older OpenRegister) gives no family.
	 *
	 * @return void
	 */
	public function testAProviderWithoutAFamilyLookupGivesNoFamily(): void {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn(new \stdClass());

		$this->assertSame([], (new OwnRecordExtras(container: $container))->family(bsn: '999903731'));
	}//end testAProviderWithoutAFamilyLookupGivesNoFamily()

	public function testTheContactIsThePreferredConfirmedAddressOfEachKind(): void {
		$extras  = $this->extras(answer: []);
		$contact = $extras->contact(account: [
			'email'            => 'old@voorbeeld.example',
			'messageLanguage'  => 'nl',
			'contactAddresses' => [
				['kind' => 'email', 'value' => 'unconfirmed@voorbeeld.example', 'confirmed' => false, 'preferred' => true],
				['kind' => 'email', 'value' => 'noor@voorbeeld.example', 'confirmed' => true, 'preferred' => true],
				['kind' => 'phone', 'value' => '06 0000 0000', 'confirmed' => true, 'preferred' => false],
			],
		]);

		$this->assertSame(['email' => 'noor@voorbeeld.example', 'phone' => '06 0000 0000', 'language' => 'nl'], $contact);
	}//end testTheContactIsThePreferredConfirmedAddressOfEachKind()

	public function testWithoutContactAddressesTheAccountsOwnEmailIsUsed(): void {
		$contact = $this->extras(answer: [])->contact(account: ['signInAddress' => 'noor@voorbeeld.example']);

		$this->assertSame(['email' => 'noor@voorbeeld.example', 'phone' => '', 'language' => ''], $contact);
	}//end testWithoutContactAddressesTheAccountsOwnEmailIsUsed()

	/**
	 * The extras over a provider whose lookupFamily answers one thing.
	 *
	 * @param array<string, mixed> $answer The answer.
	 *
	 * @return OwnRecordExtras
	 */
	private function extras(array $answer): OwnRecordExtras {
		$test     = $this;
		$provider = new class($answer, $test) {
			/**
			 * @param array<string, mixed> $answer The answer.
			 * @param OwnRecordExtrasTest  $test   The test, which keeps what was asked.
			 */
			public function __construct(private array $answer, private OwnRecordExtrasTest $test) {
			}

			/**
			 * @param string            $bsn       The BSN.
			 * @param array<int,string> $relations The relations.
			 * @param bool              $same      Same address only.
			 *
			 * @return array<string, mixed>
			 */
			public function lookupFamily(string $bsn, array $relations, bool $same): array {
				$this->test->record([$bsn, $relations, $same]);
				return $this->answer;
			}
		};

		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(static fn (string $id) => $id === self::BRP ? $provider : throw new RuntimeException($id));

		return new OwnRecordExtras(container: $container);
	}//end extras()

	/**
	 * Keep what lookupFamily was asked.
	 *
	 * @param array<int, mixed> $asked The arguments.
	 *
	 * @return void
	 */
	public function record(array $asked): void {
		$this->asked = $asked;
	}//end record()
}//end class
