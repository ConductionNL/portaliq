<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Contribution\SubjectCollectionRows;
use OCA\Portaliq\Kernel\Contracts\AuditTrailServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountLookupInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Service\Cms\PortalPageGrids;
use OCA\Portaliq\Service\Cms\PreviewPage;
use OCA\Portaliq\Service\ExampleResident\ExampleResidentStore;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * A Mijn page read as an offered preview account: the account's own page and
 * rows, no session, no action, one audit record (mijn-pages-on-grid REQ-MPG-009).
 *
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
 */
class PreviewPageTest extends TestCase {

	private const PORTAL = ['slug' => 'open-tilburg'];

	private const EXAMPLE = ['id' => 'example:kvk/sanne', 'name' => 'Sanne de Vries', 'role' => '', 'kind' => 'example', 'account' => 'sanne'];

	private const LISTED = ['id' => 'account:acc-fenna', 'name' => 'Fenna Roelofs', 'role' => 'eigenaar', 'kind' => 'listed', 'account' => 'acc-fenna'];

	private const TARGET = ['app' => 'dossiq', 'page' => 'cases', 'editor' => 'redacteur'];

	/** @var PortalContributionRegistryInterface&MockObject */
	private PortalContributionRegistryInterface $registry;

	/** @var PortalAccountLookupInterface&MockObject */
	private PortalAccountLookupInterface $lookup;

	/** @var ExampleResidentStore&MockObject */
	private ExampleResidentStore $store;

	/** @var SubjectCollectionRows&MockObject */
	private SubjectCollectionRows $rows;

	/** @var AuditTrailServiceInterface&MockObject */
	private AuditTrailServiceInterface $auditor;

	/** @var PortalPageGrids&MockObject */
	private PortalPageGrids $grids;

	protected function setUp(): void {
		$this->registry = $this->createMock(PortalContributionRegistryInterface::class);
		$this->lookup   = $this->createMock(PortalAccountLookupInterface::class);
		$this->store    = $this->createMock(ExampleResidentStore::class);
		$this->rows     = $this->createMock(SubjectCollectionRows::class);
		$this->auditor  = $this->createMock(AuditTrailServiceInterface::class);
		$this->grids    = $this->createMock(PortalPageGrids::class);
		$this->grids->method('withGrids')->willReturnCallback(static fn (array $aggregate): array => $aggregate);
	}//end setUp()

	private function preview(): PreviewPage {
		return new PreviewPage($this->registry, $this->lookup, $this->store, $this->rows, $this->auditor, $this->grids);
	}//end preview()

	/**
	 * @return array<string, mixed>
	 */
	private static function aggregate(): array {
		return ['contributions' => [[
			'app' => 'dossiq',
			'pages' => [['id' => 'cases', 'blocks' => [['type' => 'collection', 'collection' => 'myCases'], ['type' => 'richText', 'text' => 'Hallo']]]],
			'collections' => [
				['id' => 'myCases', 'register' => 'dossiq', 'schema' => 'case', 'rowActions' => [['id' => 'withdraw']]],
				['id' => 'other', 'register' => 'dossiq', 'schema' => 'note'],
			],
			'actions' => [['id' => 'withdraw']],
		]]];
	}//end aggregate()

	public function testAnExampleResidentsPageReadsWithTheirOwnSubjectAndIsAudited(): void {
		$this->lookup->method('bySubjectRef')->with('sanne')->willReturn(['subjectRef' => 'sanne', 'audience' => 'client', 'organisation' => 'org-1', 'status' => 'active']);
		$this->registry->expects($this->once())->method('aggregateFor')->with($this->callback(static function (array $subject): bool {
			return $subject['subjectRef'] === 'sanne' && $subject['trust'] === 'low' && $subject['jti'] === '' && $subject['portal'] === 'open-tilburg' && $subject['roles'] === ['client:read'];
		}))->willReturn(self::aggregate());
		$this->rows->expects($this->once())->method('rows')->with(
			$this->anything(),
			$this->callback(static fn (array $subject): bool => $subject['subjectRef'] === 'sanne'),
			$this->callback(static fn (array $match): bool => $match['app'] === 'dossiq' && $match['collection']['id'] === 'myCases'),
			['register' => 'dossiq', 'schema' => 'case']
		)->willReturn([['id' => 'c1', 'title' => 'Vergunning']]);
		$this->auditor->expects($this->once())->method('record')->with(
			'preview',
			$this->callback(fn (array $fact): bool =>
				$this->equalTo('redacteur')->evaluate($fact['subjectRef'] ?? null, '', true) &&
				$this->equalTo('org-1')->evaluate($fact['organisation'] ?? null, '', true) &&
				$this->equalTo('dossiq')->evaluate($fact['register'] ?? null, '', true) &&
				$this->equalTo('cases')->evaluate($fact['schema'] ?? null, '', true) &&
				$this->equalTo('example:kvk/sanne')->evaluate($fact['id'] ?? null, '', true) &&
				$this->equalTo(['account' => 'example:kvk/sanne', 'portal' => 'open-tilburg'])->evaluate($fact['detail'] ?? [], '', true)
			),
		);

		$read = $this->preview()->read($this->createMock(IRequest::class), self::PORTAL, self::EXAMPLE, self::TARGET);

		$this->assertSame('cases', $read['page']['id']);
		$this->assertSame(['myCases'], array_keys($read['collections']));
		$this->assertSame([['id' => 'c1', 'title' => 'Vergunning']], $read['rows']['myCases']);
	}//end testAnExampleResidentsPageReadsWithTheirOwnSubjectAndIsAudited()

