<?php

/**
 * Portaliq Portal Cosign Flow
 *
 * The co-sign steps the portal still takes for a request that waits on its
 * case: the link in the invitation, reading the co-signer the form names, and
 * forwarding the co-signer's read and answer to the case app.
 * The portal hold (PortalCosign) was removed once no request waited in it
 * (cosign-waits-on-the-case T05).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Service\PortalDeepLinkBuilder;

/**
 * Links to the co-sign page and forwards the co-signer's answer to the case.
 *
 * The co-signer is the answer to the form's `email` field marked
 * `cosigner: true`; their name, for the submitter's waiting line, is the
 * answer to a field marked `cosignerName: true`.
 *
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
 */
class PortalCosignFlow {
	/**
	 * The in-site route of the co-sign page (src/site/lib/cosignRoute.js).
	 */
	private const COSIGN_ROUTE = '/mede-ondertekenen';

	/**
	 * The fragment key the site reads the code from (src/site/lib/cosign.js).
	 */
	private const CODE_FRAGMENT = 'cosign';

	/**
	 * Constructor.
	 *
	 * @param PortalDeepLinkBuilder $deepLinks Builds the link to the portal's site.
	 * @param CaseObligationGateway|null $cases Reads and answers a request that waits on its case.
	 */
	public function __construct(
		private readonly PortalDeepLinkBuilder $deepLinks,
		private readonly ?CaseObligationGateway $cases = null,
	) {
	}//end __construct()

	/**
	 * The co-sign page of the portal's site, with the code in the fragment:
	 * the invitation's personal link (board CoSign: no code to type).
	 * A fragment never reaches a server or its log.
	 *
	 * A request that waits on its case also names the case and the obligation
	 * kind there (cosign-waits-on-the-case); the code stays the only secret.
	 *
	 * @param array<string, mixed> $site   The portal.
	 * @param string               $code   The code.
	 * @param string               $caseId The case that waits.
	 * @param string               $kind   The obligation kind on that case.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function cosignLink(array $site, string $code, string $caseId = '', string $kind = ''): string {
		$base      = $this->deepLinks->forSite(
			portalSlug: trim((string)($site['slug'] ?? '')),
			organisation: trim((string)($site['organisation'] ?? ''))
		);
		$separator = '?';
		if (str_contains($base, '?') === true) {
			$separator = '&';
		}

		$fragment = self::CODE_FRAGMENT . '=' . rawurlencode($code);
		if ($caseId !== '') {
			$fragment .= '&case=' . rawurlencode($caseId) . '&kind=' . rawurlencode($kind);
		}

		return $base . $separator . 'route=' . rawurlencode(self::COSIGN_ROUTE) . '#' . $fragment;
	}//end cosignLink()

	/**
	 * Whether the binding makes its submissions wait for a co-signer.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	public function required(array $binding): bool {
		$cosign = $binding['cosign'] ?? null;
		return is_array($cosign) === true && ($cosign['required'] ?? false) === true;
	}//end required()

	/**
	 * Read, sign or refuse a request that waits on its case, for its signed-in
	 * co-signer. The case app keeps the answer and the case shows it to the
	 * submitter.
	 *
	 * @param array<string, mixed>  $subject The co-signer's resolved subject.
	 * @param array<string, string> $claim   `case`, `kind` and `code` from the invitation.
	 * @param string                $answer  `sign`, `refuse`, or '' to read.
	 *
	 * @return array{ok: bool, reason: string, submission?: array<string, mixed>, reference?: string}
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function onCase(array $subject, array $claim, string $answer): array {
		if ($this->cases === null) {
			return ['ok' => false, 'reason' => 'unavailable', 'submission' => [], 'reference' => ''];
		}

		if ($answer === '') {
			return $this->cases->review(subject: $subject, claim: $claim);
		}

		return $this->cases->answer(subject: $subject, claim: $claim, answer: $answer);
	}//end onCase()

	/**
	 * The co-signer the form names: the address, its field and the name.
	 *
	 * @param array<int, mixed>    $fields  The form's fields.
	 * @param array<string, mixed> $answers The answers.
	 *
	 * @return array{email: string, field: string, name: string}
	 *
	 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-form-can-require-a-second-person-to-co-sign-req-rif-003
	 */
	public static function invitee(array $fields, array $answers): array {
		$found = ['email' => '', 'field' => 'cosigner', 'name' => ''];
		foreach ($fields as $field) {
			if (is_array($field) === false) {
				continue;
			}

			$found = self::withField(found: $found, field: $field, answers: $answers);
		}

		return $found;
	}//end invitee()

	/**
	 * The invitee found so far, with what one field adds: the co-signer's name, or the address of the first co-signer email field.
	 *
	 * @param array{email: string, field: string, name: string} $found   The invitee found so far.
	 * @param array<mixed>                                      $field   One field of the form.
	 * @param array<string, mixed>                              $answers The answers.
	 *
	 * @return array{email: string, field: string, name: string}
	 */
	private static function withField(array $found, array $field, array $answers): array {
		$name   = (string)($field['name'] ?? '');
		$answer = self::answerOf(answers: $answers, name: $name);
		if (($field['cosignerName'] ?? false) === true && $found['name'] === '') {
			$found['name'] = $answer;
		}

		if (self::isCosignerEmail(field: $field) === true && $found['email'] === '') {
			$found['field'] = $name;
			if (filter_var($answer, FILTER_VALIDATE_EMAIL) !== false) {
				$found['email'] = $answer;
			}
		}

		return $found;
	}//end withField()

	/**
	 * Whether a field is an email field that asks for the co-signer's address.
	 *
	 * @param array<mixed> $field One field of the form.
	 *
	 * @return bool
	 */
	private static function isCosignerEmail(array $field): bool {
		return ($field['type'] ?? '') === 'email' && ($field['cosigner'] ?? false) === true;
	}//end isCosignerEmail()

	/**
	 * A text answer, trimmed; '' for anything else.
	 *
	 * @param array<string, mixed> $answers The answers.
	 * @param string               $name    The field name.
	 *
	 * @return string
	 */
	private static function answerOf(array $answers, string $name): string {
		$answer = $answers[$name] ?? null;
		if (is_string($answer) === false) {
			return '';
		}

		return trim($answer);
	}//end answerOf()
}//end class
