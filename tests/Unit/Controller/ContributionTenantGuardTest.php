<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Controller\ContributionController;
use OCA\Portaliq\Service\AuditTrailService;
use OCA\Portaliq\Service\InstanceLoopback;
use OCA\Portaliq\Service\InternalBaseUrl;
use OCA\Portaliq\Service\NotificationDispatchService;
use OCA\Portaliq\Service\PortalActionForwarder;
use OCA\Portaliq\Service\PortalAuditHook;
use OCA\Portaliq\Service\PortalFileReader;
use OCA\Portaliq\Service\PortalFileWriter;
use OCA\Portaliq\Service\PortalInboxReader;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalResolver;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer;
use OCA\Portaliq\Service\SubmissionReceiptService;
use OCP\AppFramework\Http;
use OCP\Http\Client\IClientService;
use OCP\IRequest;
use OCP\IURLGenerator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use OCA\Portaliq\Service\CaseRowMarker;
use OCA\Portaliq\Contribution\CreateActionMatcher;
use OCA\Portaliq\Contribution\CreateBody;
use OCA\Portaliq\Contribution\InboxMessageFields;
use OCA\Portaliq\Contribution\PageChoice;
use OCA\Portaliq\Service\RequestedPortal;
use OCA\Portaliq\Service\RequiredFieldsGuard;
use OCA\Portaliq\Contribution\RowIdentifier;
use OCA\Portaliq\Contribution\ThemeChoice;
use OCA\Portaliq\Service\VisibleFromGate;
use OCA\Portaliq\Service\WriteRefusal;

/**
 * operate-portals-per-organisation REQ-OPO-002: a session that names no
 * organisation reads nothing of an organisation-scoped schema, and a schema
 * scoped by subject is left as it was.
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t04
 */
class ContributionTenantGuardTest extends TestCase {

	private MockObject $reader;

	private function controller(string $organisation, string $schema, ?PortalResolver $portals=null): ContributionController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer t');
		$request->method('getParam')->willReturn('');
		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => [['app' => 'portaliq', 'collections' => [['id' => 'c', 'register' => 'portaliq', 'schema' => $schema, 'scopeField' => 'subjectRef']]]]]);
		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn(['subjectRef' => 's1', 'audience' => 'client', 'organisation' => $organisation, 'trust' => 'low', 'roles' => [], 'jti' => 'j']);
		$this->reader = $this->createMock(PortalObjectReader::class);
		$this->reader->method('readCollection')->willReturn([['id' => 'x']]);
		$this->reader->method('readObject')->willReturn(['id' => 'x']);

		return new ContributionController(
			$request,
			$registry,
			$session,
			$this->reader,
			$this->createMock(PortalObjectWriter::class),
			$this->createMock(PortalFileWriter::class),
			$this->createMock(PortalFileReader::class),
			$this->createMock(PortalSchemaReader::class),
			$this->createMock(PortalInboxReader::class),
			$this->createMock(PortalAuditHook::class),
			new PortalActionForwarder($request, new InstanceLoopback($this->createMock(IClientService::class), $this->createMock(IURLGenerator::class), $this->createMock(InternalBaseUrl::class), $this->createMock(LoggerInterface::class)), $this->createMock(SubjectAssertionIssuer::class)),
			$this->createMock(AuditTrailService::class),
			$this->createMock(SubmissionReceiptService::class),
			$this->createMock(NotificationDispatchService::class),
			$this->createMock(LoggerInterface::class),
			portals: $portals, caseRowMarker: new CaseRowMarker(), createActionMatcher: new CreateActionMatcher(), createBody: new CreateBody(), inboxMessageFields: new InboxMessageFields(), pageChoice: new PageChoice(), requestedPortal: new RequestedPortal(), requiredFieldsGuard: new RequiredFieldsGuard(), rowIdentifier: new RowIdentifier(), themeChoice: new ThemeChoice(), visibleFromGate: new VisibleFromGate(), writeRefusal: new WriteRefusal()
		);
	}

	public function testSubjectWithoutOrganisationGetsNothing(): void {
		$controller = $this->controller(organisation: '', schema: 'portalMessage');
		$this->reader->expects($this->never())->method('readCollection');
		$this->reader->expects($this->never())->method('readObject');

		$this->assertSame([], $controller->collection('portaliq', 'portalMessage')->getData()['objects']);
		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->object('portaliq', 'portalMessage', 'x')->getStatus());

	}//end testSubjectWithoutOrganisationGetsNothing()

	public function testASubjectWithAnOrganisationReadsAsBefore(): void {
		$controller = $this->controller(organisation: 'org-a', schema: 'portalMessage');

		$this->assertCount(1, $controller->collection('portaliq', 'portalMessage')->getData()['objects']);
		$this->assertSame(Http::STATUS_OK, $controller->object('portaliq', 'portalMessage', 'x')->getStatus());

	}//end testASubjectWithAnOrganisationReadsAsBefore()

	/**
	 * Own-area pages are announced only for a portal that switched them on.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t06
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t08
	 */
	public function testAreaPagesAreAnnouncedOnlyWhenThePortalSwitchedThemOn(): void {
		$cases = [
			[['contactsEnabled' => true], ['contacts']],
			[['plansEnabled' => true], ['samenwerken']],
			[['contactsEnabled' => true, 'plansEnabled' => true], ['contacts', 'samenwerken']],
			[['actionsEnabled' => true], ['acties']],
			[['contactsEnabled' => true, 'plansEnabled' => true, 'actionsEnabled' => true], ['contacts', 'samenwerken', 'acties']],
			[['contactsEnabled' => 'yes', 'plansEnabled' => 1], []],
			[[], []],
		];
		foreach ($cases as [$portal, $expected]) {
			$resolver = $this->createMock(PortalResolver::class);
			$resolver->method('resolve')->willReturn($portal);
			$controller = $this->controller(organisation: 'org-a', schema: 'portalMessage', portals: $resolver);
			$method = new \ReflectionMethod($controller, 'areaPages');
			$pages  = $method->invoke($controller);
			$this->assertSame(expected: $expected, actual: array_column($pages, 'special'));
			$crumbs = array_column($pages, 'crumb', 'special');
			if (in_array('samenwerken', $expected, true) === true) {
				$this->assertSame(expected: 'Collaborate', actual: $crumbs['samenwerken'], message: 'the plans page crumbs by its title, Samenwerken');
			}
		}

		$bare = $this->controller(organisation: 'org-a', schema: 'portalMessage');
		$this->assertSame([], (new \ReflectionMethod($bare, 'areaPages'))->invoke($bare));
	}//end testAreaPagesAreAnnouncedOnlyWhenThePortalSwitchedThemOn()

	public function testSubjectScopedSchemaUnchanged(): void {
		$controller = $this->controller(organisation: '', schema: 'pushSubscription');

		$this->assertCount(1, $controller->collection('portaliq', 'pushSubscription')->getData()['objects']);

	}//end testSubjectScopedSchemaUnchanged()
}//end class
