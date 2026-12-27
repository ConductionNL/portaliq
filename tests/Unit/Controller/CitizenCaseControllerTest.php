<?php

/**
 * Tests for the three acts a citizen may perform on their own case.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\CitizenDocumentUpload;
use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Controller\CitizenCaseController;
use OCA\Portaliq\Event\PortalClientWriteEvent;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Kernel\Support\PortalBranchScope;
use OCA\Portaliq\Service\CaseActionsResolver;
use OCA\Portaliq\Service\CaseQuestions;
use OCA\Portaliq\Service\CasePageLayout;
use OCA\Portaliq\Service\CasePageReaders;
use OCA\Portaliq\Service\CaseResultLink;
use OCA\Portaliq\Service\CaseTypeReader;
use OCA\Portaliq\Service\CitizenWritableSetResolver;
use OCA\Portaliq\Service\CitizenWriteRecorder;
use OCA\Portaliq\Service\CitizenCaseDocuments;
use OCA\Portaliq\Service\CitizenWriteThrottle;
use OCA\Portaliq\Service\MandatedCaseReader;
use OCA\Portaliq\Contribution\PortalProviderLocator;
use OCA\Portaliq\Contribution\RowActionResolver;
use OCA\Portaliq\Service\PortalAuditHook;
use OCA\Portaliq\Service\PortalCaseDocumentReader;
use OCP\AppFramework\Http\StreamResponse;
use OCA\Portaliq\Service\PortalFileReader;
use OCA\Portaliq\Service\PortalFileWriter;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSessionService;
use OCP\AppFramework\Http;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\ICache;
use OCP\ICacheFactory;
use OCP\IL10N;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use OCA\Portaliq\Service\Identity\CaseActingAs;
use OCA\Portaliq\Service\Identity\MandateParties;
use OCA\Portaliq\Contribution\TimelineProviderMethod;

/**
 * The probes here are deliberately taken with the LEAST privileged principal
 * that should be refused. Every refusal is asserted to have written nothing,
 * because a refusal that still writes is the failure this whole change exists
 * to prevent.
 *
 * dossiq's declaration does not exist yet, so the case type is a fake. What is
 * under test is the contract the portal reads it through.
 *
 * @covers \OCA\Portaliq\Controller\CitizenCaseController
 * @uses   \OCA\Portaliq\Contribution\CitizenDocumentUpload
 * @uses   \OCA\Portaliq\Contribution\CitizenWriteActionFinder
 * @uses   \OCA\Portaliq\Event\PortalClientWriteEvent
 * @uses   \OCA\Portaliq\Event\PortalClientWithdrawalEvent
 * @uses   \OCA\Portaliq\Service\CitizenWritableSetResolver
 * @uses   \OCA\Portaliq\Contribution\CaseFieldDisplayHints
 * @uses   \OCA\Portaliq\Service\CitizenWriteRecorder
 * @uses   \OCA\Portaliq\Service\CitizenWriteThrottle
 * @uses   \OCA\Portaliq\Service\PortalSessionService
 * @uses   \OCA\Portaliq\Contribution\TimelineProviderMethod
 * @uses   \OCA\Portaliq\Service\Identity\CaseActingAs
 * @uses   \OCA\Portaliq\Service\Identity\MandateParties
 * @uses   \OCA\Portaliq\Service\Branch\BranchNumber
 * @uses   \OCA\Portaliq\Kernel\Support\PortalBranchScope
 * @uses   \OCA\Portaliq\Service\CaseResultLink
 * @uses   \OCA\Portaliq\Service\CaseQuestions
 * @uses   \OCA\Portaliq\Service\CaseActionsResolver
 * @uses   \OCA\Portaliq\Contribution\RowActionResolver
 * @uses   \OCA\Portaliq\Service\CitizenCaseDocuments
 * @uses   \OCA\Portaliq\Service\PortalCaseDocumentReader
 * @uses   \OCA\Portaliq\Service\MandatedCaseReader
 * @uses   \OCA\Portaliq\Service\CitizenCaseProjection
 * @uses   \OCA\Portaliq\Service\PortalFieldProjector
 * @uses   \OCA\Portaliq\Service\CaseRowMarker
 * @uses   \OCA\Portaliq\Service\CaseStatusView
 * @uses   \OCA\Portaliq\Controller\CaseWithdrawal
 * @uses   \OCA\Portaliq\Controller\CaseWriteRun
 * @uses   \OCA\Portaliq\Service\DocumentEntryExtras
 * @uses   \OCA\Portaliq\Kernel\Support\UploadedFile
 * @uses   \OCA\Portaliq\Kernel\Support\SessionTrust
 * @uses   \OCA\Portaliq\Service\CasePageReaders
 *
 * @spec openspec/changes/what-the-citizen-may-write-on-their-own-case/specs/citizen-writes-on-their-own-case/spec.md
 */
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Controller\CaseWriteData::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\CasePageAnswer::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\Identity\CaseRefusals::class)]
#[\PHPUnit\Framework\Attributes\UsesClass(\OCA\Portaliq\Service\Identity\CaseWriteContext::class)]
class CitizenCaseControllerTest extends TestCase {
	private const SUBJECT = [
		'subjectRef' => 'bsn-hash-1',
		'audience' => 'client',
		'organisation' => 'gemeente-1',
		'trust' => 'high',
		'jti' => 'jti-1',
	];

	private const OTHER_CASE_ID = 'zaak-2';

	/**
	 * The roots the party tree was asked to walk from.
	 *
	 * @var array<int, string>
	 */
	private array $treeRoots = [];

	private const CASE_ID = 'zaak-1';

	/**
	 * What the case app publishes on zaak-1: a decision and a letter, with
	 * the file references only the server may see.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private const PUBLISHED = [
		['id' => 'brief-1', 'title' => 'Ontvangstbevestiging', 'kind' => 'document', 'date' => '2026-08-01', 'file' => ['register' => 'zaken', 'schema' => 'document', 'id' => 'doc-obj-1', 'fileId' => '71']],
		['id' => 'besluit-1', 'title' => 'Besluit op uw aanvraag', 'kind' => 'decision', 'date' => '2026-09-01', 'file' => ['register' => 'zaken', 'schema' => 'document', 'id' => 'doc-obj-2', 'fileId' => '72'], 'mimeType' => 'application/pdf', 'size' => 2048],
	];

	/**
	 * The case collection, declaring the documents method.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private const WITH_DOCUMENTS = [['id' => 'mijn-zaken', 'register' => 'zaken', 'schema' => 'zaak', 'documents' => ['label' => 'Stukken', 'provider' => 'caseDocuments']]];

	/**
	 * Files streamed: [register, schema, id, fileId].
	 *
	 * @var array<int, array<int, string>>
	 */
	private array $streamed = [];

	/**
	 * Downloads audited: [subjectRef, register, schema, id].
	 *
	 * @var array<int, array<int, string>>
	 */
	private array $downloads = [];

	/**
	 * The tags each attached file got.
	 *
	 * @var array<int, array<int, string>>
	 */
	private array $attachedTags = [];

	/**
	 * Calls the fake writer recorded, so a refusal can be shown to have
	 * written nothing.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $writes = [];

	/**
	 * Events the fake dispatcher saw.
	 *
	 * @var array<int, Event>
	 */
	private array $events = [];

	/**
	 * The scope values the reader was asked to read with.
	 *
	 * @var array<int, string>
	 */
	private array $readScopes = [];

	/**
	 * The (register, schema, scopeField, subjectRef) every question read used.
	 *
	 * @var array<int, array<int, string>>
	 */
	private array $questionScopes = [];

	/**
	 * Files the fake file writer attached, by name.
	 *
	 * @var array<int, string>
	 */
	private array $attached = [];

	/**
	 * How the fake writer answers: 'ok' saves, 'throw' fails, 'none' finds no case.
	 *
	 * @var string
	 */
	private string $writerAnswer = 'ok';

	/**
	 * Whether the fake file writer fails to attach.
	 *
	 * @var bool
	 */
	private bool $attachFails = false;

	protected function setUp(): void {
		parent::setUp();
		$this->writerAnswer = 'ok';
		$this->attachFails = false;
		$this->writes = [];
		$this->events = [];
		$this->readScopes = [];
		$this->attached = [];
	}//end setUp()

