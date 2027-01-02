<?php

/**
 * Portaliq Intake Delivery
 *
 * Hands a validated submission to its destination and builds the
 * acknowledgement the resident sees. Split out of the intake controller (phpmd
 * class complexity).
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
 * @spec openspec/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use DateTimeImmutable;
use OCA\Portaliq\Controller\SubmittedCaseLink;
use OCA\Portaliq\Kernel\Contracts\DestinationIntakeInterface;
use OCA\Portaliq\Kernel\Contracts\DestinationMappingInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIntakeConfirmationInterface;
use OCA\Portaliq\Kernel\DestinationRefusal;
use OCP\AppFramework\Http\JSONResponse;

/**
 * Delivers a prepared submission and answers the resident.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class IntakeDelivery {

	/**
	 * Constructor.
	 *
	 * @param IntakeRefusals                    $refusals            The intake routes' refusal responses.
	 * @param DestinationMappingInterface       $destinationMapping Maps computed answers onto the destination's fields.
	 * @param PortalIntakeConfirmationInterface $confirmation       Mails the resident the confirmation.
	 * @param SubmittedCaseLink|null            $caseLinks          Names the case the submission became.
	 * @param CaseCosign|null                   $caseCosign         The co-sign step of a case.
	 * @param DestinationIntakeInterface|null   $intake             Takes the submission at the destination.
	 */
	public function __construct(
		private readonly IntakeRefusals $refusals,
		private readonly DestinationMappingInterface $destinationMapping,
		private readonly PortalIntakeConfirmationInterface $confirmation,
		private readonly ?SubmittedCaseLink $caseLinks = null,
		private readonly ?CaseCosign $caseCosign = null,
		private readonly ?DestinationIntakeInterface $intake = null,
	) {
	}//end __construct()

	/**
	 * Hand the prepared answers to the destination intake, with what the
	 * server knows about the submission, and answer the citizen: the
	 * destination's refusal, or the reference and confirmation moments after
	 * the confirmation mail went out.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 * @param array<string, mixed> $render The rendered form.
	 * @param array<string, mixed> $prepared The checked answers and their server-side companions.
	 * @param array<string, mixed>|null $subject The signed-in subject, if any.
	 * @param array<string, mixed> $site The portal.
	 * @param array<string, mixed> $extra More server values: `filledBy` and `applicant` for a desk employee's submission.
	 * @param array<string, string> $request The request's `origin` and `idempotencyKey` headers.
	 *
	 * @return JSONResponse The acknowledgement or the refusal.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function deliver(
		array $binding,
		array $render,
		array $prepared,
		?array $subject,
		array $site,
		array $extra = [],
		array $request = []
	): JSONResponse {
		$waiting = $this->caseCosign?->prepare(binding: $binding, render: $render, answers: $prepared['answers'], now: new DateTimeImmutable());
		if ($this->cosignerMissing(binding: $binding, waiting: $waiting) === true) {
			return $this->refusals->cosignerMissing(waiting: $waiting);
		}

		$server    = $this->serverFacts(site: $site, prepared: $prepared, origin: (string)($request['origin'] ?? ''));
		$server   += $extra + (array)($waiting['server'] ?? []);
		$submitted = $this->submit(binding: $binding, render: $render, prepared: $prepared, subject: $subject, server: $server, request: $request);
		if ($submitted === null || $submitted['ok'] === false) {
			$refusal = (new DestinationRefusal())->forSubmission(submitted: $submitted);
			return new JSONResponse($refusal['body'], $refusal['status']);
		}

		$caseLink = $this->caseLinks?->forSubmission(subject: $subject, binding: $binding, answer: (array)($submitted['answer'] ?? []));

		return $this->acknowledged(submitted: $submitted, site: $site, render: $render, prepared: $prepared, waiting: $waiting, caseLink: $caseLink);
	}//end deliver()

	/**
	 * Whether the form needs a co-signer and none could be prepared.
	 *
	 * @param array<string, mixed>      $binding The form binding.
	 * @param array<string, mixed>|null $waiting The co-signer the case waits on, or null.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function cosignerMissing(array $binding, ?array $waiting): bool {
		if (($binding['cosign']['required'] ?? false) !== true) {
			return false;
		}

		return $waiting === null || isset($waiting['errors']) === true;
	}//end cosignerMissing()

	/**
	 * Hand the answers to the destination intake.
	 *
	 * @param array<string, mixed>      $binding  The form binding.
	 * @param array<string, mixed>      $render   The rendered form.
	 * @param array<string, mixed>      $prepared The checked answers and their server-side companions.
	 * @param array<string, mixed>|null $subject  The signed-in subject, if any.
	 * @param array<string, mixed>      $server   What the server knows about the submission.
	 * @param array<string, string>     $request  The request's `origin` and `idempotencyKey` headers.
	 *
	 * @return array<string, mixed>|null The intake's answer, or null without an intake.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function submit(array $binding, array $render, array $prepared, ?array $subject, array $server, array $request): ?array {
		return $this->intake?->submit(
			binding: $binding,
			render: $render,
			answers: $prepared['answers'],
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			server: $server,
			idempotencyKey: (string)($request['idempotencyKey'] ?? '')
		);
	}//end submit()

	/**
	 * What the server knows about the submission, for the destination intake.
	 *
	 * @param array<string, mixed> $site     The portal.
	 * @param array<string, mixed> $prepared The checked answers and their server-side companions.
	 * @param string               $origin   The request's Origin header.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function serverFacts(array $site, array $prepared, string $origin): array {
		return [
			'portal' => (string)($site['slug'] ?? ''),
			'origin' => $origin,
			'statements' => $prepared['statements'],
			'decisions' => $prepared['decisions'],
			'verifiedEmails' => $prepared['verified'],
			'fieldMeta' => $this->destinationMapping->fieldMeta(computed: $prepared['computed']),
		];
	}//end serverFacts()

	/**
	 * Send the confirmation mail and answer the citizen with the reference and the confirmation moments.
	 *
	 * @param array<string, mixed> $submitted The intake's accepted answer.
	 * @param array<string, mixed> $site      The portal.
	 * @param array<string, mixed> $render    The rendered form.
	 * @param array<string, mixed> $prepared  The checked answers and their server-side companions.
	 * @param array<string, mixed>|null $waiting The co-signer the case waits on (CaseCosign::prepare()), or null.
	 * @param array<string, string>|null $caseLink The case the submission became, in the resident's own collections, or null.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-opens-the-case-the-submission-became-req-fci-004
	 */
	private function acknowledged(
		array $submitted,
		array $site,
		array $render,
		array $prepared,
		?array $waiting=null,
		?array $caseLink=null
	): JSONResponse {
		$invited = $this->caseCosign?->invited(site: $site, render: $render, prepared: $waiting, submitted: $submitted, answers: $prepared['answers']);
		[$prepared['answers'], $more] = ($invited ?? [$prepared['answers'], []]);
		$answer    = $submitted['answer'];
		$reference = (string)($answer['reference'] ?? '');
		$moments   = (array)($answer['confirmation'] ?? []);
		$mailedTo  = $this->confirmation->send(site: $site, render: $render, answers: $prepared['answers'], reference: $reference, moments: $moments);

		return new JSONResponse(
			array_merge(
				$moments,
				$this->acknowledgement(answer: $answer, reference: $reference, render: $render, mailedTo: $mailedTo),
				$more,
				['caseLink' => $caseLink]
			)
		);
	}//end acknowledged()

	/**
	 * The acknowledgement fields next to the confirmation moments.
	 *
	 * @param array<string, mixed> $answer    The intake's answer.
	 * @param string               $reference The case reference.
	 * @param array<string, mixed> $render    The rendered form.
	 * @param string               $mailedTo  The address the mail went to, or empty.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function acknowledgement(array $answer, string $reference, array $render, string $mailedTo): array {
		return [
			'reference' => $reference,
			'id' => (string)($answer['id'] ?? ''),
			'receivedAt' => (string)($answer['receivedAt'] ?? ''),
			'state' => DestinationLookup::STATE_REGISTERED,
			'confirmationText' => (string)($render['settings']['confirmationText'] ?? ''),
			'confirmation' => ($render['settings']['confirmation'] ?? null),
			'mailedTo' => $mailedTo,
		];
	}//end acknowledgement()
}//end class
