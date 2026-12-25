<?php

/**
 * The lean rules-only contributions give the change-rule index exactly what
 * the full aggregate gives it.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-declared-change-reaches-the-residents-inbox-req-nap-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\NotificationRuleNormaliser;
use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSchemaReaderInterface;
use OCA\Portaliq\Service\Notifications\PortalChangeRuleIndex;
use OCP\App\IAppManager;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * Compares ruleContributionsFor() with aggregateFor() on a manifest that
 * exercises every normaliser step the lean path skips.
 */
class RuleContributionsTest extends TestCase {

	private const PROVIDER_FQCN = 'OCA\\Portaliq\\Portal\\PortalContributionProvider';

	/**
	 * Every key of a collection that a notification rule or the index reads.
	 *
	 * @var array<int, string>
	 */
	private const RULE_KEYS = ['id', 'label', 'register', 'schema', 'scopeField', 'scopeClaim', 'via', 'fields', 'filter', 'messageBox'];

	public function testRuleContributionsCarryWhatTheFullAggregateCarriesForRules(): void {
		$registry = $this->registry(reader: $this->reader());
		$subject = ['audience' => 'citizen', 'trust' => 'high', 'subjectRef' => '', 'organisation' => ''];

		$full = $registry->aggregateFor($subject)['contributions'];
		$lean = $registry->ruleContributionsFor($subject);

		$this->assertCount(count($full), $lean);
		foreach ($full as $index => $contribution) {
			$this->assertSame($contribution['app'], $lean[$index]['app']);
			$this->assertSame($contribution['notifications'], $lean[$index]['notifications']);
			$this->assertSame($this->ruleView($contribution['collections']), $this->ruleView($lean[$index]['collections']));
		}

		// Sanity: the fixture keeps and drops rules; 'zichtbaar' survives only
		// because visibleFromField projects its field.
		$this->assertCount(3, $lean[0]['notifications']);
	}//end testRuleContributionsCarryWhatTheFullAggregateCarriesForRules()

	public function testTheIndexBuiltFromEitherPathHoldsTheSameEntries(): void {
		$registry = $this->registry(reader: $this->reader());

		$full = $this->createMock(PortalContributionRegistryInterface::class);
		$full->method('servedAudiences')->willReturn(['citizen']);
		$full->method('ruleContributionsFor')->willReturnCallback(
			static fn (array $subject): array => $registry->aggregateFor($subject)['contributions']
		);
		$lean = $this->createMock(PortalContributionRegistryInterface::class);
		$lean->method('servedAudiences')->willReturn(['citizen']);
		$lean->method('ruleContributionsFor')->willReturnCallback(
			static fn (array $subject): array => $registry->ruleContributionsFor($subject)
		);

		$fromFull = $this->index(registry: $full);
		$fromLean = $this->index(registry: $lean);

		$this->assertNotSame([], $fromLean->changeRulesFor(register: 'zaken', schema: 'zaak'));
		$this->assertSame($fromFull->changeRulesFor(register: 'zaken', schema: 'zaak'), $fromLean->changeRulesFor(register: 'zaken', schema: 'zaak'));
		$this->assertNotSame([], $fromLean->inboxesFor(register: 'zaken', schema: 'bericht'));
		$this->assertSame($fromFull->inboxesFor(register: 'zaken', schema: 'bericht'), $fromLean->inboxesFor(register: 'zaken', schema: 'bericht'));
		foreach ($fromLean->changeRulesFor(register: 'zaken', schema: 'zaak') as $entry) {
			$this->assertSame($fromFull->details($entry)['messages'], $fromLean->details($entry)['messages']);
			$this->assertSame(
				$this->ruleView([$fromFull->details($entry)['collection']]),
				$this->ruleView([$fromLean->details($entry)['collection']])
			);
		}
	}//end testTheIndexBuiltFromEitherPathHoldsTheSameEntries()

	public function testTheLeanPathReadsNoSchema(): void {
		$reader = $this->createMock(PortalSchemaReaderInterface::class);
		$reader->expects($this->never())->method('readSchema');

		$this->registry(reader: $reader)->ruleContributionsFor(['audience' => 'citizen', 'trust' => 'high', 'subjectRef' => '', 'organisation' => '']);
	}//end testTheLeanPathReadsNoSchema()

