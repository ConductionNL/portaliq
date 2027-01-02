<?php

/**
 * Portaliq Named Resident
 *
 * A create action may let the resident name another resident who shares what
 * they file (a co-applicant on a joint case). The resident types that person's
 * citizen service number; the action's own app must never receive it. This
 * step takes the number out of the body, has Portaliq provision the named
 * person's account in the session's own organisation and audience (or find the
 * one they already hold, REQ-PIS-001), and writes that account's pseudonymous
 * subject reference into the field the action names. The named person reaches
 * what was filed only by signing in with their own DigiD: a provisioned account
 * stays pending, and so unusable, until that sign-in matches it (REQ-PIS-002).
 *
 * The subject field is set by the server only: whatever the client sent under
 * that name is dropped, so a body can never seat an arbitrary subject.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-another-resident-by-their-citizen-service-number
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\Intake\DutchFormats;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Swaps a named resident's citizen service number for their portal subject.
 *
 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-another-resident-by-their-citizen-service-number
 */
class NamedResident {

	/**
	 * The action key that declares the step.
	 */
	public const KEY = 'namedResident';

	/**
	 * The error code of a refused number.
	 */
	public const ERROR = 'invalid';

	/**
	 * The identity type a citizen service number is held under.
	 */
	private const IDENTITY_TYPE = 'digid';

	/**
	 * A field name the step accepts.
	 */
	private const NAME = '/^[A-Za-z_][A-Za-z0-9_]*$/';

	/**
	 * Constructor.
	 *
	 * @param PortalAccountServiceInterface $accounts Provisions or finds the named person's account.
	 * @param LoggerInterface               $logger   Names a failed provisioning by class only.
	 * @param DutchFormats                  $formats  Checks the number (elfproef).
	 */
	public function __construct(
		private readonly PortalAccountServiceInterface $accounts,
		private readonly LoggerInterface $logger,
		private readonly DutchFormats $formats = new DutchFormats(),
	) {
	}//end __construct()

	/**
	 * The body with the named resident's number swapped for their subject, or the refusal.
	 *
	 * Without the declaration the body is returned as it came. With it, the
	 * number and any client-sent subject are always removed; an empty number
	 * names nobody.
	 *
	 * @param array<string, mixed> $action  The matched create action.
	 * @param array<string, mixed> $data    The body about to be written.
	 * @param array<string, mixed> $subject The session.
	 * @param string               $app     The app that contributes the action.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-another-resident-by-their-citizen-service-number
	 */
	public function apply(array $action, array $data, array $subject, string $app): array|JSONResponse {
		$config = $this->configOf(action: $action);
		if ($config === null) {
			return $data;
		}

		$number = $this->answer(data: $data, field: $config['bsnField']);
		unset($data[$config['bsnField']], $data[$config['subjectField']]);

		if ($number === '') {
			return $data;
		}

		$bsn = $this->formats->normalise(format: 'bsn', value: $number);
		if ($bsn === null) {
			return $this->refusal(field: $config['bsnField'], kind: 'invalid');
		}

		return $this->withNamedSubject(data: $data, config: $config, bsn: $bsn, session: ['subject' => $subject, 'app' => $app]);
	}//end apply()

	/**
	 * The body with the subject of the person a valid number names, or the
	 * refusal: a bad gateway when their account cannot be provisioned, and
	 * `self` when the resident named themselves.
	 *
	 * @param array<string, mixed>                              $data    The body, number and client subject removed.
	 * @param array<string, string>                             $config  The action's declaration.
	 * @param string                                            $bsn     The normalised citizen service number.
	 * @param array{subject: array<string, mixed>, app: string} $session The session and the contributing app.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/specs/portal-contribution-contract/spec.md#requirement-a-create-action-may-name-another-resident-by-their-citizen-service-number
	 */
	private function withNamedSubject(array $data, array $config, string $bsn, array $session): array|JSONResponse {
		$person = [
			'bsn' => $bsn,
			'name' => $this->answer(data: $data, field: $config['nameField']),
			'email' => $this->answer(data: $data, field: $config['emailField']),
		];
		$named  = $this->subjectOf(person: $person, session: $session['subject'], app: $session['app']);
		if ($named === null) {
			return new JSONResponse(['error' => 'write_failed'], Http::STATUS_BAD_GATEWAY);
		}

		if ($named === (string)($session['subject']['subjectRef'] ?? '')) {
			// The resident named themselves: nothing is shared with anyone.
			return $this->refusal(field: $config['bsnField'], kind: 'self');
		}

		$data[$config['subjectField']] = $named;
		return $data;
	}//end withNamedSubject()

	/**
	 * The action's declaration, or null when it has none or names an unusable field.
	 *
	 * @param array<string, mixed> $action The create action.
	 *
	 * @return array{bsnField: string, subjectField: string, nameField: string, emailField: string}|null
	 */
	private function configOf(array $action): ?array {
		$declared = $action[self::KEY] ?? null;
		if (is_array($declared) === false) {
			return null;
		}

		$config = [
			'bsnField' => (string)($declared['bsnField'] ?? ''),
			'subjectField' => (string)($declared['subjectField'] ?? ''),
			'nameField' => (string)($declared['nameField'] ?? ''),
			'emailField' => (string)($declared['emailField'] ?? ''),
		];
		foreach (['bsnField', 'subjectField'] as $required) {
			if (preg_match(self::NAME, $config[$required]) !== 1) {
				return null;
			}
		}

		return $config;
	}//end configOf()

	/**
	 * The subject of the account the number belongs to in the session's tenant and audience, or null.
	 *
	 * @param array{bsn: string, name: string, email: string} $person  The checked number and the typed name and address.
	 * @param array<string, mixed>                            $session The session.
	 * @param string                                          $app     The contributing app.
	 *
	 * @return string|null
	 */
	private function subjectOf(array $person, array $session, string $app): ?string {
		try {
			$account = $this->accounts->provision(run: new AccountProvisionRun(
				audience: (string)($session['audience'] ?? ''),
				organisation: (string)($session['organisation'] ?? ''),
				identityType: self::IDENTITY_TYPE,
				identityRef: $person['bsn'],
				email: $person['email'],
				verifiedEmail: false,
				provisionedBy: $app,
				displayName: $person['name']
			));
		} catch (Throwable $exception) {
			$this->logger->error('Portaliq: a named resident could not be provisioned', ['exception' => get_class($exception)]);
			return null;
		}

		$subjectRef = trim((string)($account['subjectRef'] ?? ''));
		if ($subjectRef === '') {
			return null;
		}

		return $subjectRef;
	}//end subjectOf()

	/**
	 * A text answer of the body, trimmed, or ''.
	 *
	 * @param array<string, mixed> $data  The body.
	 * @param string               $field The answer's name, '' when the action names none.
	 *
	 * @return string
	 */
	private function answer(array $data, string $field): string {
		$value = ($data[$field] ?? null);
		if ($field === '' || is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end answer()

	/**
	 * The 422 that names the number's field, in the shape the site words (site-forms).
	 *
	 * @param string $field The number's field.
	 * @param string $kind  `invalid` or `self`.
	 *
	 * @return JSONResponse
	 */
	private function refusal(string $field, string $kind): JSONResponse {
		return new JSONResponse(['error' => self::ERROR, 'invalid' => [$field => $kind]], Http::STATUS_UNPROCESSABLE_ENTITY);
	}//end refusal()
}//end class
