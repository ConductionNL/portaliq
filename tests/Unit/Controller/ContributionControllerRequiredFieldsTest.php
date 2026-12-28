<?php

/**
 * ContributionController refuses a submit that leaves an action's required
 * field empty (site-multi-step-forms REQ-SMF-024), on the three paths it
 * owns: a signed-in create, an anonymous create and an endpoint action.
 *
 * The actions go through the real PortalManifestNormaliser first, as the
 * registry does in production, so the test reads the same required flags
 * the form shows. The writer and the HTTP client are the doubles that would
 * see a write or a forward: neither may be reached on a refusal.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Contribution\PortalContributionRegistry;
use OCA\Portaliq\Contribution\PortalManifestNormaliser;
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
use OCA\Portaliq\Service\PortalObjectWriter;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCA\Portaliq\Service\PortalSessionService;
use OCA\Portaliq\Kernel\Support\SubjectAssertionIssuer;
use OCA\Portaliq\Service\SubmissionReceiptService;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IRequest;
use OCP\IURLGenerator;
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
 * The server never writes or forwards an empty required field.
 */
class ContributionControllerRequiredFieldsTest extends TestCase {
	private const SUBJECT = ['subjectRef' => 'guardian-1', 'audience' => 'parent', 'organisation' => '', 'trust' => 'substantial', 'jti' => 'jti-1'];

	/**
	 * learniq's `bookConferenceSlot`, as declared.
	 *
	 * @return array<string, mixed>
	 */
	private function booking(): array {
		return [
			'id'             => 'bookConferenceSlot',
			'type'           => 'create',
			'register'       => 'learniq',
			'schema'         => 'conference-signup',
			'fields'         => ['learnerRef', 'slotId', 'notes'],
			'requiredFields' => ['learnerRef', 'slotId'],
			'fieldConfigs'   => ['slotId' => ['requiredMessage' => 'Kies een tijd']],
		];
	}//end booking()

	/**
	 * dossiq's Woo request, an endpoint action without a schema.
	 *
	 * @return array<string, mixed>
	 */
	private function woo(): array {
		return [
			'id'             => 'startWooVerzoek',
			'endpoint'       => '/index.php/apps/dossiq/api/portal/woo-verzoek',
			'method'         => 'POST',
			'fields'         => ['onderwerp', 'omschrijving', 'periodeTot'],
			'requiredFields' => ['onderwerp', 'omschrijving'],
		];
	}//end woo()

	/**
	 * A signed-in create without a slot: 400 naming `slotId` with the app's
	 * words, and nothing is written.
	 *
	 * @return void
	 */
	public function testACreateWithAnEmptyRequiredFieldIsRefusedBeforeTheWrite(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('createObject');
		$controller = $this->controller(
			params: ['actionId' => 'bookConferenceSlot', 'learnerRef' => 'vera-1', 'slotId' => '  '],
			action: $this->booking(),
			writer: $writer
		);

		$response = $controller->create('learniq', 'conference-signup');

		$this->assertSame(400, $response->getStatus());
		$this->assertSame(['error' => 'required_missing', 'errors' => ['slotId' => 'Kies een tijd']], $response->getData());
	}//end testACreateWithAnEmptyRequiredFieldIsRefusedBeforeTheWrite()

	/**
	 * The same create with both fields filled reaches the writer once.
	 *
	 * @return void
	 */
	public function testAFilledCreateIsWritten(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->once())->method('createObject')->willReturn(['id' => 'signup-1']);
		$controller = $this->controller(
			params: ['actionId' => 'bookConferenceSlot', 'learnerRef' => 'vera-1', 'slotId' => 'slot-9'],
			action: $this->booking(),
			writer: $writer
		);

		$response = $controller->create('learniq', 'conference-signup');

