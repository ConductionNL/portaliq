<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Contribution\PublicDetailShape;
use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCA\Portaliq\Service\ReferenceLookup;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A provider that answers one reference at one postcode and records what it was asked.
 */
class RecordingLookupProvider {

	/**
	 * Every call, as [portal, reference, postcode, locale].
	 *
	 * @var array<int, array<int, string>>
	 */
	public array $asked = [];

	/**
	 * Whether to fail.
	 *
	 * @var bool
	 */
	public bool $fail = false;

	/**
	 * The answer for ZI-2026-0917 at 2999DA, with keys the lookup must drop.
	 *
	 * @param string $portal    The portal.
	 * @param string $reference The reference.
	 * @param string $postcode  The postcode.
	 * @param string $locale    The language.
	 *
	 * @return array<string, mixed>|null
	 */
	public function lookupByReference(string $portal, string $reference, string $postcode, string $locale): ?array {
		$this->asked[] = [$portal, $reference, $postcode, $locale];
		if ($this->fail === true) {
			throw new RuntimeException('down');
		}

		if ($reference !== 'ZI-2026-0917' || $postcode !== '2999DA') {
			return null;
		}

		return [
			'title'     => 'Warmtepomp Dijkweg 14',
			'facts'     => [['label' => 'Stand', 'value' => 'Inbedrijfstelling'], ['label' => 'Leeg']],
			'sections'  => [['heading' => 'Stappen', 'markdown' => '- Montage: klaar']],
			'documents' => [['label' => 'Factuur', 'href' => '/f/1']],
			'action'    => ['label' => 'Betalen', 'href' => '/pay'],
		];
	}
}

/**
 * The reference lookup checks the input, asks the app and keeps only title, facts and sections.
 *
 * @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-1
 */
class ReferenceLookupTest extends TestCase {

	/**
	 * The lookup over a provider.
	 *
	 * @param object|null $provider The provider the locator finds.
	 *
	 * @return ReferenceLookup
	 */
	private function lookup(?object $provider): ReferenceLookup {
		$locator = $this->createMock(PortalProviderLocatorInterface::class);
		$locator->method('locate')->willReturn($provider);
		return new ReferenceLookup($locator, new PublicDetailShape(), $this->createMock(LoggerInterface::class));
	}

	/**
	 * A match answers title, facts and sections, and nothing else.
	 *
	 * @return void
	 */
	public function testAMatchAnswersTitleFactsAndSectionsOnly(): void {
		$provider = new RecordingLookupProvider();
		$answer   = $this->lookup(provider: $provider)->answerFor('mijn-zuidwaard', 'planninq', ' zi-2026-0917 ', '2999 da', 'en');

		$this->assertSame('Warmtepomp Dijkweg 14', $answer['title']);
		$this->assertSame([['label' => 'Stand', 'value' => 'Inbedrijfstelling']], $answer['facts']);
		$this->assertSame('Stappen', $answer['sections'][0]['heading']);
		$this->assertArrayNotHasKey('documents', $answer);
		$this->assertArrayNotHasKey('action', $answer);
		$this->assertSame([['mijn-zuidwaard', 'ZI-2026-0917', '2999DA', 'en']], $provider->asked);
	}

	/**
	 * An answer with no title, facts or sections reads as no match.
	 *
	 * @return void
	 */
	public function testAnAnswerWithNothingToShowIsNoMatch(): void {
		$provider = new class {
			/**
			 * An answer holding only keys the lookup drops.
			 *
			 * @param string $portal    The portal.
			 * @param string $reference The reference.
			 * @param string $postcode  The postcode.
			 * @param string $locale    The language.
			 *
			 * @return array<string, mixed>
			 */
			public function lookupByReference(string $portal, string $reference, string $postcode, string $locale): array {
				return ['documents' => [['label' => 'Factuur', 'href' => '/f/1']], 'facts' => [], 'sections' => []];
			}
		};

		$this->assertNull($this->lookup(provider: $provider)->answerFor('p', 'planninq', 'ZI-2026-0917', '2999DA', 'nl'));
	}

	/**
	 * A wrong postcode reads as no match.
	 *
	 * @return void
	 */
	public function testAWrongPostcodeIsNoMatch(): void {
		$this->assertNull($this->lookup(provider: new RecordingLookupProvider())->answerFor('p', 'planninq', 'ZI-2026-0917', '2999DB', 'nl'));
	}

	/**
	 * Bad input never reaches the app.
	 *
	 * @return void
	 */
	public function testBadInputIsNotAsked(): void {
		$provider = new RecordingLookupProvider();
		$lookup   = $this->lookup(provider: $provider);
		$this->assertNull($lookup->answerFor('p', 'planninq', 'ZI-2026-0917', 'not a postcode', 'nl'));
		$this->assertNull($lookup->answerFor('p', 'planninq', 'ZI 2026', '2999DA', 'nl'));
		$this->assertNull($lookup->answerFor('p', 'planninq', str_repeat('A', 41), '2999DA', 'nl'));
		$this->assertNull($lookup->answerFor('p', '../x', 'ZI-2026-0917', '2999DA', 'nl'));
		$this->assertNull($lookup->answerFor('p', 'planninq', 'ZI-2026-0917', '0999DA', 'nl'));
		$this->assertSame([], $provider->asked);
	}

	/**
	 * Another language asks in Dutch.
	 *
	 * @return void
	 */
	public function testAnUnknownLanguageAsksInDutch(): void {
		$provider = new RecordingLookupProvider();
		$this->lookup(provider: $provider)->answerFor('p', 'planninq', 'ZI-2026-0917', '2999DA', 'de');
		$this->assertSame('nl', $provider->asked[0][3]);
	}

	/**
	 * An app without the method, no app, or a failing app answer nothing.
	 *
	 * @return void
	 */
	public function testNoMethodNoAppOrFailureAnswerNothing(): void {
		$this->assertNull($this->lookup(provider: new \stdClass())->answerFor('p', 'planninq', 'ZI-2026-0917', '2999DA', 'nl'));
		$this->assertNull($this->lookup(provider: null)->answerFor('p', 'planninq', 'ZI-2026-0917', '2999DA', 'nl'));
		$failing       = new RecordingLookupProvider();
		$failing->fail = true;
		$this->assertNull($this->lookup(provider: $failing)->answerFor('p', 'planninq', 'ZI-2026-0917', '2999DA', 'nl'));
	}

	/**
	 * Postcodes are normalised.
	 *
	 * @return void
	 */
	public function testPostcodeNormalises(): void {
		$this->assertSame('2999DA', ReferenceLookup::postcode(value: ' 2999 da '));
		$this->assertNull(ReferenceLookup::postcode(value: '2999'));
	}
}