	public function testThePreviewCarriesNothingToActWith(): void {
		$this->lookup->method('bySubjectRef')->willReturn(['subjectRef' => 'sanne', 'status' => 'active']);
		$this->registry->method('aggregateFor')->willReturn(self::aggregate());
		$this->rows->method('rows')->willReturn([]);

		$read = $this->preview()->read($this->createMock(IRequest::class), self::PORTAL, self::EXAMPLE, self::TARGET);

		$this->assertArrayNotHasKey('rowActions', $read['collections']['myCases']);
		$this->assertArrayNotHasKey('actions', $read);
		$this->assertArrayNotHasKey('token', $read);
	}//end testThePreviewCarriesNothingToActWith()

	public function testAListedAccountReadsThroughItsPortalAccount(): void {
		$this->store->expects($this->once())->method('get')->with('portaliq', 'portalAccount', 'acc-fenna')
			->willReturn(['subjectRef' => 'kvk-12345678', 'audience' => 'supplier', 'organisation' => 'org-2', 'status' => 'active']);
		$this->registry->expects($this->once())->method('aggregateFor')->with($this->callback(
			static fn (array $subject): bool => $subject['subjectRef'] === 'kvk-12345678' && $subject['audience'] === 'supplier' && $subject['roles'] === ['supplier:read']
		))->willReturn(self::aggregate());
		$this->rows->method('rows')->willReturn([]);

		$this->assertNotNull($this->preview()->read($this->createMock(IRequest::class), self::PORTAL, self::LISTED, self::TARGET));
	}//end testAListedAccountReadsThroughItsPortalAccount()

	public function testAnInactiveOrMissingAccountReadsNothing(): void {
		$this->store->method('get')->willReturn(['subjectRef' => 'kvk-12345678', 'status' => 'removed']);
		$this->lookup->method('bySubjectRef')->willReturn(null);
		$this->registry->expects($this->never())->method('aggregateFor');
		$this->auditor->expects($this->never())->method('record');

		$this->assertNull($this->preview()->read($this->createMock(IRequest::class), self::PORTAL, self::LISTED, self::TARGET));
		$this->assertNull($this->preview()->read($this->createMock(IRequest::class), self::PORTAL, self::EXAMPLE, self::TARGET));
	}//end testAnInactiveOrMissingAccountReadsNothing()

	public function testAPageTheAccountDoesNotGetIsNotFoundAndNotAudited(): void {
		$this->lookup->method('bySubjectRef')->willReturn(['subjectRef' => 'sanne', 'status' => 'active']);
		$this->registry->method('aggregateFor')->willReturn(self::aggregate());
		$this->rows->expects($this->never())->method('rows');
		$this->auditor->expects($this->never())->method('record');

		$this->assertNull($this->preview()->read($this->createMock(IRequest::class), self::PORTAL, self::EXAMPLE, ['app' => 'dossiq', 'page' => 'elsewhere', 'editor' => 'redacteur']));
		$this->assertNull($this->preview()->read($this->createMock(IRequest::class), self::PORTAL, self::EXAMPLE, ['app' => 'pipelinq', 'page' => 'cases', 'editor' => 'redacteur']));
	}//end testAPageTheAccountDoesNotGetIsNotFoundAndNotAudited()

	public function testAnExampleResidentWithoutASubjectReadsAsTheirOwnAccountName(): void {
		$this->lookup->method('bySubjectRef')->willReturn(['status' => 'active', 'organisation' => 'org-1']);

		$subject = $this->preview()->subjectOf(self::PORTAL, self::EXAMPLE);

		$this->assertSame('sanne', $subject['subjectRef']);
		$this->assertSame('client', $subject['audience']);
	}//end testAnExampleResidentWithoutASubjectReadsAsTheirOwnAccountName()

	public function testAListedAccountWithoutASubjectIsNobody(): void {
		$this->store->method('get')->willReturn(['status' => 'active', 'organisation' => 'org-2']);

		$this->assertNull($this->preview()->subjectOf(self::PORTAL, self::LISTED));
	}//end testAListedAccountWithoutASubjectIsNobody()

	public function testAnEmptyPageIsNotFoundAndAStrayCollectionIsPassedOver(): void {
		$this->lookup->method('bySubjectRef')->willReturn(['subjectRef' => 'sanne', 'status' => 'active']);
		$aggregate = self::aggregate();
		array_unshift($aggregate['contributions'][0]['collections'], 'not-a-collection', ['register' => 'dossiq']);
		$this->registry->method('aggregateFor')->willReturn($aggregate);
		$this->rows->method('rows')->willReturn([]);

		$this->assertNull($this->preview()->read($this->createMock(IRequest::class), self::PORTAL, self::EXAMPLE, ['app' => 'dossiq', 'page' => '', 'editor' => 'redacteur']));
		$read = $this->preview()->read($this->createMock(IRequest::class), self::PORTAL, self::EXAMPLE, self::TARGET);
		$this->assertSame(['myCases'], array_keys($read['collections']));
	}//end testAnEmptyPageIsNotFoundAndAStrayCollectionIsPassedOver()
}//end class
