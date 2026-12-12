<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\MandatePartiesInterface;
use OCA\Portaliq\Kernel\Contracts\PortalMandateServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalPartyTreeResolverInterface;
use OCA\Portaliq\Service\Identity\MandateParties;
use OCA\Portaliq\Service\Identity\MandatedFiling;
use OCP\AppFramework\Http\JSONResponse;
use PHPUnit\Framework\TestCase;

/**
 * a-new-case-filed-under-a-mandate: a create sent under a held mandate files
 * for the mandate's party; anything else is refused before a write.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-sent-under-a-mandate-files-for-the-mandates-party
 */
class MandatedFilingTest extends TestCase {

	private const ACTION = ['type' => 'create', 'partyField' => 'portalParty', 'defaults' => ['caseType' => 'bezwaar']];

	private const SUBJECT = ['subjectRef' => 'intermediary', 'organisation' => ''];

	/**
	 * @param array<int, array<string, mixed>> $held     The mandates the session holds.
	 * @param array<int, string>               $entities The entities the tree answers.
	 * @param bool                             $refused  Whether the tree refuses the group.
	 */
	private function filing(array $held, array $entities=['12345678'], bool $refused=false, ?array &$treeCall=null): MandatedFiling {
		$mandates = $this->createMock(PortalMandateServiceInterface::class);
		$mandates->method('mandatesFor')->willReturnCallback(
			function (string $subjectRef, string $organisation='', $now=null, array $holders=[]) use ($held): array {
				// The session's holders are asked, so a company's mandate counts for its employees.
				$this->assertSame(['subject:intermediary'], $holders);
				return $subjectRef === 'intermediary' ? $held : [];
			}
		);
		$mandates->method('activeMandate')->willReturnCallback(
			static function (array $list, string $mandateId='') {
				foreach ($list as $mandate) {
					if ($mandate['id'] === $mandateId) {
						return $mandate;
					}
				}

				return null;
			}
		);
		$mandates->method('describe')->willReturnCallback(
			static fn (array $mandate): array => [
				'id' => $mandate['id'],
				'organisation' => (string)($mandate['organisation'] ?? ''),
				'onBehalfOf' => (new MandateParties())->untyped(value: (string)($mandate['onBehalfOf'] ?? '')),
				'caseTypes' => (array)($mandate['caseTypes'] ?? []),
			]
		);
		$mandates->method('reachOf')->willReturnCallback(
			static fn (array $mandate): string => (string)($mandate['reach'] ?? 'organisation')
		);

		$tree = $this->createMock(PortalPartyTreeResolverInterface::class);
		$tree->method('entitiesFor')->willReturnCallback(
			static function (string $root, bool $reachesDown) use ($entities, $refused, &$treeCall): array {
				$treeCall = ['root' => $root, 'reachesDown' => $reachesDown];
				// The entities stay filled, so the refusal flag alone has to stop it.
				return ['entities' => $entities, 'refused' => $refused, 'bound' => []];
			}
		);

		$parties = $this->createMock(MandatePartiesInterface::class);
		$parties->method('holdersOf')->willReturn(['subject:intermediary']);
		$parties->method('untyped')->willReturnCallback(static fn (string $value): string => (new MandateParties())->untyped(value: $value));

		return new MandatedFiling(mandates: $mandates, tree: $tree, parties: $parties);
	}//end filing()

	public function testACaseFiledUnderAHeldMandateIsTheCompanys(): void {
		$filing = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678']]);

		$party = $filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'm1');
		$this->assertSame('kvk:12345678', $party);

