<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\CreateActionMatcher;
use OCA\Portaliq\Contribution\CreateBody;
use OCA\Portaliq\Contribution\InboxMessageFields;
use OCA\Portaliq\Contribution\PageChoice;
use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Contribution\RowIdentifier;
use OCA\Portaliq\Contribution\ThemeChoice;
use OCA\Portaliq\Controller\ContributionController;
use OCA\Portaliq\Kernel\Contracts\PortalCrossRefGuardInterface;
use OCA\Portaliq\Kernel\Contracts\PortalRateLimitInterface;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\CaseRowMarker;
use OCA\Portaliq\Service\FileAttachment;
use OCA\Portaliq\Service\NotificationDispatchService;
use OCA\Portaliq\Service\PortalActionForwarder;
use OCA\Portaliq\Service\PortalAuditHook;
use OCA\Portaliq\Service\PortalFileReader;
use OCA\Portaliq\Service\PortalFileWriter;
use OCA\Portaliq\Service\PortalInboxReader;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Service\RequestedPortal;
use OCA\Portaliq\Service\RequiredFieldsGuard;
use OCA\Portaliq\Service\SubmissionReceiptService;
use OCA\Portaliq\Service\VisibleFromGate;
use OCA\Portaliq\Service\WriteRefusal;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * ContributionController's refusals and failure answers that the other
 * controller tests leave out: the inbox writes, uploads, update guards,
 * create pre-checks, and the PDF exports.
 */
class ContributionControllerRefusalsTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'trust' => 'low', 'roles' => [], 'jti' => 'j1'];

	private const INBOX = ['id' => 'inbox', 'kind' => 'inbox', 'register' => 'portaliq', 'schema' => 'notice', 'scopeField' => 'subjectRef', 'deletable' => true];

	/**
	 * A controller over one aggregate, with the given collaborators overriding the defaults.
	 *
	 * @param array<string, mixed>      $aggregate The subject's aggregate.
	 * @param array<string, mixed>|null $subject   The session's subject.
	 * @param array<string, mixed>      $params    The request's parameters.
	 * @param array<string, mixed>      $with      Named constructor arguments to override.
	 * @param mixed                     $upload    What getUploadedFile() answers.
	 * @param array<string, mixed>|null $anonymous The anonymous aggregate.
	 *
	 * @return ContributionController
	 */
	private function controller(array $aggregate, ?array $subject=self::SUBJECT, array $params=[], array $with=[], mixed $upload=null, ?array $anonymous=null): ContributionController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturnMap([['Authorization', 'Bearer t'], ['Idempotency-Key', ''], ['X-Portaliq-Portal', '']]);
		$request->method('getParam')->willReturnCallback(static fn (string $key, mixed $default=null): mixed => ($params[$key] ?? $default));
		$request->method('getParams')->willReturn($params);
		$request->method('getUploadedFile')->willReturn($upload);

		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn($aggregate);
		$registry->method('aggregateAnonymous')->willReturn($anonymous ?? ['contributions' => []]);
		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn($subject);
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('resolveScopeValue')->willReturn('s1');

		$arguments = $with + [
			'request' => $request,
			'registry' => $registry,
			'session' => $session,
			'reader' => $reader,
			'writer' => $this->createMock(PortalObjectWriter::class),
			'fileWriter' => $this->createMock(PortalFileWriter::class),
			'fileReader' => $this->createMock(PortalFileReader::class),
			'inboxReader' => $this->createMock(PortalInboxReader::class),
			'auditHook' => $this->createMock(PortalAuditHook::class),
			'forwarder' => $this->createMock(PortalActionForwarder::class),
			'auditor' => $this->createMock(AuditTrailService::class),
			'receiptService' => $this->createMock(SubmissionReceiptService::class),
			'notificationDispatch' => $this->createMock(NotificationDispatchService::class),
			'logger' => $this->createMock(LoggerInterface::class),
			'caseRowMarker' => new CaseRowMarker(),
			'createActionMatcher' => new CreateActionMatcher(),
			'createBody' => new CreateBody(),
			'inboxMessageFields' => new InboxMessageFields(),
			'pageChoice' => new PageChoice(),
			'requestedPortal' => new RequestedPortal(),
			'requiredFieldsGuard' => new RequiredFieldsGuard(),
			'rowIdentifier' => new RowIdentifier(),
			'themeChoice' => new ThemeChoice(),
			'visibleFromGate' => new VisibleFromGate(),
			'writeRefusal' => new WriteRefusal(),
		];

		return new ContributionController(...$arguments);
	}//end controller()

	/**
	 * An aggregate of one portaliq contribution.
	 *
	 * @param array<int, array<string, mixed>> $collections Its collections.
	 * @param array<int, array<string, mixed>> $actions     Its actions.
	 *
	 * @return array<string, mixed>
	 */
	private function aggregate(array $collections=[], array $actions=[]): array {
		return ['audience' => 'client', 'organisation' => 'org-1', 'contributions' => [['app' => 'portaliq', 'label' => 'Test', 'collections' => $collections, 'actions' => $actions]]];
	}//end aggregate()

	/**
	 * A reader whose scope value is the given one.
	 *
	 * @param string|null $scope The resolved scope value.
	 *
	 * @return PortalObjectReader
	 */
	private function readerResolving(?string $scope): PortalObjectReader {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('resolveScopeValue')->willReturn($scope);

		return $reader;
	}//end readerResolving()

	/**
	 * Mark-unread needs a session and a resolvable scope, and a failing write answers 500.
	 *
	 * @return void
	 */
	public function testMarkUnreadRefusalsAndAFailingWrite(): void {
		$aggregate = $this->aggregate(collections: [self::INBOX]);
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $this->controller(aggregate: $aggregate, subject: null)->markUnread('portaliq', 'notice', 'm-1')->getStatus());

		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('updateObject');
		$unscoped = $this->controller(aggregate: $aggregate, with: ['reader' => $this->readerResolving(null), 'writer' => $writer])->markUnread('portaliq', 'notice', 'm-1');
		$this->assertSame(Http::STATUS_NOT_FOUND, $unscoped->getStatus());
		$this->assertSame(['error' => 'not_found'], $unscoped->getData());

		$failing = $this->createMock(PortalObjectWriter::class);
		$failing->expects($this->once())->method('updateObject')
			->with('portaliq', 'notice', 'subjectRef', 's1', 'org-1', 'm-1', ['read' => false])
			->willThrowException(new RuntimeException('store down'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')->with('markUnread failed: store down', $this->arrayHasKey('exception'));
		$failed = $this->controller(aggregate: $aggregate, with: ['writer' => $failing, 'logger' => $logger])->markUnread('portaliq', 'notice', 'm-1');
		$this->assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $failed->getStatus());
		$this->assertSame(['error' => 'server_error'], $failed->getData());
	}//end testMarkUnreadRefusalsAndAFailingWrite()

	/**
	 * Archiving needs a session and a resolvable scope; neither refusal writes.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-a-resident-may-archive-a-message
	 */
	public function testArchiveNeedsASessionAndAResolvableScope(): void {
		$aggregate = $this->aggregate(collections: [self::INBOX + ['messageFields' => ['archived' => 'archived']]]);
		$route     = ['register' => 'portaliq', 'schema' => 'notice'];
		$writer    = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('updateObject');

		$anonymous = $this->controller(aggregate: $aggregate, subject: null, params: $route)->archiveMessage('m-1');
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $anonymous->getStatus());

		$unscoped = $this->controller(aggregate: $aggregate, params: $route, with: ['reader' => $this->readerResolving(null), 'writer' => $writer])->unarchiveMessage('m-1');
		$this->assertSame(Http::STATUS_NOT_FOUND, $unscoped->getStatus());
		$this->assertSame(['error' => 'not_found'], $unscoped->getData());
	}//end testArchiveNeedsASessionAndAResolvableScope()

	/**
	 * Deleting needs a resolvable scope, and a throwing delete is logged and answered 500.
	 *
	 * @return void
	 */
	public function testDeleteMessageUnresolvedScopeAndAFailingDelete(): void {
		$aggregate = $this->aggregate(collections: [self::INBOX]);

		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('deleteObject');
		$unscoped = $this->controller(aggregate: $aggregate, with: ['reader' => $this->readerResolving(''), 'writer' => $writer])->deleteMessage('portaliq', 'notice', 'm-1');
		$this->assertSame(Http::STATUS_NOT_FOUND, $unscoped->getStatus());

		$failing = $this->createMock(PortalObjectWriter::class);
		$failing->method('deleteObject')->willThrowException(new RuntimeException('gone'));
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('error')->with('deleteMessage failed: gone', $this->arrayHasKey('exception'));
		$failed = $this->controller(aggregate: $aggregate, with: ['writer' => $failing, 'logger' => $logger])->deleteMessage('portaliq', 'notice', 'm-1');
		$this->assertSame(Http::STATUS_INTERNAL_SERVER_ERROR, $failed->getStatus());
		$this->assertSame(['error' => 'server_error'], $failed->getData());
	}//end testDeleteMessageUnresolvedScopeAndAFailingDelete()

	/**
	 * A message the inbox reader cannot project is 404; portaliq's own notice
	 * outside every contribution is projected with a bare contribution.
	 *
	 * @return void
	 */
	public function testMessageProjectionAndOwnNoticeProvenance(): void {
		$reader = $this->readerResolving('s1');
		$reader->method('readObject')->willReturn(['id' => 'm-1']);

		$unprojected = $this->createMock(PortalInboxReader::class);
		$unprojected->method('oneMessage')->willReturn(null);
		$response = $this->controller(aggregate: $this->aggregate(collections: [self::INBOX]), with: ['reader' => $reader, 'inboxReader' => $unprojected])->message('portaliq', 'notice', 'm-1');
		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
		$this->assertSame(['error' => 'not_found'], $response->getData());

		$own = $this->createMock(PortalInboxReader::class);
		$own->expects($this->once())->method('oneMessage')
			->with(self::SUBJECT, ['id' => 'm-1'], $this->anything(), ['app' => 'portaliq', 'label' => ''])
			->willReturn(['id' => 'm-1', 'subject' => 'Hallo']);
		$response = $this->controller(aggregate: ['contributions' => []], with: ['reader' => $reader, 'inboxReader' => $own])->message('portaliq', 'portalMessage', 'm-1');
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['message' => ['id' => 'm-1', 'subject' => 'Hallo']], $response->getData());
	}//end testMessageProjectionAndOwnNoticeProvenance()

	/**
	 * A subject over its own rate limit is refused before the collection is read.
	 *
	 * @return void
	 */
	public function testCollectionAnswersTheRateLimitRefusal(): void {
		$limited = new JSONResponse(['error' => 'rate_limited'], Http::STATUS_TOO_MANY_REQUESTS);
		$limit   = $this->createMock(PortalRateLimitInterface::class);
		$limit->expects($this->once())->method('refusal')->with('collection', self::SUBJECT)->willReturn($limited);
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->expects($this->never())->method('readCollection');

		$response = $this->controller(aggregate: $this->aggregate(), with: ['rateLimit' => $limit, 'reader' => $reader])->collection('portaliq', 'notice');

		$this->assertSame($limited, $response);
	}//end testCollectionAnswersTheRateLimitRefusal()

	/**
	 * The upload refusals: no session, no collection, a trust level not met,
	 * no file, and a writer that cannot attach.
	 *
	 * @return void
	 */
	public function testUploadRefusalsAndAFailingAttach(): void {
		$collection = ['id' => 'c1', 'register' => 'portaliq', 'schema' => 'doc', 'scopeField' => 'subjectRef', 'filesUpload' => true];
		$aggregate  = $this->aggregate(collections: [$collection]);

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $this->controller(aggregate: $aggregate, subject: null)->uploadFile('portaliq', 'doc', 'd-1')->getStatus());

		$forbidden = $this->controller(aggregate: $aggregate)->uploadFile('portaliq', 'other', 'd-1');
		$this->assertSame(Http::STATUS_FORBIDDEN, $forbidden->getStatus());
		$this->assertSame(['error' => 'forbidden'], $forbidden->getData());

		$trusted = $this->controller(aggregate: $this->aggregate(collections: [$collection + ['minTrust' => 'substantial']]))->uploadFile('portaliq', 'doc', 'd-1');
		$this->assertSame(Http::STATUS_FORBIDDEN, $trusted->getStatus());

		$reader = $this->readerResolving('s1');
		$reader->method('readObject')->willReturn(['id' => 'd-1']);
		$noFile = $this->controller(aggregate: $aggregate, with: ['reader' => $reader], upload: null)->uploadFile('portaliq', 'doc', 'd-1');
		$this->assertSame(Http::STATUS_BAD_REQUEST, $noFile->getStatus());
		$this->assertSame(['error' => 'no_file'], $noFile->getData());

		$tmp = tempnam(sys_get_temp_dir(), 'portaliq-refusal');
		file_put_contents($tmp, 'bytes');
		$fileWriter = $this->createMock(PortalFileWriter::class);
		$fileWriter->expects($this->once())->method('attachFile')->with(new FileAttachment(register: 'portaliq', schema: 'doc', id: 'd-1', fileName: 'a.pdf', content: 'bytes'))->willReturn(null);
		$failed = $this->controller(aggregate: $aggregate, with: ['reader' => $reader, 'fileWriter' => $fileWriter], upload: ['name' => 'a.pdf', 'tmp_name' => $tmp, 'error' => 0])->uploadFile('portaliq', 'doc', 'd-1');
		@unlink($tmp);
		$this->assertSame(Http::STATUS_BAD_GATEWAY, $failed->getStatus());
		$this->assertSame(['error' => 'upload_failed'], $failed->getData());
	}//end testUploadRefusalsAndAFailingAttach()

	/**
	 * A create under a mandate or from a case page is refused when that
	 * collaborator is not wired; a named resident without its service is 503.
	 *
	 * @return void
	 */
	public function testCreatePreChecksWithoutTheirCollaborators(): void {
		$action    = ['id' => 'file', 'type' => 'create', 'register' => 'r1', 'schema' => 'a', 'fields' => ['title']];
		$aggregate = $this->aggregate(actions: [$action]);
		$writer    = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('createObject');

		$mandate = $this->controller(aggregate: $aggregate, params: ['title' => 'x', 'mandate' => 'm-9'], with: ['writer' => $writer])->create('r1', 'a');
		$this->assertSame(Http::STATUS_FORBIDDEN, $mandate->getStatus());
		$this->assertSame(['error' => 'mandate_refused'], $mandate->getData());

		$onCase = $this->controller(aggregate: $aggregate, params: ['title' => 'x', 'onCase' => 'case-1'], with: ['writer' => $writer])->create('r1', 'a');
		$this->assertSame(Http::STATUS_FORBIDDEN, $onCase->getStatus());
		$this->assertSame(['error' => 'forbidden'], $onCase->getData());

		$guard = $this->createMock(PortalCrossRefGuardInterface::class);
		$guard->method('refusal')->willReturn(null);
		$named = $this->controller(aggregate: $this->aggregate(actions: [$action + ['namedResident' => ['field' => 'bsn']]]), params: ['title' => 'x'], with: ['writer' => $writer, 'crossRefs' => $guard])->create('r1', 'a');
		$this->assertSame(Http::STATUS_SERVICE_UNAVAILABLE, $named->getStatus());
		$this->assertSame(['error' => 'unavailable'], $named->getData());
	}//end testCreatePreChecksWithoutTheirCollaborators()

	/**
	 * An anonymous create of an action that names a resident is refused: there is no session to provision them in.
	 *
	 * @return void
	 */
	public function testAnonymousCreateNamingAResidentIsRefused(): void {
		$action = ['id' => 'tip', 'type' => 'create', 'anonymous' => true, 'register' => 'r1', 'schema' => 'a', 'fields' => ['title'], 'namedResident' => ['field' => 'bsn']];
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('createAnonymousObject');

		$response = $this->controller(aggregate: $this->aggregate(), subject: null, params: ['title' => 'x'], with: ['writer' => $writer], anonymous: ['contributions' => [['app' => 'portaliq', 'actions' => [$action]]]])->create('r1', 'a');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(['error' => 'forbidden'], $response->getData());
	}//end testAnonymousCreateNamingAResidentIsRefused()

	/**
	 * An update that names another party's object is refused with the field,
	 * before any write; a named action skips the other update actions of the schema.
	 *
	 * @return void
	 */
	public function testUpdateRefusesACrossReferenceOfTheNamedAction(): void {
		$other  = ['id' => 'close', 'type' => 'update', 'register' => 'r1', 'schema' => 'a', 'fields' => ['title']];
		$action = ['id' => 'edit', 'type' => 'update', 'register' => 'r1', 'schema' => 'a', 'fields' => ['title', 'caseId']];
		$guard  = $this->createMock(PortalCrossRefGuardInterface::class);
		$guard->expects($this->once())->method('refusedField')
			->with($action, ['title' => 'x', 'caseId' => 'foreign'], self::SUBJECT, 'portaliq')
			->willReturn('caseId');
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('updateObject');

		$response = $this->controller(
			aggregate: $this->aggregate(actions: [$other, $action]),
			params: ['action' => 'edit', 'title' => 'x', 'caseId' => 'foreign'],
			with: ['crossRefs' => $guard, 'writer' => $writer]
		)->update('r1', 'a', 'o-1');

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(['error' => 'cross_ref_refused', 'field' => 'caseId'], $response->getData());
	}//end testUpdateRefusesACrossReferenceOfTheNamedAction()

	/**
	 * Both PDF exports need a session, and the record export a collection of the subject's own.
	 *
	 * @return void
	 */
	public function testPdfExportRefusals(): void {
		$aggregate = $this->aggregate(collections: [['id' => 'c1', 'register' => 'portaliq', 'schema' => 'doc', 'exportPdf' => true]]);
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $this->controller(aggregate: $aggregate, subject: null)->exportCollectionPdf('portaliq', 'doc')->getStatus());
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $this->controller(aggregate: $aggregate, subject: null)->exportObjectPdf('portaliq', 'doc', 'd-1')->getStatus());

		$forbidden = $this->controller(aggregate: $aggregate)->exportObjectPdf('portaliq', 'secret', 'd-1');
		$this->assertInstanceOf(JSONResponse::class, $forbidden);
		$this->assertSame(Http::STATUS_FORBIDDEN, $forbidden->getStatus());
		$this->assertSame(['error' => 'forbidden'], $forbidden->getData());
	}//end testPdfExportRefusals()
}//end class
