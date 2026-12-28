<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Contribution\ContributionLanguage;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Service\Intake\AccountRecordChoices;
use OCA\Portaliq\Service\Intake\PortalFormValidator;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\IL10N;
use OCP\L10N\IFactory;
use PHPUnit\Framework\TestCase;

/**
 * choices-from-the-accounts-own-records: a choice field that names a
 * contributed collection offers the rows that collection shows the signed-in
 * account, with a label, a second line and a status badge; nobody else's,
 * and nothing without a session (board zuidwaard/PtFault, Wilma Brands'
 * two installations).
 *
 * @covers \OCA\Portaliq\Service\Intake\AccountRecordChoices
 * @uses   \OCA\Portaliq\Kernel\Support\SessionTrust
 * @uses   \OCA\Portaliq\Service\Intake\RecordChoiceBadge
 * @uses   \OCA\Portaliq\Service\Intake\AccountRecordShape
 * @uses   \OCA\Portaliq\Service\Intake\PortalFieldLimits
 * @uses   \OCA\Portaliq\Service\Intake\DutchFormats
 * @uses   \OCA\Portaliq\Service\Intake\FileAnswer
 * @uses   \OCA\Portaliq\Service\Intake\FormValidationRun
 * @uses   \OCA\Portaliq\Service\Intake\LocationAnswer
 * @uses   \OCA\Portaliq\Service\Intake\PortalFieldChecks
 * @uses   \OCA\Portaliq\Service\Intake\PortalFormValidator
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenComparison
 * @uses   \OCA\Portaliq\Service\Intake\VisibleWhenLocal
 *
 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
 */
class AccountRecordChoicesTest extends TestCase {

	/** @var array<int, array<string, mixed>> The reads the reader received. */
	private array $reads = [];

	public function testTheFieldOffersTheAccountsOwnRecordsWithLabelLineAndBadge(): void {
		$render = $this->choices(rows: $this->rows())->filled(render: ['fields' => [$this->field()]], subject: $this->subject());

		$options = $render['fields'][0]['options'];
		$this->assertSame(
			[
				'value' => 'inst-solar',
				'label' => 'Zonnepanelen, 12 stuks 430 Wp',
				'description' => 'Dijkweg 14 · geplaatst 2024-06-12 · opbrengst dit jaar 4.620 kWh',
				'badge' => 'in gebruik',
				'badgeTone' => 'success',
			],
			$options[0]
		);
		$this->assertSame('Dijkweg 14 · in gebruik vanaf 2026-12-04', $options[1]['description']);
		$this->assertSame('in aanbouw', $options[1]['badge']);
		$this->assertArrayNotHasKey('referenceListEmpty', $render['fields'][0]);
	}

	public function testADateReadsInTheLanguageThePortalSpeaksToTheVisitor(): void {
		$language = $this->createMock(ContributionLanguage::class);
		$language->method('languageFor')->willReturn('nl');
		$dutch = $this->createMock(IL10N::class);
		$dutch->method('l')->willReturnCallback(static fn (string $type, $timestamp): string => 'nl:'.gmdate('j-n-Y', (int)$timestamp));
		$factory = $this->createMock(IFactory::class);
		$factory->expects($this->once())->method('get')->with('portaliq', 'nl')->willReturn($dutch);

		$base    = $this->choices(rows: $this->rows());
		$choices = new AccountRecordChoices(
			registry: (fn () => $this->registry)->call($base),
			reader: (fn () => $this->reader)->call($base),
			l10n: $this->createMock(IL10N::class),
			factory: $factory,
			language: $language
		);
		$render = $choices->filled(render: ['fields' => [$this->field()]], subject: $this->subject());

		$this->assertSame('Dijkweg 14 · geplaatst nl:12-6-2024 · opbrengst dit jaar 4.620 kWh', $render['fields'][0]['options'][0]['description']);
	}

	public function testTheReadIsTheCollectionsOwnScopedRead(): void {
		$this->choices(rows: $this->rows())->filled(render: ['fields' => [$this->field()]], subject: $this->subject());

		$this->assertCount(1, $this->reads);
		$this->assertSame('planninq', $this->reads[0]['register']);
		$this->assertSame('installation', $this->reads[0]['schema']);
		$this->assertSame('client', $this->reads[0]['scopeField']);
		$this->assertSame('clientRef', $this->reads[0]['scopeClaim']);
		$this->assertSame('planninq', $this->reads[0]['contributingApp']);
		$this->assertSame('sub-wilma', $this->reads[0]['subjectRef']);
	}

	public function testAPartWithAnEmptyFieldIsLeftOut(): void {
		$rows = $this->rows();
		unset($rows[0]['note']);
		$render = $this->choices(rows: $rows)->filled(render: ['fields' => [$this->field()]], subject: $this->subject());

		$this->assertSame('Dijkweg 14 · geplaatst 2024-06-12', $render['fields'][0]['options'][0]['description']);
	}