	/**
	 * No bearer: 401 on all three acts, and nothing is written or raised.
	 */
	public function testWithoutASessionEveryActIsRefusedAndNothingIsWritten(): void {
		$controller = $this->controller(subject: null);

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->show('zaken', 'zaak', self::CASE_ID)->getStatus());
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->amend('zaken', 'zaak', self::CASE_ID)->getStatus());
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->addDocument('zaken', 'zaak', self::CASE_ID)->getStatus());
		$this->assertSame([], $this->writes);
		$this->assertSame([], $this->events);
	}//end testWithoutASessionEveryActIsRefusedAndNothingIsWritten()

	/**
	 * cases-my-cases-page REQ-CMC-004: a case listed under a mandate opens on
	 * the case screen under that mandate, read-only, naming the mandate. The
	 * same case without the mandate, and any write under it, stays "not
	 * yours", and nothing is written.
	 *
	 * @spec openspec/specs/portal-my-cases/spec.md#requirement-you-choose-whom-you-act-for-req-cmc-004
	 */
	public function testACaseListedUnderAMandateOpensReadOnlyUnderIt(): void {
		$company = ['id' => 'zaak-9', 'omschrijving' => 'een bedrijfspand', 'status' => 'ontvangen', '_mandate' => ['id' => 'mandate-1', 'label' => 'Bakkerij Jansen BV']];
		$mandated = $this->getMockBuilder(MandatedCaseReader::class)
			->disableOriginalConstructor()
			->onlyMethods(['read'])
			->getMock();
		$mandated->method('read')->willReturnCallback(
			static fn (array $subject, string $mandateId, string $register, string $schema, string $id): ?array => (
				$mandateId === 'mandate-1' && $register === 'zaken' && $schema === 'zaak' && $id === 'zaak-9' ? $company : null
			)
		);

		$under = $this->controller(params: ['mandate' => 'mandate-1'], mandatedCases: $mandated);
		$response = $under->show('zaken', 'zaak', 'zaak-9');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$data = $response->getData();
		$this->assertSame('een bedrijfspand', $data['case']['omschrijving']);
		$this->assertSame('Bakkerij Jansen BV', $data['mandate']['label']);
		$this->assertFalse($data['writableSet']['window']['open']);
		$this->assertFalse($data['writableSet']['documents']['open']);
		$this->assertSame('You are viewing this case on behalf of %s. It cannot be changed here.', $data['writableSet']['window']['reason']);
		$this->assertFalse($data['withdrawal']['declared']);
		$this->assertSame([], $data['documents']);

		// Without naming the mandate, the company's case is not theirs.
		$own = $this->controller(mandatedCases: $mandated);
		$this->assertSame('case-not-yours', $own->show('zaken', 'zaak', 'zaak-9')->getData()['error']);

		// A write under the mandate is refused the same way, and writes nothing.
		$write = $this->controller(fields: ['omschrijving' => 'iets anders'], params: ['mandate' => 'mandate-1'], mandatedCases: $mandated);
		$this->assertSame('case-not-yours', $write->amend('zaken', 'zaak', 'zaak-9')->getData()['error']);
		$this->assertSame([], $this->writes);
	}//end testACaseListedUnderAMandateOpensReadOnlyUnderIt()

	/**
	 * A correction lands without a phone call: the case carries the new answer
	 * and a record naming the citizen, and the rule fires once.
	 */
	public function testACorrectionLandsWithTheIdentityRecorded(): void {
		$controller = $this->controller(fields: ['omschrijving' => 'dakkapel aan de achterzijde']);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertCount(1, $this->writes);
		$written = $this->writes[0]['data'];
		$this->assertSame('dakkapel aan de achterzijde', $written['omschrijving']);

		$record = $written['portalWrites'][0];
		$this->assertSame('amendment', $record['act']);
		$this->assertSame('bsn-hash-1', $record['identity']['subjectRef']);
		$this->assertSame('client', $record['identity']['audience']);
		$this->assertSame('amend-request', $record['mandate']['action']);
		// Both answers survive, so a case worker sees what changed.
		$this->assertSame('een dakkapel', $record['changes']['omschrijving']['from']);
		$this->assertSame('dakkapel aan de achterzijde', $record['changes']['omschrijving']['to']);

		$this->assertCount(1, $this->events);
		$event = $this->events[0];
		$this->assertInstanceOf(PortalClientWriteEvent::class, $event);
		$this->assertSame(self::CASE_ID, $event->getCaseId());
		$this->assertSame(['omschrijving'], $event->getFields());
	}//end testACorrectionLandsWithTheIdentityRecorded()

	/**
	 * A write made under a mandate carries the mandate's label, so the case app
	 * can say on whose behalf in words (write-record-names-the-mandate).
	 */
	public function testAWriteUnderAMandateRecordsTheMandatesLabel(): void {
		$controller = $this->controller(
			fields: ['omschrijving' => 'dakkapel aan de achterzijde'],
			params: ['actingFor' => 'kvk-subsidiary', 'mandate' => 'mandate-1'],
			actingMandate: ['id' => 'mandate-1', 'label' => 'Kramer voor Slagerij Van der Berg'],
		);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$mandate = $this->writes[0]['data']['portalWrites'][0]['mandate'];
		$this->assertSame('kvk-subsidiary', $mandate['actingFor']);
		$this->assertSame('Kramer voor Slagerij Van der Berg', $mandate['actingForLabel']);
	}//end testAWriteUnderAMandateRecordsTheMandatesLabel()

	/**
	 * The case page may name the entity in the mandate's typed form
	 * (`kvk:00001001`) while the party tree names it bare: the write still
	 * names the entity, bare, as the case app knows it.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md#requirement-acting-for-an-entity-below-the-mandate-is-recorded-req-ptv-006
	 */
	public function testAWriteNamingTheEntityInItsTypedFormRecordsIt(): void {
		$controller = $this->controller(
			fields: ['omschrijving' => 'dakkapel aan de achterzijde'],
			params: ['actingFor' => 'kvk:00001001', 'mandate' => 'mandate-1'],
			actingMandate: ['id' => 'mandate-1', 'label' => 'Slagerij Van der Berg'],
			reached: ['00001001'],
		);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(expected: Http::STATUS_OK, actual: $response->getStatus());
		$mandate = $this->writes[0]['data']['portalWrites'][0]['mandate'];
		$this->assertSame(expected: '00001001', actual: $mandate['actingFor']);
		$this->assertSame(expected: 'Slagerij Van der Berg', actual: $mandate['actingForLabel']);
	}//end testAWriteNamingTheEntityInItsTypedFormRecordsIt()

	/**
	 * The site's case page names the mandate only: the write then acts for
	 * the party the held mandate is held on behalf of, with its label. A
	 * mandate the identity does not hold names nobody.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md#requirement-acting-for-an-entity-below-the-mandate-is-recorded-req-ptv-006
	 */
	public function testAWriteNamingOnlyTheMandateActsForItsParty(): void {
		$controller = $this->controller(
			fields: ['omschrijving' => 'dakkapel aan de achterzijde'],
			params: ['mandate' => 'mandate-1'],
			actingMandate: ['id' => 'mandate-1', 'label' => 'Slagerij Van der Berg'],
			reached: ['kvk-parent'],
		);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(expected: Http::STATUS_OK, actual: $response->getStatus());
		$mandate = $this->writes[0]['data']['portalWrites'][0]['mandate'];
		$this->assertSame(expected: 'kvk-parent', actual: $mandate['actingFor']);
		$this->assertSame(expected: 'Slagerij Van der Berg', actual: $mandate['actingForLabel']);

		$unheld = $this->controller(fields: ['omschrijving' => 'x'], params: ['mandate' => 'mandate-9']);
		$this->assertSame(expected: Http::STATUS_OK, actual: $unheld->amend('zaken', 'zaak', self::CASE_ID)->getStatus());
		$this->assertArrayNotHasKey(key: 'actingFor', array: $this->writes[1]['data']['portalWrites'][0]['mandate']);
	}//end testAWriteNamingOnlyTheMandateActsForItsParty()

	/**
	 * A mandate held on behalf of nobody in particular reaches from its
	 * organisation instead.
	 *
	 * @return void
	 */
	public function testAMandateWithoutAPartyReachesFromItsOrganisation(): void {
		$this->treeRoots = [];
		$controller = $this->controller(
			fields: ['omschrijving' => 'dakkapel aan de achterzijde'],
			params: ['mandate' => 'mandate-1', 'actingFor' => 'kvk-holding'],
			actingMandate: ['id' => 'mandate-1', 'label' => 'Bakkerij Jansen', 'onBehalfOf' => '', 'organisation' => 'kvk-holding'],
			reached: ['kvk-holding'],
		);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['kvk-holding'], array_values(array_unique($this->treeRoots)));
		$this->assertSame('kvk-holding', $this->writes[0]['data']['portalWrites'][0]['mandate']['actingFor']);
	}//end testAMandateWithoutAPartyReachesFromItsOrganisation()

	/**
	 * A declared write whose `minTrust` the session does not meet is refused
	 * as undeclared, and nothing is written.
	 *
	 * @return void
	 */
	public function testAWriteAboveTheSessionsTrustIsRefused(): void {
		$controller = $this->controller(
			subject: (['trust' => 'low'] + self::SUBJECT),
			fields: ['omschrijving' => 'dakkapel'],
			action: (['minTrust' => 'high'] + $this->action())
		);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame('portal-writes-not-declared', $response->getData()['error']);
		$this->assertSame([], $this->writes);
	}//end testAWriteAboveTheSessionsTrustIsRefused()

	/**
	 * A request may name an entity but never grant itself one: an entity the
	 * held mandate does not reach, or a mandate the identity does not hold,
	 * leaves the write recorded as the citizen's own.
	 */
	public function testAWriteNamingAnEntityItCannotReachIsRecordedAsTheirOwn(): void {
		$outside = $this->controller(
			fields: ['omschrijving' => 'x'],
			params: ['actingFor' => 'kvk-elsewhere', 'mandate' => 'mandate-1'],
			actingMandate: ['id' => 'mandate-1', 'label' => 'Kramer voor Slagerij Van der Berg'],
		);
		$this->assertSame(Http::STATUS_OK, $outside->amend('zaken', 'zaak', self::CASE_ID)->getStatus());
		$this->assertArrayNotHasKey('actingFor', $this->writes[0]['data']['portalWrites'][0]['mandate']);

		$unheld = $this->controller(
			fields: ['omschrijving' => 'x'],
			params: ['actingFor' => 'kvk-subsidiary', 'mandate' => 'mandate-9'],
		);
		$this->assertSame(Http::STATUS_OK, $unheld->amend('zaken', 'zaak', self::CASE_ID)->getStatus());
		$this->assertArrayNotHasKey('actingFor', $this->writes[1]['data']['portalWrites'][0]['mandate']);
	}//end testAWriteNamingAnEntityItCannotReachIsRecordedAsTheirOwn()

	/**
	 * The same write, with the window closed: refused with a status and the
	 * case type's own sentence, and nothing is written or raised.
	 */
	public function testTheSameWriteOutsideTheWindowIsRefusedWithASentence(): void {
		$controller = $this->controller(
			fields: ['omschrijving' => 'te laat'],
			caseType: $this->caseType(amendmentStatuses: ['concept'])
		);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_CONFLICT, $response->getStatus());
		$this->assertSame('amendment-window-closed', $response->getData()['error']);
		$this->assertSame('De aanvraag is in behandeling genomen.', $response->getData()['message']);
		$this->assertSame([], $this->writes);
		$this->assertSame([], $this->events);
	}//end testTheSameWriteOutsideTheWindowIsRefusedWithASentence()

	/**
	 * A write naming a field the case type never flagged is refused, with the
	 * sentence, and nothing is written.
	 */
	public function testAWriteToAnUndeclaredFieldIsRefused(): void {
		$controller = $this->controller(fields: ['status' => 'afgehandeld']);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_UNPROCESSABLE_ENTITY, $response->getStatus());
		$this->assertSame('field-not-writable', $response->getData()['error']);
		$this->assertNotSame('', $response->getData()['message']);
		$this->assertSame([], $this->writes);
		$this->assertSame([], $this->events);
	}//end testAWriteToAnUndeclaredFieldIsRefused()

	/**
	 * A citizen cannot write on a case that is not theirs. The refusal is the
	 * same one an unknown case number gets, so the portal never confirms that
	 * someone else's case exists.
	 */
	public function testACaseThatIsNotTheirsIsRefusedAndSoIsAnUnknownOne(): void {
		$controller = $this->controller(fields: ['omschrijving' => 'niet van mij']);

		$foreign = $controller->amend('zaken', 'zaak', self::OTHER_CASE_ID);
		$unknown = $controller->amend('zaken', 'zaak', 'zaak-bestaat-niet');

		$this->assertSame(Http::STATUS_FORBIDDEN, $foreign->getStatus());
		$this->assertSame(Http::STATUS_FORBIDDEN, $unknown->getStatus());
		$this->assertSame($foreign->getData(), $unknown->getData());
		$this->assertSame('case-not-yours', $foreign->getData()['error']);
		$this->assertSame([], $this->writes);
	}//end testACaseThatIsNotTheirsIsRefusedAndSoIsAnUnknownOne()

	/**
	 * The count of cases a citizen sees is theirs only: of the two cases in
	 * the fixture, exactly one is readable, and the scope the reader is asked
	 * for is always the SESSION's, never anything the request supplied.
	 */
	public function testTheCountOfCasesTheySeeIsTheirsOnly(): void {
		$controller = $this->controller(fields: ['subjectRef' => 'bsn-hash-2']);

		$visible = 0;
		foreach ([self::CASE_ID, self::OTHER_CASE_ID] as $caseId) {
			if ($controller->show('zaken', 'zaak', $caseId)->getStatus() === Http::STATUS_OK) {
				$visible++;
			}
		}

		$this->assertSame(1, $visible);
		$this->assertSame(['bsn-hash-1', 'bsn-hash-1'], $this->readScopes);
	}//end testTheCountOfCasesTheySeeIsTheirsOnly()

	/**
	 * An aanvulling reaches the case, recorded as the citizen's.
	 */
	public function testAnAanvullingReachesTheCaseAsTheirs(): void {
		$controller = $this->controller(upload: ['name' => 'aanvulling.pdf', 'content' => '%PDF']);

		$response = $controller->addDocument('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['aanvulling.pdf'], $this->attached);
		$this->assertCount(1, $this->events);
		$this->assertSame(PortalClientWriteEvent::ACT_DOCUMENT, $this->events[0]->getAct());
	}//end testAnAanvullingReachesTheCaseAsTheirs()

	/**
	 * Nothing already on the case is replaced: a document of the same name the
	 * municipality added keeps its name, and the citizen's gets another.
	 */
	public function testADocumentOfTheSameNameDoesNotOverwrite(): void {
		$controller = $this->controller(
			upload: ['name' => 'besluit.pdf', 'content' => '%PDF'],
			existingFiles: [['name' => 'besluit.pdf'], ['name' => 'besluit-2.pdf']]
		);

		$controller->addDocument('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(['besluit-3.pdf'], $this->attached);
	}//end testADocumentOfTheSameNameDoesNotOverwrite()

	/**
	 * A case whose document window is closed refuses the upload with the case
	 * type's sentence, and nothing is attached.
	 */
	public function testAClosedDocumentWindowRefusesTheUpload(): void {
		$controller = $this->controller(
			upload: ['name' => 'aanvulling.pdf', 'content' => '%PDF'],
			caseType: $this->caseType(documentStatuses: ['concept'])
		);

		$response = $controller->addDocument('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_CONFLICT, $response->getStatus());
		$this->assertSame('documents-closed', $response->getData()['error']);
		$this->assertSame([], $this->attached);
	}//end testAClosedDocumentWindowRefusesTheUpload()

	/**
	 * A request without a file is a 400 and a file the case app does not
	 * take is a 502; neither raises an event.
	 */
	public function testAMissingOrRefusedUploadIsRefusedWithoutAnEvent(): void {
		$missing = $this->controller()->addDocument('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $missing->getStatus());
		$this->assertSame(['message' => 'There is no file to add.', 'error' => 'no-file'], $missing->getData());

		$this->attachFails = true;
		$refused = $this->controller(upload: ['name' => 'aanvulling.pdf', 'content' => '%PDF'])->addDocument('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_BAD_GATEWAY, $refused->getStatus());
		$this->assertSame(['message' => 'The document could not be added. Please try again.', 'error' => 'document-not-added'], $refused->getData());
		$this->assertSame([], $this->events);
	}//end testAMissingOrRefusedUploadIsRefusedWithoutAnEvent()

	/**
	 * An added document answers with what was attached and raises one write
	 * event naming the file.
	 */
	public function testAnAddedDocumentIsAnnouncedByName(): void {
		$response = $this->controller(upload: ['name' => 'aanvulling.pdf', 'content' => '%PDF'])->addDocument('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['document' => ['id' => 1, 'name' => 'aanvulling.pdf', 'size' => 4]], $response->getData());
		$this->assertCount(1, $this->events);
		$this->assertInstanceOf(PortalClientWriteEvent::class, $this->events[0]);
		$this->assertSame(['aanvulling.pdf'], $this->events[0]->getFields());
	}//end testAnAddedDocumentIsAnnouncedByName()

	/**
	 * An amendment the store fails to save is a 500, one it finds no case for
	 * a 403; neither raises an event. An empty amendment is a 400.
	 */
	public function testAnAmendmentThatIsNotSavedIsRefusedWithoutAnEvent(): void {
		$this->writerAnswer = 'throw';
		$failed = $this->controller(fields: ['omschrijving' => 'x'])->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $failed->getStatus());
		$this->assertSame(['message' => 'The change could not be saved. Please try again.', 'error' => 'amendment-not-saved'], $failed->getData());

		$this->writerAnswer = 'none';
		$foreign = $this->controller(fields: ['omschrijving' => 'x'])->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_FORBIDDEN, $foreign->getStatus());
		$this->assertSame(['message' => 'This case is not yours.', 'error' => 'case-not-yours'], $foreign->getData());
		$this->assertSame([], $this->events);

		$this->writerAnswer = 'ok';
		$empty = $this->controller(fields: [])->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_BAD_REQUEST, $empty->getStatus());
		$this->assertSame('nothing-to-change', $empty->getData()['error']);
	}//end testAnAmendmentThatIsNotSavedIsRefusedWithoutAnEvent()

	/**
	 * The amendment writes the accepted fields first and the record after
	 * them, and answers with the case.
	 */
	public function testAnAmendmentWritesTheFieldsThenTheRecord(): void {
		$response = $this->controller(fields: ['toelichting' => 'nieuw', 'omschrijving' => 'ander'])->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['toelichting', 'omschrijving', 'portalWrites'], array_keys($this->writes[0]['data']));
		$record = $this->writes[0]['data']['portalWrites'][0];
		$this->assertSame(['toelichting' => ['from' => 'aan de achterzijde', 'to' => 'nieuw'], 'omschrijving' => ['from' => 'een dakkapel', 'to' => 'ander']], $record['changes']);
		$this->assertSame(['case'], array_keys($response->getData()));
		$this->assertSame(['toelichting', 'omschrijving'], $this->events[0]->getFields());
	}//end testAnAmendmentWritesTheFieldsThenTheRecord()

	/**
	 * A contribution that declares no citizen write surface refuses all three
	 * acts, whatever else its update action permits.
	 */
	public function testWithoutADeclarationThereIsNoCitizenWriteSurface(): void {
		$action = $this->action();
		unset($action['citizenWrite']);
		$controller = $this->controller(fields: ['omschrijving' => 'x'], action: $action);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame('portal-writes-not-declared', $response->getData()['error']);
		$this->assertSame([], $this->writes);
	}//end testWithoutADeclarationThereIsNoCitizenWriteSurface()

	/**
	 * Past the throttle the surface refuses with 429 and a sentence, and
	 * nothing is written.
	 */
	public function testPastTheThrottleTheWriteIsRefused(): void {
		$controller = $this->controller(fields: ['omschrijving' => 'nogmaals'], throttleOpen: false);

		$response = $controller->amend('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_TOO_MANY_REQUESTS, $response->getStatus());
		$this->assertSame('too-many-writes', $response->getData()['error']);
		$this->assertSame([], $this->writes);
	}//end testPastTheThrottleTheWriteIsRefused()

	/**
	 * woo-dossier-in-my-cases REQ-WDM-003: the case reaches the resident with
	 * its result link only when that link is https on a trusted domain; the
	 * term note passes as written.
	 *
	 * @return void
	 */
	public function testTheResultLinkIsShownOnlyOnATrustedDomain(): void {
		$config = $this->createMock(\OCP\IConfig::class);
		$config->method('getSystemValue')->with('trusted_domains', [])->willReturn(['zuiddrecht.nl']);
		$links = new CaseResultLink(config: $config, logger: $this->createMock(LoggerInterface::class));
		$note  = 'De termijn staat stil sinds 6 oktober 2026.';

		$trusted = $this->controller(resultLinks: $links, caseExtra: ['termNote' => $note, 'resultLink' => ['label' => 'Bekijk wat openbaar is gemaakt', 'url' => 'https://zuiddrecht.nl/woo/publicaties/2026-0087']])
			->show('zaken', 'zaak', self::CASE_ID)->getData()['case'];
		$this->assertSame(['label' => 'Bekijk wat openbaar is gemaakt', 'url' => 'https://zuiddrecht.nl/woo/publicaties/2026-0087'], $trusted['resultLink']);
		$this->assertSame($note, $trusted['termNote']);

		$foreign = $this->controller(resultLinks: $links, caseExtra: ['resultLink' => ['label' => 'x', 'url' => 'http://example.com/x']])
			->show('zaken', 'zaak', self::CASE_ID)->getData()['case'];
		$this->assertArrayNotHasKey('resultLink', $foreign);

		$unfiltered = $this->controller(caseExtra: ['resultLink' => ['label' => 'x', 'url' => 'https://zuiddrecht.nl/x']])
			->show('zaken', 'zaak', self::CASE_ID)->getData()['case'];
		$this->assertArrayNotHasKey('resultLink', $unfiltered, 'without the filter no link is shown');
	}//end testTheResultLinkIsShownOnlyOnATrustedDomain()

	/**
	 * Past the throttle a withdrawal and an added document are refused with
	 * 429 `too-many-writes` and the sentence, and neither the case writer nor
	 * the file writer is called (REQ-CWL-001).
	 *
	 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-residents-writes-on-her-own-case-are-limited-per-case-and-per-identity-req-cwl-001
	 */
	public function testPastTheThrottleAWithdrawalAndADocumentAreRefused(): void {
		$refusal = [
			'message' => 'You have made a lot of changes in a short time. Please try again later.',
			'error' => 'too-many-writes',
		];

		$withdrawal = $this->controller(
			caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()),
			throttleOpen: false,
			params: ['reason' => 'Verhuisd.']
		)->withdraw('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_TOO_MANY_REQUESTS, $withdrawal->getStatus());
		$this->assertSame($refusal, $withdrawal->getData());

		$document = $this->controller(
			upload: ['name' => 'aanvulling.pdf', 'content' => '%PDF'],
			throttleOpen: false
		)->addDocument('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_TOO_MANY_REQUESTS, $document->getStatus());
		$this->assertSame($refusal, $document->getData());

		$this->assertSame([], $this->writes);
		$this->assertSame([], $this->attached);
		$this->assertSame([], $this->events);
	}//end testPastTheThrottleAWithdrawalAndADocumentAreRefused()

	/**
	 * competitor-parity-2026-09 17.3: the case answer carries what buildiq's
	 * page layout shows, asked with the case and no audience of the portal's
	 * own; without the reader the answer says null and the page renders as today.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md (17.3)
	 */
	public function testTheCaseAnswerCarriesTheLayoutAskedAsTheVisitor(): void {
		$layout = $this->createMock(CasePageLayout::class);
		$layout->expects($this->once())->method('forCase')
			->with(['register' => 'zaken', 'schema' => 'zaak', 'id' => self::CASE_ID], $this->callback(static fn (mixed $value): bool => is_array($value)), $this->callback(static fn (mixed $value): bool => is_array($value)))
			->willReturn(['header' => ['fields' => ['identifier']], 'tabs' => []]);

		$data = $this->controller(pageLayout: $layout)->show('zaken', 'zaak', self::CASE_ID)->getData();
		$this->assertSame(expected: ['header' => ['fields' => ['identifier']], 'tabs' => []], actual: $data['layout']);

		$this->assertNull(actual: $this->controller()->show('zaken', 'zaak', self::CASE_ID)->getData()['layout']);
	}//end testTheCaseAnswerCarriesTheLayoutAskedAsTheVisitor()

	/**
	 * The citizen reads the label the case app supplied, unchanged, and the
	 * portal invents nothing when there is none.
	 */
	public function testThePublicStatusLabelIsRenderedUnchanged(): void {
		$response = $this->controller()->show('zaken', 'zaak', self::CASE_ID);

		$status = $response->getData()['writableSet']['status'];
		$this->assertSame('Wij hebben uw aanvraag ontvangen', $status['label']);
		$this->assertSame('U hoort binnen acht weken van ons.', $status['description']);

		$caseType = $this->caseType();
		unset($caseType['portalStatusLabels']);
		$plain = $this->controller(caseType: $caseType)->show('zaken', 'zaak', self::CASE_ID);
		$this->assertSame('', $plain->getData()['writableSet']['status']['label']);
	}//end testThePublicStatusLabelIsRenderedUnchanged()

	/**
	 * The citizen sees which fields are editable and which are not, with the
	 * reason, before touching anything.
	 */
	public function testTheCitizenSeesTheWritableSetBeforeTouchingAnything(): void {
		$response = $this->controller()->show('zaken', 'zaak', self::CASE_ID);

		$set = $response->getData()['writableSet'];
		$this->assertSame(['omschrijving', 'toelichting'], $set['writable']);
		$this->assertTrue($set['window']['open']);
		$this->assertSame([], $this->writes);
	}//end testTheCitizenSeesTheWritableSetBeforeTouchingAnything()

	/**
	 * A case whose collection never opted into downloads lists no file at all,
	 * even when the case folder holds one: the folder also holds what staff
	 * added and never released (portaliq#798).
	 */
	public function testTheCaseScreenListsNoFileWhenTheCollectionDidNotOptIn(): void {
		$controller = $this->controller(
			existingFiles: [['id' => 8, 'name' => 'intern-advies.pdf', 'size' => 512]],
			collections: [['id' => 'mijn-zaken', 'register' => 'zaken', 'schema' => 'zaak']]
		);

		$response = $controller->show('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame([], $response->getData()['documents']);
	}//end testTheCaseScreenListsNoFileWhenTheCollectionDidNotOptIn()

	/**
	 * Where the case collection opts into downloads, the screen lists only the
	 * files the organisation released, never an internal note beside them.
	 */
	public function testTheCaseScreenListsOnlyReleasedFilesWhenTheCollectionOptsIn(): void {
		$released = ['id' => 7, 'name' => 'besluit.pdf', 'size' => 2048];
		$controller = $this->controller(
			existingFiles: [$released, ['id' => 8, 'name' => 'intern-advies.pdf', 'size' => 512]],
			collections: [['id' => 'mijn-zaken', 'register' => 'zaken', 'schema' => 'zaak', 'filesDownload' => true]],
			releasedFiles: [$released]
		);

		$response = $controller->show('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame([['id' => 'released:7', 'title' => 'besluit.pdf', 'kind' => 'document', 'date' => '', 'size' => 2048]], $response->getData()['documents']);
	}//end testTheCaseScreenListsOnlyReleasedFilesWhenTheCollectionOptsIn()

	/**
	 * An opt-in counts only on the case's own register and schema: a
	 * collection of the same app over another schema opens nothing here.
	 */
	public function testAnOptInOnAnotherSchemaOpensNothingOnTheCase(): void {
		$controller = $this->controller(
			existingFiles: [['id' => 8, 'name' => 'intern-advies.pdf', 'size' => 512]],
			collections: [['id' => 'facturen', 'register' => 'zaken', 'schema' => 'factuur', 'filesDownload' => true]]
		);

		$response = $controller->show('zaken', 'zaak', self::CASE_ID);

		$this->assertSame([], $response->getData()['documents']);
	}//end testAnOptInOnAnotherSchemaOpensNothingOnTheCase()

	/**
	 * The case type dossiq would declare.
	 *
	 * @param array<int, string>|null $amendmentStatuses The statuses the amendment window is open in.
	 * @param array<int, string>|null $documentStatuses The statuses documents may be added in.
	 *
	 * @return array<string, mixed>
	 */
	private function caseType(?array $amendmentStatuses = null, ?array $documentStatuses = null, ?array $withdrawal = null): array {
		$caseType = [
			'id' => 'type-1',
			CitizenWritableSetResolver::WRITABLE_PROPERTY => [
				['field' => 'omschrijving', 'audiences' => ['client']],
				['field' => 'toelichting', 'audiences' => ['client']],
			],
			CitizenWritableSetResolver::WINDOW_PROPERTY => [
				'openStatuses' => ($amendmentStatuses ?? ['ontvangen', 'aanvullen']),
				'closedReason' => 'De aanvraag is in behandeling genomen.',
			],
			CitizenWritableSetResolver::DOCUMENTS_PROPERTY => [
				'openStatuses' => ($documentStatuses ?? ['ontvangen', 'aanvullen']),
				'closedReason' => 'De zaak neemt geen stukken meer aan.',
			],
			CitizenWritableSetResolver::STATUS_LABELS_PROPERTY => [
				'ontvangen' => [
					'label' => 'Wij hebben uw aanvraag ontvangen',
					'description' => 'U hoort binnen acht weken van ons.',
				],
			],
		];

		if ($withdrawal !== null) {
			$caseType[CitizenWritableSetResolver::WITHDRAWAL_PROPERTY] = $withdrawal;
		}

		return $caseType;
	}//end caseType()

	/**
	 * The update action dossiq would contribute.
	 *
	 * @return array<string, mixed>
	 */
	private function action(): array {
		return [
			'id' => 'amend-request',
			'type' => 'update',
			'register' => 'zaken',
			'schema' => 'zaak',
			'scopeField' => 'indiener',
			'fields' => ['omschrijving', 'toelichting'],
			'citizenWrite' => [
				'typeField' => 'zaaktype',
				'typeRegister' => 'zaken',
				'typeSchema' => 'zaaktype',
				'statusField' => 'status',
				'recordField' => 'portalWrites',
				'documentsField' => 'portalDocuments',
			],
		];
	}//end action()

	/**
	 * The two cases in the fixture: one the citizen's, one another citizen's.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function cases(): array {
		return [
			self::CASE_ID => [
				'id' => self::CASE_ID,
				'indiener' => 'bsn-hash-1',
				'omschrijving' => 'een dakkapel',
				'toelichting' => 'aan de achterzijde',
				'status' => 'ontvangen',
				'zaaktype' => 'type-1',
				// What the case app keeps for its staff and never declares.
				'assignee' => 'behandelaar-7',
				'qualityScore' => 0.9997,
				'@self' => ['id' => self::CASE_ID, 'owner' => 'admin', 'organisation' => 'org-uuid'],
			],
			self::OTHER_CASE_ID => [
				'id' => self::OTHER_CASE_ID,
				'indiener' => 'bsn-hash-2',
				'omschrijving' => 'een uitbouw',
				'status' => 'ontvangen',
				'zaaktype' => 'type-1',
			],
		];
	}//end cases()

	/**
	 * Build the controller over fakes that behave like the real boundary: the
	 * reader answers only rows whose scope field matches the value it was
	 * given, so "not mine" is decided by the data, not by the test.
	 *
	 * @param array<string, mixed>|null $subject The resolved session, or null.
	 * @param array<string, mixed> $fields The fields the request submits.
	 * @param array<string, mixed>|null $caseType The case type the fake reader answers with.
	 * @param array<string, mixed>|null $action The contributed action.
	 * @param array{name: string, content: string}|null $upload The multipart upload.
	 * @param array<int, array<string, mixed>> $existingFiles Documents already on the case.
	 * @param bool $throttleOpen Whether the throttle lets the write through.
	 * @param array<string, mixed> $params Other request parameters.
	 * @param array<int, array<string, mixed>> $collections The contribution's collections.
	 * @param array<int, array<string, mixed>>|null $releasedFiles What the released
	 *        listing answers; null means the same as $existingFiles.
	 */
	private function controller(
		array|null $subject = self::SUBJECT,
		array $fields = [],
		?array $caseType = null,
		?array $action = null,
		?array $upload = null,
		array $existingFiles = [],
		bool $throttleOpen = true,
		array $params = [],
		array $collections = [],
		?array $releasedFiles = null,
		array $taggedFiles = [],
		array $published = [],
		?MandatedCaseReader $mandatedCases = null,
		?array $actingMandate = null,
		?CaseResultLink $resultLinks = null,
		array $caseExtra = [],
		?CaseQuestions $questions = null,
		array $extraActions = [],
		?CaseActionsResolver $caseActions = null,
		?array $reached = null,
		?CasePageLayout $pageLayout = null,
	): CitizenCaseController {
		$action = ($action ?? $this->action());
		if ($reached === null) {
			$reached = [];
			if ($actingMandate !== null) {
				$reached = ['kvk-subsidiary'];
			}
		}

		$cases = $this->cases();
		$cases[self::CASE_ID] = array_merge($cases[self::CASE_ID], $caseExtra);

		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$request->method('getParam')->willReturnCallback(
			static function (string $key, $default = null) use ($fields, $params) {
				if ($key === 'fields') {
					return ($fields === [] ? null : $fields);
				}

				if (array_key_exists($key, $params) === true) {
					return $params[$key];
				}

				return $default;
			}
		);
		$request->method('getUploadedFile')->willReturn($this->uploadedFile(upload: $upload));

		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn($subject);

		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn([
			'contributions' => [['app' => 'dossiq', 'actions' => array_merge([$action], $extraActions), 'collections' => $collections]],
		]);

		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $id) use ($cases) {
				$this->readScopes[] = $subjectRef;
				$row = ($cases[$id] ?? null);
				if ($row === null || (string)($row[$scopeField] ?? '') !== $subjectRef) {
					return null;
				}

				return $row;
			}
		);

		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('updateObject')->willReturnCallback(
			function (
				string $register,
				string $schema,
				string $scopeField,
				string $subjectRef,
				string $organisation,
				string $id,
				array $data,
			) use ($cases) {
				if ($this->writerAnswer === 'throw') {
					throw new \RuntimeException('store down');
				}

				$this->writes[] = ['id' => $id, 'data' => $data];
				if ($this->writerAnswer === 'none') {
					return null;
				}

				return array_merge(($cases[$id] ?? []), $data);
			}
		);

		$fileReader = $this->createMock(PortalFileReader::class);
		$fileReader->method('listFiles')->willReturn($existingFiles);
		$fileReader->method('listReleasedFiles')->willReturn($releasedFiles ?? $existingFiles);
		$fileReader->method('listTaggedFiles')->willReturnCallback(
			static fn (string $register, string $schema, string $id, string $tag): array => ($tag === 'portal:from-applicant' ? $taggedFiles : [])
		);
		$fileReader->method('streamFile')->willReturnCallback(
			function (string $register, string $schema, string $id, string $fileId): ?StreamResponse {
				$this->streamed[] = [$register, $schema, $id, $fileId];
				return $this->createMock(StreamResponse::class);
			}
		);

		$fileWriter = $this->createMock(PortalFileWriter::class);
		$fileWriter->method('attachFile')->willReturnCallback(
			function (string $register, string $schema, string $id, string $fileName, string $content = '', array $tags = []) {
				if ($this->attachFails === true) {
					return null;
				}

				$this->attached[] = $fileName;
				$this->attachedTags[] = $tags;

				return ['id' => 1, 'name' => $fileName, 'size' => 4];
			}
		);

		$dispatcher = $this->createMock(IEventDispatcher::class);
		$dispatcher->method('dispatchTyped')->willReturnCallback(
			function (Event $event): void {
				$this->events[] = $event;
			}
		);

		$caseTypeReader = $this->createMock(CaseTypeReader::class);
		$caseTypeReader->method('readCaseType')->willReturn($caseType ?? $this->caseType());

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text) => $text);

		return new CitizenCaseController(
			$request,
			$registry,
			$session,
			$reader,
			$writer,
			$fileReader,
			$fileWriter,
			new CitizenWritableSetResolver($caseTypeReader, $l10n),
			new CitizenWriteRecorder($this->createMock(AuditTrailService::class), $dispatcher),
			$this->throttle(open: $throttleOpen),
			new CitizenDocumentUpload(),
			new CaseActingAs($this->mandateService(mandate: $actingMandate), $this->treeResolver(entities: $reached), new MandateParties()),
			$l10n,
			$this->createMock(LoggerInterface::class),
			$this->documents(fileReader: $fileReader, published: $published),
			$mandatedCases,
			new PortalBranchScope(),
			new CasePageReaders(resultLinks: $resultLinks, questions: $questions, caseActions: $caseActions, pageLayout: $pageLayout)
		);
	}//end controller()

	/**
	 * case-page-objection-and-complaint REQ-COC-002: the case answers the
	 * create actions a contribution places on it, open or closed as the
	 * server reckons it.
	 *
	 * @return void
	 */
	public function testTheCaseAnswersTheActionsPlacedOnIt(): void {
		$bezwaar = [
			'id' => 'createBezwaar',
			'type' => 'create',
			'label' => 'Bezwaar maken',
			'crossRefs' => ['againstCaseId' => ['register' => 'zaken', 'schema' => 'zaak', 'scopeField' => 'portalSubject']],
			'onCase' => ['crossRef' => 'againstCaseId', 'order' => 10, 'window' => ['from' => 'decisionSentAt', 'days' => 42]],
		];
		$clock = $this->createMock(\OCP\AppFramework\Utility\ITimeFactory::class);
		$clock->method('getTime')->willReturn((new \DateTimeImmutable('2026-10-20 12:00:00', new \DateTimeZone('Europe/Amsterdam')))->getTimestamp());
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text) => $text);

		$data = $this->controller(
			caseExtra: ['decisionSentAt' => '2026-10-02'],
			extraActions: [$bezwaar],
			caseActions: new CaseActionsResolver(time: $clock, l10n: $l10n)
		)->show('zaken', 'zaak', self::CASE_ID)->getData();

		$this->assertSame(
			[[
				'app' => 'dossiq',
				'action' => 'createBezwaar',
				'label' => 'Bezwaar maken',
				'open' => true,
				'closesOn' => '2026-11-13',
				'form' => ['id' => 'createBezwaar', 'type' => 'create', 'label' => 'Bezwaar maken', 'crossRefs' => []],
			]],
			$data['caseActions']
		);
	}//end testTheCaseAnswersTheActionsPlacedOnIt()

	/**
	 * Without the resolver the case answers no case actions.
	 *
	 * @return void
	 */
	public function testWithoutTheResolverTheCaseAnswersNoActions(): void {
		$this->assertSame([], $this->controller()->show('zaken', 'zaak', self::CASE_ID)->getData()['caseActions']);
	}//end testWithoutTheResolverTheCaseAnswersNoActions()

	/**
	 * The `vragenAanU` collection dossiq declares, and its answer action.
	 *
	 * @return array{collection: array<string, mixed>, action: array<string, mixed>}
	 */
	private function questionDeclaration(): array {
		return [
			'collection' => [
				'id' => 'vragenAanU',
				'register' => 'zaken',
				'schema' => CaseQuestions::QUESTION_SCHEMA,
				'scopeField' => 'portalSubject',
				'minTrust' => 'low',
				'rowActions' => ['beantwoordVraag'],
			],
			'action' => [
				'id' => 'beantwoordVraag',
				'label' => 'Beantwoorden',
				'endpoint' => '/index.php/apps/dossiq/api/portal/vragen/antwoord',
				'method' => 'POST',
				'rowField' => 'requestId',
				'rowWhen' => ['field' => 'state', 'in' => ['open']],
				'fields' => ['antwoord'],
				'requiredFields' => ['antwoord'],
			],
		];
	}//end questionDeclaration()

	/**
	 * A question reader over the given rows, recording the scope it read under.
	 *
	 * @param array<int, array<string, mixed>> $rows The rows the collection holds for the subject.
	 *
	 * @return CaseQuestions
	 */
	private function questionReader(array $rows): CaseQuestions {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef) use ($rows): array {
				$this->questionScopes[] = [$register, $schema, $scopeField, $subjectRef];
				return $rows;
			}
		);

		return new CaseQuestions(
			reader: $reader,
			rowAction: new RowActionResolver(),
			branches: new PortalBranchScope(),
			logger: $this->createMock(LoggerInterface::class)
		);
	}//end questionReader()

	/**
	 * woo-dossier-in-my-cases REQ-WDM-001: the case answers its own open
	 * questions, read under the collection's scope, each with the action
	 * that answers it; answered ones and those on another case are left out.
	 *
	 * @return void
	 */
	public function testOpenQuestionsOfThisCaseAreListed(): void {
		$declaration = $this->questionDeclaration();
		$open = [
			'id' => 'vraag-1',
			'case' => self::CASE_ID,
			'state' => 'open',
			'summary' => 'Over welke speeltuinen en welke jaren gaat uw verzoek?',
			'hersteltermijn' => '2026-11-28',
			'portalSubject' => 'bsn-hash-1',
		];
		$questions = $this->questionReader(rows: [
			$open,
			['id' => 'vraag-2', 'case' => self::CASE_ID, 'state' => 'answered', 'summary' => 'Al beantwoord'],
			['id' => 'vraag-3', 'case' => self::OTHER_CASE_ID, 'state' => 'open', 'summary' => 'Andere zaak'],
		]);

		$data = $this->controller(collections: [$declaration['collection']], questions: $questions, extraActions: [$declaration['action']])
			->show('zaken', 'zaak', self::CASE_ID)->getData();

		$this->assertSame(
			[
				[
					'id' => 'vraag-1',
					'collection' => ['id' => 'vragenAanU', 'register' => 'zaken', 'schema' => 'aanvullingsverzoek'],
					'summary' => 'Over welke speeltuinen en welke jaren gaat uw verzoek?',
					'action' => $declaration['action'],
					'hersteltermijn' => '2026-11-28',
				],
			],
			$data['questions']
		);
		$this->assertSame([['zaken', 'aanvullingsverzoek', 'portalSubject', 'bsn-hash-1']], $this->questionScopes);
	}//end testOpenQuestionsOfThisCaseAreListed()

	/**
	 * woo-dossier-in-my-cases REQ-WDM-001: an open question on another case
	 * of the same resident is not answered on this one.
	 *
	 * @return void
	 */
	public function testQuestionsOfAnotherCaseAreNotAnswered(): void {
		$declaration = $this->questionDeclaration();
		$questions = $this->questionReader(rows: [
			['id' => 'vraag-3', 'case' => self::OTHER_CASE_ID, 'state' => 'open', 'summary' => 'Andere zaak'],
		]);

		$data = $this->controller(collections: [$declaration['collection']], questions: $questions, extraActions: [$declaration['action']])
			->show('zaken', 'zaak', self::CASE_ID)->getData();

		$this->assertSame([], $data['questions']);
	}//end testQuestionsOfAnotherCaseAreNotAnswered()

	/**
	 * The REAL documents service over the file reader double, a case app
	 * provider whose `caseDocuments` answers `$published` for this case, and an
	 * audit hook that records each download.
	 *
	 * @param PortalFileReader                 $fileReader The file reader double.
	 * @param array<int, array<string, mixed>> $published  What the case app publishes.
	 *
	 * @return CitizenCaseDocuments
	 */
	private function documents(PortalFileReader $fileReader, array $published): CitizenCaseDocuments {
		$provider = new class ($published) {
			/**
			 * @param array<int, array<string, mixed>> $published The documents.
			 */
			public function __construct(private array $published) {
			}

			/**
			 * The documents on one case.
			 *
			 * @param string $caseId The case.
			 *
			 * @return array<int, array<string, mixed>>
			 */
			public function caseDocuments(string $caseId): array {
				return ($caseId === 'zaak-1' ? $this->published : []);
			}
		};
		$locator = $this->createMock(PortalProviderLocator::class);
		$locator->method('locate')->willReturn($provider);

		$audit = $this->createMock(PortalAuditHook::class);
		$audit->method('download')->willReturnCallback(
			function (string $subjectRef, string $organisation, string $register, string $schema, string $id): void {
				$this->downloads[] = [$subjectRef, $register, $schema, $id];
			}
		);

		return new CitizenCaseDocuments(
			files: $fileReader,
			published: new PortalCaseDocumentReader(
				locator: $locator,
				logger: $this->createMock(LoggerInterface::class),
				timelineMethod: new TimelineProviderMethod(),
			),
			audit: $audit
		);
	}//end documents()

	/**
	 * A real readable upload on disk, so the controller's own multipart read
	 * is exercised rather than stubbed past.
	 *
	 * @param array{name: string, content: string}|null $upload The upload, or null.
	 *
	 * @return array<string, mixed>
	 */
	private function uploadedFile(?array $upload): array {
		if ($upload === null) {
			return [];
		}

		$tmp = (string)tempnam(sys_get_temp_dir(), 'citizen-write');
		file_put_contents($tmp, $upload['content']);

		return [
			'name' => $upload['name'],
			'type' => 'application/pdf',
			'tmp_name' => $tmp,
			'size' => strlen($upload['content']),
			'error' => 0,
		];
	}//end uploadedFile()

	/**
	 * A throttle that is open, or one that has already been exhausted.
	 *
	 * @param bool $open Whether the write may proceed.
	 */
	private function throttle(bool $open): CitizenWriteThrottle {
		$store = [];
		$cache = $this->createMock(ICache::class);
		$cache->method('get')->willReturnCallback(
			static function (string $key) use (&$store, $open) {
				if ($open === false) {
					return 1000;
				}

				return ($store[$key] ?? null);
			}
		);
		$cache->method('set')->willReturnCallback(
			static function (string $key, $value) use (&$store): bool {
				$store[$key] = $value;

				return true;
			}
		);

		$factory = $this->createMock(ICacheFactory::class);
		$factory->method('createDistributed')->willReturn($cache);

		return new CitizenWriteThrottle($factory);
	}//end throttle()

	/**
	 * A mandate service that answers no mandate: these tests are about a
	 * citizen writing on their OWN case, so nothing here acts under one.
	 *
	 * @return \OCA\Portaliq\Service\Identity\PortalMandateService
	 */
	private function mandateService(?array $mandate = null): \OCA\Portaliq\Service\Identity\PortalMandateService {
		$mandates = $this->getMockBuilder(\OCA\Portaliq\Service\Identity\PortalMandateService::class)
			->disableOriginalConstructor()
			->onlyMethods(['mandatesFor', 'activeMandate', 'describe', 'reachOf'])
			->getMock();
		$mandates->method('mandatesFor')->willReturn($mandate === null ? [] : [$mandate]);
		$mandates->method('activeMandate')->willReturn($mandate);
		$mandates->method('describe')->willReturn(
			[
				'id'         => 'mandate-1',
				'label'      => (string)($mandate['label'] ?? ''),
				'onBehalfOf' => (string)($mandate['onBehalfOf'] ?? 'kvk-parent'),
				'organisation' => (string)($mandate['organisation'] ?? 'kvk-parent'),
			]
		);
		$mandates->method('reachOf')->willReturn('entity');

		return $mandates;
	}//end mandateService()

	/**
	 * A party tree resolver that is never asked to walk anything here.
	 *
	 * @return \OCA\Portaliq\Service\Identity\PortalPartyTreeResolver
	 */
	private function treeResolver(array $entities = []): \OCA\Portaliq\Service\Identity\PortalPartyTreeResolver {
		$tree = $this->getMockBuilder(\OCA\Portaliq\Service\Identity\PortalPartyTreeResolver::class)
			->disableOriginalConstructor()
			->onlyMethods(['entitiesFor'])
			->getMock();
		$tree->method('entitiesFor')->willReturnCallback(
			function (string $root, bool $reachesDown) use ($entities): array {
				$this->treeRoots[] = $root;
				return ['entities' => $entities, 'refused' => false, 'bound' => []];
			}
		);

		return $tree;
	}//end treeResolver()

	/**
	 * withdrawing-your-own-case-from-the-portal: the applicant ends their own
	 * request. The status is the case app's, the reason travels with it, a
	 * second withdrawal is refused, and a refusal writes nothing.
	 *
	 * @spec openspec/changes/withdrawing-your-own-case-from-the-portal/specs/withdrawing-your-own-case/spec.md
	 */
	public function testAWithdrawalLandsOnTheStatusTheCaseTypeDeclares(): void {
		$controller = $this->controller(
			caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()),
			params: ['reason' => 'Ik ben toch niet verhuisd.', 'status' => 'afgehandeld']
		);

		$response = $controller->withdraw('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertCount(1, $this->writes);
		// The body named `afgehandeld`; the case app said `ingetrokken`.
		$this->assertSame('ingetrokken', $this->writes[0]['data']['status']);
		$this->assertSame('Ik ben toch niet verhuisd.', $this->writes[0]['data']['withdrawalReason']);

	}//end testAWithdrawalLandsOnTheStatusTheCaseTypeDeclares()

	public function testAWithdrawalRaisesItsOwnEventOnceWithTheReason(): void {
		$controller = $this->controller(
			caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()),
			params: ['reason' => 'Ik ben toch niet verhuisd.']
		);

		$controller->withdraw('zaken', 'zaak', self::CASE_ID);

		$withdrawals = array_values(array_filter(
			$this->events,
			static fn (Event $event): bool => $event instanceof \OCA\Portaliq\Event\PortalClientWithdrawalEvent
		));

		$this->assertCount(1, $withdrawals);
		$this->assertSame('Ik ben toch niet verhuisd.', $withdrawals[0]->getReason());
		$this->assertSame('ingetrokken', $withdrawals[0]->getStatus());
		$this->assertSame(self::CASE_ID, $withdrawals[0]->getCaseId());
		// It is not a write event: a rule bound to a citizen write must not
		// fire on a withdrawal, and the other way round.
		$this->assertSame([], array_values(array_filter(
			$this->events,
			static fn (Event $event): bool => $event instanceof PortalClientWriteEvent
		)));

	}//end testAWithdrawalRaisesItsOwnEventOnceWithTheReason()

	/**
	 * A withdrawal the store fails to save is a 500, one it finds no case for
	 * a 403; neither raises an event.
	 */
	public function testAWithdrawalThatIsNotSavedIsRefusedWithoutAnEvent(): void {
		$this->writerAnswer = 'throw';
		$failed = $this->controller(caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()))->withdraw('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $failed->getStatus());
		$this->assertSame(['message' => 'The request could not be withdrawn. Please try again.', 'error' => 'withdrawal-not-saved'], $failed->getData());

		$this->writerAnswer = 'none';
		$foreign = $this->controller(caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()))->withdraw('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_FORBIDDEN, $foreign->getStatus());
		$this->assertSame(['message' => 'This case is not yours.', 'error' => 'case-not-yours'], $foreign->getData());
		$this->assertSame([], $this->events);
	}//end testAWithdrawalThatIsNotSavedIsRefusedWithoutAnEvent()

	/**
	 * The withdrawal writes the status, the moment and the reason, then the
	 * record of the change, and answers with the case and its withdrawal.
	 */
	public function testAWithdrawalWritesItsFieldsThenTheRecord(): void {
		$response = $this->controller(
			caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()),
			params: ['reason' => '  Verhuisd.  ']
		)->withdraw('zaken', 'zaak', self::CASE_ID);

		$data = $this->writes[0]['data'];
		$this->assertSame(['status', 'withdrawnAt', 'withdrawalReason', 'portalWrites'], array_keys($data));
		$this->assertSame('Verhuisd.', $data['withdrawalReason']);
		$this->assertSame($data['withdrawnAt'], $data['portalWrites'][0]['at']);
		$record = $data['portalWrites'][0];
		$this->assertSame('withdrawal', $record['act']);
		$this->assertSame(['status' => ['from' => 'ontvangen', 'to' => 'ingetrokken'], 'reason' => ['from' => null, 'to' => 'Verhuisd.']], $record['changes']);
		$this->assertSame(['case', 'withdrawal'], array_keys($response->getData()));
	}//end testAWithdrawalWritesItsFieldsThenTheRecord()

	public function testACaseTypeThatDeclaresNoWithdrawalAcceptsNone(): void {
		$controller = $this->controller(caseType: $this->caseType());

		$response = $controller->withdraw('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_CONFLICT, $response->getStatus());
		$this->assertSame([], $this->writes);
		$this->assertSame([], $this->events);

	}//end testACaseTypeThatDeclaresNoWithdrawalAcceptsNone()

	public function testAClosedWindowRefusesAndWritesNothing(): void {
		$controller = $this->controller(
			caseType: $this->caseType(withdrawal: ['openStatuses' => ['concept'], 'closedReason' => 'Uw aanvraag is al beoordeeld.', 'targetStatus' => 'ingetrokken'])
		);

		$response = $controller->withdraw('zaken', 'zaak', self::CASE_ID);

		$this->assertSame(Http::STATUS_CONFLICT, $response->getStatus());
		$this->assertSame('Uw aanvraag is al beoordeeld.', $response->getData()['message']);
		$this->assertSame([], $this->writes);

	}//end testAClosedWindowRefusesAndWritesNothing()

	public function testSomebodyElsesCaseCannotBeWithdrawn(): void {
		$controller = $this->controller(caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()));

		$response = $controller->withdraw('zaken', 'zaak', self::OTHER_CASE_ID);

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame([], $this->writes);
		$this->assertSame([], $this->events);

	}//end testSomebodyElsesCaseCannotBeWithdrawn()

	public function testWithoutASessionNoWithdrawalIsAccepted(): void {
		$controller = $this->controller(subject: null, caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()));

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->withdraw('zaken', 'zaak', self::CASE_ID)->getStatus());
		$this->assertSame([], $this->writes);

	}//end testWithoutASessionNoWithdrawalIsAccepted()

	public function testAThrottledIdentityCannotWithdraw(): void {
		$controller = $this->controller(
			caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()),
			throttleOpen: false
		);

		$this->assertSame(Http::STATUS_TOO_MANY_REQUESTS, $controller->withdraw('zaken', 'zaak', self::CASE_ID)->getStatus());
		$this->assertSame([], $this->writes);

	}//end testAThrottledIdentityCannotWithdraw()

	public function testTheCaseStaysReadableAndTheWithdrawalIsBesideIt(): void {
		$controller = $this->controller(
			caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()),
			params: ['reason' => 'Niet meer nodig.']
		);

		$data = $controller->withdraw('zaken', 'zaak', self::CASE_ID)->getData();

		// Nothing is deleted: the answers come back with the case, with the
		// withdrawal's own record appended beside them.
		$this->assertSame('ingetrokken', $data['case']['status']);
		$this->assertNotSame('', (string)$data['case']['withdrawnAt']);
		$this->assertNotSame([], (array)$data['case']['portalWrites']);

	}//end testTheCaseStaysReadableAndTheWithdrawalIsBesideIt()

	/**
	 * The withdrawal declaration a case type would carry.
	 *
	 * @return array<string, mixed>
	 */
	private function withdrawalDeclaration(): array {
		return [
			'openStatuses' => ['ontvangen', 'aanvullen'],
			'closedReason' => 'Uw aanvraag is al beoordeeld.',
			'targetStatus' => 'ingetrokken',
			'confirmText' => 'Als u intrekt, stopt de behandeling.',
		];
	}//end withdrawalDeclaration()

	/**
	 * The case app's documents reach the screen without their file
	 * reference; a decision comes first (cases-documents-on-the-case,
	 * REQ-CDC-001, REQ-CDC-003).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-the-case-app-declares-which-documents-a-resident-may-see-req-cdc-001
	 */
	public function testShowNeverReturnsAFileReference(): void {
		$response = $this->controller(collections: self::WITH_DOCUMENTS, published: self::PUBLISHED)->show('zaken', 'zaak', self::CASE_ID);

		$documents = $response->getData()['documents'];
		$this->assertSame(
			[
				['id' => 'besluit-1', 'title' => 'Besluit op uw aanvraag', 'kind' => 'decision', 'date' => '2026-09-01', 'mimeType' => 'application/pdf', 'size' => 2048],
				['id' => 'brief-1', 'title' => 'Ontvangstbevestiging', 'kind' => 'document', 'date' => '2026-08-01'],
			],
			$documents
		);
		$json = (string)json_encode($response->getData());
		$this->assertStringNotContainsString('doc-obj-', $json);
		$this->assertStringNotContainsString('fileId', $json);
		$this->assertSame('Stukken', $response->getData()['documentsLabel']);
	}//end testShowNeverReturnsAFileReference()

	/**
	 * The collection's outcome declaration reaches the screen, which decides
	 * when to show it; a collection without one sends null
	 * (case-outcome-on-the-case-page REQ-COC-001).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-24-case-outcome-on-the-case-page/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function testShowCarriesTheOutcomeDeclaration(): void {
		$outcome = ['labelField' => 'resultPublicLabel', 'descriptionField' => 'resultPublicDescription'];
		$withOutcome = [['id' => 'mijn-zaken', 'register' => 'zaken', 'schema' => 'zaak', 'outcome' => $outcome]];

		$response = $this->controller(collections: $withOutcome)->show('zaken', 'zaak', self::CASE_ID);
		$this->assertSame(
			['labelField' => 'resultPublicLabel', 'descriptionField' => 'resultPublicDescription'],
			$response->getData()['outcome']
		);

		$this->assertNull($this->controller(collections: self::WITH_DOCUMENTS)->show('zaken', 'zaak', self::CASE_ID)->getData()['outcome']);
	}//end testShowCarriesTheOutcomeDeclaration()

	/**
	 * The resident's own uploads are listed under "Sent by you", and a file in
	 * the case folder without the tag is not (REQ-CDC-004).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-the-residents-own-uploads-stay-visible-and-nothing-else-from-the-folder-req-cdc-004
	 */
	public function testShowListsTaggedUploadsOnly(): void {
		$upload = ['id' => 5, 'name' => 'bewijs.pdf', 'size' => 100];
		$response = $this->controller(
			existingFiles: [$upload, ['id' => 8, 'name' => 'intern-advies.pdf', 'size' => 512]],
			collections: self::WITH_DOCUMENTS,
			taggedFiles: [$upload],
			published: self::PUBLISHED
		)->show('zaken', 'zaak', self::CASE_ID);

		$documents = $response->getData()['documents'];
		$this->assertSame(['id' => 'upload:5', 'title' => 'bewijs.pdf', 'kind' => 'yours', 'date' => '', 'size' => 100], end($documents));
		$this->assertStringNotContainsString('intern-advies', (string)json_encode($documents));
	}//end testShowListsTaggedUploadsOnly()

	/**
	 * Without a documents method the resident sees only their own uploads
	 * (REQ-CDC-005 empty state otherwise).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-a-case-with-nothing-published-says-so-req-cdc-005
	 */
	public function testShowWithoutProviderListsOnlyUploads(): void {
		$upload = ['id' => 5, 'name' => 'bewijs.pdf', 'size' => 100];
		$response = $this->controller(
			existingFiles: [$upload, ['id' => 8, 'name' => 'intern-advies.pdf', 'size' => 512]],
			collections: [['id' => 'mijn-zaken', 'register' => 'zaken', 'schema' => 'zaak']],
			taggedFiles: [$upload],
			published: self::PUBLISHED
		)->show('zaken', 'zaak', self::CASE_ID);

		$this->assertSame([['id' => 'upload:5', 'title' => 'bewijs.pdf', 'kind' => 'yours', 'date' => '', 'size' => 100]], $response->getData()['documents']);
	}//end testShowWithoutProviderListsOnlyUploads()

	/**
	 * A published document streams from where the app said it lives
	 * (REQ-CDC-002).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-every-listed-document-opens-from-the-case-screen-req-cdc-002
	 */
	public function testStreamsAPublishedDocument(): void {
		$response = $this->controller(collections: self::WITH_DOCUMENTS, published: self::PUBLISHED)->document('zaken', 'zaak', self::CASE_ID, 'besluit-1');

		$this->assertInstanceOf(StreamResponse::class, $response);
		$this->assertSame([['zaken', 'document', 'doc-obj-2', '72']], $this->streamed);
	}//end testStreamsAPublishedDocument()

	/**
	 * Another resident's case answers 404 and streams nothing.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-every-listed-document-opens-from-the-case-screen-req-cdc-002
	 */
	public function testForeignCaseIs404(): void {
		$response = $this->controller(collections: self::WITH_DOCUMENTS, published: self::PUBLISHED)->document('zaken', 'zaak', self::OTHER_CASE_ID, 'besluit-1');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
		$this->assertSame([], $this->streamed);
	}//end testForeignCaseIs404()

	/**
	 * An id the app did not publish on this case answers the same 404.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-every-listed-document-opens-from-the-case-screen-req-cdc-002
	 */
	public function testUnlistedIdIs404(): void {
		$controller = $this->controller(collections: self::WITH_DOCUMENTS, published: self::PUBLISHED);
		foreach (['besluit-9', '72', 'released:72', ''] as $guess) {
			$this->assertSame(Http::STATUS_NOT_FOUND, $controller->document('zaken', 'zaak', self::CASE_ID, $guess)->getStatus(), $guess);
		}

		$this->assertSame([], $this->streamed);
	}//end testUnlistedIdIs404()

	/**
	 * A download is audited with the case it was made from.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-every-listed-document-opens-from-the-case-screen-req-cdc-002
	 */
	public function testDownloadIsAudited(): void {
		$this->controller(collections: self::WITH_DOCUMENTS, published: self::PUBLISHED)->document('zaken', 'zaak', self::CASE_ID, 'besluit-1');

		$this->assertSame([['bsn-hash-1', 'zaken', 'zaak', self::CASE_ID]], $this->downloads);
	}//end testDownloadIsAudited()

	/**
	 * `upload:<fileId>` streams a tagged upload from the case folder, and
	 * nothing for a file in the folder without the tag (REQ-CDC-004).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-the-residents-own-uploads-stay-visible-and-nothing-else-from-the-folder-req-cdc-004
	 */
	public function testUntaggedFolderFileIs404(): void {
		$upload = ['id' => 5, 'name' => 'bewijs.pdf', 'size' => 100];
		$controller = $this->controller(
			existingFiles: [$upload, ['id' => 8, 'name' => 'intern-advies.pdf', 'size' => 512]],
			taggedFiles: [$upload]
		);

		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->document('zaken', 'zaak', self::CASE_ID, 'upload:8')->getStatus());
		$this->assertSame([], $this->streamed);
		$this->assertInstanceOf(StreamResponse::class, $controller->document('zaken', 'zaak', self::CASE_ID, 'upload:5'));
		$this->assertSame([['zaken', 'zaak', self::CASE_ID, '5']], $this->streamed);
	}//end testUntaggedFolderFileIs404()

	/**
	 * An upload through the portal carries the resident's tag.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/citizen-case-documents/spec.md#requirement-the-residents-own-uploads-stay-visible-and-nothing-else-from-the-folder-req-cdc-004
	 */
	public function testAnUploadIsTaggedAsTheResidents(): void {
		$this->controller(upload: ['name' => 'bewijs.pdf', 'content' => 'data'])->addDocument('zaken', 'zaak', self::CASE_ID);

		$this->assertSame([['portal:from-applicant']], $this->attachedTags);
	}//end testAnUploadIsTaggedAsTheResidents()

	/**
	 * The collection the resident reads their cases in, declaring what they
	 * may see of one.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private const DECLARING_FIELDS = [['id' => 'mijn-zaken', 'register' => 'zaken', 'schema' => 'zaak', 'fields' => ['title', 'status']]];

	/**
	 * The case screen receives the fields the collection declares and the
	 * ones the screen itself works with, never a field the case app keeps for
	 * its staff (citizen-case-shows-only-its-fields).
	 *
	 * @spec openspec/changes/citizen-case-shows-only-its-fields/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function testTheCaseScreenReceivesOnlyTheDeclaredFields(): void {
		$data = $this->controller(collections: self::DECLARING_FIELDS)->show('zaken', 'zaak', self::CASE_ID)->getData();

		$this->assertSame(['id', '@self', 'omschrijving', 'status', 'toelichting'], $this->sortedKeys($data['case']));
		$this->assertSame(['id' => self::CASE_ID], $data['case']['@self']);
		// The full row still decides the writable set on the server.
		$this->assertSame(['omschrijving', 'toelichting'], $data['writableSet']['writable']);
	}//end testTheCaseScreenReceivesOnlyTheDeclaredFields()

	/**
	 * The case screen reads the closed marker of the case's own collection,
	 * the one "My cases" files it under Closed by: a closed case offers no
	 * change, no document and no withdrawal, and refuses an amendment.
	 *
	 * @spec openspec/changes/citizen-case-ended-shows-only-its-state/specs/citizen-writes-on-their-own-case/spec.md#requirement-a-case-that-has-ended-offers-nothing-and-explains-nothing
	 */
	public function testACaseItsCollectionMarksClosedHasEnded(): void {
		$closing = [['id' => 'mijn-zaken', 'register' => 'zaken', 'schema' => 'zaak', 'kind' => 'cases', 'closedField' => 'status']];
		$caseType = $this->caseType(withdrawal: $this->withdrawalDeclaration());

		$data = $this->controller(caseType: $caseType, collections: $closing)->show('zaken', 'zaak', self::CASE_ID)->getData();
		$this->assertTrue($data['writableSet']['ended']);
		$this->assertSame([], $data['writableSet']['writable']);
		$this->assertFalse($data['writableSet']['documents']['open']);
		$this->assertFalse($data['withdrawal']['open']);

		$open = $this->controller(caseType: $caseType)->show('zaken', 'zaak', self::CASE_ID)->getData();
		$this->assertFalse($open['writableSet']['ended']);
		$this->assertTrue($open['withdrawal']['open']);

		$amend = $this->controller(caseType: $caseType, fields: ['omschrijving' => 'een bedrijfspand'], collections: $closing)
			->amend('zaken', 'zaak', self::CASE_ID);
		$this->assertSame(Http::STATUS_CONFLICT, $amend->getStatus());
		$this->assertSame('amendment-window-closed', $amend->getData()['error']);
		$this->assertSame('This case is not open for changes from the portal.', $amend->getData()['message']);
		$this->assertSame([], $this->writes);
	}//end testACaseItsCollectionMarksClosedHasEnded()

	/**
	 * The withdrawn case that comes back is projected the same way, and still
	 * carries the withdrawal the screen shows.
	 *
	 * @spec openspec/changes/citizen-case-shows-only-its-fields/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function testAWithdrawnCaseComesBackWithoutTheStaffFields(): void {
		$data = $this->controller(
			caseType: $this->caseType(withdrawal: $this->withdrawalDeclaration()),
			params: ['reason' => 'Niet meer nodig.'],
			collections: self::DECLARING_FIELDS
		)->withdraw('zaken', 'zaak', self::CASE_ID)->getData();

		$this->assertSame(
			['id', '@self', 'omschrijving', 'status', 'toelichting', 'withdrawalReason', 'withdrawnAt'],
			$this->sortedKeys($data['case'])
		);
		$this->assertSame('ingetrokken', $data['case']['status']);
		// The record of who wrote it stays on the case, not in the browser.
		$this->assertArrayNotHasKey('portalWrites', $data['case']);
		$this->assertArrayHasKey('portalWrites', $this->writes[0]['data']);
	}//end testAWithdrawnCaseComesBackWithoutTheStaffFields()

	/**
	 * An amended case comes back projected too.
	 *
	 * @spec openspec/changes/citizen-case-shows-only-its-fields/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function testAnAmendedCaseComesBackWithoutTheStaffFields(): void {
		$data = $this->controller(
			fields: ['omschrijving' => 'een bedrijfspand'],
			collections: self::DECLARING_FIELDS
		)->amend('zaken', 'zaak', self::CASE_ID)->getData();

		$this->assertSame('een bedrijfspand', $data['case']['omschrijving']);
		$this->assertArrayNotHasKey('assignee', $data['case']);
		$this->assertArrayNotHasKey('qualityScore', $data['case']);
		$this->assertArrayNotHasKey('portalWrites', $data['case']);
	}//end testAnAmendedCaseComesBackWithoutTheStaffFields()

	/**
	 * A malformed declaration narrows to the identifiers, not to the screen's
	 * own fields and never to the whole row.
	 *
	 * @spec openspec/changes/citizen-case-shows-only-its-fields/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function testAMalformedDeclarationShowsOnlyTheIdentifiers(): void {
		$data = $this->controller(
			collections: [['id' => 'mijn-zaken', 'register' => 'zaken', 'schema' => 'zaak', 'fields' => 'title']]
		)->show('zaken', 'zaak', self::CASE_ID)->getData();

		$this->assertSame(['id', '@self'], $this->sortedKeys($data['case']));
	}//end testAMalformedDeclarationShowsOnlyTheIdentifiers()

	/**
	 * Only a collection on the case's own register and schema counts: fields
	 * declared over another schema do not open or close anything here.
	 *
	 * @spec openspec/changes/citizen-case-shows-only-its-fields/specs/citizen-writes-on-their-own-case/spec.md
	 */
	public function testFieldsDeclaredOnAnotherSchemaDoNotApply(): void {
		$data = $this->controller(
			collections: [['id' => 'facturen', 'register' => 'zaken', 'schema' => 'factuur', 'fields' => ['bedrag']]]
		)->show('zaken', 'zaak', self::CASE_ID)->getData();

		// No declaration on this schema: the row passes whole, as its list does.
		$this->assertArrayHasKey('assignee', $data['case']);
	}//end testFieldsDeclaredOnAnotherSchemaDoNotApply()

	/**
	 * The keys of a row, `id` and `@self` first, the rest sorted.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return array<int, string>
	 */
	private function sortedKeys(array $row): array {
		$keys = array_values(array_diff(array_keys($row), ['id', '@self']));
		sort($keys);

		return array_merge(
			array_values(array_intersect(['id', '@self'], array_keys($row))),
			$keys
		);
	}//end sortedKeys()
}//end class
