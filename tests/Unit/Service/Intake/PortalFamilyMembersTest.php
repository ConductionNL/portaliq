<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Service\Intake\DutchFormats;
use OCA\Portaliq\Service\Intake\PortalFamilyMembers;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * data-lookups-and-checks-in-forms T04: partner and children come from the
 * BRP for a DigiD session only, on the same address when asked, and a
 * reference the BRP does not back is forged.
 *
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t04
 */
class PortalFamilyMembersTest extends TestCase {

	private function home(): array {
		return ['verblijfadres' => ['postcode' => '1234 AB', 'huisnummer' => '12']];
	}//end home()

	private function record(): array {
		return [
			'verblijfplaats' => $this->home(),
			'partners' => [
				['naam' => ['volledigeNaam' => 'Henk de Vries'], 'geboorte' => ['datum' => ['datum' => '1983-04-12']], 'verblijfplaats' => $this->home(), 'burgerservicenummer' => '999993653'],
			],
			'kinderen' => [
				['naam' => ['volledigeNaam' => 'Sanne de Vries'], 'geboorte' => ['datum' => ['datum' => '2012-06-01']], 'verblijfplaats' => $this->home()],
				['naam' => ['volledigeNaam' => 'Daan de Vries'], 'geboorte' => ['datum' => ['datum' => '2008-02-01']], 'verblijfplaats' => ['verblijfadres' => ['postcode' => '9999 ZZ', 'huisnummer' => '1']]],
				['naam' => ['volledigeNaam' => 'Zonder adres'], 'geboorte' => ['datum' => ['datum' => '2015-02-01']]],
			],
		];
	}//end record()