		$this->assertSame(200, $response->getStatus());
	}//end testAFilledCreateIsWritten()

	/**
	 * A value the store refuses names its field (site-action-forms): 422 with
	 * the field and the kind of value it wants, and none of the store's text.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refused-answer-must-say-in-plain-words-which-field-to-change
	 */
	public function testAValueTheStoreRefusesNamesItsField(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->once())->method('createObject')->willReturn(null);
		$writer->method('lastFailure')->willReturn(
			"Property 'notes' should be type 'number' but is 'string'. Make sure the value is a number."
		);
		$controller = $this->controller(
			params: ['actionId' => 'bookConferenceSlot', 'learnerRef' => 'vera-1', 'slotId' => 'slot-9', 'notes' => '8'],
			action: $this->booking(),
			writer: $writer
		);

		$response = $controller->create('learniq', 'conference-signup');

		$this->assertSame(422, $response->getStatus());
		$this->assertSame(['error' => 'invalid', 'invalid' => ['notes' => 'number']], $response->getData());
	}//end testAValueTheStoreRefusesNamesItsField()

	/**
	 * A refusal that names no field the portal wrote stays the plain 502.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refused-answer-must-say-in-plain-words-which-field-to-change
	 */
	public function testARefusalOfAnotherFieldStaysAWriteFailure(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('createObject')->willReturn(null);
		$writer->method('lastFailure')->willReturn("Property 'organisation' should be type 'string' but is 'null'.");
		$controller = $this->controller(
			params: ['actionId' => 'bookConferenceSlot', 'learnerRef' => 'vera-1', 'slotId' => 'slot-9'],
			action: $this->booking(),
			writer: $writer
		);

		$response = $controller->create('learniq', 'conference-signup');

		$this->assertSame(502, $response->getStatus());
		$this->assertSame(['error' => 'write_failed'], $response->getData());
	}//end testARefusalOfAnotherFieldStaysAWriteFailure()

	/**
	 * A refusal by the record's own app (its creating hook stopped the write)
	 * reads as no longer possible: 409 `refused`, none of the app's text, even
	 * when that text would name a written field.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-refusal-by-the-records-own-app-must-read-as-no-longer-possible-req-orr-001
	 */
	public function testARefusalByTheOwningAppIsNoLongerPossible(): void {
		$writer = $this->createMock(originalClassName: PortalObjectWriter::class);
		$writer->expects($this->once())->method('createObject')->willReturn(null);
		$writer->method('lastRefusedByOwner')->willReturn(true);
		$writer->method('lastFailure')->willReturn("Property 'notes' is closed for reactions");
		$controller = $this->controller(
			params: ['actionId' => 'bookConferenceSlot', 'learnerRef' => 'vera-1', 'slotId' => 'slot-9', 'notes' => 'x'],
			action: $this->booking(),
			writer: $writer
		);

		$response = $controller->create('learniq', 'conference-signup');

		$this->assertSame(expected: 409, actual: $response->getStatus());
		$this->assertSame(expected: ['error' => 'refused'], actual: $response->getData());
	}//end testARefusalByTheOwningAppIsNoLongerPossible()

	/**
	 * An anonymous create (a landing page form) is held to the same rule.
	 *
	 * @return void
	 */
	public function testAnAnonymousCreateIsRefusedToo(): void {
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->never())->method('createAnonymousObject');
		$form = [
			'id'             => 'submit-lead',
			'type'           => 'create',
			'anonymous'      => true,
			'register'       => 'portaliq',
			'schema'         => 'landingPageSubmission',
			'fields'         => ['name', 'email'],
			'requiredFields' => ['email'],
		];
		$controller = $this->controller(
			params: ['actionId' => 'submit-lead', 'name' => 'Jan'],
			action: $form,
			writer: $writer,
			subject: null
		);

		$response = $controller->create('portaliq', 'landingPageSubmission');

		$this->assertSame(400, $response->getStatus());
		$this->assertSame(['error' => 'required_missing', 'errors' => ['email' => '']], $response->getData());
	}//end testAnAnonymousCreateIsRefusedToo()

	/**
	 * An endpoint action without its subject is refused before the audit and
	 * before any outbound call.
	 *
	 * @return void
	 */
	public function testAnEndpointActionIsRefusedBeforeTheForward(): void {
		$sent    = [];
		$auditor = $this->createMock(AuditTrailService::class);
		$auditor->expects($this->never())->method('record');
		$controller = $this->controller(
			params: ['omschrijving' => 'Alle besluiten over de brug'],
			action: $this->woo(),
			sent: $sent,
			auditor: $auditor
		);

		$response = $controller->action('dossiq', 'startWooVerzoek');

		$this->assertSame(400, $response->getStatus());
		$this->assertSame(['error' => 'required_missing', 'errors' => ['onderwerp' => '']], $response->getData());
		$this->assertSame([], $sent, 'no outbound call');
	}//end testAnEndpointActionIsRefusedBeforeTheForward()

	/**
	 * Filled, the endpoint action is forwarded with exactly its fields.
	 *
	 * @return void
	 */
	public function testAFilledEndpointActionIsForwarded(): void {
		$sent       = [];
		$controller = $this->controller(
			params: ['onderwerp' => 'Brug', 'omschrijving' => 'Alle besluiten'],
			action: $this->woo(),
			sent: $sent
		);

		$response = $controller->action('dossiq', 'startWooVerzoek');

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['onderwerp' => 'Brug', 'omschrijving' => 'Alle besluiten'], json_decode($sent['body'], true));
	}//end testAFilledEndpointActionIsForwarded()

	/**
	 * An action that asks a client role keeps it through normalisation and is
	 * never forwarded on the non-row route, where nobody proves the role:
	 * 403 and no outbound call (REQ-CSA-001).
	 *
	 * @return void
	 */
	public function testAnActionWithAClientRoleIsNotForwardedOnTheNonRowRoute(): void {
		$sent       = [];
		$controller = $this->controller(
			params: ['onderwerp' => 'Brug', 'omschrijving' => 'Alle besluiten'],
			action: $this->woo() + ['clientRole' => 'administrator'],
			sent: $sent
		);

		$response = $controller->action('dossiq', 'startWooVerzoek');

		$this->assertSame(403, $response->getStatus());
		$this->assertSame([], $sent, 'no outbound call');
	}//end testAnActionWithAClientRoleIsNotForwardedOnTheNonRowRoute()

	/**
	 * A controller whose registry serves one normalised action.
	 *
	 * @param array<string, mixed> $params The request params.
	 * @param array<string, mixed> $action The declared action.
	 * @param PortalObjectWriter|null $writer The writer double.
	 * @param array<string, mixed> $sent Receives the outbound call's options.
	 * @param AuditTrailService|null $auditor The auditor double.
	 * @param array<string, mixed>|null $subject The session subject, null for anonymous.
	 *
	 * @return ContributionController
	 */
	private function controller(
		array $params,
		array $action,
		?PortalObjectWriter $writer = null,
		array &$sent = [],
		?AuditTrailService $auditor = null,
		?array $subject = self::SUBJECT,
	): ContributionController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn($subject === null ? '' : 'Bearer token');
		$request->method('getParam')->willReturnCallback(fn (string $key, mixed $default = null) => ($params[$key] ?? $default));

		$schemas = $this->createMock(PortalSchemaReader::class);
		$schemas->method('readSchema')->willReturn(['required' => [], 'properties' => []]);
		$normalised = (new PortalManifestNormaliser($schemas))->normalise(['collections' => [], 'actions' => [$action]]);
		$app        = ($action['register'] ?? 'dossiq') === 'portaliq' ? 'portaliq' : (($action['register'] ?? null) === null ? 'dossiq' : 'learniq');
		$aggregate  = ['contributions' => [['app' => $app, 'collections' => [], 'actions' => $normalised['actions']]]];

		$registry = $this->createMock(PortalContributionRegistry::class);
		$registry->method('aggregateFor')->willReturn($aggregate);
		$registry->method('aggregateAnonymous')->willReturn($aggregate);

		$session = $this->createMock(PortalSessionService::class);
		$session->method('resolveFromBearer')->willReturn($subject);
		$assertions = $this->createMock(SubjectAssertionIssuer::class);
		$assertions->method('issueAssertion')->willReturn('ASSERTION_JWT_HERE');

		$response = $this->createMock(IResponse::class);
		$response->method('getBody')->willReturn('{"identifier":"2026-0003"}');
		$response->method('getStatusCode')->willReturn(200);
		$client = $this->createMock(IClient::class);
		$client->method('post')->willReturnCallback(
			function (string $uri, array $options) use (&$sent, $response) {
				$sent = $options;
				return $response;
			}
		);
		$clientService = $this->createMock(IClientService::class);
		$clientService->method('newClient')->willReturn($client);
		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('getAbsoluteURL')->willReturnCallback(fn (string $path) => 'https://cloud.example' . $path);

		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('resolveScopeValue')->willReturn('guardian-1');

		return new ContributionController(
			$request,
			$registry,
			$session,
			$reader,
			($writer ?? $this->createMock(PortalObjectWriter::class)),
			$this->createMock(PortalFileWriter::class),
			$this->createMock(PortalFileReader::class),
			$this->createMock(PortalInboxReader::class),
			$this->createMock(PortalAuditHook::class),
			new PortalActionForwarder($request, new InstanceLoopback($clientService, $urls, $this->createMock(InternalBaseUrl::class), $this->createMock(LoggerInterface::class)), $assertions),
			($auditor ?? $this->createMock(AuditTrailService::class)),
			$this->createMock(SubmissionReceiptService::class),
			$this->createMock(NotificationDispatchService::class),
			$this->createMock(LoggerInterface::class),
			new CaseRowMarker(),
			new CreateActionMatcher(),
			new CreateBody(),
			new InboxMessageFields(),
			new PageChoice(),
			new RequestedPortal(),
			new RequiredFieldsGuard(),
			new RowIdentifier(),
			new ThemeChoice(),
			new VisibleFromGate(),
			new WriteRefusal()
		);
	}//end controller()
}//end class
