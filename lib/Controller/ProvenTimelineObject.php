<?php

/**
 * Portaliq Proven Timeline Object
 *
 * Proves an object is the subject's, in a collection that declares a
 * contribution key, before any contributing app is asked about it.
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

use OCA\Portaliq\Kernel\Contracts\MandatedCaseReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Contracts\PortalObjectReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

/**
 * The proof that comes before every timeline, steps, messages, appointments
 * and item-list read: the subject's session, the collection being one of the
 * subject's own, its minTrust, the declaration and the scoped read of the
 * object, in that order.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 *
 * @SuppressWarnings(PHPMD.StaticAccess) -- the one trust ordering every portal gate shares.
 */
class ProvenTimelineObject {
	/**
	 * The subject's contributions.
	 *
	 * @var PortalContributionRegistryInterface
	 */
	private readonly PortalContributionRegistryInterface $registry;

	/**
	 * Resolves the subject from the bearer.
	 *
	 * @var PortalSessionServiceInterface
	 */
	private readonly PortalSessionServiceInterface $session;

	/**
	 * The scoped single-object read.
	 *
	 * @var PortalObjectReaderInterface
	 */
	private readonly PortalObjectReaderInterface $reader;

	/**
	 * Reads a case the person sees under a mandate.
	 *
	 * @var MandatedCaseReaderInterface|null
	 */
	private readonly ?MandatedCaseReaderInterface $mandatedCases;

	/**
	 * Constructor.
	 *
	 * @param TimelineProofCollections $collections The subject's session and contributions.
	 * @param TimelineProofReads       $reads       The scoped object reads.
	 */
	public function __construct(TimelineProofCollections $collections, TimelineProofReads $reads) {
		$this->registry      = $collections->registry;
		$this->session       = $collections->session;
		$this->reader        = $reads->reader;
		$this->mandatedCases = $reads->mandatedCases;
	}//end __construct()