	private function members(?array $account = ['identityType' => 'digid', 'identityRef' => '111222333'], ?array $answer = null, ?object &$provider = null): PortalFamilyMembers {
		$accounts = $this->getMockBuilder(PortalAccountLookup::class)->disableOriginalConstructor()->onlyMethods(['bySubjectRef'])->getMock();
		$accounts->method('bySubjectRef')->willReturn($account);
		$provider = new class($answer ?? ['results' => [$this->record()]]) {
			public array $asked = [];

			public function __construct(private array $answer) {
			}

			public function lookupByBsn(string $bsn): array {
				$this->asked[] = $bsn;

				return $this->answer;
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($provider);

		return new PortalFamilyMembers($accounts, $container, new DutchFormats(), $this->createMock(LoggerInterface::class));
	}//end members()

	public function testOnlyMembersOnTheSameAddressComeBackWithTheMinimalFields(): void {
		$list = $this->members(provider: $provider)->forSubject('sub-1');

		$this->assertSame(['Henk de Vries', 'Sanne de Vries'], array_column($list, 'name'));
		$this->assertSame(['partner', 'child'], array_column($list, 'relation'));
		$this->assertSame(['1983', '2012'], array_column($list, 'birthYear'));
		$this->assertSame(['ref', 'name', 'relation', 'birthYear'], array_keys($list[0]));
		$this->assertStringNotContainsString('999993653', json_encode($list));
		$this->assertSame(['111222333'], $provider->asked, 'the BSN comes from the account');
	}//end testOnlyMembersOnTheSameAddressComeBackWithTheMinimalFields()

	public function testAllMembersComeBackWhenTheAddressIsNotRequired(): void {
		$this->assertCount(4, $this->members()->allForSubject('sub-1'));
	}//end testAllMembersComeBackWhenTheAddressIsNotRequired()

	public function testWhatIsNotADigidSessionWithABsnGetsNothing(): void {
		foreach ([null, ['identityType' => 'eherkenning', 'identityRef' => '12345678'], ['identityType' => 'digid', 'identityRef' => '111222334']] as $account) {
			$this->assertNull($this->members(account: $account, provider: $provider)->forSubject('sub-1'));
			$this->assertSame([], $provider->asked);
		}

		$this->assertNull($this->members()->forSubject(''));
	}//end testWhatIsNotADigidSessionWithABsnGetsNothing()

	public function testABrpThatCannotBeAskedAnswersNull(): void {
		$this->assertNull($this->members(answer: ['unavailable' => true, 'cause' => 'down'])->forSubject('sub-1'));
		$this->assertNull($this->members(answer: ['results' => []])->forSubject('sub-1'));
	}//end testABrpThatCannotBeAskedAnswersNull()

	public function testAForgedReferenceIsNamedAndARealOneIsNot(): void {
		$members = $this->members();
		$real = $members->forSubject('sub-1')[0]['ref'];

		$this->assertSame([], $members->forged('sub-1', [$real]));
		$this->assertSame(['child-aaaaaaaaaaaaaaaaaaaa'], $members->forged('sub-1', [$real, 'child-aaaaaaaaaaaaaaaaaaaa']));
		$this->assertNotSame([], $members->forged('sub-2', [$real]), 'a reference is bound to the session it was issued to');
	}//end testAForgedReferenceIsNamedAndARealOneIsNot()

	public function testWhenTheBrpIsDownEveryReferenceIsForged(): void {
		$down = $this->members(answer: ['unavailable' => true]);

		$this->assertSame(['partner-aaaaaaaaaaaaaaaaaaaa'], $down->forged('sub-1', ['partner-aaaaaaaaaaaaaaaaaaaa']));
	}//end testWhenTheBrpIsDownEveryReferenceIsForged()
	/**
	 * The service over a provider that offers OpenRegister's family lookup.
	 *
	 * @param array<string, mixed> $answer   What lookupFamily answers.
	 * @param object|null          $provider The provider, for its calls.
	 *
	 * @return PortalFamilyMembers
	 */
	private function withFamilyLookup(array $answer, ?object &$provider = null): PortalFamilyMembers {
		$accounts = $this->getMockBuilder(className: PortalAccountLookup::class)
			->disableOriginalConstructor()
			->onlyMethods(methods: ['bySubjectRef'])
			->getMock();
		$accounts->method('bySubjectRef')->willReturn(['identityType' => 'digid', 'identityRef' => '111222333']);
		$provider = new class($answer) {
			/**
			 * The calls the lookup received.
			 *
			 * @var array<int, array<int, mixed>>
			 */
			public array $asked = [];

			/**
			 * Constructor.
			 *
			 * @param array<string, mixed> $answer What every lookup answers.
			 */
			public function __construct(private array $answer) {
			}

			/**
			 * The family lookup.
			 *
			 * @param string   $bsn             The BSN.
			 * @param string[] $relations       The relations asked for.
			 * @param bool     $sameAddressOnly Only relatives at the same address.
			 *
			 * @return array<string, mixed>
			 */
			public function lookupFamily(string $bsn, array $relations, bool $sameAddressOnly): array {
				$this->asked[] = [$bsn, $relations, $sameAddressOnly];

				return $this->answer;
			}

			/**
			 * The person lookup, which must not be asked.
			 *
			 * @param string $bsn The BSN.
			 *
			 * @return array<string, mixed>
			 */
			public function lookupByBsn(string $bsn): array {
				throw new \LogicException('the person lookup is not asked when the family lookup is there');
			}
		};
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturn($provider);

		return new PortalFamilyMembers(
			accounts: $accounts,
			container: $container,
			formats: new DutchFormats(),
			logger: $this->createMock(originalClassName: LoggerInterface::class)
		);
	}//end withFamilyLookup()

	/**
	 * OpenRegister's family lookup is used when it is there: its minimised
	 * answer becomes the form's list, the address filter is passed through,
	 * and the reference stays bound to the session.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 *
	 * @return void
	 */
	public function testTheFamilyLookupIsUsedWhenOpenRegisterOffersIt(): void {
		$answer  = ['results' => [
			['reference' => 'a1b2c3d4e5f6a7b8a1b2c3d4e5f6a7b8', 'name' => 'Henk de Vries', 'relation' => 'partner', 'birthYear' => 1983],
			['reference' => 'b1b2c3d4e5f6a7b8a1b2c3d4e5f6a7b8', 'name' => 'Noor de Vries', 'relation' => 'child', 'birthYear' => 2015, 'sameAddress' => true],
			['reference' => '', 'name' => 'Zonder referentie', 'relation' => 'child'],
			['reference' => 'c1b2c3d4e5f6a7b8a1b2c3d4e5f6a7b8', 'name' => 'Oom', 'relation' => 'uncle'],
		]];
		$members = $this->withFamilyLookup(answer: $answer, provider: $provider);

		$list = $members->forSubject(subjectRef: 'sub-1');
		$this->assertSame(expected: ['Henk de Vries', 'Noor de Vries'], actual: array_column($list, 'name'));
		$this->assertSame(expected: ['partner', 'child'], actual: array_column($list, 'relation'));
		$this->assertSame(expected: ['1983', '2015'], actual: array_column($list, 'birthYear'));
		$this->assertSame(expected: ['ref', 'name', 'relation', 'birthYear'], actual: array_keys($list[0]));
		$this->assertMatchesRegularExpression(pattern: '/^partner-[0-9a-f]{20}$/', string: $list[0]['ref']);
		$this->assertSame(
			expected: [['111222333', ['partner', 'child'], true]],
			actual: $provider->asked,
			message: 'the BSN comes from the account'
		);

		$members->allForSubject(subjectRef: 'sub-1');
		$this->assertFalse(condition: $provider->asked[1][2], message: 'all members: no address filter');

		// The reference holds for this session and is refused on another.
		$this->assertSame(expected: [], actual: $members->forged(subjectRef: 'sub-1', refs: [$list[0]['ref']]));
		$this->assertSame(expected: [$list[0]['ref']], actual: $members->forged(subjectRef: 'sub-2', refs: [$list[0]['ref']]));
	}//end testTheFamilyLookupIsUsedWhenOpenRegisterOffersIt()

	/**
	 * A family lookup that cannot ask its source answers null, and every
	 * chosen reference is then refused.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 *
	 * @return void
	 */
	public function testAFamilyLookupThatIsDownAnswersNull(): void {
		$down = $this->withFamilyLookup(answer: ['unavailable' => true, 'cause' => 'openconnector-down', 'results' => [], 'total' => 0]);

		$this->assertNull(actual: $down->forSubject(subjectRef: 'sub-1'));
		$this->assertSame(expected: ['child-aaaaaaaaaaaaaaaaaaaa'], actual: $down->forged(subjectRef: 'sub-1', refs: ['child-aaaaaaaaaaaaaaaaaaaa']));
		$this->assertSame(expected: [], actual: $this->withFamilyLookup(answer: ['results' => []])->forSubject(subjectRef: 'sub-1'));
	}//end testAFamilyLookupThatIsDownAnswersNull()

	/**
	 * A family lookup that throws reads as an upstream service that is down.
	 *
	 * @return void
	 */
	public function testAFamilyLookupThatThrowsIsLoggedAsUpstreamDown(): void {
		$accounts = $this->getMockBuilder(className: PortalAccountLookup::class)
			->disableOriginalConstructor()
			->onlyMethods(methods: ['bySubjectRef'])
			->getMock();
		$accounts->method('bySubjectRef')->willReturn(['identityType' => 'digid', 'identityRef' => '111222333']);
		$provider = new class {
			/**
			 * The family lookup, failing.
			 *
			 * @param string   $bsn             The BSN.
			 * @param string[] $relations       The relations asked for.
			 * @param bool     $sameAddressOnly Only relatives at the same address.
			 *
			 * @return array<string, mixed>
			 */
			public function lookupFamily(string $bsn, array $relations, bool $sameAddressOnly): array {
				throw new \RuntimeException('connection refused');
			}
		};
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturn($provider);
		$logger = $this->createMock(originalClassName: LoggerInterface::class);
		$logger->expects($this->once())->method('warning')->with('Portaliq: family members cannot be read', ['cause' => 'upstream_service_down']);

		$members = new PortalFamilyMembers(accounts: $accounts, container: $container, formats: new DutchFormats(), logger: $logger);

		$this->assertNull(actual: $members->forSubject(subjectRef: 'sub-1'));
	}//end testAFamilyLookupThatThrowsIsLoggedAsUpstreamDown()

	/**
	 * A lookupByBsn answer for one person living at an address.
	 *
	 * @param array<string, mixed> $address The verblijfadres.
	 *
	 * @return array<string, mixed>
	 */
	private function livingAt(array $address): array {
		return ['results' => [['verblijfplaats' => ['verblijfadres' => $address]]]];
	}//end livingAt()

	/**
	 * FormFamilyMembers names the resident's own street and number above
	 * the cards; nothing when it is not a DigiD session, the register is down
	 * or the BRP holds no street and number.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 *
	 * @return void
	 */
	public function testHomeOfIsTheResidentsOwnStreetAndNumber(): void {
		$lindelaan = $this->members(answer: $this->livingAt(address: ['officieleStraatnaam' => 'Lindelaan', 'huisnummer' => 14]), provider: $provider);
		$this->assertSame(expected: 'Lindelaan 14', actual: $lindelaan->homeOf(subjectRef: 'sub-1'));
		$this->assertSame(expected: ['111222333'], actual: $provider->asked, message: 'the BSN comes from the account');

		$letter = $this->livingAt(address: ['straat' => 'Kerkstraat', 'huisnummer' => '3', 'huisletter' => 'a']);
		$this->assertSame(expected: 'Kerkstraat 3a', actual: $this->members(answer: $letter)->homeOf(subjectRef: 'sub-1'));
		$addition = $this->livingAt(address: ['korteStraatnaam' => 'Dorpsweg', 'huisnummer' => '7', 'huisnummertoevoeging' => '2']);
		$this->assertSame(expected: 'Dorpsweg 7-2', actual: $this->members(answer: $addition)->homeOf(subjectRef: 'sub-1'));
		$noStreet = $this->livingAt(address: ['postcode' => '1234AB', 'huisnummer' => '12']);
		$this->assertSame(expected: '', actual: $this->members(answer: $noStreet)->homeOf(subjectRef: 'sub-1'));
		$this->assertSame(expected: '', actual: $this->members(answer: ['unavailable' => true])->homeOf(subjectRef: 'sub-1'));

		$company = ['identityType' => 'eherkenning', 'identityRef' => '12345678'];
		$this->assertSame(expected: '', actual: $this->members(account: $company, provider: $provider)->homeOf(subjectRef: 'sub-1'));
		$this->assertSame(expected: [], actual: $provider->asked);
		$this->assertSame(expected: '', actual: $this->members()->homeOf(subjectRef: ''));
	}//end testHomeOfIsTheResidentsOwnStreetAndNumber()

	/**
	 * A source that answers more people than the one asked for (the mock BRP
	 * register answers every person it holds) gives the asked BSN's own
	 * street and number, read from either address shape; when no row carries
	 * that BSN nobody else's address is shown.
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 *
	 * @return void
	 */
	public function testHomeOfIsTheAskedPersonsRowInAnAnswerOfMany(): void {
		$canned = ['burgerservicenummer' => '999990019', 'verblijfplaats' => ['straat' => 'Stationsplein', 'huisnummer' => 12]];
		$sanne  = [
			'burgerservicenummer' => '111222333',
			'verblijfplaats'      => ['type' => 'Adres', 'straat' => 'Lindelaan', 'huisnummer' => 14, 'postcode' => '2999AA'],
		];

		$many = $this->members(answer: ['results' => [$canned, $sanne]]);
		$this->assertSame(expected: 'Lindelaan 14', actual: $many->homeOf(subjectRef: 'sub-1'));

		$others = $this->members(answer: ['results' => [$canned]]);
		$this->assertSame(expected: '', actual: $others->homeOf(subjectRef: 'sub-1'), message: 'another person is never the resident');
	}//end testHomeOfIsTheAskedPersonsRowInAnAnswerOfMany()
}
