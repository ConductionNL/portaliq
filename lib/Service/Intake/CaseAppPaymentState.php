<?php

/**
 * Portaliq Case App Payment State (pay-returns-to-the-form-page)
 *
 * Asks the case app, at the moment the resident looks, what became of the
 * payment of their own request.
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
 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFeeInterface;

/**
 * The case app's own actions for a request: finding one in the subject's
 * manifest, and reading the payment state through the case type's
 * `portalFee.statusAction` (coordinator decision 29 Nov 2026, option c).
 *
 * Only the signed-in owner of the object is ever forwarded, with nothing but
 * the reference. An answer that cannot be read, or that knows nothing
 * settled (`stale`), is no answer: the caller keeps the state the object
 * holds.
 *
 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
 */
class CaseAppPaymentState {
	/**
	 * Constructor.
	 *
	 * @param PortalFeeInterface|null                  $fees      Reads the case type's fee and maps a state.
	 * @param PortalContributionRegistryInterface|null $registry  Finds the case app's actions in the subject's own manifest.
	 * @param PortalActionForwarderInterface|null      $forwarder Forwards an action with a server-built body.
	 */
	public function __construct(
		private readonly ?PortalFeeInterface $fees = null,
		private readonly ?PortalContributionRegistryInterface $registry = null,
		private readonly ?PortalActionForwarderInterface $forwarder = null,
	) {
	}//end __construct()

	/**
	 * The payment state the case app answers right now for the subject's own
	 * object, or null when there is nothing to ask or no usable answer.
	 *
	 * @param array<string, mixed>      $found     What DestinationLookup found.
	 * @param array<string, mixed>|null $subject   The signed-in subject, or null.
	 * @param string                    $reference The reference.
	 *
	 * @return array{state: string}|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 */
	public function read(array $found, ?array $subject, string $reference): ?array {
		$action = $this->statusActionFor(found: $found, subject: $subject);
		if ($action === null || $subject === null || $this->fees === null) {
			return null;
		}

		// `stale` (the ledger could not be read) is no news: the stored state stands.
		$state = $this->fees->stateOf(status: $this->askedState(action: $action, subject: $subject, reference: $reference));
		if ($state === 'unknown') {
			return null;
		}

		return ['state' => $state];
	}//end read()

	/**
	 * The case app's action in the subject's own manifest, or null.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $actionId The `payAction` or `statusAction` the case type declares.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 */
	public function manifestAction(array $subject, string $actionId): ?array {
		if ($actionId === '') {
			return null;
		}

		$aggregate = $this->registry?->aggregateFor($subject);
		foreach ((array)($aggregate['contributions'] ?? []) as $contribution) {
			foreach ((array)($contribution['actions'] ?? []) as $action) {
				if (is_array($action) === true && ($action['id'] ?? '') === $actionId && $this->forwarder?->isForwardable($action) === true) {
					return $action;
				}
			}
		}

		return null;
	}//end manifestAction()

	/**
	 * Whether the binding stamps the subject on the object and it is this subject's.
	 *
	 * @param array<string, mixed> $found      What DestinationLookup found.
	 * @param string               $subjectRef The signed-in subject, or ''.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 */
	public function ownedBy(array $found, string $subjectRef): bool {
		$field = trim((string)($found['binding']['destination']['subjectField'] ?? ''));

		return $subjectRef !== '' && $field !== '' && (string)($found['object'][$field] ?? '') === $subjectRef;
	}//end ownedBy()

	/**
	 * The case type's status action in the subject's own manifest, when the
	 * subject owns the object; otherwise null and nothing is asked.
	 *
	 * @param array<string, mixed>      $found   What DestinationLookup found.
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 */
	private function statusActionFor(array $found, ?array $subject): ?array {
		if ($subject === null || $this->fees === null || $this->forwarder === null
			|| $this->ownedBy(found: $found, subjectRef: (string)($subject['subjectRef'] ?? '')) === false
		) {
			return null;
		}

		$actionId = trim((string)($this->fees->forBinding(binding: (array)($found['binding'] ?? []))['statusAction'] ?? ''));

		return $this->manifestAction(subject: $subject, actionId: $actionId);
	}//end statusActionFor()

	/**
	 * The `paymentState` the status action answers, or '' when the call
	 * fails or the answer holds none.
	 *
	 * @param array<string, mixed> $action    The status action.
	 * @param array<string, mixed> $subject   The signed-in subject.
	 * @param string               $reference The reference.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t04
	 */
	private function askedState(array $action, array $subject, string $reference): string {
		$response = $this->forwarder?->forward(action: $action, subject: $subject, whitelisted: ['reference' => $reference]);
		if ($response === null || $response->getStatusCode() < 200 || $response->getStatusCode() > 299) {
			return '';
		}

		$value = ($this->forwarder?->decodeBody($response)['paymentState'] ?? null);
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end askedState()
}//end class