	/**
	 * Prove the object is the subject's, in a collection that declares the target's `key`.
	 *
	 * The subject's session, the collection being one of the subject's own,
	 * its minTrust, the declaration and the scoped read of the object, in that
	 * order; a foreign or absent id is one 404 and the provider is never asked.
	 *
	 * @param IRequest                                                         $request The request, for its bearer, `mandate` and `collection`.
	 * @param array{register: string, schema: string, id: string, key: string} $target  The register, schema, object id and
	 *                                                                                  declaration key (`timeline`, `steps`,
	 *                                                                                  `messages`, `appointments`, `itemList`).
	 *
	 * @return JSONResponse|array{app: string, declared: array<string, mixed>} The refusal, or the proven match.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-must-be-able-to-declare-an-item-list-read-from-its-app-req-myd-001
	 * @spec openspec/changes/archive/2026-11-29-mandated-case-opens-on-its-record-page/specs/portal-my-cases/spec.md#requirement-a-case-read-under-a-mandate-opens-on-its-record-page
	 */
	public function prove(IRequest $request, array $target): JSONResponse|array {
		$subject = $this->session->resolveFromBearer($request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$ask    = ['subject' => $subject] + $target;
		$proven = $this->provenDeclaration(request: $request, ask: $ask);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		// Not the subject's OR does not exist: one 404, no oracle, and the
		// provider is never asked about it.
		if ($this->ownedObject(request: $request, ask: $ask + ['match' => $proven['match']]) === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return ['app' => $proven['match']['app'], 'declared' => $proven['declared']];
	}//end prove()

	/**
	 * The subject's trusted collection and its `key` declaration, or the
	 * 403 or 404 refusal.
	 *
	 * @param IRequest             $request The request.
	 * @param array<string, mixed> $ask     The resolved subject, the register, schema and declaration key.
	 *
	 * @return JSONResponse|array{match: array{collection: array<string, mixed>, app: string}, declared: array<string, mixed>}
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-must-be-able-to-declare-an-item-list-read-from-its-app-req-myd-001
	 */
	private function provenDeclaration(IRequest $request, array $ask): JSONResponse|array {
		$match = $this->trustedCollection(request: $request, ask: $ask);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$declared = $this->declaredProvider(collection: $match['collection'], key: (string)$ask['key']);
		if ($declared === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return ['match' => $match, 'declared' => $declared];
	}//end provenDeclaration()

	/**
	 * The subject's own collection for a register and schema, or null when
	 * there is none or the subject's trust is below its minTrust.
	 *
	 * @param IRequest             $request The request.
	 * @param array<string, mixed> $ask     The resolved subject, the requested register and schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-must-be-able-to-declare-an-item-list-read-from-its-app-req-myd-001
	 */
	private function trustedCollection(IRequest $request, array $ask): array|null {
		$match = $this->authorisedCollection(request: $request, ask: $ask);
		$trust = ($ask['subject']['trust'] ?? '');
		if ($match === null || (new SessionTrust())->trustSatisfies($trust, ($match['collection']['minTrust'] ?? null)) === false) {
			return null;
		}

		return $match;
	}//end trustedCollection()

	/**
	 * The collection's `key` declaration, or null when it names no provider.
	 *
	 * @param array<string, mixed> $collection The collection.
	 * @param string               $key        `timeline`, `steps`, `messages` or `itemList`.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-must-be-able-to-declare-an-item-list-read-from-its-app-req-myd-001
	 */
	private function declaredProvider(array $collection, string $key): array|null {
		$declared = ($collection[$key] ?? null);
		if (is_array($declared) === false || is_string($declared['provider'] ?? null) === false) {
			return null;
		}

		return $declared;
	}//end declaredProvider()

	/**
	 * The object, read in the subject's scope; else a case the person sees
	 * under the mandate they name, read by the same reader that lists it on
	 * "My cases" (cases-my-cases-page REQ-CMC-004), so this never opens a case
	 * the list would not show.
	 *
	 * @param IRequest             $request The request.
	 * @param array<string, mixed> $ask     The resolved subject, the matched collection, the register, schema and id.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-mandated-case-opens-on-its-record-page/specs/portal-my-cases/spec.md#requirement-a-case-read-under-a-mandate-opens-on-its-record-page
	 */
	private function ownedObject(IRequest $request, array $ask): array|null {
		$owned = $this->reader->readObject(...$this->readArguments(ask: $ask));
		if ($owned === null) {
			$owned = $this->mandatedCase(request: $request, ask: $ask);
		}

		return $owned;
	}//end ownedObject()

	/**
	 * The named arguments of the scoped single-object read.
	 *
	 * @param array<string, mixed> $ask The resolved subject, the matched collection, the register, schema and id.
	 *
	 * @return array<string, mixed>
	 */
	private function readArguments(array $ask): array {
		$collection = $ask['match']['collection'];
		$subject    = $ask['subject'];

		return [
			'register'        => (string)$ask['register'],
			'schema'          => (string)$ask['schema'],
			'id'              => (string)$ask['id'],
			'contributingApp' => $ask['match']['app'],
			'scopeField'      => (string)($collection['scopeField'] ?? 'subjectRef'),
			'scopeClaim'      => (string)($collection['scopeClaim'] ?? ''),
			'via'             => ($collection['via'] ?? null),
			'fields'          => ($collection['fields'] ?? null),
		] + $this->subjectArguments(subject: $subject);
	}//end readArguments()

	/**
	 * The subject's part of the scoped read: its reference, organisation and audience.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return array{subjectRef: string, organisation: string, audience: string}
	 */
	private function subjectArguments(array $subject): array {
		return [
			'subjectRef'   => (string)($subject['subjectRef'] ?? ''),
			'organisation' => (string)($subject['organisation'] ?? ''),
			'audience'     => (string)($subject['audience'] ?? ''),
		];
	}//end subjectArguments()

	/**
	 * The case the subject sees under the mandate the request names, if any.
	 *
	 * @param IRequest             $request The request.
	 * @param array<string, mixed> $ask     The resolved subject, the requested register, schema and id.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-mandated-case-opens-on-its-record-page/specs/portal-my-cases/spec.md#requirement-a-case-read-under-a-mandate-opens-on-its-record-page
	 */
	private function mandatedCase(IRequest $request, array $ask): array|null {
		return $this->mandatedCases?->read(
			subject: $ask['subject'],
			mandateId: (string)$request->getParam('mandate', ''),
			register: (string)$ask['register'],
			schema: (string)$ask['schema'],
			id: (string)$ask['id']
		);
	}//end mandatedCase()

	/**
	 * The subject's own collection for a register and schema, with its app.
	 *
	 * The same match `contribution#object` makes, honouring `?collection=`
	 * when two collections share a register and schema.
	 *
	 * @param IRequest             $request The request.
	 * @param array<string, mixed> $ask     The resolved subject, the requested register and schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 */
	private function authorisedCollection(IRequest $request, array $ask): ?array {
		return (new SubjectCollectionFinder(registry: $this->registry))->find(
			subject: $ask['subject'],
			requested: [
				'register'   => (string)$ask['register'],
				'schema'     => (string)$ask['schema'],
				'collection' => (string)$request->getParam('collection', ''),
			]
		);
	}//end authorisedCollection()
}//end class
