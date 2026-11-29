<?php

/**
 * Portaliq Intake Payments (intake-pay-on-submit)
 *
 * Takes the payment for a request and reads its state from the object the
 * request created (decision 181: the case first, payment status open).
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
 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
 * @spec openspec/changes/submit-creates-the-case-directly/tasks.md#3.3
 * @spec openspec/changes/pay-returns-to-the-form-page/tasks.md#t04
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalActionForwarderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalDeepLinkBuilderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalIntakePaymentsInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCA\Portaliq\Kernel\Contracts\DestinationLookupInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFeeInterface;

/**
 * Forwards the case app's pay action for a created object and reports the state of the payment.
 *
 * The object, not a portal record, holds the payment: the case app's pay
 * action keeps the payment intent, and the binding's
 * `destination.paymentField` names the property its state is read from.
 *
 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
 * @spec openspec/changes/submit-creates-the-case-directly/tasks.md#3.3
 */
class PortalIntakePayments implements PortalIntakePaymentsInterface {
	/**
	 * Constructor.
	 *
	 * @param DestinationLookupInterface|null          $lookup    Finds the object behind a reference.
	 * @param PortalFeeInterface|null                  $fees      Checks a fee and the address a resident may be sent to pay at.
	 * @param PortalContributionRegistryInterface|null $registry  Finds the case app's pay action in the subject's own manifest.
	 * @param PortalActionForwarderInterface|null      $forwarder Forwards the pay action with a server-built body.
	 * @param PortalDeepLinkBuilderInterface|null      $deepLinks Builds the address the resident returns to.
	 */
	public function __construct(
		private readonly ?DestinationLookupInterface $lookup = null,
		private readonly ?PortalFeeInterface $fees = null,
		private readonly ?PortalContributionRegistryInterface $registry = null,
		private readonly ?PortalActionForwarderInterface $forwarder = null,
		private readonly ?PortalDeepLinkBuilderInterface $deepLinks = null,
	) {
	}//end __construct()

	/**
	 * Take the payment for a request of the signed-in subject.
	 *
	 * @param array<string, mixed>      $subject   The signed-in subject.
	 * @param array<string, mixed>|null $site      The resolved portal, or null.
	 * @param string                    $reference   The request's reference.
	 * @param string                    $returnRoute The site route the resident pays from, or ''.
	 *
	 * @return JSONResponse `{checkoutUrl}` or the refusal.
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 * @spec openspec/changes/pay-returns-to-the-form-page/tasks.md#t01
	 */
	public function start(array $subject, ?array $site, string $reference, string $returnRoute = ''): JSONResponse {
		if ($this->isWired(site: $site) === false) {
			return new JSONResponse(['error' => 'payment_unavailable'], Http::STATUS_BAD_GATEWAY);
		}

		$found = $this->ownObject(lookup: $this->lookup, subject: $subject, slug: (string)($site['slug'] ?? ''), reference: $reference);
		if ($found === null) {
			return new JSONResponse(['error' => 'reference_not_found'], Http::STATUS_NOT_FOUND);
		}

		$found['returnRoute'] = $returnRoute;
		return $this->payFound(subject: $subject, site: $site, found: $found, reference: $reference);
	}//end start()

