<?php

/**
 * The anonymous submission action of a landing-page form
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category Portal
 * @package  OCA\Portaliq\Portal
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Portal;

use OCA\Portaliq\Contribution\FileFieldConfigNormaliser;
use OCA\Portaliq\Kernel\LocalEndpoint;
use Psr\Log\LoggerInterface;
use OCP\Security\ISecureRandom;

/**
 * Turns one active `form` row into an anonymous `create` action that posts to
 * the form's own destination, whitelists the form's field ids plus the
 * tracking fields, and carries server values a client can never override.
 *
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-landing-pages-form-is-submittable-with-no-portal-session
 */
final class FormSubmitActions {
	/**
	 * The register the submission address lives in.
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The collection address a landing-page form posts to. A published page
	 * carries only its form id, not the form's destination, so the address
	 * stays `portaliq/landingPageSubmission`; nothing is written under it.
	 */
	private const SUBMIT_ADDRESS = 'landingPageSubmission';

	/**
	 * Constructor.
	 *
	 * @param ISecureRandom   $random Mints each action's nonce.
	 * @param LoggerInterface $logger Logs a form that names no destination.
	 */
	public function __construct(
		private readonly ISecureRandom $random,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The submission action of one form, or null when the form has no id, no
	 * fields or no destination (the last is logged).
	 *
	 * @param array<string, mixed> $row    The `form` row.
	 * @param string               $formId The form's id, '' when it has none.
	 *
	 * @return array<string, mixed>|null The action.
	 *
	 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-landing-pages-form-is-submittable-with-no-portal-session
	 */
	public function action(array $row, string $formId): ?array {
		if ($formId === '') {
			return null;
		}

		$fieldIds = $this->fieldIdsOf(row: $row);
		if ($fieldIds === []) {
			return null;
		}

		$destination = $this->destinationOf(row: $row, formId: $formId);
		if ($destination === null) {
			return null;
		}

		return $this->submitAction(row: $row, target: ['formId' => $formId, 'fields' => $fieldIds, 'destination' => $destination]);
	}//end action()

	/**
	 * A form's destination: its register and schema trimmed, or an
	 * instance-local `endpoint` with its optional `bodyKey` and `fixed`
	 * values. Null (logged) when it names neither, when the endpoint is not a
	 * path on this instance, or when an endpoint form has a file field: the
	 * forward is JSON, so its files would have nowhere to go.
	 *
	 * @param array<string, mixed> $row    The `form` row.
	 * @param string               $formId The form's id, for the log.
	 *
	 * @return array<string, mixed>|null The destination.
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-landing-page-form-may-post-to-an-app-endpoint-on-this-instance-req-lfe-001
	 */
	private function destinationOf(array $row, string $formId): ?array {
		$destination = (array)($row['destination'] ?? []);
		if (array_key_exists('endpoint', $destination) === true) {
			return $this->endpointDestination(destination: $destination, row: $row, formId: $formId);
		}

		$register = trim((string)($destination['register'] ?? ''));
		$schema   = trim((string)($destination['schema'] ?? ''));
		if ($register === '' || $schema === '') {
			$this->logger->warning('Portaliq: a landing-page form names no destination and cannot be submitted', ['form' => $formId]);
			return null;
		}

		return array_merge($destination, ['register' => $register, 'schema' => $schema]);
	}//end destinationOf()

	/**
	 * An endpoint destination `{endpoint, bodyKey?, fixed?}`, or null
	 * (logged) when its endpoint is not instance-local or the form has a
	 * file field.
	 *
	 * @param array<string, mixed> $destination The form's destination.
	 * @param array<string, mixed> $row         The `form` row.
	 * @param string               $formId      The form's id, for the log.
	 *
	 * @return array{endpoint: string, bodyKey?: string, fixed?: array<string, mixed>}|null
	 *
	 * @spec openspec/changes/archive/2026-11-30-landing-form-posts-to-an-app-endpoint/specs/landing-page-provisioning/spec.md#requirement-a-landing-page-form-may-post-to-an-app-endpoint-on-this-instance-req-lfe-001
	 */
	private function endpointDestination(array $destination, array $row, string $formId): ?array {
		$endpoint = $this->endpointOf(destination: $destination);
		if ((new LocalEndpoint())->isLocal(endpoint: $endpoint) === false) {
			$this->logger->warning(
				'Portaliq: a landing-page form posts to an address that is not on this instance and cannot be submitted',
				['form' => $formId]
			);
			return null;
		}

		if ($this->fileFieldConfigs(fields: (array)($row['fields'] ?? []), inGroup: false) !== []) {
			$this->logger->warning('Portaliq: a landing-page form with a file field cannot post to an app endpoint', ['form' => $formId]);
			return null;
		}

		return ['endpoint' => $endpoint, ...$this->endpointOptions(destination: $destination)];
	}//end endpointDestination()

	/**
	 * The trimmed endpoint of a destination, empty when it is not text.
	 *
	 * @param array<string, mixed> $destination The destination as stored.
	 *
	 * @return string
	 */
	private function endpointOf(array $destination): string {
		if (is_string($destination['endpoint']) === true) {
			return trim($destination['endpoint']);
		}

		return '';
	}//end endpointOf()

	/**
	 * The optional body key and fixed values of an endpoint destination, each only when set.
	 *
	 * @param array<string, mixed> $destination The destination as stored.
	 *
	 * @return array<string, mixed>
	 */
	private function endpointOptions(array $destination): array {
		$kept = [];
		if (is_string($destination['bodyKey'] ?? null) === true && trim($destination['bodyKey']) !== '') {
			$kept['bodyKey'] = trim($destination['bodyKey']);
		}

		if (is_array($destination['fixed'] ?? null) === true && $destination['fixed'] !== []) {
			$kept['fixed'] = $destination['fixed'];
		}

		return $kept;
	}//end endpointOptions()

	/**
	 * The anonymous create action for a form.
	 *
	 * @param array<string, mixed>                                                                  $row    The `form` row.
	 * @param array{formId: string, fields: array<int, string>, destination: array<string, mixed>} $target The form's id, field ids and destination.
	 *
	 * @return array<string, mixed> The action.
	 */
	private function submitAction(array $row, array $target): array {
		$action = [
			'id' => ('submit-' . $target['formId']),
			'type' => 'create',
			'anonymous' => true,
			// The address the public form posts to. It is only an address:
			// the submit creates `destination`, never an object here.
			'register' => self::REGISTER,
			'schema' => self::SUBMIT_ADDRESS,
			'label' => (string)($row['submitLabel'] ?? 'Submit'),
			'fields' => array_merge($target['fields'], ['utmFirstTouch', 'utmLastTouch', 'referrer']),
			'destination' => $target['destination'],
			'intakeScope' => (string)($row['portal'] ?? '') . '/' . (string)($row['pageRoute'] ?? ''),
			'server' => $this->serverValues(row: $row, formId: $target['formId']),
		];

		// A file field's answer is a file, sent after the submit with the
		// create answer's one-time token; its config is what that upload is
		// checked against, and it keeps its value out of the body.
		$files = $this->fileFieldConfigs(fields: (array)($row['fields'] ?? []), inGroup: false);
		if ($files !== []) {
			$action['fieldConfigs'] = $files;
		}

		return $action;
	}//end submitAction()

	/**
	 * The file fields of a form, by id, with their normalised file config
	 * (`type: file`, `multiple`, `accept`, `maxSizeMb`). The submit leaves
	 * their values out of the body, and the create answer carries the
	 * one-time token their files are uploaded with afterwards.
	 *
	 * @param array<int|string, mixed> $fields  The field list.
	 * @param bool                     $inGroup Whether the list is a group's own.
	 *
	 * @return array<string, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-11-28-anonymous-form-file-upload/specs/landing-page-provisioning/spec.md
	 */
	private function fileFieldConfigs(array $fields, bool $inGroup): array {
		$configs = [];
		foreach ($fields as $field) {
			if (is_array($field) === false) {
				continue;
			}

			if (($field['type'] ?? null) === 'group' && $inGroup === false) {
				$configs = array_merge($configs, $this->fileFieldConfigs(fields: (array)($field['fields'] ?? []), inGroup: true));
				continue;
			}

			if ($this->isFileField(field: $field) === true) {
				$configs[$field['id']] = (new FileFieldConfigNormaliser())->apply(entry: [], config: $this->withAcceptList(field: $field), actionType: 'create');
			}
		}

		return $configs;
	}//end fileFieldConfigs()

	/**
	 * Whether a field is a file field with an id.
	 *
	 * @param array<string, mixed> $field The field as stored.
	 *
	 * @return bool
	 */
	private function isFileField(array $field): bool {
		$fieldId = ($field['id'] ?? null);

		return ($field['type'] ?? null) === FileFieldConfigNormaliser::TYPE_FILE && is_string($fieldId) === true && $fieldId !== '';
	}//end isFileField()

	/**
	 * The field with its `accept` as a list: the inspector keeps it as one
	 * line, `.pdf, image/*`.
	 *
	 * @param array<string, mixed> $field The file field.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-28-anonymous-form-file-upload/specs/landing-page-provisioning/spec.md
	 */
	private function withAcceptList(array $field): array {
		if (is_string($field['accept'] ?? null) === true) {
			$field['accept'] = array_map('trim', explode(',', $field['accept']));
		}

		return $field;
	}//end withAcceptList()

	/**
	 * The values the server sets on a submission, which a client can never override.
	 *
	 * @param array<string, mixed> $row    The `form` row.
	 * @param string               $formId The form's id.
	 *
	 * @return array<string, mixed> The server values, with a fresh time and nonce.
	 */
	private function serverValues(array $row, string $formId): array {
		return [
			'formId' => $formId,
			'pageId' => (string)($row['pageId'] ?? ''),
			'pageRoute' => (string)($row['pageRoute'] ?? ''),
			'portal' => (string)($row['portal'] ?? ''),
			'sourceApp' => (string)($row['sourceApp'] ?? ''),
			'externalReference' => (string)($row['externalReference'] ?? ''),
			'campaign' => (array)($row['campaign'] ?? []),
			'submittedAt' => date(DATE_ATOM),
			'nonce' => $this->random->generate(32, (ISecureRandom::CHAR_LOWER . ISecureRandom::CHAR_DIGITS)),
		];
	}//end serverValues()

	/**
	 * A form's declared field ids, in order. A `group` (fieldset) answers
	 * nothing itself: its fields stand in its place, each under its own id,
	 * one level deep.
	 *
	 * @param array<string, mixed> $row The `form` row.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
	 */
	private function fieldIdsOf(array $row): array {
		return $this->idsIn(fields: (array)($row['fields'] ?? []), inGroup: false);
	}//end fieldIdsOf()

	/**
	 * The ids of a field list. A group outside a group gives the ids of its
	 * own fields; a group inside a group is not a field and gives nothing.
	 *
	 * @param array<int|string, mixed> $fields  The field list.
	 * @param bool                     $inGroup Whether the list is a group's own.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-form-fields-must-be-added-inside-a-form-widget-req-snw-003
	 */
	private function idsIn(array $fields, bool $inGroup): array {
		$fieldIds = [];
		foreach ($fields as $field) {
			if (is_array($field) === false) {
				continue;
			}

			if (($field['type'] ?? null) === 'group') {
				if ($inGroup === false) {
					$fieldIds = array_merge($fieldIds, $this->idsIn(fields: (array)($field['fields'] ?? []), inGroup: true));
				}

				continue;
			}

			$fieldId = ($field['id'] ?? null);
			if (is_string($fieldId) === true && $fieldId !== '') {
				$fieldIds[] = $fieldId;
			}
		}//end foreach

		return $fieldIds;
	}//end idsIn()
}//end class
