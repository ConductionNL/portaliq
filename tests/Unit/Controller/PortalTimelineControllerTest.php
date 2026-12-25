<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Controller\PortalTimelineController;
use OCA\Portaliq\Controller\ProvenTimelineObject;
use OCA\Portaliq\Service\MandatedCaseReader;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Service\PortalTimelineReader;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use OCA\Portaliq\Contribution\StepsProviderMethod;

/**
 * portaliq#723: a case's history reaches the portal only after the subject
 * has proven, through the same scoped read as a single object, that the case
 * is theirs. A foreign or absent case is one 404 and the provider is never
 * asked.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
class PortalTimelineControllerTest extends TestCase {

	private const SUBJECT = ['subjectRef' => 'bsn:999993653', 'audience' => 'citizen', 'organisation' => '', 'trust' => 'substantial'];

	private const COLLECTION = [
		'id' => 'mijnZaken',
		'register' => 'dossiq',
		'schema' => 'case',
		'scopeField' => 'portalSubject',
		'minTrust' => 'low',
		'fields' => ['identifier', 'title'],
		'timeline' => ['label' => 'Wat er is gebeurd', 'provider' => 'caseTimeline'],
		'messages' => ['label' => 'Berichten', 'provider' => 'caseMessages'],
	];

	private const ENTRIES = [['id' => 'e1', 'message' => 'In behandeling', 'occurredAt' => '2026-09-20T10:00:00+00:00']];

	/**
	 * The doubles of the last controller built.
	 *
	 * @var array<string, mixed>
	 */
	private array $doubles = [];

	public function testTheOwnersCaseHistoryIsServedUnderItsLabel(): void {
		$controller = $this->controller();
		$this->doubles['timelines']->expects($this->once())
			->method('entries')
			->with($this->equalTo('dossiq'), $this->equalTo('caseTimeline'), $this->equalTo('case-1'))
			->willReturn(self::ENTRIES);

		$response = $controller->show(register: 'dossiq', schema: 'case', id: 'case-1');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['label' => 'Wat er is gebeurd', 'entries' => self::ENTRIES], $response->getData());

	}//end testTheOwnersCaseHistoryIsServedUnderItsLabel()

	public function testTheScopedReadRunsWithTheCollectionsOwnScope(): void {
		$controller = $this->controller();
		$this->doubles['reader']->expects($this->once())
			->method('readObject')
			->with(
				$this->equalTo('dossiq'),
				$this->equalTo('case'),
				$this->equalTo('portalSubject'),
				$this->equalTo('bsn:999993653'),
				$this->equalTo('case-1')
			)
			->willReturn(['id' => 'case-1']);
		$this->doubles['timelines']->method('entries')->willReturn([]);

		$this->assertSame(Http::STATUS_OK, $controller->show(register: 'dossiq', schema: 'case', id: 'case-1')->getStatus());

	}//end testTheScopedReadRunsWithTheCollectionsOwnScope()

	public function testAForeignOrAbsentCaseIsOne404AndTheProviderIsNeverAsked(): void {
		$controller = $this->controller(owned: null);
		$this->doubles['timelines']->expects($this->never())->method('entries');

		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->show(register: 'dossiq', schema: 'case', id: 'someone-elses')->getStatus());

	}//end testAForeignOrAbsentCaseIsOne404AndTheProviderIsNeverAsked()

	public function testNoSessionIsA401(): void {
		$controller = $this->controller(subject: null);
		$this->doubles['timelines']->expects($this->never())->method('entries');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->show(register: 'dossiq', schema: 'case', id: 'case-1')->getStatus());

	}//end testNoSessionIsA401()

	/**
	 * A request without a bearer is told it is not signed in.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/case-timeline/spec.md#scenario-no-session
	 */
	public function testNoSessionAnswersThatItIsNotSignedIn(): void {
		$response = $this->controller(subject: null)->show(register: 'dossiq', schema: 'case', id: 'case-1');

		$this->assertSame(expected: Http::STATUS_UNAUTHORIZED, actual: $response->getStatus());
		$this->assertSame(expected: ['authenticated' => false], actual: $response->getData());
	}//end testNoSessionAnswersThatItIsNotSignedIn()

	/**
	 * Two entries from the app come back both, in the app's order, under the
	 * declared label: none added, none dropped, none reordered by the server.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/case-timeline/spec.md#scenario-two-entries-come-back
	 */
	public function testTwoEntriesComeBackAsTheAppAnsweredThem(): void {
		$entries    = [
			['id' => 'e1', 'message' => 'Ontvangen', 'occurredAt' => '2026-09-18T09:00:00+00:00'],
			['id' => 'e2', 'message' => 'In behandeling', 'occurredAt' => '2026-09-20T10:00:00+00:00'],
		];
		$controller = $this->controller();
		$this->doubles['timelines']->expects($this->once())->method('entries')->willReturn($entries);

		$response = $controller->show(register: 'dossiq', schema: 'case', id: 'case-1');

		$this->assertSame(expected: Http::STATUS_OK, actual: $response->getStatus());
		$this->assertSame(expected: ['label' => 'Wat er is gebeurd', 'entries' => $entries], actual: $response->getData());
	}//end testTwoEntriesComeBackAsTheAppAnsweredThem()

	public function testACollectionOutsideTheSubjectsContributionsIsA403(): void {
		$controller = $this->controller();
		$this->doubles['reader']->expects($this->never())->method('readObject');

		$this->assertSame(Http::STATUS_FORBIDDEN, $controller->show(register: 'elders', schema: 'case', id: 'case-1')->getStatus());

	}//end testACollectionOutsideTheSubjectsContributionsIsA403()

	public function testATrustBelowTheCollectionsIsA403BeforeAnyRead(): void {
		$controller = $this->controller(collection: ['minTrust' => 'high'] + self::COLLECTION);
		$this->doubles['reader']->expects($this->never())->method('readObject');

		$this->assertSame(Http::STATUS_FORBIDDEN, $controller->show(register: 'dossiq', schema: 'case', id: 'case-1')->getStatus());

	}//end testATrustBelowTheCollectionsIsA403BeforeAnyRead()

	public function testACollectionThatDeclaresNoTimelineHasNone(): void {
		$collection = self::COLLECTION;
		unset($collection['timeline']);
		$controller = $this->controller(collection: $collection);
		$this->doubles['reader']->expects($this->never())->method('readObject');

		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->show(register: 'dossiq', schema: 'case', id: 'case-1')->getStatus());

	}//end testACollectionThatDeclaresNoTimelineHasNone()

	public function testATimelineThatCouldNotBeReadIsA502NotAnEmptyHistory(): void {
		$controller = $this->controller();
		$this->doubles['timelines']->method('entries')->willReturn(null);

		$response = $controller->show(register: 'dossiq', schema: 'case', id: 'case-1');

		$this->assertSame(Http::STATUS_BAD_GATEWAY, $response->getStatus());
		$this->assertSame(['error' => 'timeline_unavailable'], $response->getData());

	}//end testATimelineThatCouldNotBeReadIsA502NotAnEmptyHistory()

	/**
	 * The messages about the owner's case, both ways, newest first, held to
	 * the case page's shape (capability-rows-said-and-planned T07).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
	 */
	public function testTheMessagesOfTheOwnersCaseAreServedNewestFirst(): void {
		$controller = $this->controller();
		$this->doubles['timelines']->expects($this->once())
			->method('entries')
			->with($this->equalTo('dossiq'), $this->equalTo('caseMessages'), $this->equalTo('case-1'))
			->willReturn(
				[
					['id' => 'm1', 'subject' => 'Vraag', 'body' => 'Wanneer hoor ik iets?', 'receivedAt' => '2026-11-01T09:00:00+00:00', 'direction' => 'citizen_to_handler', 'senderName' => 'J. Jansen', 'read' => true],
					['id' => 'm2', 'subject' => 'Antwoord', 'body' => 'Volgende week.', 'receivedAt' => '2026-11-03T10:00:00+00:00', 'direction' => 'handler_to_citizen', 'senderName' => 'Gemeente', 'read' => false],
				]
			);

		$response = $controller->messages(register: 'dossiq', schema: 'case', id: 'case-1');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$data = $response->getData();
		$this->assertSame('Berichten', $data['label']);
		$this->assertSame(['m2', 'm1'], array_column($data['messages'], 'id'));
		$this->assertSame([false, true], array_column($data['messages'], 'fromResident'));

	}//end testTheMessagesOfTheOwnersCaseAreServedNewestFirst()

	/**
	 * A foreign case is one 404 and the messages provider is never asked; a
	 * collection without `messages` has none; a failed read is a 502.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
	 */
	public function testTheMessagesOfAForeignCaseAreNeverAskedAndAFailedReadIsA502(): void {
		$controller = $this->controller(owned: null);
		$this->doubles['timelines']->expects($this->never())->method('entries');
		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->messages(register: 'dossiq', schema: 'case', id: 'someone-elses')->getStatus());

		$collection = self::COLLECTION;
		unset($collection['messages']);
		$controller = $this->controller(collection: $collection);
		$this->doubles['reader']->expects($this->never())->method('readObject');
		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->messages(register: 'dossiq', schema: 'case', id: 'case-1')->getStatus());

		$controller = $this->controller();
		$this->doubles['timelines']->method('entries')->willReturn(null);
		$response = $controller->messages(register: 'dossiq', schema: 'case', id: 'case-1');
		$this->assertSame(Http::STATUS_BAD_GATEWAY, $response->getStatus());
		$this->assertSame(['error' => 'messages_unavailable'], $response->getData());

	}//end testTheMessagesOfAForeignCaseAreNeverAskedAndAFailedReadIsA502()

	public function testNoSessionGetsNoMessages(): void {
		$controller = $this->controller(subject: null);
		$this->doubles['timelines']->expects($this->never())->method('entries');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->messages(register: 'dossiq', schema: 'case', id: 'case-1')->getStatus());

	}//end testNoSessionGetsNoMessages()

	/**
	 * Where a case stands (site-mijn-omgeving-components REQ-SMO-022): the
	 * steps provider's answer under its label, an entry with a bad state or
	 * no label dropped, the rest in the order given.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-mijn-omgeving-components/specs/portal-contribution-contract/spec.md#requirement-a-cases-collection-may-supply-steps-an-answer-date-and-whose-turn-it-is-req-smo-022
	 */
	public function testTheStepsOfTheOwnersCaseAreServedAndABadStateLosesItsEntry(): void {
		$collection = self::COLLECTION + ['steps' => ['label' => 'Waar staat uw aanvraag?', 'provider' => 'caseSteps']];
		$controller = $this->controller(collection: $collection);
		$this->doubles['timelines']->expects($this->once())
			->method('entries')
			->with($this->equalTo('dossiq'), $this->equalTo('caseSteps'), $this->equalTo('case-1'))
			->willReturn(
				[
					['label' => 'Ontvangen', 'state' => 'done', 'date' => '2026-10-02', 'secret' => 'x'],
					['label' => 'In behandeling', 'state' => 'current', 'description' => 'Wij zoeken de documenten.'],
					['label' => 'Geweigerd', 'state' => 'rejected'],
					['state' => 'todo'],
					'not a step',
					['label' => 'Besluit', 'state' => 'todo'],
				]
			);

		$response = $controller->steps(register: 'dossiq', schema: 'case', id: 'case-1');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(
			[
				'label' => 'Waar staat uw aanvraag?',
				'steps' => [
					['label' => 'Ontvangen', 'state' => 'done', 'date' => '2026-10-02'],
					['label' => 'In behandeling', 'state' => 'current', 'description' => 'Wij zoeken de documenten.'],
					['label' => 'Besluit', 'state' => 'todo'],
				],
			],
			$response->getData()
		);
	}//end testTheStepsOfTheOwnersCaseAreServedAndABadStateLosesItsEntry()

	/**
	 * Steps that could not be read are a 502, and a collection without a
	 * steps provider has none: its provider is never asked.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/site-mijn-omgeving-components/specs/portal-contribution-contract/spec.md#requirement-a-cases-collection-may-supply-steps-an-answer-date-and-whose-turn-it-is-req-smo-022
	 */
	public function testStepsThatCouldNotBeReadAreA502AndNoProviderIsA404(): void {
		$collection = self::COLLECTION + ['steps' => ['label' => '', 'provider' => 'caseSteps']];
		$failing = $this->controller(collection: $collection);
		$this->doubles['timelines']->method('entries')->willReturn(null);
		$this->assertSame(Http::STATUS_BAD_GATEWAY, $failing->steps(register: 'dossiq', schema: 'case', id: 'case-1')->getStatus());

		$none = $this->controller();
		$this->doubles['timelines']->expects($this->never())->method('entries');
		$this->assertSame(Http::STATUS_NOT_FOUND, $none->steps(register: 'dossiq', schema: 'case', id: 'case-1')->getStatus());
	}//end testStepsThatCouldNotBeReadAreA502AndNoProviderIsA404()

	/**
	 * mandated-case-opens-on-its-record-page: Linda reads where her father's
	 * case stands under her mandate; the same reader that lists it on "My
	 * cases" proves it, and without a mandate it stays one 404.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-mandated-case-opens-on-its-record-page/specs/portal-my-cases/spec.md#requirement-a-case-read-under-a-mandate-opens-on-its-record-page
	 */
	public function testACaseSeenUnderAMandateIsProvenByTheMandatedReader(): void {
		$collection = self::COLLECTION + ['steps' => ['label' => '', 'provider' => 'caseSteps']];

		$mandated = $this->getMockBuilder(MandatedCaseReader::class)->disableOriginalConstructor()->onlyMethods(['read'])->getMock();
		$mandated->expects($this->once())->method('read')
			->with(self::SUBJECT, 'm-henk', 'dossiq', 'case', 'case-9')
			->willReturn(['id' => 'case-9']);
		$controller = $this->controller(collection: $collection, owned: null, mandate: 'm-henk', mandatedCases: $mandated);
		$this->doubles['timelines']->method('entries')->willReturn([['label' => 'Ontvangen', 'state' => 'done']]);
		$this->assertSame(Http::STATUS_OK, $controller->steps(register: 'dossiq', schema: 'case', id: 'case-9')->getStatus());

		$refused = $this->getMockBuilder(MandatedCaseReader::class)->disableOriginalConstructor()->onlyMethods(['read'])->getMock();
		$refused->method('read')->willReturn(null);
		$foreign = $this->controller(collection: $collection, owned: null, mandate: 'm-other', mandatedCases: $refused);
		$this->doubles['timelines']->expects($this->never())->method('entries');
		$this->assertSame(Http::STATUS_NOT_FOUND, $foreign->steps(register: 'dossiq', schema: 'case', id: 'case-9')->getStatus());
	}//end testACaseSeenUnderAMandateIsProvenByTheMandatedReader()

	/**
	 * The appointments of the owner's case are served under their label,
	 * held to title, location, start and end; a failed read is a 502.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-one-records-appointments-are-served-to-the-person-it-is-about
	 */
	public function testTheAppointmentsOfTheOwnersCaseAreServedAndAFailedReadIsA502(): void {
		$collection = self::COLLECTION + ['appointments' => ['label' => 'Afspraken', 'provider' => 'caseAppointments']];
		$controller = $this->controller(collection: $collection);
		$this->doubles['timelines']->expects($this->once())
			->method('entries')
			->with($this->equalTo('dossiq'), $this->equalTo('caseAppointments'), $this->equalTo('case-1'))
			->willReturn(
				[
					['title' => 'Intake', 'location' => 'Stadhuis', 'start' => '2026-12-10T09:00', 'end' => '2026-12-10T10:00', 'secret' => 'x'],
					['title' => '', 'start' => '2026-12-11T09:00'],
					'not an appointment',
				]
			);

		$response = $controller->appointments(register: 'dossiq', schema: 'case', id: 'case-1');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('Afspraken', $response->getData()['label']);
		$this->assertCount(1, $response->getData()['appointments']);
		$this->assertSame('Intake', $response->getData()['appointments'][0]['title']);
		$this->assertArrayNotHasKey('secret', $response->getData()['appointments'][0]);

		$failing = $this->controller(collection: $collection);
		$this->doubles['timelines']->method('entries')->willReturn(null);
		$failed = $failing->appointments(register: 'dossiq', schema: 'case', id: 'case-1');
		$this->assertSame([Http::STATUS_BAD_GATEWAY, ['error' => 'appointments_unavailable']], [$failed->getStatus(), $failed->getData()]);

		$none = $this->controller();
		$this->doubles['timelines']->expects($this->never())->method('entries');
		$this->assertSame(Http::STATUS_NOT_FOUND, $none->appointments(register: 'dossiq', schema: 'case', id: 'case-1')->getStatus());
	}//end testTheAppointmentsOfTheOwnersCaseAreServedAndAFailedReadIsA502()

	/**
	 * The appointments of a record that is not the subject's are one 404,
	 * and the app's provider is never asked.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#scenario-a-foreign-record
	 */
	public function testTheAppointmentsOfAForeignRecordAreA404WithoutAskingTheProvider(): void {
		$collection = self::COLLECTION + ['appointments' => ['label' => 'Afspraken', 'provider' => 'caseAppointments']];
		$controller = $this->controller(collection: $collection, owned: null);
		$this->doubles['timelines']->expects($this->never())->method('entries');

		$response = $controller->appointments(register: 'dossiq', schema: 'case', id: 'someone-elses');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testTheAppointmentsOfAForeignRecordAreA404WithoutAskingTheProvider()

	/**
	 * The controller over doubles.
	 *
	 * @param array<string, mixed>|null $subject The subject behind the bearer.
	 * @param array<string, mixed> $collection The collection the subject may read.
	 * @param array<string, mixed>|null $owned What the scoped read finds.
	 * @param string $mandate The `mandate` the request names.
	 * @param MandatedCaseReader|null $mandatedCases Reads a case under a mandate.
	 *
	 * @return PortalTimelineController
	 */
	private function controller(
		?array $subject = self::SUBJECT,
		array $collection = self::COLLECTION,
		?array $owned = ['id' => 'case-1'],
		string $mandate = '',
		?MandatedCaseReader $mandatedCases = null
	): PortalTimelineController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer token');
		$request->method('getParam')->willReturnCallback(
			static fn (string $key, mixed $default = null): mixed => match ($key) {
				'collection' => 'mijnZaken',
				'mandate' => $mandate,
				default => $default,
			}
		);

		$registry = $this->getMockBuilder(PortalContributionRegistry::class)->disableOriginalConstructor()->onlyMethods(['aggregateFor'])->getMock();
		$registry->method('aggregateFor')->willReturn(['contributions' => [['app' => 'dossiq', 'collections' => [$collection]]]]);

		$session = $this->getMockBuilder(PortalSessionService::class)->disableOriginalConstructor()->onlyMethods(['resolveFromBearer'])->getMock();
		$session->method('resolveFromBearer')->willReturn($subject);

		$reader = $this->getMockBuilder(PortalObjectReader::class)->disableOriginalConstructor()->onlyMethods(['readObject'])->getMock();
		$reader->method('readObject')->willReturn($owned);

		$timelines = $this->getMockBuilder(PortalTimelineReader::class)->disableOriginalConstructor()->onlyMethods(['entries'])->getMock();

		$this->doubles = ['reader' => $reader, 'timelines' => $timelines];

		return new PortalTimelineController($request, new ProvenTimelineObject(new \OCA\Portaliq\Controller\TimelineProofCollections($registry, $session), new \OCA\Portaliq\Controller\TimelineProofReads($reader, $mandatedCases)), $timelines, new StepsProviderMethod());

	}//end controller()

}//end class
