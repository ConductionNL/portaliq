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
 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Resolves a pupil's audience from the school app's own collections.
 *
 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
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
	 * @param DeclaredAudienceRows $declared The contributions that declare an audience, and their rows.
	 */
	public function __construct(
		private readonly DeclaredAudienceRows $declared,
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
	 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
	 */
	public function resolveAudience(string $subjectRef): ?array {
		$schools = [];
		$groups  = [];
		foreach ($this->declaringFor(subjectRef: $subjectRef) as $contribution) {
			$declaration = $contribution['learnerAudience'];
			$school      = (array)($declaration['school'] ?? []);
			$group       = (array)($declaration['groups'] ?? []);
			$schools     = array_merge($schools, $this->values(contribution: $contribution, source: $school, subjectRef: $subjectRef));
			$groups      = array_merge($groups, $this->values(contribution: $contribution, source: $group, subjectRef: $subjectRef));
		}

		if ($schools === [] && $groups === []) {
			return null;
		}

		// The first school found is hers; groups come from every declaring contribution.
		return ['schoolRef' => ($schools[0] ?? ''), 'groupRefs' => array_values(array_unique($groups)), 'childRefs' => [], 'photoConsent' => []];
	}//end resolveAudience()

	/**
	 * The student-audience contributions that declare a `learnerAudience`;
	 * none for an empty subject.
	 *
	 * @param string $subjectRef The pupil's own subjectRef.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function declaringFor(string $subjectRef): array {
		if ($subjectRef === '') {
			return [];
		}

		return $this->declared->declaring(
			subject: ['subjectRef' => $subjectRef, 'audience' => self::AUDIENCE, 'trust' => self::LOOKUP_TRUST],
			key: 'learnerAudience'
		);
	}//end declaringFor()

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
		$subject = ['subjectRef' => $subjectRef, 'audience' => self::AUDIENCE];
		foreach ($this->declared->rows(contribution: $contribution, collectionId: (string)($source['collection'] ?? ''), subject: $subject) as $row) {
			if (is_string($row[$field] ?? null) === true && $row[$field] !== '') {
				$values[] = $row[$field];
			}
		}

		return $values;
	}//end values()
}//end class
