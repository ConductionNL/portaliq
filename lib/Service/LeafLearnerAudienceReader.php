<?php

/**
 * Leaf Learner Audience Reader
 *
 * Resolves a signed-in pupil's own audience (her school and her groups) from
 * the collections the school app declares in its student contribution under
 * `learnerAudience`, so school and group events reach the pupil herself and
 * not only her guardians.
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
 * @spec openspec/changes/event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Resolves a pupil's audience from the school app's own collections.
 *
 * @spec openspec/changes/event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
 */
class LeafLearnerAudienceReader {

	/**
	 * The audience a pupil signs in as.
	 */
	private const AUDIENCE = 'student';

	/**
	 * The trust level the lookup reads at. It only decides which events a
	 * signed-in pupil matches; it never returns the rows it reads, and the
	 * event endpoints check the pupil's own session.
	 */
	private const LOOKUP_TRUST = 'low';

	/**
	 * Constructor.
	 *
	 * @param PortalContributionRegistryInterface $registry The contributions for the student audience.
	 * @param ScopedCollectionReaderInterface     $reader   The subject-scoped collection reader.
	 * @param LoggerInterface                     $logger   The logger.
	 */
	public function __construct(
		private readonly PortalContributionRegistryInterface $registry,
		private readonly ScopedCollectionReaderInterface $reader,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The pupil's audience from every student contribution that declares a
	 * `learnerAudience`, or null when none does or nothing resolves. A pupil
	 * targets no children of her own, so `childRefs` stays empty and an
	 * event meant for one child's guardians does not reach the pupil.
	 *
	 * @param string $subjectRef The pupil's own subjectRef.
	 *
	 * @return array<string, mixed>|null The audience (schoolRef, groupRefs, childRefs empty, photoConsent empty), or null.
	 *
	 * @spec openspec/changes/event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
	 */
	public function resolveAudience(string $subjectRef): ?array {
		if ($subjectRef === '') {
			return null;
		}

		$audience = ['schoolRef' => '', 'groupRefs' => [], 'childRefs' => [], 'photoConsent' => []];
		foreach ($this->declaringContributions(subjectRef: $subjectRef) as $contribution) {
			$audience = $this->merge(audience: $audience, contribution: $contribution, subjectRef: $subjectRef);
		}

		if ($audience['schoolRef'] === '' && $audience['groupRefs'] === []) {
			return null;
		}

		$audience['groupRefs'] = array_values(array_unique($audience['groupRefs']));

		return $audience;
	}//end resolveAudience()

	/**
	 * The student-audience contributions that declare a `learnerAudience`.
	 *
	 * @param string $subjectRef The pupil's own subjectRef.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function declaringContributions(string $subjectRef): array {
		$subject = ['subjectRef' => $subjectRef, 'audience' => self::AUDIENCE, 'organisation' => '', 'trust' => self::LOOKUP_TRUST];
		try {
			$aggregate = $this->registry->aggregateFor(subject: $subject);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: learner audience lookup failed', ['reason' => $e->getMessage()]);
			return [];
		}

		return array_values(
			array_filter(
				(array)($aggregate['contributions'] ?? []),
				static fn ($contribution): bool => is_array($contribution['learnerAudience'] ?? null) === true
			)
		);
	}//end declaringContributions()

	/**
	 * Add one contribution's school and groups to the audience. The first
	 * school found wins; groups are collected from every declaring
	 * contribution.
	 *
	 * @param array<string, mixed> $audience     The audience so far.
	 * @param array<string, mixed> $contribution The declaring contribution.
	 * @param string               $subjectRef   The pupil's own subjectRef.
	 *
	 * @return array<string, mixed> The audience with this contribution added.
	 */
	private function merge(array $audience, array $contribution, string $subjectRef): array {
		$declaration = $contribution['learnerAudience'];

		$school = (array)($declaration['school'] ?? []);
		if ($audience['schoolRef'] === '') {
			$audience['schoolRef'] = ($this->values(contribution: $contribution, source: $school, subjectRef: $subjectRef)[0] ?? '');
		}

		$groups = (array)($declaration['groups'] ?? []);
		$audience['groupRefs'] = array_merge(
			$audience['groupRefs'],
			$this->values(contribution: $contribution, source: $groups, subjectRef: $subjectRef)
		);

		return $audience;
	}//end merge()

	/**
	 * The non-empty string values of one field across the pupil's rows of
	 * one declared collection.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param array<string, mixed> $source       `{collection, field}`.
	 * @param string               $subjectRef   The pupil's own subjectRef.
	 *
	 * @return array<int, string>
	 */
	private function values(array $contribution, array $source, string $subjectRef): array {
		$field = (string)($source['field'] ?? '');
		if ($field === '') {
			return [];
		}

		$values = [];
		foreach ($this->rows(contribution: $contribution, collectionId: (string)($source['collection'] ?? ''), subjectRef: $subjectRef) as $row) {
			if (is_string($row[$field] ?? null) === true && $row[$field] !== '') {
				$values[] = $row[$field];
			}
		}

		return $values;
	}//end values()

	/**
	 * The pupil's rows of one declared collection, unprojected.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param string               $collectionId The collection id.
	 * @param string               $subjectRef   The pupil's own subjectRef.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function rows(array $contribution, string $collectionId, string $subjectRef): array {
		if ($collectionId === '') {
			return [];
		}

		foreach ((array)($contribution['collections'] ?? []) as $collection) {
			if (($collection['id'] ?? null) !== $collectionId) {
				continue;
			}

			return $this->reader->readCollection(
				register: (string)($collection['register'] ?? ''),
				schema: (string)($collection['schema'] ?? ''),
				scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
				subjectRef: $subjectRef,
				organisation: '',
				limit: 200,
				scopeClaim: (string)($collection['scopeClaim'] ?? ''),
				contributingApp: (string)($contribution['app'] ?? ''),
				via: ($collection['via'] ?? null),
				audience: self::AUDIENCE,
				fields: null,
				filter: (array)($collection['filter'] ?? [])
			);
		}

		return [];
	}//end rows()
}//end class