		$data = $filing->stamp(action: self::ACTION, data: ['title' => 'x', 'portalParty' => 'subject:intermediary'], party: $party);
		$this->assertSame(['title' => 'x', 'portalParty' => 'kvk:12345678'], $data);
	}//end testACaseFiledUnderAHeldMandateIsTheCompanys()

	public function testAnUntypedMandateFilesInTheTypedForm(): void {
		$filing = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => '12345678']]);

		$this->assertSame('kvk:12345678', $filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'm1'));
	}//end testAnUntypedMandateFilesInTheTypedForm()

	public function testAPersonsMandateFilesForThatPerson(): void {
		$filing = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'subject:grandmother']], entities: ['grandmother']);

		$this->assertSame('subject:grandmother', $filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'm1'));
	}//end testAPersonsMandateFilesForThatPerson()

	public function testAMandateForObjectionsDoesNotFileAComplaint(): void {
		$filing = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678', 'caseTypes' => ['bezwaar']]]);

		$this->assertSame('kvk:12345678', $filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'm1'));

		$complaint = ['partyField' => 'portalParty', 'defaults' => ['caseType' => 'klacht']];
		$this->assertRefused($filing->partyFor(action: $complaint, subject: self::SUBJECT, mandateId: 'm1'));

		// A narrow mandate does not cover a create that names no type; the body's type is never read.
		$untyped = ['partyField' => 'portalParty'];
		$this->assertRefused($filing->partyFor(action: $untyped, subject: self::SUBJECT, mandateId: 'm1'));
	}//end testAMandateForObjectionsDoesNotFileAComplaint()

	public function testAMandateTheSessionDoesNotHoldIsRefused(): void {
		$filing = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678']]);

		$this->assertRefused($filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'someone-elses'));
		$this->assertRefused($filing->partyFor(action: self::ACTION, subject: ['subjectRef' => 'other'], mandateId: 'm1'));
	}//end testAMandateTheSessionDoesNotHoldIsRefused()

	public function testActingForAnEntityBelowNeedsAMandateThatReachesDown(): void {
		$treeCall = null;
		$narrow   = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678']], entities: ['12345678'], treeCall: $treeCall);
		$this->assertRefused($narrow->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'm1', actingFor: 'kvk:87654321'));
		$this->assertSame(['root' => '12345678', 'reachesDown' => false], $treeCall);

		$wide = $this->filing(
			held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678', 'reach' => PortalMandateServiceInterface::REACH_TREE]],
			entities: ['12345678', '87654321'],
			treeCall: $treeCall
		);
		$this->assertSame('kvk:87654321', $wide->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'm1', actingFor: 'kvk:87654321'));
		$this->assertTrue($treeCall['reachesDown']);
	}//end testActingForAnEntityBelowNeedsAMandateThatReachesDown()

	public function testAGroupPastTheBoundReachesNothing(): void {
		$filing = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678', 'reach' => 'tree']], refused: true);

		$this->assertRefused($filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'm1'));
	}//end testAGroupPastTheBoundReachesNothing()

	public function testYourselfOrNoMandateFilesForTheSession(): void {
		$filing = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678']]);

		$this->assertNull($filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: ''));
		$this->assertNull($filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'self'));

		$body = ['portalParty' => 'subject:intermediary'];
		$this->assertSame($body, $filing->stamp(action: self::ACTION, data: $body, party: null));
	}//end testYourselfOrNoMandateFilesForTheSession()

	public function testAnActionWithoutAPartyFieldIgnoresTheMandate(): void {
		$filing = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678']]);
		$action = ['type' => 'create', 'defaults' => ['caseType' => 'bezwaar']];

		$this->assertNull($filing->partyFor(action: $action, subject: self::SUBJECT, mandateId: 'm1'));
		$this->assertSame(['title' => 'x'], $filing->stamp(action: $action, data: ['title' => 'x'], party: 'kvk:12345678'));
	}//end testAnActionWithoutAPartyFieldIgnoresTheMandate()

	/**
	 * A mandate held for an organisation rather than on behalf of a party
	 * files for that organisation; one naming neither refuses an entity it
	 * was asked to act for, without asking the tree.
	 *
	 * @return void
	 */
	public function testTheOrganisationStandsInForAMissingParty(): void {
		$treeCall = null;
		$filing   = $this->filing(held: [['id' => 'm1', 'organisation' => '12345678'], ['id' => 'm2']], treeCall: $treeCall);

		$this->assertSame('kvk:12345678', $filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'm1'));
		$this->assertSame(['root' => '12345678', 'reachesDown' => false], $treeCall);

		$treeCall = null;
		$this->assertRefused($filing->partyFor(action: self::ACTION, subject: self::SUBJECT, mandateId: 'm2', actingFor: 'kvk:12345678'));
		$this->assertNull($treeCall);
	}//end testTheOrganisationStandsInForAMissingParty()

	/**
	 * Defaults that are not a map, or a case type that is not text, name no
	 * case type: a broad mandate still covers it, a narrow one refuses it.
	 *
	 * @return void
	 */
	public function testMalformedDefaultsNameNoCaseType(): void {
		$broad  = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678']]);
		$narrow = $this->filing(held: [['id' => 'm1', 'onBehalfOf' => 'kvk:12345678', 'caseTypes' => ['bezwaar']]]);

		$this->assertSame('kvk:12345678', $broad->partyFor(action: ['partyField' => 'portalParty', 'defaults' => 'bezwaar'], subject: self::SUBJECT, mandateId: 'm1'));
		$this->assertRefused($narrow->partyFor(action: ['partyField' => 'portalParty', 'defaults' => ['caseType' => ['bezwaar']]], subject: self::SUBJECT, mandateId: 'm1'));
	}//end testMalformedDefaultsNameNoCaseType()

	private function assertRefused(mixed $answer): void {
		$this->assertInstanceOf(JSONResponse::class, $answer);
		$this->assertSame(403, $answer->getStatus());
		$this->assertSame(['error' => 'mandate_refused'], $answer->getData());
	}//end assertRefused()
}//end class
