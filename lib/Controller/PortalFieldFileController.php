<?php

/**
 * Portaliq Portal Field File Controller (assignment-portal-file-upload)
 *
 * Uploads one file into a declared file field of an object the subject owns:
 * a pupil's work into learniq's `Submission.attachmentRefs`, straight from the
 * portal form that created the submission.
 *
 * The order is the design. The action is named and must be one of the
 * subject's own create or update actions for this register and schema; the
 * field must be a declared file field of it; the action's minTrust is
 * re-checked; ownership is proven the way the action writes; a create
 * action's window must still be open; the file must fit the field. Only then
 * is anything attached, and only after the attach is the reference written,
 * by the server, through the ownership-checking writer.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\AuditTrailServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileFieldPolicyInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFileWriterInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectWriterInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCA\Portaliq\Service\FileAttachment;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Serves the scoped upload into a declared file field.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
 *
 * @SuppressWarnings(PHPMD.StaticAccess) -- PortalSessionService::trustSatisfies,
 * the one trust ordering every portal gate shares.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- one collaborator per step
 * of the upload (who, which action, whose object, attach, write, record) plus
 * the framework attributes every portal endpoint carries; folding them into a
 * facade would hide which boundary each step crosses.
 */
class PortalFieldFileController extends Controller implements PortalProtected {
	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param PortalContributionRegistryInterface $registry The subject's contributions.
	 * @param PortalSessionServiceInterface $session Resolves the subject from the bearer.
	 * @param PortalObjectReaderInterface $reader The scoped single-object read.
	 * @param PortalObjectWriterInterface $writer The ownership-checking writer.
	 * @param PortalFileWriterInterface $fileWriter Attaches the file through OpenRegister.
	 * @param PortalFileFieldPolicyInterface $policy The upload rules.
	 * @param AuditTrailServiceInterface $auditor Records the write.
	 * @param LoggerInterface $logger Records the cause of a failed write.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalObjectReaderInterface $reader,
		private readonly PortalObjectWriterInterface $writer,
		private readonly PortalFileWriterInterface $fileWriter,
		private readonly PortalFileFieldPolicyInterface $policy,
		private readonly AuditTrailServiceInterface $auditor,
		private readonly LoggerInterface $logger,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Upload one file into a declared file field of an owned object.
	 *
	 * Multipart part `file`; the action is named with `?action=`. Three steps,
	 * each of which can only refuse before the next one runs: authorise the
	 * subject, action, field and object; check the file; attach and write.
	 *
	 * @param string $register The register of the action.
	 * @param string $schema The schema of the action.
	 * @param string $id The object id (never trusted; ownership proven first).
	 * @param string $field The file field.
	 *
	 * @return JSONResponse `{file, field, value}`, or 400 / 401 / 403 / 404 / 409 / 413 / 415 / 502.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 20, period: 60)]
	public function upload(string $register, string $schema, string $id, string $field): JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$target = ['register' => $register, 'schema' => $schema, 'id' => $id, 'field' => $field];
		$context = $this->authorise(subject: $subject, target: $target);
		if ($context instanceof JSONResponse) {
			return $context;
		}

		$upload = $this->checkedUpload(context: $context);
		if ($upload instanceof JSONResponse) {
			return $upload;
		}

		return $this->store(context: $context, upload: $upload);
	}//end upload()

	/**
	 * Everything the subject must be entitled to before a byte is read.
	 *
	 * The named action must be the subject's own create or update action for
	 * this register and schema, the field a declared file field of it, the
	 * subject's trust at least the action's minTrust (403 for all three). The
	 * object must be the subject's (one 404, no oracle), and a create action's
	 * window must still be open (403 `upload_window_closed`).
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param array{register: string, schema: string, id: string, field: string} $target The route parameters.
	 *
	 * @return array<string, mixed>|JSONResponse The upload context, or the refusal.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
	 */
	private function authorise(array $subject, array $target): array|JSONResponse {
		$match = $this->authorisedAction(subject: $subject, register: $target['register'], schema: $target['schema']);
		$config = $this->declaredFileConfig(granted: $match, field: $target['field']);
		if ($this->mayUpload(subject: $subject, granted: $match, config: $config) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->ownedUploadContext(subject: $subject, target: $target, granted: $match, config: $config);
	}//end authorise()

	/**
	 * The file config the action declares for the field, or null.
	 *
	 * @param array<string, mixed>|null $granted The subject's own action and its app, or null.
	 * @param string                    $field   The field.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
	 */
	private function declaredFileConfig(array|null $granted, string $field): array|null {
		$config = null;
		if ($granted !== null) {
			$config = $this->policy->fileConfig(action: $granted['action'], field: $field);
		}

		return $config;
	}//end declaredFileConfig()

	/**
	 * Whether the action is the subject's, the field a declared file field of
	 * it, and the subject's trust at least the action's.
	 *
	 * @param array<string, mixed>      $subject The resolved subject.
	 * @param array<string, mixed>|null $granted The subject's own action and its app, or null.
	 * @param array<string, mixed>|null $config  The field's file config, or null.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
	 */
	private function mayUpload(array $subject, array|null $granted, array|null $config): bool {
		return ($granted === null
			|| $config === null
			|| (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($granted['action']['minTrust'] ?? null)) === false) === false;
	}//end mayUpload()

	/**
	 * The upload context once the object is proven the subject's and the
	 * window is open, or the refusal.
	 *
	 * @param array<string, mixed>                                               $subject The resolved subject.
	 * @param array{register: string, schema: string, id: string, field: string} $target  The route parameters.
	 * @param array<string, mixed>                                               $granted The subject's own action and its app.
	 * @param array<string, mixed>                                               $config  The field's file config.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
	 */
	private function ownedUploadContext(array $subject, array $target, array $granted, array $config): array|JSONResponse {
		$scope = $this->ownershipScope(action: $granted['action'], app: $granted['app'], subject: $subject);
		$owned = $this->ownedObject(target: $target, scope: $scope, subject: $subject);
		if ($scope === null || $owned === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		if ($this->policy->windowOpen(actionType: (string)($granted['action']['type'] ?? ''), row: $owned) === false) {
			return new JSONResponse(['error' => 'upload_window_closed'], Http::STATUS_FORBIDDEN);
		}

		return $target + ['subject' => $subject, 'config' => $config, 'scope' => $scope, 'current' => ($owned[$target['field']] ?? null)];
	}//end ownedUploadContext()

	/**
	 * Read the file and check it fits the field, before anything is attached.
	 *
	 * @param array<string, mixed> $context The upload context from authorise().
	 *
	 * @return array{name: string, content: string, arrayProperty: bool|null}|JSONResponse
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
	 */
	private function checkedUpload(array $context): array|JSONResponse {
		$upload = $this->policy->readUpload(request: $this->request);
		if ($upload === null) {
			return new JSONResponse(['error' => 'no_file'], Http::STATUS_BAD_REQUEST);
		}

		$refusal = $this->policy->refusal(config: $context['config'], fileName: $upload['name'], content: $upload['content']);
		if ($refusal !== null) {
			return new JSONResponse(['error' => $refusal], PortalFileFieldPolicyInterface::REFUSAL_STATUS[$refusal]);
		}

		$arrayProperty = $this->policy->isArrayProperty(schemaSlug: $context['schema'], field: $context['field']);
		if ($this->policy->hasRoom(config: $context['config'], current: $context['current'], arrayProperty: $arrayProperty) === false) {
			return new JSONResponse(['error' => 'too_many_files'], Http::STATUS_CONFLICT);
		}

		return $upload + ['arrayProperty' => $arrayProperty];
	}//end checkedUpload()

	/**
	 * Attach the file, then write its reference into the field.
	 *
	 * @param array<string, mixed> $context The upload context from authorise().
	 * @param array{name: string, content: string, arrayProperty: bool|null} $upload The checked file.
	 *
	 * @return JSONResponse `{file, field, value}`, or 502.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-subject-must-be-able-to-upload-into-a-declared-file-field-of-an-object-they-own
	 */
	private function store(array $context, array $upload): JSONResponse {
		$file   = $this->attach(context: $context, upload: $upload);
		$fileId = $this->fileIdOf(file: $file);
		if ($fileId === '') {
			return new JSONResponse(['error' => 'upload_failed'], Http::STATUS_BAD_GATEWAY);
		}

		$value = $this->policy->mergedValue(config: $context['config'], current: $context['current'], fileId: $fileId, arrayProperty: $upload['arrayProperty']);
		if ($this->writeReference(context: $context, value: $value) === false) {
			return new JSONResponse(['error' => 'write_failed'], Http::STATUS_BAD_GATEWAY);
		}

		return $this->storedAnswer(context: $context, upload: $upload, stored: ['file' => $file, 'id' => $fileId, 'value' => $value]);
	}//end store()

	/**
	 * Attach the uploaded file to the object.
	 *
	 * @param array<string, mixed> $context The upload context from authorise().
	 * @param array{name: string, content: string, arrayProperty: bool|null} $upload The checked file.
	 *
	 * @return array<string, mixed>|null The file the writer returned: `{id, name, size}`, or null when it failed.
	 */
	private function attach(array $context, array $upload): ?array {
		return $this->fileWriter->attachFile(
			attachment: new FileAttachment(
				register: $context['register'],
				schema: $context['schema'],
				id: $context['id'],
				fileName: $upload['name'],
				content: $upload['content']
			)
		);
	}//end attach()

	/**
	 * The id the writer gave the attached file, or '' when it gave none.
	 *
	 * @param array<string, mixed>|null $file What the writer returned.
	 *
	 * @return string The file id, or ''.
	 */
	private function fileIdOf(?array $file): string {
		if ($file !== null && is_scalar($file['id'] ?? null) === true) {
			return (string)$file['id'];
		}

		return '';
	}//end fileIdOf()

	/**
	 * The answer for a stored upload: the file, the field and the value written into it.
	 *
	 * @param array<string, mixed> $context The upload context from authorise().
	 * @param array{name: string, content: string, arrayProperty: bool|null} $upload The checked file.
	 * @param array{file: array<string, mixed>|null, id: string, value: mixed} $stored The attached file, its id and the value written.
	 *
	 * @return JSONResponse `{file, field, value}`.
	 */
	private function storedAnswer(array $context, array $upload, array $stored): JSONResponse {
		$file = $stored['file'];

		return new JSONResponse(
			[
				'file' => ['id' => $stored['id'], 'name' => (string)($file['name'] ?? $upload['name']), 'size' => ($file['size'] ?? null)],
				'field' => $context['field'],
				'value' => $stored['value'],
			]
		);
	}//end storedAnswer()

	/**
	 * The subject's own create or update action named by `?action=`, with its
	 * contributing app, or null.
	 *
	 * The name is required: an upload never falls back to the first action
	 * for a schema, because two actions on one schema can declare different
	 * file fields.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $register The requested register.
	 * @param string $schema The requested schema.
	 *
	 * @return array{action: array<string, mixed>, app: string}|null
	 */
	private function authorisedAction(array $subject, string $register, string $schema): ?array {
		$actionId = (string)$this->request->getParam('action', '');
		if ($actionId === '') {
			return null;
		}

		$wanted = [$actionId, $register, $schema];
		foreach (($this->registry->aggregateFor($subject)['contributions'] ?? []) as $contribution) {
			foreach (($contribution['actions'] ?? []) as $action) {
				if (self::isWritingAction(action: $action, wanted: $wanted) === true) {
					return ['action' => $action, 'app' => (string)($contribution['app'] ?? '')];
				}
			}
		}

		return null;
	}//end authorisedAction()

	/**
	 * Whether a declared action is the create or update action asked for: the
	 * same id, register and schema.
	 *
	 * @param array<string, mixed>           $action The declared action.
	 * @param array{string, string, string} $wanted The action id, register and schema asked for.
	 *
	 * @return bool
	 */
	private static function isWritingAction(array $action, array $wanted): bool {
		$declared = [(string)($action['id'] ?? ''), ($action['register'] ?? ''), ($action['schema'] ?? '')];

		return $declared === $wanted && in_array(($action['type'] ?? ''), ['create', 'update'], true) === true;
	}//end isWritingAction()

	/**
	 * The scope field and value the action writes, or null when a declared
	 * claim does not resolve.
	 *
	 * A create action stamps the subject's own `subjectRef` (ContributionController::create);
	 * an update action resolves its `scopeClaim` (ContributionController::update). The
	 * upload proves ownership with the value its action would have written.
	 *
	 * @param array<string, mixed> $action The matched action.
	 * @param string $app The contributing app.
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return array{field: string, value: string}|null
	 */
	private function ownershipScope(array $action, string $app, array $subject): ?array {
		$value = (string)($subject['subjectRef'] ?? '');
		if (($action['type'] ?? '') === 'update') {
			$value = (string)$this->reader->resolveScopeValue(scopeClaim: (string)($action['scopeClaim'] ?? ''), contributingApp: $app, subject: $subject);
		}

		if ($value === '') {
			return null;
		}

		return ['field' => (string)($action['scopeField'] ?? 'subjectRef'), 'value' => $value];
	}//end ownershipScope()

	/**
	 * The object when the subject owns it, else null (one 404, no oracle).
	 *
	 * @param array{register: string, schema: string, id: string, field: string} $target The route parameters.
	 * @param array{field: string, value: string}|null $scope The ownership scope.
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return array<string, mixed>|null
	 */
	private function ownedObject(array $target, ?array $scope, array $subject): ?array {
		if ($scope === null) {
			return null;
		}

		return $this->reader->readObject(
			register: $target['register'],
			schema: $target['schema'],
			scopeField: $scope['field'],
			subjectRef: $scope['value'],
			id: $target['id'],
			organisation: (string)($subject['organisation'] ?? '')
		);
	}//end ownedObject()

	/**
	 * Write the reference through the ownership-checking writer and record it.
	 *
	 * The writer re-verifies ownership before it saves. A throw from storage
	 * is logged, never returned: its message can name another tenant's data.
	 *
	 * @param array<string, mixed> $context The upload context from authorise().
	 * @param array<int, string>|string|null $value The field's new value.
	 *
	 * @return bool Whether the reference was written.
	 */
	private function writeReference(array $context, array|string|null $value): bool {
		try {
			$updated = $this->updateField(context: $context, value: $value);
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: file field reference write failed: ' . $e->getMessage(), ['exception' => $e]);
			return false;
		}

		if ($updated === null) {
			return false;
		}

		$this->recordUpdate(context: $context);

		return true;
	}//end writeReference()

	/**
	 * Write the field's new value through the ownership-checking writer.
	 *
	 * @param array<string, mixed> $context The upload context from authorise().
	 * @param array<int, string>|string|null $value The field's new value.
	 *
	 * @return array<string, mixed>|null The updated object, or null when nothing was written.
	 */
	private function updateField(array $context, array|string|null $value): ?array {
		return $this->writer->updateObject(
			register: $context['register'],
			schema: $context['schema'],
			scopeField: $context['scope']['field'],
			subjectRef: $context['scope']['value'],
			organisation: (string)($context['subject']['organisation'] ?? ''),
			id: $context['id'],
			data: [$context['field'] => $value]
		);
	}//end updateField()

	/**
	 * Record the reference write in the audit trail.
	 *
	 * @param array<string, mixed> $context The upload context from authorise().
	 *
	 * @return void
	 */
	private function recordUpdate(array $context): void {
		$subject = $context['subject'];
		$this->auditor->record(
			verb: 'update',
			fact: [
				'subjectRef' => (string)($subject['subjectRef'] ?? ''),
				'organisation' => (string)($subject['organisation'] ?? ''),
				'register' => $context['register'],
				'schema' => $context['schema'],
				'id' => $context['id'],
				'jti' => (string)($subject['jti'] ?? ''),
			],
		);
	}//end recordUpdate()
}//end class