	public function testSomeoneElsesInstallationIsRefusedAndAnOwnOneTaken(): void {
		$render = $this->choices(rows: $this->rows())->filled(render: ['fields' => [$this->field()]], subject: $this->subject());
		$l10n   = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnArgument(0);
		$limits = new \OCA\Portaliq\Service\Intake\PortalFieldLimits(l10n: $l10n);

		$this->assertSame('Choose one of the options offered.', $limits->optionsError(field: $render['fields'][0], value: 'inst-of-the-neighbour'));
		$this->assertNull($limits->optionsError(field: $render['fields'][0], value: 'inst-heatpump'));
	}

	public function testWithoutASessionTheFieldOffersNothingAndTakesNothing(): void {
		$render = $this->choices(rows: $this->rows())->filled(render: ['fields' => [$this->field()]], subject: null);

		$this->assertSame([], $render['fields'][0]['options']);
		$this->assertTrue($render['fields'][0]['referenceListEmpty']);
		$this->assertSame([], $this->reads);
	}

	public function testACollectionTheAccountIsNotOfferedOffersNothing(): void {
		$field                           = $this->field();
		$field['options']['collection'] = 'someoneElsesInstallations';
		$render = $this->choices(rows: $this->rows())->filled(render: ['fields' => [$field]], subject: $this->subject());

		$this->assertSame([], $render['fields'][0]['options']);
		$this->assertSame([], $this->reads);
	}

	public function testAnotherAppsCollectionOfTheSameIdIsNotUsed(): void {
		$field                    = $this->field();
		$field['options']['app'] = 'shillinq';
		$render = $this->choices(rows: $this->rows())->filled(render: ['fields' => [$field]], subject: $this->subject());

		$this->assertSame([], $render['fields'][0]['options']);
	}

	public function testNoAppNamedTakesTheCollectionOfAnyApp(): void {
		$field = $this->field();
		unset($field['options']['app']);
		$render = $this->choices(rows: $this->rows())->filled(render: ['fields' => [$field]], subject: $this->subject());

		$this->assertCount(2, $render['fields'][0]['options']);
		$this->assertSame('planninq', $this->reads[0]['contributingApp']);
	}

	public function testAnAnonymousCollectionOfTheSameIdIsSkippedForTheNextOne(): void {
		$collection = ['id' => 'clientInstallations', 'register' => 'planninq', 'schema' => 'installation', 'scopeField' => 'client', 'scopeClaim' => 'clientRef'];
		$registry   = $this->createMock(PortalContributionRegistryInterface::class);
		$registry->method('aggregateFor')->willReturn(
			['contributions' => [['app' => 'planninq', 'collections' => [['anonymous' => true, 'register' => 'public'] + $collection, $collection]]]]
		);
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->expects($this->once())->method('readCollection')->with('planninq')->willReturn($this->rows());

		$choices = new AccountRecordChoices(registry: $registry, reader: $reader, l10n: $this->createMock(IL10N::class));
		$render  = $choices->filled(render: ['fields' => [$this->field()]], subject: $this->subject());

		$this->assertCount(2, $render['fields'][0]['options']);
	}

	public function testOtherFieldsAreLeftAlone(): void {
		$plain  = ['name' => 'since', 'type' => 'select', 'options' => ['vandaag', 'gisteren']];
		$render = $this->choices(rows: $this->rows())->filled(render: ['fields' => [$plain]], subject: $this->subject());

		$this->assertSame($plain, $render['fields'][0]);
	}

	public function testARenderWithoutFieldsIsReturnedAsItIs(): void {
		$render = ['title' => 'Storing melden', 'fields' => 'none'];

		$this->assertSame($render, $this->choices(rows: $this->rows())->filled(render: $render, subject: $this->subject()));
		$this->assertSame(['title' => 'x'], $this->choices(rows: $this->rows())->filled(render: ['title' => 'x'], subject: $this->subject()));
		$this->assertSame([], $this->reads);
	}

	public function testAFailingReadOffersNothingAndTakesNothing(): void {
		$registry = $this->createMock(PortalContributionRegistryInterface::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => [['app' => 'planninq', 'collections' => [['id' => 'clientInstallations', 'register' => 'planninq', 'schema' => 'installation']]]]]);
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->expects($this->once())->method('readCollection')->willThrowException(new \RuntimeException('down'));

		$choices = new AccountRecordChoices(registry: $registry, reader: $reader, l10n: $this->createMock(IL10N::class));
		$render  = $choices->filled(render: ['fields' => [$this->field()]], subject: $this->subject());

