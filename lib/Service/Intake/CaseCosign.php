<?php

/**
 * Portaliq Case Cosign
 *
 * A form that needs a second signature no longer holds the submission in the
 * portal: the submit creates the case at once and writes what it waits on in
 * the case's `intakeObligations` (decision 271). The form names the co-signer
 * by name and e-mail, not by portal subject, so the entry carries the digest
 * of the one-time code mailed to that person; the first DigiD subject that
 * answers with the code becomes the holder (Ruben, 3 Dec 2026, option a).
 * The case app places the obligation, settles it and lapses it.
 *
 * A destination that does not declare `intakeObligations` cannot take a form
 * that needs a co-signer: the submit is refused (the portal hold was removed
 * once no request waited in it, submit-creates-the-case-directly 4.3).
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
 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use DateTimeImmutable;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCP\IL10N;
use OCP\Security\ISecureRandom;

/**
 * Writes the co-signer onto the case at submit and mails them the code.
 *
 * @SuppressWarnings(PHPMD.StaticAccess) -- PortalCosignFlow::invitee, a pure reading of the form's fields shared with the co-sign page.
 *
 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
 */
class CaseCosign {

	/**
	 * The case property that lists what the case waits on.
	 *
	 * @var string
	 */
	public const FIELD = 'intakeObligations';

	/**
	 * The obligation kind when the binding names none.
	 *
	 * @var string
	 */
	public const DEFAULT_KIND = 'cosign';

	/**
	 * The state the submitter's acknowledgement reads while the case waits.
	 *
	 * @var string
	 */
	public const WAITING = 'awaiting-cosign';

	/**
	 * The entry's state until the co-signer answers.
	 *
	 * @var string
	 */
	public const AWAITING = 'awaiting';

	/**
	 * Days the co-signer has when the binding names none.
	 *
	 * @var int
	 */
	public const DEFAULT_DEADLINE_DAYS = 14;

	/**
	 * The characters a code is drawn from: no 0/O, 1/I, 2/Z, 5/S or 8/B to misread.
	 *
	 * @var string
	 */
	public const ALPHABET = 'ACDEFGHJKLMNPQRTUVWXY34679';

	/**
	 * Constructor.
	 *
	 * @param DestinationMapping $mapping Names the binding's destination.
	 * @param PortalSchemaReader $schemas Reads whether the destination declares the field.
	 * @param PortalCosignFlow   $flow    Builds the co-sign link.
	 * @param FormCosignMailer   $mailer  Mails the invitation.
	 * @param ISecureRandom      $random  Draws the code.
	 * @param IL10N              $l10n    Words the field error.
	 */
	public function __construct(
		private readonly DestinationMapping $mapping,
		private readonly PortalSchemaReader $schemas,
		private readonly PortalCosignFlow $flow,
		private readonly FormCosignMailer $mailer,
		private readonly ISecureRandom $random,
		private readonly IL10N $l10n,
	) {
	}//end __construct()

	/**
	 * Whether this submission's destination keeps the co-signer on the case:
	 * its schema declares `intakeObligations`.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 * @param array<string, mixed> $answers The answers, for the binding's routing rules.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function accepts(array $binding, array $answers): bool {
		$routed      = (new DestinationRules())->routed(binding: $binding, answers: $answers);
		$destination = $this->mapping->destinationOf(binding: $routed);
		if ($destination === null) {
			return false;
		}

		$schema = $this->schemas->readSchema(slug: (string)$destination['schema']);
		return is_array($schema['properties'][self::FIELD] ?? null) === true;
	}//end accepts()

	/**
	 * The entry the submit writes on the case, and the code that claims it.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 * @param array<string, mixed> $render  The rendered form.
	 * @param array<string, mixed> $answers The checked answers.
	 * @param DateTimeImmutable    $now     The moment of submitting.
	 *
	 * @return array<string, mixed>|null Null when the binding asks for no co-signer or its destination does
	 *         not declare `intakeObligations`; `errors` (a message per field) when the form names no co-signer
	 *         address; else `entry`, `code`, `invitee` and `server`, the value the submit writes on the case.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function prepare(array $binding, array $render, array $answers, DateTimeImmutable $now): ?array {
		if (($binding['cosign']['required'] ?? false) !== true || $this->accepts(binding: $binding, answers: $answers) === false) {
			return null;
		}

		$invitee = PortalCosignFlow::invitee(fields: (array)($render['fields'] ?? []), answers: $answers);
		if ($invitee['email'] === '') {
			return ['errors' => [$invitee['field'] => $this->l10n->t('Fill in the e-mail address of the person who co-signs.')]];
		}

		$code  = $this->code();
		$entry = $this->entry(binding: $binding, claim: ['invitee' => $invitee, 'code' => $code, 'now' => $now]);

		return ['entry' => $entry, 'code' => $code, 'invitee' => $invitee, 'server' => [self::FIELD => [$entry]]];
	}//end prepare()

	/**
	 * The co-sign entry the case carries while it waits: who co-signs, by
	 * when, and the digest of the code that claims it.
	 *
	 * @param array<string, mixed>                                                                              $binding The form binding.
	 * @param array{invitee: array{email: string, field: string, name: string}, code: string, now: DateTimeImmutable} $claim   The person who co-signs,
	 *        the claim code and the moment of submission.
	 *
	 * @return array<string, string>
	 */
	private function entry(array $binding, array $claim): array {
		$cosign = (array)($binding['cosign'] ?? []);
		$entry  = [
			'kind' => self::kindOf(binding: $binding),
			'holderName' => $claim['invitee']['name'],
			'holderEmail' => $claim['invitee']['email'],
			'dueAt' => $claim['now']->modify('+' . $this->deadlineDays(cosign: $cosign) . ' days')->format('Y-m-d'),
			'state' => self::AWAITING,
			'claimDigest' => hash('sha256', (string)preg_replace('/[^A-Z0-9]/', '', $claim['code'])),
		];

		return self::withTitle(entry: $entry, cosign: $cosign);
	}//end entry()

