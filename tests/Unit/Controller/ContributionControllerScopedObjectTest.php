<?php

/**
 * A collection object read: the scope the subject reads under, and whether the collection's filter narrows it.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use ReflectionMethod;
use RuntimeException;

#[CoversClass(ContributionController::class)]
class ContributionControllerScopedObjectTest extends TestCase {

	private const SUBJECT = ['subjectRef' => 'po-1', 'organisation' => 'org-1', 'audience' => 'resident'];

	private const COLLECTION = [
		'scopeField' => 'ownerRef',
		'scopeClaim' => 'ownerRef',
		'via' => 'case',
		'fields' => ['subject'],
		'filter' => ['kind' => 'letter'],
	];

	private const TARGET = ['register' => 'portaliq', 'schema' => 'portalMessage', 'id' => 'm-1'];

	/**
	 * A read the collection's filter narrows passes the filter and the whole scope to the reader.
	 *
	 * @return void
	 */
	public function testAFilteredReadCarriesTheCollectionFilter(): void {
		$sent   = null;
		$result = $this->scopedObject(filtered: true, sent: $sent);

		$this->assertSame(expected: ['id' => 'm-1'], actual: $result);
		$this->assertSame(expected: ['kind' => 'letter'], actual: $sent['filter']);
		$expected = [
			'scopeField' => 'ownerRef',
			'subjectRef' => 'po-1',
			'organisation' => 'org-1',
			'scopeClaim' => 'ownerRef',
			'via' => 'case',
			'audience' => 'resident',
			'fields' => ['subject'],
			'contributingApp' => 'contrib',
			'id' => 'm-1',
		];
		$this->assertEquals(expected: $expected, actual: array_intersect_key($sent, $expected));
	}//end testAFilteredReadCarriesTheCollectionFilter()

	/**
	 * A read without the filter sends none, so the reader's own empty default applies.
	 *
	 * @return void
	 */
	public function testAnUnfilteredReadLeavesTheFilterOut(): void {
		$sent = null;
		$this->scopedObject(filtered: false, sent: $sent);

		$this->assertSame(expected: [], actual: $sent['filter']);
		$this->assertSame(expected: 'ownerRef', actual: $sent['scopeField']);
	}//end testAnUnfilteredReadLeavesTheFilterOut()

	/**
	 * Call the private read with a reader that keeps the arguments it was given.
	 *
	 * @param bool                       $filtered Whether the collection's filter narrows the read.
	 * @param array<string, mixed>|null  $sent     Receives the named arguments of the reader call.
	 *
	 * @return array<string, mixed>|null What the reader answered.
	 */
	private function scopedObject(bool $filtered, ?array &$sent): ?array {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $id, string $organisation='', string $scopeClaim='', string $contributingApp='', mixed $via=null, string $audience='', mixed $fields=null, array $filter=[]) use (&$sent): array {
				$sent = compact('register', 'schema', 'scopeField', 'subjectRef', 'id', 'organisation', 'scopeClaim', 'contributingApp', 'via', 'audience', 'fields', 'filter');
				return ['id' => 'm-1'];
			}
		);

		$controller = new ContributionController(
			request: $this->createMock(IRequest::class),
			registry: $this->createMock(PortalContributionRegistry::class),
			session: $this->createMock(PortalSessionService::class),
			reader: $reader,
			writer: $this->createMock(PortalObjectWriter::class),
			fileWriter: $this->createMock(PortalFileWriter::class),
			fileReader: $this->createMock(PortalFileReader::class),
			inboxReader: $this->createMock(PortalInboxReader::class),
			auditHook: $this->createMock(PortalAuditHook::class),
			forwarder: $this->createMock(PortalActionForwarder::class),
			auditor: $this->createMock(AuditTrailService::class),
			receiptService: $this->createMock(SubmissionReceiptService::class),
			notificationDispatch: $this->createMock(NotificationDispatchService::class),
			logger: $this->createMock(LoggerInterface::class),
			caseRowMarker: new CaseRowMarker(),
			createActionMatcher: new CreateActionMatcher(),
			createBody: new CreateBody(),
			inboxMessageFields: new InboxMessageFields(),
			pageChoice: new PageChoice(),
			requestedPortal: new RequestedPortal(),
			requiredFieldsGuard: new RequiredFieldsGuard(),
			rowIdentifier: new RowIdentifier(),
			themeChoice: new ThemeChoice(),
			visibleFromGate: new VisibleFromGate(),
			writeRefusal: new WriteRefusal()
		);

		$method = new ReflectionMethod(ContributionController::class, 'scopedObject');

		return $method->invokeArgs(object: $controller, args: [self::SUBJECT, self::COLLECTION, self::TARGET, 'contrib', $filtered]);
	}//end scopedObject()
}//end class
