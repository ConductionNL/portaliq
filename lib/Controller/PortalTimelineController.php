<?php

/**
 * Portaliq Portal Timeline Controller
 *
 * The history of one object in a contribution collection, for the subject who
 * owns it (portaliq#723). A contributing app declares it with a collection's
 * `timeline: {label, provider}`; dossiq uses it for "Wat er is gebeurd" on a
 * resident's case.
 *
 * The order is the whole design. The subject's session, the collection being
 * one of the subject's own, its minTrust and the object being the subject's
 * are all proven first, through the same scoped read as a single object
 * (`contribution#object`). Only then is the provider asked, so a foreign or
 * absent id is one 404 and never reaches the contributing app.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Contribution\AppointmentsProviderMethod;
use OCA\Portaliq\Contribution\CaseMessageEntries;
use OCA\Portaliq\Contribution\CaseMessagesProviderMethod;
use OCA\Portaliq\Kernel\Contracts\PortalItemReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalTimelineReaderInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCA\Portaliq\Kernel\Contracts\StepsProviderMethodInterface;

/**
 * Serves one object's declared history to its owner.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
class PortalTimelineController extends Controller implements PortalProtected {
	/**
	 * The declaration key of a collection's case message thread.
	 */
	private const THREAD = CaseMessagesProviderMethod::KEY;

	/**
	 * The declaration key of a collection's appointments.
	 */
	private const DATES = 'appointments';

	/**
	 * The app this controller belongs to.
	 *
	 * @var string
	 */
	private const APP_ID = 'portaliq';

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param ProvenTimelineObject $proof Proves the object is the subject's before any provider is asked.
	 * @param PortalTimelineReaderInterface $timelines Calls the declared provider method.
	 * @param StepsProviderMethodInterface $stepsProviderMethod The StepsProviderMethod helper.
	 * @param PortalItemReaderInterface|null $items Calls the item-list provider method (my-dossiers).
	 */
	public function __construct(
		IRequest $request,
		private readonly ProvenTimelineObject $proof,
		private readonly PortalTimelineReaderInterface $timelines,
		private readonly StepsProviderMethodInterface $stepsProviderMethod,
		private readonly ?PortalItemReaderInterface $items = null,
	) {
		parent::__construct(appName: self::APP_ID, request: $request);
	}//end __construct()

	/**
	 * The history of one object the subject owns.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object id (never trusted; ownership proven first).
	 *
	 * @return JSONResponse `{label, entries}`, or 401 / 403 / 404 / 502.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function show(string $register, string $schema, string $id): JSONResponse {
		$proven = $this->proof->prove(request: $this->request, target: ['register' => $register, 'schema' => $schema, 'id' => $id, 'key' => 'timeline']);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$entries = $this->timelines->entries(appId: $proven['app'], method: $proven['declared']['provider'], id: $id);
		if ($entries === null) {
			// A history that could not be read is not an empty one.
			return new JSONResponse(['error' => 'timeline_unavailable'], Http::STATUS_BAD_GATEWAY);
		}

		return new JSONResponse(['label' => (string)($proven['declared']['label'] ?? ''), 'entries' => $entries]);
	}//end show()

	/**
	 * Where one case the subject owns stands: the steps its app's `steps`
	 * provider answers, held to `{label, description?, state, date?}`.
	 * Proven exactly as the history is.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The case id (never trusted; ownership proven first).
	 *
	 * @return JSONResponse `{label, steps}`, or 401 / 403 / 404 / 502.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cases-collection-may-supply-steps-an-answer-date-and-whose-turn-it-is-req-smo-022
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function steps(string $register, string $schema, string $id): JSONResponse {
		$proven = $this->proof->prove(request: $this->request, target: ['register' => $register, 'schema' => $schema, 'id' => $id, 'key' => 'steps']);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$entries = $this->timelines->entries(appId: $proven['app'], method: $proven['declared']['provider'], id: $id);
		if ($entries === null) {
			// Steps that could not be read are not a case without steps.
			return new JSONResponse(['error' => 'steps_unavailable'], Http::STATUS_BAD_GATEWAY);
		}

		return new JSONResponse(
			[
				'label' => (string)($proven['declared']['label'] ?? ''),
				'steps' => $this->stepsProviderMethod->steps(entries: $entries),
			]
		);
	}//end steps()

	/**
	 * The appointments marked for the person one record is about: what its
	 * app's `appointments` provider answers, held to
	 * `{title, location, start, end}`. Proven exactly as the history is, so a
	 * foreign or absent id is one 404 and the provider is never asked.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The record id (never trusted; ownership proven first).
	 *
	 * @return JSONResponse `{label, appointments}`, or 401 / 403 / 404 / 502.
	 *
	 * @spec openspec/changes/archive/2026-12-07-case-appointments-in-the-side-column/specs/portal-contribution-contract/spec.md#requirement-one-records-appointments-are-served-to-the-person-it-is-about
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function appointments(string $register, string $schema, string $id): JSONResponse {
		$proven = $this->proof->prove(request: $this->request, target: ['register' => $register, 'schema' => $schema, 'id' => $id, 'key' => self::DATES]);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$entries = $this->timelines->entries(appId: $proven['app'], method: $proven['declared']['provider'], id: $id);
		if ($entries === null) {
			// Appointments that could not be read are not a record without them.
			return new JSONResponse(['error' => 'appointments_unavailable'], Http::STATUS_BAD_GATEWAY);
		}

		return new JSONResponse(
			[
				'label' => (string)($proven['declared']['label'] ?? ''),
				'appointments' => (new AppointmentsProviderMethod())->appointments(entries: $entries),
			]
		);
	}//end appointments()

	/**
	 * The messages about one object the subject owns, both ways, newest
	 * first: what its app's `messages` provider answers, held to
	 * `{id, subject, body, receivedAt, fromResident, senderName, senderOrganisation, read}`.
	 * Ownership is proven first, as for the timeline, so a foreign or absent
	 * id is one 404 and the provider is never asked.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema   The schema of the collection.
	 * @param string $id       The object id (never trusted; ownership proven first).
	 *
	 * @return JSONResponse `{label, messages}`, or 401 / 403 / 404 / 502.
	 *
	 * @spec openspec/changes/archive/2026-12-02-capability-rows-said-and-planned/tasks.md#t07
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function messages(string $register, string $schema, string $id): JSONResponse {
		$proven = $this->proof->prove(request: $this->request, target: ['register' => $register, 'schema' => $schema, 'id' => $id, 'key' => self::THREAD]);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$entries = $this->timelines->entries(appId: $proven['app'], method: $proven['declared']['provider'], id: $id);
		if ($entries === null) {
			// Messages that could not be read are not a case without messages.
			return new JSONResponse(['error' => 'messages_unavailable'], Http::STATUS_BAD_GATEWAY);
		}

		return new JSONResponse(
			[
				'label' => (string)($proven['declared']['label'] ?? ''),
				'messages' => (new CaseMessageEntries())->entries(entries: $entries),
			]
		);
	}//end messages()

	/**
	 * The items of one object the subject owns (my-dossiers): a dossier's
	 * publications, from the provider method its collection's `itemList`
	 * names. Proven exactly as the history is.
	 *
	 * @param string $register The register of the collection.
	 * @param string $schema The schema of the collection.
	 * @param string $id The object id (never trusted; ownership proven first).
	 *
	 * @return JSONResponse `{label, items, removeAction}`, or 401 / 403 / 404 / 502.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-must-be-able-to-declare-an-item-list-read-from-its-app-req-myd-001
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function items(string $register, string $schema, string $id): JSONResponse {
		$proven = $this->proof->prove(request: $this->request, target: ['register' => $register, 'schema' => $schema, 'id' => $id, 'key' => 'itemList']);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$items = $this->items?->items(appId: $proven['app'], method: $proven['declared']['provider'], id: $id);
		if ($items === null) {
			// A list that could not be read is not an empty dossier.
			return new JSONResponse(['error' => 'items_unavailable'], Http::STATUS_BAD_GATEWAY);
		}

		return new JSONResponse(
			[
				'label' => (string)($proven['declared']['label'] ?? ''),
				'items' => $items,
				'removeAction' => (string)($proven['declared']['removeAction'] ?? ''),
			]
		);
	}//end items()
}//end class
