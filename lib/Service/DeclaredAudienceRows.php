<?php

/**
 * Declared Audience Rows
 *
 * The one read behind every audience a school app declares in its
 * contribution (`guardianAudience` for the parent audience, `learnerAudience`
 * for the student audience): which contributions declare it, and the
 * subject's own rows of one collection such a declaration names.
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

use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads the contributions that declare an audience and the subject's rows of
 * the collections they name.
 *
 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
 */
class DeclaredAudienceRows {

	/**
	 * Constructor.
	 *
	 * @param PortalContributionRegistryInterface $registry The contributions per audience.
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
	 * The contributions for a subject in one audience that declare a key.
	 * The lookup only decides which rows a signed-in subject matches; it
	 * never returns them to her, and the endpoints check her own session.
	 *
	 * @param array{subjectRef: string, audience: string, trust: string} $subject The subject, her audience and the trust to read at.
	 * @param string                                                     $key     The declaration key (`guardianAudience`, `learnerAudience`).
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
	 */
	public function declaring(array $subject, string $key): array {
		try {
			$aggregate = $this->registry->aggregateFor(subject: $subject + ['organisation' => '']);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: ' . $key . ' lookup failed', ['reason' => $e->getMessage()]);
			return [];
		}

		return array_values(
			array_filter(
				(array)($aggregate['contributions'] ?? []),
				static fn ($contribution): bool => is_array($contribution[$key] ?? null) === true
			)
		);
	}//end declaring()

	/**
	 * The subject's rows of one collection of the contribution, unprojected.
	 *
	 * @param array<string, mixed>                       $contribution The contribution.
	 * @param string                                     $collectionId The collection id.
	 * @param array{subjectRef: string, audience: string} $subject     The subject and her audience.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-11-29-event-sign-up-by-a-pupil-with-seats/specs/portaliq-cms/spec.md#requirement-a-pupils-own-school-and-groups-decide-which-events-reach-her
	 */
	public function rows(array $contribution, string $collectionId, array $subject): array {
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
				subjectRef: $subject['subjectRef'],
				organisation: '',
				limit: 200,
				scopeClaim: (string)($collection['scopeClaim'] ?? ''),
				contributingApp: (string)($contribution['app'] ?? ''),
				via: ($collection['via'] ?? null),
				audience: $subject['audience'],
				fields: null,
				filter: (array)($collection['filter'] ?? [])
			);
		}

		return [];
	}//end rows()
}//end class
