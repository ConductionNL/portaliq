<?php

/**
 * A portal shows the pages its administrator chose, in the chosen order; an
 * account sees only the pages and collections left to it
 * (operate-pages-per-portal-and-client).
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/portal-page-choice/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\PageChoice;
use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCP\App\IAppManager;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

class PageChoiceTest extends TestCase {

	/**
	 * Pipelinq's pages as the aggregate carries them.
	 *
	 * @return array<string, mixed>
	 */
	private static function aggregate(): array {
		return [
			'audience' => 'client',
			'organisation' => 'gemeente-x',
			'contributions' => [
				[
					'app' => 'pipelinq',
					'label' => 'Pipelinq',
					'collections' => [['id' => 'quotes'], ['id' => 'invoices'], ['id' => 'inbox', 'kind' => 'inbox']],
					'pages' => [
						['id' => 'quotes', 'blocks' => [['type' => 'collection', 'collection' => 'quotes']]],
						['id' => 'invoices', 'blocks' => [['type' => 'collection', 'collection' => 'invoices']]],
						['id' => 'cases', 'blocks' => [['type' => 'collection', 'collection' => 'quotes']]],
					],
				],
				['app' => 'docs', 'label' => 'Docs', 'collections' => [['id' => 'files']], 'pages' => [['id' => 'documents', 'blocks' => [['type' => 'collection', 'collection' => 'files']]]]],
			],
		];
	}

	/**
	 * @return array<int, array<int, string>> The page ids of each contribution.
	 */
	private static function ids(array $aggregate): array {
		return array_map(static fn (array $c): array => array_column($c['pages'], 'id'), $aggregate['contributions']);
	}

	public function testAPortalHidesAndOrdersPages(): void {
		$out = (new PageChoice())->arrange(self::aggregate(), [
			['page' => 'pipelinq:quotes', 'hidden' => true],
			['page' => 'pipelinq:invoices'],
			['page' => 'pipelinq:cases'],
		]);

		$this->assertSame([['invoices', 'cases'], ['documents']], self::ids($out), 'quotes is gone; the rest keep the listed order');

		$moved = (new PageChoice())->arrange(self::aggregate(), [['page' => 'pipelinq:cases'], ['page' => 'pipelinq:invoices']]);
		$this->assertSame(['cases', 'invoices', 'quotes'], self::ids($moved)[0], 'listed pages first, in the listed order, then the unlisted one');
	}

	public function testAPageTheChoiceDoesNotNameKeepsItsPlace(): void {
		$out = (new PageChoice())->arrange(self::aggregate(), [['page' => 'pipelinq:invoices', 'hidden' => true]]);

		$this->assertSame([['quotes', 'cases'], ['documents']], self::ids($out), "an app installed later (docs) is not hidden by an older choice");
		$this->assertSame('docs', $out['contributions'][1]['app']);
	}

	public function testAPortalRestatesThePageBlocks(): void {
		$out = (new PageChoice())->arrange(self::aggregate(), [
			['page' => 'pipelinq:cases', 'blocks' => [['type' => 'collection', 'collection' => 'invoices', 'label' => 'Facturen']]],
		]);

		$cases = $out['contributions'][0]['pages'][0];
		$this->assertSame('cases', $cases['id']);
		$this->assertSame('invoices', $cases['blocks'][0]['collection'], 'the portal blocks replace the app blocks');
		$this->assertSame('quotes', $out['contributions'][0]['pages'][1]['blocks'][0]['collection'], 'a page the choice restates nothing for keeps its blocks');
	}

	public function testOnlyTheFirstEntryWithAListOfBlocksRestatesAPage(): void {
		$original = self::aggregate()['contributions'][0]['pages'][0]['blocks'][0]['collection'];

		foreach ([[], 'text', ['a' => ['type' => 'collection', 'collection' => 'invoices']]] as $blocks) {
			$out = (new PageChoice())->arrange(self::aggregate(), [['page' => 'pipelinq:cases', 'blocks' => $blocks]]);

			$this->assertSame($original, $out['contributions'][0]['pages'][0]['blocks'][0]['collection'], 'an empty, non-list or missing list restates nothing');
		}

		$out = (new PageChoice())->arrange(self::aggregate(), [
			'not an entry',
			['page' => 5, 'blocks' => [['type' => 'collection', 'collection' => 'invoices']]],
			['page' => 'pipelinq:cases', 'blocks' => [['type' => 'collection', 'collection' => 'invoices']]],
			['page' => 'pipelinq:cases', 'blocks' => [['type' => 'collection', 'collection' => 'quotes']]],
		]);

		$this->assertSame('invoices', $out['contributions'][0]['pages'][0]['blocks'][0]['collection'], 'the first entry of a page wins and entries without a page name are skipped');
	}

	public function testRestatedBlocksThatDoNotResolveLeaveThePageAsItWas(): void {
		$out = (new PageChoice())->arrange(self::aggregate(), [
			['page' => 'pipelinq:cases', 'blocks' => [['type' => 'collection', 'collection' => 'nowhere']]],
		]);

		$this->assertSame('quotes', $out['contributions'][0]['pages'][0]['blocks'][0]['collection'], 'a block naming no collection of the app drops, so the page keeps its own');
	}

	/**
	 * Mijn KVK restates dossiq's overview with the blocks board kvk/PtHome
	 * draws; the same page on a portal without those blocks keeps dossiq's.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-page-choice/spec.md#requirement-a-portal-may-restate-the-blocks-of-a-page-it-shows-req-pgc-005
	 */
	public function testMijnKvkRestatesTheDossiqOverview(): void {
		$site = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Settings/sites/mijn-kvk.json'), true);
		$aggregate = [
			'audience' => 'business',
			'organisation' => 'kvk',
			'contributions' => [
				[
					'app' => 'dossiq',
					'label' => 'Dossiq',
					'collections' => [['id' => 'vragenAanU'], ['id' => 'mijnZaken', 'kind' => 'cases']],
					'pages' => [
						['id' => 'overzicht', 'blocks' => [['type' => 'greeting'], ['type' => 'collection', 'collection' => 'mijnZaken']]],
					],
				],
			],
		];

		$entry = $site['portal']['navigation']['business'][0];
		$this->assertSame(expected: 'dossiq:overzicht', actual: $entry['page'], message: 'Mijn KVK names the dossiq overview');

		$out    = (new PageChoice())->arrange(aggregate: $aggregate, navigation: $site['portal']['navigation']['business']);
		$blocks = $out['contributions'][0]['pages'][0]['blocks'];
		$this->assertSame(
			expected: array_column($entry['blocks'], 'type'),
			actual: array_column($blocks, 'type'),
			message: 'every block Mijn KVK declares resolves against the dossiq contribution'
		);
		$this->assertTrue(condition: ($blocks[0]['showDate'] ?? false), message: 'the greeting carries the date');
		$this->assertSame(expected: 'vragenAanU', actual: $blocks[1]['collection'], message: 'tasks read the questions for the company');
		$this->assertSame(expected: 'mijnZaken', actual: $blocks[2]['collection'], message: 'cases read the own cases');

		$elsewhere = (new PageChoice())->arrange(aggregate: $aggregate, navigation: [['page' => 'dossiq:overzicht']]);
		$this->assertSame(
			expected: $aggregate['contributions'][0]['pages'][0]['blocks'],
			actual: $elsewhere['contributions'][0]['pages'][0]['blocks'],
			message: 'a portal without blocks shows the page as dossiq declares it'
		);
	}

	public function testNoChoiceAnswersAsToday(): void {
		$choice = new PageChoice();
		$this->assertSame(self::aggregate(), $choice->arrange(self::aggregate(), null));
		$this->assertSame(self::aggregate(), $choice->arrange(self::aggregate(), []));
		$this->assertSame(self::aggregate(), $choice->arrange(self::aggregate(), ['junk', ['page' => 'not a key']]));
		$this->assertSame(self::aggregate(), $choice->withoutHidden(self::aggregate(), []));
		$this->assertSame(self::aggregate(), $choice->withoutHidden(self::aggregate(), null));
	}

	public function testHiddenPageForAnAccountDropsItsCollections(): void {
		$out = (new PageChoice())->withoutHidden(self::aggregate(), ['pipelinq:invoices']);

		$this->assertSame(['quotes', 'cases'], self::ids($out)[0]);
		$this->assertSame(['quotes', 'inbox'], array_column($out['contributions'][0]['collections'], 'id'), 'invoices closes; an inbox no page shows stays');
		$this->assertSame(['files'], array_column($out['contributions'][1]['collections'], 'id'), 'another app is untouched');

		$shared = (new PageChoice())->withoutHidden(self::aggregate(), ['pipelinq:quotes']);
		$this->assertContains('quotes', array_column($shared['contributions'][0]['collections'], 'id'), 'a collection another page still shows stays open');
	}

	public function testTheRegistryAppliesTheAccountsHiddenPagesOncePerRequest(): void {
		$apps = $this->createMock(IAppManager::class);
		$apps->method('getInstalledApps')->willReturn(['portaliq']);
		$apps->method('getAppInfo')->willReturn(['id' => 'portaliq']);
		$provider = new class () {
			public function getContribution(array $subject): array {
				return [
					'collections' => [['id' => 'quotes', 'register' => 'r', 'schema' => 'quote'], ['id' => 'invoices', 'register' => 'r', 'schema' => 'invoice']],
					'pages' => [
						['id' => 'quotes', 'blocks' => [['type' => 'collection', 'collection' => 'quotes']]],
						['id' => 'invoices', 'blocks' => [['type' => 'collection', 'collection' => 'invoices']]],
					],
				];
			}

			public function getAudiences(): array {
				return ['client'];
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static fn (string $id) => ($id === 'OCA\\Portaliq\\Portal\\PortalContributionProvider') ? $provider : throw new \RuntimeException('no service')
		);

		$accounts = $this->createMock(PortalAccountLookup::class);
		$accounts->expects($this->once())->method('bySubjectRef')->with('s-1')->willReturn(['subjectRef' => 's-1', 'hiddenPages' => ['portaliq:invoices']]);

		$registry = new PortalContributionRegistry($apps, $container, $this->createMock(LoggerInterface::class), accounts: $accounts);
		$subject  = ['subjectRef' => 's-1', 'audience' => 'client', 'organisation' => 'o', 'trust' => 'high'];

		$first = $registry->aggregateFor($subject);
		$registry->aggregateFor($subject);

		$this->assertSame(['quotes'], array_column($first['contributions'][0]['collections'], 'id'));
		$this->assertSame(['quotes'], array_column($first['contributions'][0]['pages'], 'id'));
	}

	/**
	 * A hidden page whose record page reads a collection closes that
	 * collection, unless a kept page still reads it.
	 *
	 * @return void
	 */
	public function testAHiddenRecordPageClosesItsCollection(): void {
		$aggregate = ['contributions' => [[
			'app' => 'dossiq',
			'pages' => [
				['id' => 'cases', 'record' => ['collection' => 'zaken']],
				['id' => 'docs', 'records' => ['collection' => 'documenten']],
				['id' => 'overview', 'blocks' => [['collection' => 'documenten'], 'not a block']],
			],
			'collections' => [['id' => 'zaken'], ['id' => 'documenten']],
		]]];

		$out = (new PageChoice())->withoutHidden($aggregate, ['dossiq:cases', 'dossiq:docs', 7]);

		$this->assertSame(['overview'], array_column($out['contributions'][0]['pages'], 'id'));
		$this->assertSame([['id' => 'documenten']], $out['contributions'][0]['collections']);
	}//end testAHiddenRecordPageClosesItsCollection()
}
