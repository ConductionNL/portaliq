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
	 * Constructor.
	 *
	 * @param PortalContributionRegistryInterface $registry The subject's contributions.
	 * @param PortalSessionServiceInterface $session Resolves the subject from the bearer.
	 * @param PortalObjectReaderInterface $reader The scoped single-object read.
	 * @param MandatedCaseReaderInterface|null $mandatedCases Reads a case the person sees under a mandate.
	 */
	public function __construct(
		private readonly PortalContributionRegistryInterface $registry,
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalObjectReaderInterface $reader,
		private readonly ?MandatedCaseReaderInterface $mandatedCases = null,
	) {
	}//end __construct()

	/**
	 * Prove the object is the subject's, in a collection that declares `$key`.
	 *
	 * The subject's session, the collection being one of the subject's own,
	 * its minTrust, the declaration and the scoped read of the object, in that
	 * order; a foreign or absent id is one 404 and the provider is never asked.
	 *
	 * @param IRequest $request  The request, for its bearer and its `mandate` and `collection`.
	 * @param string $register The register of the collection.
	 * @param string $schema   The schema of the collection.
	 * @param string $id       The object id.
	 * @param string $key      `timeline`, `steps`, `messages`, `appointments` or `itemList`.
	 *
	 * @return JSONResponse|array{app: string, declared: array<string, mixed>} The refusal, or the proven match.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-must-be-able-to-declare-an-item-list-read-from-its-app-req-myd-001
	 * @spec openspec/changes/archive/2026-11-29-mandated-case-opens-on-its-record-page/specs/portal-my-cases/spec.md#requirement-a-case-read-under-a-mandate-opens-on-its-record-page
	 */
	public function prove(IRequest $request, string $register, string $schema, string $id, string $key): JSONResponse|array {
		$subject = $this->session->resolveFromBearer($request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		$proven = $this->provenDeclaration(request: $request, subject: $subject, register: $register, schema: $schema, key: $key);
		if ($proven instanceof JSONResponse) {
			return $proven;
		}

		$match      = $proven['match'];
		$declared   = $proven['declared'];
		$collection = $match['collection'];

		$owned = $this->reader->readObject(
			register: $register,
			schema: $schema,
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)($subject['subjectRef'] ?? ''),
			id: $id,
			organisation: (string)($subject['organisation'] ?? ''),
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $match['app'],
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null)
		);
		// A case the person sees under the mandate they name is read by the
		// same reader that lists it on "My cases" (cases-my-cases-page
		// REQ-CMC-004), so this never opens a case the list would not show.
		if ($owned === null) {
			$owned = $this->mandatedCase(request: $request, subject: $subject, register: $register, schema: $schema, id: $id);
		}

		// Not the subject's OR does not exist: one 404, no oracle, and the
		// provider is never asked about it.
		if ($owned === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return ['app' => $match['app'], 'declared' => $declared];
	}//end prove()

	/**
	 * The subject's trusted collection and its `$key` declaration, or the
	 * 403 or 404 refusal.
	 *
	 * @param IRequest             $request  The request.
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $register The register of the collection.
	 * @param string               $schema   The schema of the collection.
	 * @param string               $key      `timeline`, `steps`, `messages` or `itemList`.
	 *
	 * @return JSONResponse|array{match: array{collection: array<string, mixed>, app: string}, declared: array<string, mixed>}
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-must-be-able-to-declare-an-item-list-read-from-its-app-req-myd-001
	 */
	private function provenDeclaration(IRequest $request, array $subject, string $register, string $schema, string $key): JSONResponse|array {
		$match = $this->trustedCollection(request: $request, subject: $subject, register: $register, schema: $schema);
		if ($match === null) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$declared = $this->declaredProvider(collection: $match['collection'], key: $key);
		if ($declared === null) {
			return new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
		}

		return ['match' => $match, 'declared' => $declared];
	}//end provenDeclaration()

	/**
	 * The subject's own collection for a register and schema, or null when
	 * there is none or the subject's trust is below its minTrust.
	 *
	 * @param IRequest             $request  The request.
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $register The requested register.
	 * @param string               $schema   The requested schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-must-be-able-to-declare-an-item-list-read-from-its-app-req-myd-001
	 */
	private function trustedCollection(IRequest $request, array $subject, string $register, string $schema): array|null {
		$match = $this->authorisedCollection(request: $request, subject: $subject, register: $register, schema: $schema);
		if ($match === null || (new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($match['collection']['minTrust'] ?? null)) === false) {
			return null;
		}

		return $match;
	}//end trustedCollection()

	/**
	 * The collection's `$key` declaration, or null when it names no provider.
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
	 * The case the subject sees under the mandate the request names, if any.
	 *
	 * @param IRequest             $request  The request.
	 * @param array<string, mixed> $subject  The resolved subject.
	 * @param string               $register The requested register.
	 * @param string               $schema   The requested schema.
	 * @param string               $id       The object id.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-11-29-mandated-case-opens-on-its-record-page/specs/portal-my-cases/spec.md#requirement-a-case-read-under-a-mandate-opens-on-its-record-page
	 */
	private function mandatedCase(IRequest $request, array $subject, string $register, string $schema, string $id): array|null {
		return $this->mandatedCases?->read(
			subject: $subject,
			mandateId: (string)$request->getParam('mandate', ''),
			register: $register,
			schema: $schema,
			id: $id
		);
	}//end mandatedCase()

	/**
	 * The subject's own collection for a register and schema, with its app.
	 *
	 * The same match `contribution#object` makes, honouring `?collection=`
	 * when two collections share a register and schema.
	 *
	 * @param IRequest             $request  The request.
	 * @param array<string, mixed> $subject The resolved subject.
	 * @param string $register The requested register.
	 * @param string $schema The requested schema.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 */
	private function authorisedCollection(IRequest $request, array $subject, string $register, string $schema): ?array {
		return (new SubjectCollectionFinder(registry: $this->registry))->find(
			subject: $subject,
			requested: ['register' => $register, 'schema' => $schema, 'collection' => (string)$request->getParam('collection', '')]
		);
	}//end authorisedCollection()
}//end class