	/**
	 * The keys a rule reads, per collection, with `kind` reduced to whether it is an inbox.
	 *
	 * @param array<int, mixed> $collections The collections.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function ruleView(array $collections): array {
		$view = [];
		foreach ($collections as $collection) {
			$row = array_intersect_key($collection, array_flip(self::RULE_KEYS));
			ksort($row);
			$row['inbox'] = (($collection['kind'] ?? '') === 'inbox');
			$view[] = $row;
		}

		return $view;
	}//end ruleView()

	private function registry(PortalSchemaReaderInterface $reader): PortalContributionRegistry {
		$appManager = $this->createMock(IAppManager::class);
		$appManager->method('getInstalledApps')->willReturn(['portaliq']);
		$appManager->method('getAppInfo')->willReturn(['id' => 'portaliq']);

		$provider = new class {

			public function getAudiences(): array {
				return ['citizen'];
			}

			public function getContribution(array $subject): array {
				return RuleContributionsTest::manifest();
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static function (string $id) use ($provider) {
				if ($id === self::PROVIDER_FQCN) {
					return $provider;
				}

				throw new RuntimeException('no service: '.$id);
			}
		);

		return new PortalContributionRegistry(
			$appManager,
			$container,
			$this->createMock(LoggerInterface::class),
			new PortalManifestNormaliser($reader)
		);
	}//end registry()

	private function reader(): PortalSchemaReaderInterface {
		$reader = $this->createMock(PortalSchemaReaderInterface::class);
		$reader->method('readSchema')->willReturn(['properties' => ['status' => ['title' => 'Status'], 'identifier' => ['title' => 'Kenmerk']], 'required' => ['onderwerp']]);
		$reader->method('withSlugRefs')->willReturnArgument(0);

		return $reader;
	}//end reader()

	private function index(PortalContributionRegistryInterface $registry): PortalChangeRuleIndex {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willThrowException(new RuntimeException('OpenRegister is not installed'));

		return new PortalChangeRuleIndex(
			registry: $registry,
			container: $container,
			logger: $this->createMock(LoggerInterface::class),
			ruleNormaliser: new NotificationRuleNormaliser(),
		);
	}//end index()

	/**
	 * A manifest that touches every step of the full normaliser.
	 *
	 * @return array<string, mixed>
	 */
	public static function manifest(): array {
		return [
			'label' => 'Zaken',
			'collections' => [
				[
					'id' => 'mijnZaken', 'label' => 'Mijn zaken', 'register' => 'zaken', 'schema' => 'zaak', 'scopeField' => 'initiator',
					'fields' => ['identifier', 'status'], 'visibleFromField' => 'publishedAt', 'rowActions' => ['intrekken', 'onbekend'],
					'itemList' => ['remove' => 'intrekken'], 'filter' => ['status' => 'open'],
				],
				[
					'id' => 'berichten', 'kind' => 'inbox', 'label' => 'Berichten', 'register' => 'zaken', 'schema' => 'bericht', 'scopeField' => 'ontvanger',
					'fields' => ['onderwerp', 'inhoud'], 'messageBox' => ['recipientProvider' => 'dossiq', 'bodyField' => 'inhoud', 'subjectField' => 'onderwerp'],
					'reply' => ['action' => 'antwoorden'], 'formAction' => 'antwoorden', 'formFields' => ['inhoud', 'geheim'],
				],
				['id' => 'toets', 'kind' => 'timedTask', 'register' => 'zaken', 'schema' => 'toets', 'fields' => ['vraag'], 'timedTask' => ['start' => 'nergens']],
				['id' => 'perClaim', 'register' => 'zaken', 'schema' => 'machtiging', 'scopeClaim' => 'kvkNummer', 'fields' => ['status']],
				['id' => '', 'register' => 'zaken', 'schema' => 'leeg'],
				'geen collectie',
			],
			'actions' => [
				['id' => 'intrekken', 'type' => 'update', 'register' => 'zaken', 'schema' => 'zaak', 'fields' => ['status'], 'when' => ['field' => 'status', 'op' => 'eq', 'value' => 'open']],
				['id' => 'antwoorden', 'type' => 'create', 'register' => 'zaken', 'schema' => 'bericht', 'fields' => ['inhoud', 'onderwerp'], 'required' => ['onderwerp']],
			],
			'pages' => [
				['id' => 'zaken', 'label' => 'Zaken', 'blocks' => [['type' => 'list', 'collection' => 'mijnZaken'], ['type' => 'list', 'collection' => 'weg']]],
			],
			'notifications' => [
				'message.created',
				['ruleKey' => 'zaakStatus', 'collection' => 'mijnZaken', 'on' => ['field' => 'status', 'operator' => 'changed'], 'titleField' => 'identifier', 'messages' => ['afgerond' => ['subject' => 'Afgerond', 'body' => 'Uw zaak is afgerond']]],
				['ruleKey' => 'zichtbaar', 'collection' => 'mijnZaken', 'on' => ['field' => 'publishedAt', 'operator' => 'changed']],
				['ruleKey' => 'verborgen', 'collection' => 'mijnZaken', 'on' => ['field' => 'geheim', 'operator' => 'changed']],
				['ruleKey' => 'zonderCollectie', 'collection' => 'weg', 'on' => ['field' => 'status', 'operator' => 'changed']],
				['ruleKey' => 'perClaim', 'collection' => 'perClaim', 'on' => ['field' => 'status', 'operator' => 'changed']],
			],
		];
	}//end manifest()
}//end class
