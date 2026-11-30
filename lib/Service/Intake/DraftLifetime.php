<?php

/**
 * Portaliq Draft Lifetime
 *
 * Until when a saved form is kept, from the destination's own rule: a draft
 * is the destination object in status `draft`, and OpenRegister removes it
 * once its schema's `draftLifetimeDays` have passed since the last save
 * (30 when the schema says nothing, never when it keeps drafts). Portaliq
 * names that date to the resident; it never sets one of its own.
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
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use OCA\Portaliq\Service\PortalSchemaReader;
use OCP\AppFramework\Utility\ITimeFactory;
use Throwable;

/**
 * The saved-at and kept-until dates of a draft.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
class DraftLifetime {

	/**
	 * How long a draft is kept when its destination schema says nothing:
	 * OpenRegister's DraftStatusPolicy::DEFAULT_LIFETIME_DAYS.
	 */
	private const DEFAULT_LIFETIME_DAYS = 30;

	/**
	 * Constructor.
	 *
	 * @param PortalSchemaReader $schemas Reads the destination's draft lifetime.
	 * @param ITimeFactory       $time    The moment of a save.
	 */
	public function __construct(
		private readonly PortalSchemaReader $schemas,
		private readonly ITimeFactory $time,
	) {
	}//end __construct()

	/**
	 * The dates of a draft saved at this moment, or at the time OpenRegister wrote.
	 *
	 * @param array<string, mixed> $binding The form binding, whose destination keeps the draft.
	 * @param mixed                $savedAt When OpenRegister last saved it; anything but a date means now.
	 *
	 * @return array{savedAt: string, keptUntil: string|null} The saved moment (ISO 8601) and the last day kept (`Y-m-d`).
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function datesOf(array $binding, mixed $savedAt = null): array {
		$saved = $this->dateOf(value: $savedAt) ?? $this->time->now();

		return [
			'savedAt' => $saved->format(DateTimeInterface::ATOM),
			'keptUntil' => $this->keptUntil(binding: $binding, savedAt: $saved),
		];
	}//end datesOf()

	/**
	 * Until when a draft saved at this moment is kept: the destination schema's
	 * `draftLifetimeDays` (30 when it says nothing), or null when it keeps drafts.
	 *
	 * @param array<string, mixed> $binding The form binding.
	 * @param DateTimeImmutable    $savedAt When the draft was last saved.
	 *
	 * @return string|null The date, `Y-m-d`.
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function keptUntil(array $binding, DateTimeImmutable $savedAt): ?string {
		$slug   = (string)(((array)($binding['destination'] ?? []))['schema'] ?? '');
		$schema = $this->schemas->readSchema(slug: $slug) ?? [];
		$days   = (((array)($schema['configuration'] ?? []))['draftLifetimeDays'] ?? null);
		if ($days === null) {
			$days = self::DEFAULT_LIFETIME_DAYS;
		}

		if (is_int($days) === false || $days < 1) {
			return null;
		}

		return $savedAt->add(new DateInterval(duration: 'P' . $days . 'D'))->format(format: 'Y-m-d');
	}//end keptUntil()

	/**
	 * A date OpenRegister wrote, or null.
	 *
	 * @param mixed $value The value.
	 *
	 * @return DateTimeImmutable|null
	 */
	private function dateOf(mixed $value): ?DateTimeImmutable {
		if (is_string($value) === false || trim($value) === '') {
			return null;
		}

		try {
			return new DateTimeImmutable(datetime: $value);
		} catch (Throwable) {
			return null;
		}
	}//end dateOf()
}//end class