	/**
	 * The entry with the binding's co-sign title, when it has one.
	 *
	 * @param array<string, string> $entry  The co-sign entry.
	 * @param array<string, mixed>  $cosign The binding's co-sign settings.
	 *
	 * @return array<string, string>
	 */
	private static function withTitle(array $entry, array $cosign): array {
		$title = trim((string)($cosign['title'] ?? ''));
		if ($title !== '') {
			$entry['title'] = $title;
		}

		return $entry;
	}//end withTitle()

	/**
	 * The days the co-signer has: the binding's own, else the default.
	 *
	 * @param array<string, mixed> $cosign The binding's co-sign settings.
	 *
	 * @return int
	 */
	private function deadlineDays(array $cosign): int {
		$days = (int)($cosign['deadlineDays'] ?? 0);
		if ($days <= 0) {
			return self::DEFAULT_DEADLINE_DAYS;
		}

		return $days;
	}//end deadlineDays()

	/**
	 * Mail the co-signer the link to the case's co-sign page, code included.
	 *
	 * @param array<string, mixed>                                                  $site     The portal.
	 * @param array<string, mixed>                                                  $render   The rendered form.
	 * @param array{entry: array<string, string>, code: string, invitee: array<string, string>} $prepared What prepare() answered.
	 * @param string                                                                $caseId   The case the submit created.
	 *
	 * @return bool Whether the mail went out.
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function invite(array $site, array $render, array $prepared, string $caseId): bool {
		return $this->mailer->invite(
			invitee: ['email' => $prepared['invitee']['email'], 'name' => $prepared['invitee']['name']],
			request: [
				'code' => $prepared['code'],
				'deadline' => $prepared['entry']['dueAt'],
				'formName' => (string)($render['formName'] ?? ''),
				'link' => $this->flow->cosignLink(site: $site, code: $prepared['code'], caseId: $caseId, kind: $prepared['entry']['kind']),
			],
			site: $site
		);
	}//end invite()

	/**
	 * After the case was created: mail the co-signer, and give the answers the
	 * submitter's confirmation shows (without the co-signer's address) and the
	 * waiting line of the acknowledgement.
	 *
	 * @param array<string, mixed> $site      The portal.
	 * @param array<string, mixed> $render    The rendered form.
	 * @param array<string, mixed>|null $prepared What prepare() answered; null for a submit that waits on nobody.
	 * @param array<string, mixed> $submitted The destination intake's accepted answer.
	 * @param array<string, mixed> $answers   The checked answers.
	 *
	 * @return array{0: array<string, mixed>, 1: array<string, mixed>} The answers, and the acknowledgement's waiting fields ([] for nobody).
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function invited(array $site, array $render, ?array $prepared, array $submitted, array $answers): array {
		if ($prepared === null || isset($prepared['entry']) === false) {
			return [$answers, []];
		}

		$this->invite(site: $site, render: $render, prepared: $prepared, caseId: (string)($submitted['answer']['id'] ?? ''));

		return [array_diff_key($answers, [$prepared['invitee']['field'] => true]), $this->waiting(prepared: $prepared)];
	}//end invited()

	/**
	 * The waiting line of the submitter's acknowledgement.
	 *
	 * @param array{entry: array<string, string>} $prepared What prepare() answered.
	 *
	 * @return array{state: string, cosign: array<string, string>}
	 *
	 * @spec openspec/changes/archive/2026-12-07-cosign-waits-on-the-case/specs/portal-form-identity/spec.md
	 */
	public function waiting(array $prepared): array {
		return [
			'state' => self::WAITING,
			'cosign' => [
				'state' => self::AWAITING,
				'name' => $prepared['entry']['holderName'],
				'deadline' => $prepared['entry']['dueAt'],
			],
		];
	}//end waiting()

	/**
	 * The obligation kind the binding asks for.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 *
	 * @return string
	 */
	private static function kindOf(array $binding): string {
		$kind = trim((string)($binding['cosign']['kind'] ?? ''));
		if ($kind === '') {
			return self::DEFAULT_KIND;
		}

		return $kind;
	}//end kindOf()

	/**
	 * Six characters in two groups, such as `7RQ-K2M`, drawn from ALPHABET.
	 *
	 * @return string
	 */
	private function code(): string {
		$raw = $this->random->generate(6, self::ALPHABET);
		return substr($raw, 0, 3) . '-' . substr($raw, 3, 3);
	}//end code()
}//end class