	/**
	 * Whether there is a portal and every service a payment needs.
	 *
	 * @param array<string, mixed>|null $site The resolved portal, or null.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	private function isWired(array|null $site): bool {
		return $site !== null && $this->servicesWired() === true;
	}//end isWired()

	/**
	 * Whether every service a payment needs is there.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	private function servicesWired(): bool {
		if ($this->fees === null || $this->forwarder === null || $this->lookup === null || $this->registry === null) {
			return false;
		}

		return true;
	}//end servicesWired()

	/**
	 * Forward the pay action for the found request, unless nothing is due or
	 * the subject may not pay it.
	 *
	 * @param array<string, mixed> $subject   The signed-in subject.
	 * @param array<string, mixed> $site      The resolved portal.
	 * @param array<string, mixed> $found     The request's object, binding and schema.
	 * @param string               $reference The request's reference.
	 *
	 * @return JSONResponse
	 *
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t04
	 */
	private function payFound(array $subject, array $site, array $found, string $reference): JSONResponse {
		$fee = $this->feeToPay(fees: $this->fees, found: $found);
		if ($fee === null) {
			return new JSONResponse(['error' => 'nothing_to_pay'], Http::STATUS_CONFLICT);
		}

		$action = $this->manifestAction(subject: $subject, actionId: $fee['payAction']);
		if ($action === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $this->forward(
			forwarder: $this->forwarder,
			fees: $this->fees,
			context: [
				'action' => $action,
				'subject' => $subject,
				'site' => $site,
				'binding' => $found['binding'],
				'fee' => $fee,
				'reference' => $reference,
				'returnRoute' => (string)($found['returnRoute'] ?? ''),
			]
		);
	}//end payFound()

	/**
	 * The fee the object's case type declares, or null when there is none or it is paid.
	 *
	 * @param PortalFeeInterface                                                                                       $fees  Reads the fee of a binding.
	 * @param array{object: array<string, mixed>, binding: array<string, mixed>, schema: array<string, mixed>} $found The object.
	 *
	 * @return array<string, mixed>|null
	 */
	private function feeToPay(PortalFeeInterface $fees, array $found): ?array {
		if (($this->paymentOf(found: $found)['state'] ?? '') === 'paid') {
			return null;
		}

		return $fees->forBinding(binding: $found['binding']);
	}//end feeToPay()

	/**
	 * What the reference page says about the object behind a reference, with
	 * the payment state the object holds (decision 181), or null when no
	 * object answers to it. The state is never read from the address the
	 * resident returned on.
	 *
	 * For the signed-in owner of the object, when the case type's
	 * `portalFee.statusAction` names an action in their own manifest, the
	 * state is asked from the case app at that moment (coordinator decision
	 * 29 Nov 2026, option c), so "paid" shows as soon as the payer is back.
	 * An answer that cannot be read, or that knows nothing settled, leaves
	 * the state the object holds.
	 *
	 * @param string                    $reference  The reference.
	 * @param string                    $portal     The portal's slug.
	 * @param string                    $subjectRef The signed-in subject, or ''.
	 * @param array<string, mixed>|null $subject    The signed-in subject with its assertion data, or null.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/submit-creates-the-case-directly/tasks.md#3.3
	 * @spec openspec/changes/pay-returns-to-the-form-page/tasks.md#t04
	 */
	public function statusWithPayment(string $reference, string $portal, string $subjectRef = '', ?array $subject = null): ?array {
		$found = $this->lookup?->find(portal: $portal, reference: $reference, subjectRef: $subjectRef);
		if ($found === null || $this->lookup === null) {
			return null;
		}

		$status  = $this->lookup->statusOf(found: $found, reference: $reference);
		$payment = ($this->livePayment(found: $found, subject: $subject, reference: $reference) ?? $this->paymentOf(found: $found));
		if ($payment !== null) {
			$status['payment'] = $payment;
		}

		return $status;
	}//end statusWithPayment()

	/**
	 * The payment state the case app answers right now for the subject's own
	 * object, or null when there is nothing to ask or no usable answer.
	 *
	 * @param array{object: array<string, mixed>, binding: array<string, mixed>, schema: array<string, mixed>} $found     What DestinationLookup found.
	 * @param array<string, mixed>|null                                                                       $subject   The signed-in subject, or null.
	 * @param string                                                                                          $reference The reference.
	 *
	 * @return array{state: string}|null
	 *
	 * @spec openspec/changes/pay-returns-to-the-form-page/tasks.md#t04
	 */
	private function livePayment(array $found, ?array $subject, string $reference): ?array {
		if ($subject === null || $this->fees === null || $this->forwarder === null
			|| self::ownedBy(found: $found, subjectRef: (string)($subject['subjectRef'] ?? '')) === false
		) {
			return null;
		}

		$actionId = trim((string)($this->fees->forBinding(binding: $found['binding'])['statusAction'] ?? ''));
		$action   = $this->manifestAction(subject: $subject, actionId: $actionId);
		if ($action === null) {
			return null;
		}

		$response = $this->forwarder->forward(action: $action, subject: $subject, whitelisted: ['reference' => $reference]);
		if ($response === null || $response->getStatusCode() < 200 || $response->getStatusCode() > 299) {
			return null;
		}

		$value = ($this->forwarder->decodeBody($response)['paymentState'] ?? null);
		if (is_string($value) === false || trim($value) === '') {
			return null;
		}

		// `stale` (the ledger could not be read) is no news: the stored state stands.
		$state = $this->fees->stateOf(status: trim($value));
		if ($state === 'unknown') {
			return null;
		}

		return ['state' => $state];
	}//end livePayment()

	/**
	 * The payment state of a found object, or null when its binding names no
	 * payment field or the object holds no state yet.
	 *
	 * @param array{object: array<string, mixed>, binding: array<string, mixed>, schema: array<string, mixed>} $found What DestinationLookup found.
	 *
	 * @return array{state: string}|null
	 *
	 * @spec openspec/changes/submit-creates-the-case-directly/tasks.md#3.3
	 */
	public function paymentOf(array $found): ?array {
		$field = trim((string)($found['binding']['destination']['paymentField'] ?? ''));
		$value = $found['object'][$field] ?? null;
		if ($field === '' || is_string($value) === false || trim($value) === '' || $this->fees === null) {
			return null;
		}

		return ['state' => $this->fees->stateOf(status: $value)];
	}//end paymentOf()

	/**
	 * The object behind a reference, when the binding stamps the subject on it and it is this subject's.
	 *
	 * @param DestinationLookupInterface    $lookup    Finds the object.
	 * @param array<string, mixed> $subject   The signed-in subject.
	 * @param string               $slug      The portal's slug.
	 * @param string               $reference The request's reference.
	 *
	 * @return array{object: array<string, mixed>, binding: array<string, mixed>, schema: array<string, mixed>}|null
	 */
	private function ownObject(DestinationLookupInterface $lookup, array $subject, string $slug, string $reference): ?array {
		$subjectRef = (string)($subject['subjectRef'] ?? '');
		$found      = $lookup->find(portal: $slug, reference: $reference, subjectRef: $subjectRef);
		if ($found === null || self::ownedBy(found: $found, subjectRef: $subjectRef) === false) {
			return null;
		}

		return $found;
	}//end ownObject()

	/**
	 * Whether the binding stamps the subject on the object and it is this subject's.
	 *
	 * @param array<string, mixed> $found      What DestinationLookup found.
	 * @param string               $subjectRef The signed-in subject, or ''.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/pay-returns-to-the-form-page/tasks.md#t04
	 */
	private static function ownedBy(array $found, string $subjectRef): bool {
		$field = trim((string)($found['binding']['destination']['subjectField'] ?? ''));

		return $subjectRef !== '' && $field !== '' && (string)($found['object'][$field] ?? '') === $subjectRef;
	}//end ownedBy()

	/**
	 * Forward the pay action with a body the portal built, and answer the checkout address.
	 *
	 * The case app's pay action keeps the payment intent on its own object;
	 * the portal stores nothing.
	 *
	 * @param PortalActionForwarderInterface $forwarder Forwards the pay action.
	 * @param PortalFeeInterface             $fees      Checks the checkout address.
	 * @param array<string, mixed>  $context   The action, subject, site, binding, fee and reference.
	 *
	 * @return JSONResponse `{checkoutUrl}` or a 502.
	 */
	private function forward(PortalActionForwarderInterface $forwarder, PortalFeeInterface $fees, array $context): JSONResponse {
		$fee      = $context['fee'];
		$response = $forwarder->forward(
			action: $context['action'],
			subject: $context['subject'],
			whitelisted: [
				'reference' => $context['reference'],
				'amount' => $fee['amount'],
				'currency' => $fee['currency'],
				'description' => $fee['description'],
				'returnUrl' => $this->returnUrl(
					slug: (string)($context['site']['slug'] ?? ''),
					route: self::returnRouteOr(
						asked: (string)($context['returnRoute'] ?? ''),
						fallback: (string)($context['binding']['route'] ?? '')
					),
					reference: $context['reference']
				),
			]
		);
		if ($response === null || $response->getStatusCode() < 200 || $response->getStatusCode() > 299) {
			return new JSONResponse(['error' => 'payment_unavailable'], Http::STATUS_BAD_GATEWAY);
		}

		$checkout = ($forwarder->decodeBody($response)['checkoutUrl'] ?? null);
		if ($fees->checkoutAllowed(url: $checkout, hosts: (array)($context['site']['paymentHosts'] ?? [])) === false) {
			return new JSONResponse(['error' => 'payment_unavailable'], Http::STATUS_BAD_GATEWAY);
		}

		return new JSONResponse(['checkoutUrl' => $checkout]);
	}//end forward()

	/**
	 * The case app's action in the subject's own manifest, or null.
	 *
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $actionId The `payAction` or `statusAction` the case type declares.
	 *
	 * @return array<string, mixed>|null
	 */
	private function manifestAction(array $subject, string $actionId): ?array {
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
	 * The site route the payment returns to: the page the resident paid from
	 * when it is a plain site path, else the form's own route. The route is
	 * only ever a path on the portal's own site address, so it cannot point
	 * the payer anywhere else.
	 *
	 * @param string $asked    The route the browser named, or ''.
	 * @param string $fallback The binding's route.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/pay-returns-to-the-form-page/tasks.md#t01
	 */
	public static function returnRouteOr(string $asked, string $fallback): string {
		$asked = trim($asked);
		if ($asked !== '' && strlen($asked) <= 512 && preg_match('#^/?[A-Za-z0-9_-]+(/[A-Za-z0-9_-]+)*/?$#', $asked) === 1) {
			return $asked;
		}

		return $fallback;
	}//end returnRouteOr()

	/**
	 * The page the resident comes back to from the payment page.
	 *
	 * @param string $slug      The portal.
	 * @param string $route     The form's route.
	 * @param string $reference The submission's reference.
	 *
	 * @return string
	 */
	private function returnUrl(string $slug, string $route, string $reference): string {
		$base = '';
		if ($this->deepLinks !== null) {
			$base = $this->deepLinks->forSite(portalSlug: $slug);
		}

		return $base . '&route=' . rawurlencode('/' . ltrim($route, '/')) . '&reference=' . rawurlencode($reference);
	}//end returnUrl()
}//end class