		$this->assertSame([], $render['fields'][0]['options']);
		$this->assertTrue($render['fields'][0]['referenceListEmpty']);
	}

	public function testACollectionAskingMoreTrustThanTheSessionHasOffersNothing(): void {
		$registry = $this->createMock(PortalContributionRegistryInterface::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => [['app' => 'planninq', 'collections' => [['id' => 'clientInstallations', 'register' => 'planninq', 'schema' => 'installation', 'minTrust' => 'high']]]]]);
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->expects($this->never())->method('readCollection');

		$choices = new AccountRecordChoices(registry: $registry, reader: $reader, l10n: $this->createMock(IL10N::class));
		$render  = $choices->filled(render: ['fields' => [$this->field()]], subject: $this->subject());

		$this->assertSame([], $render['fields'][0]['options']);
		$this->assertTrue($render['fields'][0]['referenceListEmpty']);
	}

	public function testARowWithoutAnIdIsLeftOutAndAnEmptyLabelFallsBackToTheId(): void {
		$rows = [
			['title' => 'Geen id', 'status' => 'in_use'],
			['uuid' => 'inst-boiler', 'title' => '', 'address' => 'Dijkweg 14', 'installedOn' => '', 'status' => 'retired'],
		];
		$render = $this->choices(rows: $rows)->filled(render: ['fields' => [$this->field()]], subject: $this->subject());

		$this->assertSame([['value' => 'inst-boiler', 'label' => 'inst-boiler', 'description' => 'Dijkweg 14']], $render['fields'][0]['options']);
	}

	/**
	 * Scenario "Someone else's installation": a submit naming an installation
	 * that is not one of the account's own is refused on the server with
	 * "Choose one of the options offered.", so nothing is written; the
	 * account's own installation passes.
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public function testASubmitNamingSomeoneElsesInstallationIsRefused(): void {
		$render = $this->choices(rows: $this->rows())->filled(render: ['fields' => [$this->field()]], subject: $this->subject());

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text): string => $text);
		$validator = new PortalFormValidator($l10n);

		$foreign = $validator->validate(fields: $render['fields'], answers: ['installation' => 'inst-of-a-neighbour']);
		$this->assertFalse($foreign['valid']);
		$this->assertSame(['installation' => 'Choose one of the options offered.'], $foreign['errors']);

		$own = $validator->validate(fields: $render['fields'], answers: ['installation' => 'inst-solar']);
		$this->assertTrue($own['valid']);
	}

	private function choices(array $rows): AccountRecordChoices {
		$registry = $this->createMock(PortalContributionRegistryInterface::class);
		$registry->method('aggregateFor')->willReturn(
			[
				'contributions' => [
					[
						'app' => 'planninq',
						'collections' => [
							['id' => 'clientInstallations', 'register' => 'planninq', 'schema' => 'installation', 'scopeField' => 'client', 'scopeClaim' => 'clientRef', 'fields' => ['title', 'address', 'status']],
						],
					],
				],
			]
		);

		$reads  = &$this->reads;
		$reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$reader->method('readCollection')->willReturnCallback(
			static function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation = '', int $limit = 200, string $scopeClaim = '', string $contributingApp = '') use (&$reads, $rows): array {
				$reads[] = compact('register', 'schema', 'scopeField', 'subjectRef', 'scopeClaim', 'contributingApp');
				return $rows;
			}
		);

		// The date in the visitor's language is IL10N's; here it stays ISO.
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('l')->willReturnCallback(static fn (string $type, $timestamp): string => gmdate('Y-m-d', (int)$timestamp));

		return new AccountRecordChoices(registry: $registry, reader: $reader, l10n: $l10n);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function subject(): array {
		return ['subjectRef' => 'sub-wilma', 'audience' => 'customer', 'organisation' => 'zuidwaard', 'trust' => 'low'];
	}

	/**
	 * @return array<string, mixed>
	 */
	private function field(): array {
		return [
			'name' => 'installation',
			'label' => 'Om welke installatie gaat het?',
			'type' => 'select',
			'display' => 'cards',
			'options' => [
				'collection' => 'clientInstallations',
				'app' => 'planninq',
				'label' => '{title}',
				'description' => '{address} · geplaatst {installedOn} · {note}',
				'descriptions' => ['installing' => '{address} · in gebruik vanaf {inServiceFrom}'],
				'badge' => 'status',
				'badgeLabels' => ['in_use' => 'in gebruik', 'installing' => 'in aanbouw'],
				'badgeTones' => ['in_use' => 'success', 'installing' => 'warning'],
			],
		];
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function rows(): array {
		return [
			['id' => 'inst-solar', 'title' => 'Zonnepanelen, 12 stuks 430 Wp', 'address' => 'Dijkweg 14', 'status' => 'in_use', 'installedOn' => '2024-06-12', 'note' => 'opbrengst dit jaar 4.620 kWh'],
			['id' => 'inst-heatpump', 'title' => 'Warmtepomp Thermoflux 8 kW, buffervat 200 l', 'address' => 'Dijkweg 14', 'status' => 'installing', 'inServiceFrom' => '2026-12-04'],
		];
	}
}
