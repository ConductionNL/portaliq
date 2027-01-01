<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CaseTypeNames;
use OCA\Portaliq\Service\CaseTypeReader;
use OCA\Portaliq\Service\Identity\PortalMandateService;
use OCA\Portaliq\Service\PortalCaseListReader;
use OCA\Portaliq\Service\PortalObjectReader;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;

/**
 * portal-identity-space REQ-PIS-004: "Mijn zaken" is every `kind: cases`
 * collection the subject's contributions declare, each read through its own
 * scoping, so a case a case app attached to the account by claim before the
 * first login is on the list at that first login.
 *
 * @spec openspec/specs/portal-identity-space/spec.md
 */
class PortalCaseListReaderTest extends TestCase {

	public function testACaseAttachedByClaimIsListed(): void {
		$reader = $this->readerReturning([['reference' => 'ZAAK-1', 'created' => '2026-09-10T10:00:00+00:00']]);
		$cases = new PortalCaseListReader($reader);

		$rows = $cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->casesCollection()));

		$this->assertCount(1, $rows);
		$this->assertSame('ZAAK-1', $rows[0]['reference']);
		$this->assertSame('dossiq', $rows[0]['_source']['appId']);

	}//end testACaseAttachedByClaimIsListed()

	/**
	 * signin-eherkenning-branch REQ-SEB-002: "My cases" for a session
	 * restricted to a branch lists that branch's cases only, and nothing of a
	 * case collection that declares no branch field.
	 */
	public function testARestrictedSessionListsOnlyItsBranchsCases(): void {
		$reader = $this->readerReturning([
			['reference' => 'ZAAK-1', 'vestiging' => '000012345678'],
			['reference' => 'ZAAK-2', 'vestiging' => '000087654321'],
		]);
		$cases = new PortalCaseListReader($reader);
		$subject = $this->subject() + ['branch' => '000012345678', 'branchRestricted' => true];

		$own = $cases->listCases(subject: $subject, aggregate: $this->aggregate(collection: $this->casesCollection() + ['branchField' => 'vestiging']));
		$this->assertSame(['ZAAK-1'], array_column($own, 'reference'));

		$none = $cases->listCases(subject: $subject, aggregate: $this->aggregate(collection: $this->casesCollection()));
		$this->assertSame([], $none);

		$all = $cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->casesCollection() + ['branchField' => 'vestiging']));
		$this->assertCount(2, $all, 'a session without a branch lists every case');

	}//end testARestrictedSessionListsOnlyItsBranchsCases()

	/**
	 * operate-show-per-case-type REQ-OSC-002: a case of a type the portal
	 * hides leaves "My cases"; the other types stay, and so does a case whose
	 * type is held as a reference object.
	 *
	 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-hidden-case-type-does-not-reach-residents-req-osc-002
	 */
	public function testHiddenCaseTypeIsNotListed(): void {
		$reader = $this->readerReturning([
			['reference' => 'VERGUNNING-1', 'caseType' => 'omgevingsvergunning'],
			['reference' => 'HANDHAVING-1', 'caseType' => 'handhaving'],
			['reference' => 'HANDHAVING-2', 'caseType' => ['id' => 'handhaving']],
		]);
		$cases = new PortalCaseListReader($reader, $this->mandateService());

		$own = $cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->mandatedCollection()), hiddenCaseTypes: ['handhaving']);
		$this->assertSame(['VERGUNNING-1'], array_column($own, 'reference'));

		$mandated = $cases->listMandatedCases(
			subject: $this->subject(),
			aggregate: $this->aggregate(collection: $this->mandatedCollection()),
			mandates: [$this->mandate()],
			hiddenCaseTypes: ['handhaving']
		);
		$this->assertSame(['VERGUNNING-1'], array_column($mandated, 'reference'));
	}//end testHiddenCaseTypeIsNotListed()

	/**
	 * A portal that hides nothing lists both cases, whatever another portal
	 * of the same organisation hides.
	 *
	 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-hidden-case-type-does-not-reach-residents-req-osc-002
	 */
	public function testOtherPortalUnaffected(): void {
		$reader = $this->readerReturning([
			['reference' => 'VERGUNNING-1', 'caseType' => 'omgevingsvergunning'],
			['reference' => 'HANDHAVING-1', 'caseType' => 'handhaving'],
		]);
		$cases = new PortalCaseListReader($reader);

		$rows = $cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->casesCollection()), hiddenCaseTypes: []);

		$this->assertSame(['VERGUNNING-1', 'HANDHAVING-1'], array_column($rows, 'reference'));
	}//end testOtherPortalUnaffected()

	public function testTheClaimScopingIsPassedToTheReader(): void {
		$seen = [];
		$reader = $this->getMockBuilder(PortalObjectReader::class)
			->disableOriginalConstructor()
			->onlyMethods(['readCollection'])
			->getMock();
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation = '', int $limit = 200, string $scopeClaim = '', string $contributingApp = '', mixed $via = null, string $audience = '', mixed $fields = null, array $filter = []) use (&$seen): array {
				$seen = ['scopeClaim' => $scopeClaim, 'contributingApp' => $contributingApp, 'subjectRef' => $subjectRef];
				return [];
			}
		);

		(new PortalCaseListReader($reader))->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->casesCollection()));

		$this->assertSame('linkedRequesterId', $seen['scopeClaim']);
		$this->assertSame('dossiq', $seen['contributingApp']);
		$this->assertSame('subject-1', $seen['subjectRef']);

	}//end testTheClaimScopingIsPassedToTheReader()

	/**
	 * Every read argument reaches the reader, the scope field falling back to subjectRef.
	 *
	 * @return void
	 */
	public function testEveryCollectionAndSubjectArgumentReachesTheReader(): void {
		$seen = [];
		$reader = $this->getMockBuilder(PortalObjectReader::class)
			->disableOriginalConstructor()
			->onlyMethods(['readCollection'])
			->getMock();
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation = '', int $limit = 200, string $scopeClaim = '', string $contributingApp = '', mixed $via = null, string $audience = '', mixed $fields = null, array $filter = []) use (&$seen): array {
				$seen = func_get_args();
				return [];
			}
		);
		$collection = $this->casesCollection();
		unset($collection['scopeField']);
		$collection['via'] = ['schema' => 'machtiging'];
		$collection['fields'] = ['reference'];
		$collection['filter'] = ['status' => 'open'];

		(new PortalCaseListReader($reader))->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection));

		$this->assertSame(
			['dossiq', 'zaak', 'subjectRef', 'subject-1', 'gemeente-x', 200, 'linkedRequesterId', 'dossiq', ['schema' => 'machtiging'], 'client', ['reference'], ['status' => 'open']],
			$seen
		);
	}//end testEveryCollectionAndSubjectArgumentReachesTheReader()

	public function testACollectionOfAnotherKindIsNotRead(): void {
		$reader = $this->readerReturning([['reference' => 'MSG-1']]);
		$collection = $this->casesCollection();
		$collection['kind'] = 'inbox';

		$rows = (new PortalCaseListReader($reader))->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection));

		$this->assertSame([], $rows);

	}//end testACollectionOfAnotherKindIsNotRead()

	public function testACollectionWithNothingToScopeItByIsSkippedRatherThanReadWhole(): void {
		$reader = $this->readerReturning([['reference' => 'EVERY-CASE-EVER']]);
		$collection = $this->casesCollection();
		$collection['scopeField'] = '';
		$collection['scopeClaim'] = '';

		$rows = (new PortalCaseListReader($reader))->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection));

		$this->assertSame([], $rows);

	}//end testACollectionWithNothingToScopeItByIsSkippedRatherThanReadWhole()

	public function testACollectionAboveTheSubjectsTrustIsSkipped(): void {
		$reader = $this->readerReturning([['reference' => 'ZAAK-1']]);
		$collection = $this->casesCollection();
		$collection['minTrust'] = 'high';
		$subject = $this->subject();
		$subject['trust'] = 'low';

		$rows = (new PortalCaseListReader($reader))->listCases(subject: $subject, aggregate: $this->aggregate(collection: $collection));

		$this->assertSame([], $rows);

	}//end testACollectionAboveTheSubjectsTrustIsSkipped()

	/**
	 * A case two collections of one app hold, Mijn zaken and a theme's cases,
	 * is listed once, stamped by the first collection.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/specs/life-domain-themes/spec.md
	 */
	public function testACaseTwoCollectionsHoldIsListedOnce(): void {
		$reader = $this->readerReturning(
			rows: [
				['id' => 'case-1', 'reference' => 'ZAAK-1'],
				['id' => 'case-2', 'reference' => 'ZAAK-2'],
			]
		);
		$theme = $this->casesCollection();
		$theme['id'] = 'parkerenZaken';
		$theme['theme'] = 'parkeren';
		$aggregate = ['contributions' => [['app' => 'dossiq', 'label' => 'Zaken', 'collections' => [$this->casesCollection(), $theme]]]];

		$rows = (new PortalCaseListReader(reader: $reader))->listCases(subject: $this->subject(), aggregate: $aggregate);

		$this->assertSame(expected: ['ZAAK-1', 'ZAAK-2'], actual: array_column(array: $rows, column_key: 'reference'));
		$sources = array_column(array: $rows, column_key: '_source');
		$this->assertSame(expected: ['cases', 'cases'], actual: array_column(array: $sources, column_key: 'collection'));
	}//end testACaseTwoCollectionsHoldIsListedOnce()

	public function testTheNewestCaseComesFirst(): void {
		$reader = $this->readerReturning([
			['reference' => 'OLD', 'created' => '2026-01-01T00:00:00+00:00'],
			['reference' => 'NEW', 'created' => '2026-09-01T00:00:00+00:00'],
		]);

		$rows = (new PortalCaseListReader($reader))->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->casesCollection()));

		$this->assertSame(['NEW', 'OLD'], array_column($rows, 'reference'));

	}//end testTheNewestCaseComesFirst()

	/**
	 * cases-my-cases-page REQ-CMC-002: a row is closed when the collection's
	 * declared closed field holds a value; a collection that declares none
	 * marks every row open. The mandated rows carry the same marker.
	 *
	 * @spec openspec/specs/portal-my-cases/spec.md#requirement-open-and-closed-cases-are-told-apart-by-a-declared-field-req-cmc-002
	 */
	public function testEachRowSaysWhetherItIsClosedByTheDeclaredField(): void {
		$reader = $this->readerReturning([
			['reference' => 'OPEN-1', 'caseType' => 'vergunning', 'endDate' => null],
			['reference' => 'OPEN-2', 'caseType' => 'vergunning', 'endDate' => ''],
			['reference' => 'CLOSED-1', 'caseType' => 'vergunning', 'endDate' => '2026-09-01'],
		]);
		$collection = $this->mandatedCollection();
		$collection['closedField'] = 'endDate';
		$cases = new PortalCaseListReader($reader, $this->mandateService());

		$own = $cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection));
		$this->assertSame(
			['OPEN-1' => false, 'OPEN-2' => false, 'CLOSED-1' => true],
			array_column($own, '_closed', 'reference')
		);

		$mandated = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection), mandates: [$this->mandate()]);
		$this->assertSame(
			['OPEN-1' => false, 'OPEN-2' => false, 'CLOSED-1' => true],
			array_column($mandated, '_closed', 'reference')
		);

		unset($collection['closedField']);
		$silent = $cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection));
		$this->assertSame([false, false, false], array_column($silent, '_closed'));

	}//end testEachRowSaysWhetherItIsClosedByTheDeclaredField()

	/**
	 * A case whose status is a reference reads by the words the collection
	 * names for it, on the own list and the mandated one. The raw status stays
	 * on the row, and a row without words carries no label at all.
	 *
	 * @spec openspec/specs/portal-my-cases/spec.md
	 */
	public function testEachRowCarriesTheStatusWordsTheCollectionNames(): void {
		$reader = $this->readerReturning([
			['reference' => 'WORDS', 'caseType' => 'vergunning', 'status' => 'uuid-b001', 'statusPublicLabel' => 'Ontvangen'],
			['reference' => 'BLANK', 'caseType' => 'vergunning', 'status' => 'uuid-b002', 'statusPublicLabel' => ' '],
			['reference' => 'NONE', 'caseType' => 'vergunning', 'status' => 'uuid-b003', 'statusPublicLabel' => null],
		]);
		$collection = $this->mandatedCollection();
		$collection['statusLabelField'] = 'statusPublicLabel';
		$cases = new PortalCaseListReader($reader, $this->mandateService());

		$own = $cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection));
		$this->assertSame(['WORDS' => 'Ontvangen'], array_column($own, '_statusLabel', 'reference'));
		$this->assertSame(['WORDS' => 'uuid-b001', 'BLANK' => 'uuid-b002', 'NONE' => 'uuid-b003'], array_column($own, 'status', 'reference'));

		$mandated = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection), mandates: [$this->mandate()]);
		$this->assertSame(['WORDS' => 'Ontvangen'], array_column($mandated, '_statusLabel', 'reference'));

		unset($collection['statusLabelField']);
		$silent = $cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection));
		$this->assertSame([], array_column($silent, '_statusLabel'));

	}//end testEachRowCarriesTheStatusWordsTheCollectionNames()

	/**
	 * cases-my-cases-page REQ-CMC-001: newest first also when the row carries
	 * no `created` of its own, by the record's own creation date.
	 *
	 * @spec openspec/specs/portal-my-cases/spec.md#requirement-your-cases-from-every-app-in-one-list-req-cmc-001
	 */
	public function testTheNewestCaseComesFirstByTheRecordDate(): void {
		$reader = $this->readerReturning([
			['reference' => 'OLD', '@self' => ['created' => '2026-01-01T00:00:00+00:00']],
			['reference' => 'NEW', '@self' => ['created' => '2026-09-01T00:00:00+00:00']],
		]);

		$rows = (new PortalCaseListReader($reader))->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->casesCollection()));

		$this->assertSame(['NEW', 'OLD'], array_column($rows, 'reference'));

	}//end testTheNewestCaseComesFirstByTheRecordDate()

	public function testMalformedContributionsAndCollectionsAreSkipped(): void {
		$seen = [];
		$reader = $this->getMockBuilder(PortalObjectReader::class)->disableOriginalConstructor()->onlyMethods(['readCollection'])->getMock();
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef) use (&$seen): array {
				$seen[] = $scopeField.'='.$subjectRef;
				return [['reference' => 'R-'.$subjectRef, 'caseType' => 'vergunning']];
			}
		);
		$cases = new PortalCaseListReader($reader, $this->mandateService());
		$other = $this->mandatedCollection();
		$other['kind'] = 'documents';
		$aggregate = ['contributions' => ['not-a-contribution', ['app' => 'dossiq', 'label' => 'Zaken', 'collections' => ['not-a-collection', $other]]]];

		$this->assertSame([], $cases->listCases(subject: $this->subject(), aggregate: $aggregate));
		$this->assertSame([], $cases->listMandatedCases(subject: $this->subject(), aggregate: $aggregate, mandates: [$this->mandate()]));
		$this->assertSame([], $seen);

	}//end testMalformedContributionsAndCollectionsAreSkipped()

	public function testAMandateForNoPartyReadsNothingAndAnEmptyEntityIsSkipped(): void {
		$seen = [];
		$reader = $this->getMockBuilder(PortalObjectReader::class)->disableOriginalConstructor()->onlyMethods(['readCollection'])->getMock();
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef) use (&$seen): array {
				$seen[] = $subjectRef;
				return [['reference' => 'R-'.$subjectRef, 'caseType' => 'vergunning']];
			}
		);
		$cases = new PortalCaseListReader($reader, $this->mandateService());
		$aggregate = $this->aggregate(collection: $this->mandatedCollection());

		$nobody = $this->mandate();
		$nobody['onBehalfOf'] = '';
		$nobody['organisation'] = '';
		$this->assertSame([], $cases->listMandatedCases(subject: $this->subject(), aggregate: $aggregate, mandates: [$nobody]));
		$this->assertSame([], $seen, 'a mandate held for no party reads nothing');

		$withEmpty = $this->mandate();
		$withEmpty['_entities'] = ['', 'kvk-12345678'];
		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $aggregate, mandates: [$withEmpty]);
		$this->assertNotSame([], $seen);
		foreach ($seen as $party) {
			$this->assertStringEndsWith('kvk-12345678', $party, 'the empty entity is never read');
		}
		$this->assertSame(['kvk-12345678'], array_values(array_unique(array_column($rows, '_entity'))));

	}//end testAMandateForNoPartyReadsNothingAndAnEmptyEntityIsSkipped()

	public function testWithoutAMandateServiceAMandateReadsNothing(): void {
		$reader = $this->getMockBuilder(PortalObjectReader::class)->disableOriginalConstructor()->onlyMethods(['readCollection'])->getMock();
		$reader->expects($this->never())->method('readCollection');
		$cases = new PortalCaseListReader($reader);

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->mandatedCollection()), mandates: [$this->mandate()]);

		$this->assertSame([], $rows);

	}//end testWithoutAMandateServiceAMandateReadsNothing()

	public function testWithNoMandateNoOrganisationCaseIsRead(): void {
		$reader = $this->readerReturning([['reference' => 'COLLEGA-1']]);
		$cases = new PortalCaseListReader($reader, $this->mandateService());

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->mandatedCollection()), mandates: []);

		$this->assertSame([], $rows);

	}//end testWithNoMandateNoOrganisationCaseIsRead()

	public function testACollectionDeclaringNoPartyFieldIsNeverReadByAMandate(): void {
		$reader = $this->readerReturning([['reference' => 'EVERY-CASE-EVER']]);
		$collection = $this->mandatedCollection();
		unset($collection['mandateField']);
		$cases = new PortalCaseListReader($reader, $this->mandateService());

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection), mandates: [$this->mandate()]);

		$this->assertSame([], $rows);

	}//end testACollectionDeclaringNoPartyFieldIsNeverReadByAMandate()

	public function testTheMandatedCaseNamesTheMandateThatGrantsIt(): void {
		$reader = $this->readerReturning([['reference' => 'COLLEGA-1', 'caseType' => 'vergunning']]);
		$cases = new PortalCaseListReader($reader, $this->mandateService());

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->mandatedCollection()), mandates: [$this->mandate()]);

		$this->assertCount(1, $rows);
		$this->assertSame('Voorbeeld B.V.', $rows[0]['_mandate']['label']);

	}//end testTheMandatedCaseNamesTheMandateThatGrantsIt()

	public function testAMandateNarrowerThanTheOrganisationListsOnlyItsOwnTypes(): void {
		$reader = $this->readerReturning([
			['reference' => 'VERGUNNING-1', 'caseType' => 'vergunning'],
			['reference' => 'MELDING-1', 'caseType' => 'melding'],
		]);
		$cases = new PortalCaseListReader($reader, $this->mandateService());

		$rows = $cases->listMandatedCases(
			subject: $this->subject(),
			aggregate: $this->aggregate(collection: $this->mandatedCollection()),
			mandates: [$this->mandate(caseTypes: ['vergunning'])]
		);

		$this->assertSame(['VERGUNNING-1'], array_column($rows, 'reference'));

	}//end testAMandateNarrowerThanTheOrganisationListsOnlyItsOwnTypes()

	public function testTheMandateReadsByThePartyFieldNotBySubject(): void {
		$seen = [];
		$reader = $this->getMockBuilder(PortalObjectReader::class)
			->disableOriginalConstructor()
			->onlyMethods(['readCollection'])
			->getMock();
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation = '', int $limit = 200, string $scopeClaim = '', string $contributingApp = '', mixed $via = null, string $audience = '', mixed $fields = null, array $filter = []) use (&$seen): array {
				$seen = ['scopeField' => $scopeField, 'subjectRef' => $subjectRef];
				return [];
			}
		);

		(new PortalCaseListReader($reader, $this->mandateService()))->listMandatedCases(
			subject: $this->subject(),
			aggregate: $this->aggregate(collection: $this->mandatedCollection()),
			mandates: [$this->mandate()]
		);

		$this->assertSame('requesterOrganisation', $seen['scopeField']);
		$this->assertSame('kvk-12345678', $seen['subjectRef']);

	}//end testTheMandateReadsByThePartyFieldNotBySubject()

	/**
	 * session-party-reaches-the-case-app: an eHerkenning session with its
	 * company's number also reads the collection by the party field, as the
	 * company in both stored forms, whoever of the company filed the case.
	 *
	 * @spec openspec/specs/portal-my-cases/spec.md#requirement-a-company-session-lists-the-cases-filed-for-its-company
	 */
	public function testACompanySessionListsTheCasesFiledForItsCompany(): void {
		$seen   = [];
		$reader = $this->getMockBuilder(PortalObjectReader::class)
			->disableOriginalConstructor()
			->onlyMethods(['readCollection'])
			->getMock();
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation = '', int $limit = 200, string $scopeClaim = '', string $contributingApp = '', mixed $via = null, string $audience = '', mixed $fields = null, array $filter = []) use (&$seen): array {
				$seen[] = $scopeField . '=' . $subjectRef;
				$rows   = [
					'requester=subject-1' => [['id' => 'own', 'reference' => 'OWN', 'created' => '2026-12-01T10:00:00+00:00']],
					'requesterOrganisation=kvk:12345678' => [
						['id' => 'own', 'reference' => 'OWN', 'created' => '2026-12-01T10:00:00+00:00'],
						['id' => 'colleague', 'reference' => 'COLLEAGUE', 'created' => '2026-12-02T10:00:00+00:00'],
					],
					'requesterOrganisation=12345678' => [['id' => 'old', 'reference' => 'OLD', 'created' => '2026-11-01T10:00:00+00:00']],
				];
				return ($rows[$scopeField . '=' . $subjectRef] ?? []);
			}
		);

		$subject = $this->subject() + ['provider' => 'eherkenning', 'kvk' => '12345678', 'audience' => 'business'];
		$rows    = (new PortalCaseListReader($reader))->listCases(subject: $subject, aggregate: $this->aggregate(collection: $this->mandatedCollection()));

		$this->assertSame(['COLLEAGUE', 'OWN', 'OLD'], array_column($rows, 'reference'));
		$this->assertSame(['requester=subject-1', 'requesterOrganisation=kvk:12345678', 'requesterOrganisation=12345678'], $seen);
	}//end testACompanySessionListsTheCasesFiledForItsCompany()

	/**
	 * Only a company session reads by the party: a person, an eHerkenning
	 * session without a KVK number and a collection without a party field
	 * read their own cases only.
	 *
	 * @spec openspec/specs/portal-my-cases/spec.md#requirement-a-company-session-lists-the-cases-filed-for-its-company
	 */
	public function testNoOtherSessionReadsByTheParty(): void {
		foreach ([
			[$this->subject(), $this->mandatedCollection()],
			[$this->subject() + ['provider' => 'eherkenning'], $this->mandatedCollection()],
			[$this->subject() + ['provider' => 'eherkenning', 'kvk' => '12345678'], $this->casesCollection()],
		] as [$subject, $collection]) {
			$seen   = [];
			$reader = $this->getMockBuilder(PortalObjectReader::class)
				->disableOriginalConstructor()
				->onlyMethods(['readCollection'])
				->getMock();
			$reader->method('readCollection')->willReturnCallback(
				function (string $register, string $schema, string $scopeField, string $subjectRef) use (&$seen): array {
					$seen[] = $scopeField;
					return [];
				}
			);

			(new PortalCaseListReader($reader))->listCases(subject: $subject, aggregate: $this->aggregate(collection: $collection));
			$this->assertNotContains('requesterOrganisation', $seen);
		}
	}//end testNoOtherSessionReadsByTheParty()

	public function testACaseTypeThatDeclaresNothingIsNotReachableThroughAParent(): void {
		$reader = $this->readerReturning([['reference' => 'SUB-1', 'caseType' => 'vergunning']]);
		$cases = new PortalCaseListReader($reader, $this->mandateService());
		$mandate = $this->mandate();
		$mandate['_entities'] = ['kvk-12345678', 'kvk-subsidiary'];

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->mandatedCollection()), mandates: [$mandate]);

		// Only the entity the mandate NAMES answers; the subsidiary's rows are
		// excluded because the collection declares no parent-reachable type.
		foreach ($rows as $row) {
			$this->assertSame('kvk-12345678', $row['_entity']);
		}

	}//end testACaseTypeThatDeclaresNothingIsNotReachableThroughAParent()

	public function testADeclaredTypeIsReachableThroughAParentAndNamesItsEntity(): void {
		$reader = $this->readerReturning([['reference' => 'SUB-1', 'caseType' => 'vergunning']]);
		$collection = $this->mandatedCollection();
		$collection['parentReachableTypes'] = ['vergunning'];
		$cases = new PortalCaseListReader($reader, $this->mandateService());
		$mandate = $this->mandate();
		$mandate['_entities'] = ['kvk-12345678', 'kvk-subsidiary'];

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection), mandates: [$mandate]);

		$entities = array_column($rows, '_entity');
		$this->assertContains('kvk-subsidiary', $entities);
		$this->assertSame('Voorbeeld B.V.', $rows[0]['_mandate']['label']);

	}//end testADeclaredTypeIsReachableThroughAParentAndNamesItsEntity()

	public function testAnUndeclaredTypeStaysWithItsOwnEntityEvenWhenOthersAreDeclared(): void {
		$reader = $this->readerReturning([['reference' => 'SUB-M', 'caseType' => 'melding']]);
		$collection = $this->mandatedCollection();
		$collection['parentReachableTypes'] = ['vergunning'];
		$cases = new PortalCaseListReader($reader, $this->mandateService());
		$mandate = $this->mandate();
		$mandate['_entities'] = ['kvk-12345678', 'kvk-subsidiary'];

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection), mandates: [$mandate]);

		$this->assertNotContains('kvk-subsidiary', array_column($rows, '_entity'));

	}//end testAnUndeclaredTypeStaysWithItsOwnEntityEvenWhenOthersAreDeclared()

	/**
	 * A real mandate service over a reader that is never used: only `describe`
	 * and `covers` are called on this path, and both are pure.
	 *
	 * @return PortalMandateService
	 */
	/**
	 * site-mijn-omgeving-components REQ-SMO-030: each own and mandated row of
	 * a collection with a case type source names its type, read once per
	 * list, the source's label field first.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-my-cases/spec.md#requirement-my-cases-must-name-each-cases-type-req-smo-030
	 */
	public function testEachRowCarriesItsCaseTypeName(): void {
		$reader = $this->readerReturning([
			['reference' => 'WOO-1', 'caseType' => 'type-woo'],
			['reference' => 'WOO-2', 'caseType' => ['id' => 'type-woo']],
			['reference' => 'VERG-1', 'caseType' => 'type-verg'],
		]);
		$objects = $this->caseTypeObjects([
			['id' => 'type-woo', 'title' => 'Woo verzoek (intern)', 'publicName' => 'Woo-verzoek'],
			['@self' => ['id' => 'type-verg'], 'name' => 'Omgevingsvergunning'],
		]);
		$cases = new PortalCaseListReader($reader, $this->mandateService(), typeNames: new CaseTypeNames(new CaseTypeReader($this->container($objects), new NullLogger())));
		$collection = $this->mandatedCollection() + ['caseTypeSource' => ['register' => 'dossiq', 'schema' => 'caseType', 'labelField' => 'publicName']];

		$own = $cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection));
		$this->assertSame(
			['WOO-1' => 'Woo-verzoek', 'WOO-2' => 'Woo-verzoek', 'VERG-1' => 'Omgevingsvergunning'],
			array_column($own, '_caseTypeName', 'reference')
		);

		$mandated = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $collection), mandates: [$this->mandate()]);
		$this->assertSame('Woo-verzoek', $mandated[0]['_caseTypeName']);
		$this->assertSame(1, $objects->reads, 'one read of the source for the whole request');
	}//end testEachRowCarriesItsCaseTypeName()

	/**
	 * A type the source does not know, a row without a type and a collection
	 * without a source all leave the row without a name, never with an id.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-my-cases/spec.md#requirement-my-cases-must-name-each-cases-type-req-smo-030
	 */
	public function testAnUnknownTypeLeavesNoName(): void {
		$reader = $this->readerReturning([
			['reference' => 'X-1', 'caseType' => 'type-gone'],
			['reference' => 'X-2'],
		]);
		$objects = $this->caseTypeObjects([['id' => 'type-woo', 'title' => 'Woo-verzoek'], ['id' => 'type-blank', 'title' => '  ']]);
		$names = new CaseTypeNames(new CaseTypeReader($this->container($objects), new NullLogger()));
		$cases = new PortalCaseListReader($reader, typeNames: $names);

		$withSource = $this->casesCollection() + ['caseTypeSource' => ['register' => 'dossiq', 'schema' => 'caseType']];
		foreach ($cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $withSource)) as $row) {
			$this->assertArrayNotHasKey('_caseTypeName', $row);
		}

		$objects->reads = 0;
		foreach ($cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->casesCollection())) as $row) {
			$this->assertArrayNotHasKey('_caseTypeName', $row);
		}

		$halfSource = $this->casesCollection() + ['caseTypeSource' => ['register' => 'dossiq', 'schema' => '']];
		foreach ($cases->listCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $halfSource)) as $row) {
			$this->assertArrayNotHasKey('_caseTypeName', $row);
		}

		$this->assertSame(0, $objects->reads, 'no source, or half a source, no read');
		$this->assertArrayNotHasKey('_caseTypeName', $names->stamp(row: [], collection: $withSource, typeId: 'type-blank'));
	}//end testAnUnknownTypeLeavesNoName()

	/**
	 * A stand-in for OpenRegister's ObjectService answering case types.
	 *
	 * @param array<int, array<string, mixed>> $types The case types.
	 *
	 * @return object
	 */
	private function caseTypeObjects(array $types): object {
		return new class($types) {
			/**
			 * How many lists were read.
			 *
			 * @var int
			 */
			public int $reads = 0;

			/**
			 * Constructor.
			 *
			 * @param array<int, array<string, mixed>> $types The case types.
			 */
			public function __construct(private array $types) {
			}

			/**
			 * @param string $register The register.
			 *
			 * @return void
			 */
			public function setRegister(string $register): void {
			}

			/**
			 * @param string $schema The schema.
			 *
			 * @return void
			 */
			public function setSchema(string $schema): void {
			}

			/**
			 * @param array<string, mixed> $config The query.
			 * @param bool $_rbac RBAC.
			 * @param bool $_multitenancy Multitenancy.
			 *
			 * @return array<int, array<string, mixed>>
			 */
			public function findAll(array $config = [], bool $_rbac = true, bool $_multitenancy = true): array {
				$this->reads++;
				return $this->types;
			}
		};
	}//end caseTypeObjects()

	/**
	 * A container that hands out the object service stand-in.
	 *
	 * @param object $objects The stand-in.
	 *
	 * @return ContainerInterface
	 */
	private function container(object $objects): ContainerInterface {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($objects);

		return $container;
	}//end container()

	/**
	 * A case app that stores the represented party typed (`subject:<uid>`)
	 * lists the case for the representative: Linda acting for Henk
	 * (mandate-reads-the-typed-party REQ-MTP-001).
	 *
	 * @spec openspec/specs/portal-mandates/spec.md#requirement-a-mandated-case-list-reads-the-party-in-its-typed-and-its-bare-form-req-mtp-001
	 */
	public function testAPartyStoredTypedOpensTheCasesOfItsMandate(): void {
		$cases = new PortalCaseListReader($this->readerByParty(['subject:henk' => [['id' => 'case-1', 'reference' => 'ZAAK-1']]]), $this->mandateService());

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->mandatedCollection()), mandates: [$this->henksMandate()]);

		$this->assertSame(['ZAAK-1'], array_column($rows, 'reference'));
	}//end testAPartyStoredTypedOpensTheCasesOfItsMandate()

	/**
	 * A case written before the typed form, with the party bare, still opens.
	 *
	 * @spec openspec/specs/portal-mandates/spec.md#requirement-a-mandated-case-list-reads-the-party-in-its-typed-and-its-bare-form-req-mtp-001
	 */
	public function testAPartyStoredBareStillOpensTheCasesOfItsMandate(): void {
		$cases = new PortalCaseListReader($this->readerByParty(['henk' => [['id' => 'case-2', 'reference' => 'ZAAK-2']]]), $this->mandateService());

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->mandatedCollection()), mandates: [$this->henksMandate()]);

		$this->assertSame(['ZAAK-2'], array_column($rows, 'reference'));
	}//end testAPartyStoredBareStillOpensTheCasesOfItsMandate()

	/**
	 * A case both reads find is listed once; cases found one way each are
	 * both listed.
	 *
	 * @spec openspec/specs/portal-mandates/spec.md#requirement-a-mandated-case-list-reads-the-party-in-its-typed-and-its-bare-form-req-mtp-001
	 */
	public function testACaseFoundByBothFormsIsListedOnce(): void {
		$shared = ['id' => 'case-1', 'reference' => 'ZAAK-1'];
		$reader = $this->readerByParty([
			'subject:henk' => [$shared, ['@self' => ['id' => 'case-3'], 'reference' => 'ZAAK-3']],
			'henk'         => [$shared, ['@self' => ['id' => 'case-3'], 'reference' => 'ZAAK-3'], ['id' => 'case-2', 'reference' => 'ZAAK-2']],
		]);
		$cases  = new PortalCaseListReader($reader, $this->mandateService());

		$rows = $cases->listMandatedCases(subject: $this->subject(), aggregate: $this->aggregate(collection: $this->mandatedCollection()), mandates: [$this->henksMandate()]);
		$references = array_column($rows, 'reference');
		sort($references);

		$this->assertSame(['ZAAK-1', 'ZAAK-2', 'ZAAK-3'], $references);
	}//end testACaseFoundByBothFormsIsListedOnce()

	/**
	 * Henk's mandate to Linda, typed as portaliq writes it.
	 *
	 * @return array<string, mixed>
	 */
	private function henksMandate(): array {
		return [
			'uuid' => 'mandate-henk',
			'subjectRef' => 'subject-1',
			'organisation' => 'gemeente-x',
			'onBehalfOf' => 'subject:henk',
			'label' => 'Henk',
			'caseTypes' => [],
			'status' => 'active',
		];
	}//end henksMandate()

	/**
	 * A reader double that answers by the party it is asked for, as a case
	 * app's store does.
	 *
	 * @param array<string, array<int, array<string, mixed>>> $byParty The rows per stored party value.
	 *
	 * @return PortalObjectReader
	 */
	private function readerByParty(array $byParty): PortalObjectReader {
		$reader = $this->getMockBuilder(PortalObjectReader::class)
			->disableOriginalConstructor()
			->onlyMethods(['readCollection'])
			->getMock();
		$reader->method('readCollection')->willReturnCallback(
			static fn (string $register, string $schema, string $scopeField, string $subjectRef): array => ($byParty[$subjectRef] ?? [])
		);

		return $reader;
	}//end readerByParty()

	private function mandateService(): PortalMandateService {
		$reader = $this->getMockBuilder(PortalObjectReader::class)
			->disableOriginalConstructor()
			->onlyMethods(['readCollection'])
			->getMock();
		$reader->method('readCollection')->willReturn([]);

		return new PortalMandateService($reader);
	}//end mandateService()

	/**
	 * A mandate for the company.
	 *
	 * @param array<int, string> $caseTypes The types it covers, or none.
	 *
	 * @return array<string, mixed>
	 */
	private function mandate(array $caseTypes = []): array {
		return [
			'uuid' => 'mandate-1',
			'subjectRef' => 'subject-1',
			'organisation' => 'gemeente-x',
			'onBehalfOf' => 'kvk-12345678',
			'label' => 'Voorbeeld B.V.',
			'caseTypes' => $caseTypes,
			'status' => 'active',
		];
	}//end mandate()

	/**
	 * A case collection that also declares the party field a mandate reads by.
	 *
	 * @return array<string, mixed>
	 */
	private function mandatedCollection(): array {
		$collection = $this->casesCollection();
		$collection['mandateField'] = 'requesterOrganisation';

		return $collection;
	}//end mandatedCollection()

	/**
	 * A reader double answering the same rows for any collection.
	 *
	 * @param array<int, array<string, mixed>> $rows The rows to answer.
	 *
	 * @return PortalObjectReader
	 */
	private function readerReturning(array $rows): PortalObjectReader {
		$reader = $this->getMockBuilder(PortalObjectReader::class)
			->disableOriginalConstructor()
			->onlyMethods(['readCollection'])
			->getMock();
		$reader->method('readCollection')->willReturn($rows);

		return $reader;
	}//end readerReturning()

	/**
	 * The resolved subject.
	 *
	 * @return array<string, mixed>
	 */
	private function subject(): array {
		return ['subjectRef' => 'subject-1', 'organisation' => 'gemeente-x', 'audience' => 'client', 'trust' => 'substantial'];
	}//end subject()

	/**
	 * One contribution carrying one collection.
	 *
	 * @param array<string, mixed> $collection The collection to carry.
	 *
	 * @return array<string, mixed>
	 */
	private function aggregate(array $collection): array {
		return ['contributions' => [['app' => 'dossiq', 'label' => 'Zaken', 'collections' => [$collection]]]];
	}//end aggregate()

	/**
	 * A case collection scoped by the claim a case app wrote.
	 *
	 * @return array<string, mixed>
	 */
	private function casesCollection(): array {
		return [
			'id' => 'cases',
			'kind' => 'cases',
			'register' => 'dossiq',
			'schema' => 'zaak',
			'scopeField' => 'requester',
			'scopeClaim' => 'linkedRequesterId',
		];
	}//end casesCollection()

}//end class
