<?php

/**
 * Portaliq Portal Field Projector
 *
 * The declared-`fields` projection primitive (field-projection change), split
 * out of PortalObjectReader so the READ boundary (scope resolution, per-row
 * ownership verification, the one-hop join) and the SHAPING boundary (what a
 * verified row shows) are separate collaborators.
 *
 * SECURITY: projection runs AFTER per-row verification and never decides which
 * rows return, only what a returned row shows. A malformed declaration fails
 * closed NARROW (identifiers only), never open to the full row (ADR-005) —
 * failing open would leak exactly the staff-only fields the contributor tried
 * to hide.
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
 * @spec openspec/changes/archive/2026-09-07-field-projection/tasks.md#T1
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Contribution\ContributionLanguage;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Projects verified rows down to a declared `fields` whitelist, fail-closed.
 *
 * @spec openspec/changes/archive/2026-09-07-field-projection/tasks.md#T1
 */
class PortalFieldProjector {
	/**
	 * The row field in which an app hands the words of other fields in other
	 * languages: `{"en": {"statusPublicLabel": "In progress"}}`.
	 *
	 * @var string
	 */
	public const TRANSLATIONS_FIELD = 'portalTranslations';

	/**
	 * The envelope members a declaration may name one by one as `@self.<member>`.
	 *
	 * @var list<string>
	 */
	private const ENVELOPE_MOMENTS = ['updated', 'created'];

	/**
	 * The reader's language, once worked out for this request; null until then.
	 *
	 * @var string|null
	 */
	private ?string $readerLanguage = null;

	/**
	 * Constructor.
	 *
	 * @param LoggerInterface           $logger   The logger.
	 * @param ContributionLanguage|null $language The reader's language; none leaves every row in the words it carries.
	 */
	public function __construct(
		private readonly LoggerInterface $logger,
		private readonly ?ContributionLanguage $language = null,
	) {
	}//end __construct()

	/**
	 * Project every verified row down to the declared fields whitelist.
	 *
	 * `$fields === null` means "no projection declared" — rows pass through
	 * whole (backward compatible). Anything else is handed to projectRow()
	 * per row, including malformed declarations (which fail closed there).
	 *
	 * @param array<int, array<string, mixed>> $rows The verified rows.
	 * @param mixed $fields The raw `fields` declaration.
	 *
	 * @return array<int, array<string, mixed>> The projected rows.
	 *
	 * @spec openspec/changes/archive/2026-09-07-field-projection/tasks.md#T1
	 */
	public function projectRows(array $rows, mixed $fields): array {
		if ($fields === null) {
			return $rows;
		}

		$projected = [];
		foreach ($rows as $row) {
			$projected[] = $this->projectRow(row: $row, fields: $fields);
		}

		return $projected;
	}//end projectRows()

	/**
	 * Project a single verified row down to the declared fields whitelist.
	 *
	 * THE single-row projection primitive, so any single-object/detail read
	 * applies identical semantics by calling it before returning. Semantics
	 * (field-projection change):
	 *
	 * - `$fields === null` → the row passes through whole (no declaration).
	 * - Pure whitelist: only declared property names that exist as TOP-LEVEL
	 *   row keys are kept; unknown declared names are simply absent (a stale
	 *   manifest never becomes an error). No dot-path interpretation.
	 * - The row identifier(s) are NEVER stripped: flat `id`/`uuid` survive
	 *   when present, and an `@self` envelope reduces to only its `id`/`uuid`
	 *   members (declare `"@self"` explicitly to keep the full envelope) —
	 *   detail links keep working while envelope metadata stays suppressed.
	 * - A malformed declaration (non-array, or non-string entries) projects
	 *   to identifiers-only: a declared projection intent fails closed
	 *   NARROW, never open to the full row (ADR-005).
	 * - `scopeField` values are not auto-included; declare them if wanted.
	 *
	 * @param array<string, mixed> $row The verified, normalised row.
	 * @param mixed $fields The raw `fields` declaration.
	 *
	 * @return array<string, mixed> The projected row.
	 *
	 * @spec openspec/changes/archive/2026-09-07-field-projection/tasks.md#T1
	 */
	public function projectRow(array $row, mixed $fields): array {
		if ($fields === null) {
			return $this->inReaderLanguage(row: $row);
		}

		$whitelist = $this->fieldWhitelist(fields: $fields);
		$projected = $this->preserveIdentifiers(row: $row, projected: $this->picked(row: $row, whitelist: $whitelist));
		$moments   = $this->envelopeMoments(row: $row, whitelist: $whitelist);
		if ($moments !== []) {
			$projected['@self'] = array_merge(($projected['@self'] ?? []), $moments);
		}

		return $this->inReaderLanguage(row: $projected);
	}//end projectRow()

	/**
	 * The declared fields the row holds as top-level keys, in declared order.
	 *
	 * @param array<string, mixed> $row       The verified row.
	 * @param array<int, string>   $whitelist The declared field names.
	 *
	 * @return array<string, mixed> The picked fields.
	 *
	 * @spec openspec/changes/archive/2026-09-07-field-projection/tasks.md#T1
	 */
	private function picked(array $row, array $whitelist): array {
		$picked = [];
		foreach ($whitelist as $field) {
			if (array_key_exists($field, $row) === true) {
				$picked[$field] = $row[$field];
			}
		}

		return $picked;
	}//end picked()

	/**
	 * The envelope moments a declaration names one by one (`@self.updated`,
	 * `@self.created`): a client table shows when a record last changed
	 * (board conduction/PtTickets "Laatste update") without the rest of the
	 * envelope (owner, organisation, register) leaving the server. Only these
	 * two members can be named; any other `@self.<member>` stays out.
	 *
	 * @param array<string, mixed> $row       The original verified row.
	 * @param array<int, string>   $whitelist The declared field names.
	 *
	 * @return array<string, mixed> The named moments the row's envelope holds.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed
	 */
	private function envelopeMoments(array $row, array $whitelist): array {
		$self = ($row['@self'] ?? null);
		if (is_array($self) === false || in_array('@self', $whitelist, true) === true) {
			return [];
		}

		$named = array_filter(
			self::ENVELOPE_MOMENTS,
			fn (string $member): bool => in_array('@self.'.$member, $whitelist, true) === true
		);

		return array_intersect_key($self, array_flip($named));
	}//end envelopeMoments()

	/**
	 * The row in the reader's language: a field the row shows takes its words
	 * from the row's own `portalTranslations` for that language, when the app
	 * wrote them there. A case app keeps one language in a field (the status
	 * label, the term note) and the others beside it, so a resident reading the
	 * portal in English reads "In progress" and not "In behandeling".
	 *
	 * Only fields the row already shows are replaced, with non-empty text, so
	 * a translation never brings back a field the projection left out, nor an
	 * identifier. The translations themselves never reach the page.
	 *
	 * @param array<string, mixed> $row The projected row.
	 *
	 * @return array<string, mixed> The row, read in the reader's language.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-reads-in-the-readers-language
	 */
	public function inReaderLanguage(array $row): array {
		if (array_key_exists(self::TRANSLATIONS_FIELD, $row) === false) {
			return $row;
		}

		$translations = $row[self::TRANSLATIONS_FIELD];
		unset($row[self::TRANSLATIONS_FIELD]);
		$words = $this->wordsIn(translations: $translations, language: $this->readerLanguage());
		foreach ($words as $field => $text) {
			if (is_string($field) === false || in_array($field, ['id', 'uuid', '@self'], true) === true
				|| array_key_exists($field, $row) === false || is_string($text) === false || trim($text) === ''
			) {
				continue;
			}

			$row[$field] = trim($text);
		}

		return $row;
	}//end inReaderLanguage()

	/**
	 * The words of one language from a row's translations: the language
	 * itself (`en_GB`), else its base (`en`), else none.
	 *
	 * @param mixed  $translations The row's `portalTranslations`.
	 * @param string $language     The reader's language, '' for none.
	 *
	 * @return array<mixed, mixed> The field => text map, or [].
	 */
	private function wordsIn(mixed $translations, string $language): array {
		if (is_array($translations) === false || $language === '') {
			return [];
		}

		$base = strtolower(explode('_', str_replace('-', '_', $language))[0]);
		foreach ([$language, $base] as $code) {
			if (is_array(($translations[$code] ?? null)) === true) {
				return $translations[$code];
			}
		}

		return [];
	}//end wordsIn()

	/**
	 * The reader's language for this request, worked out once.
	 *
	 * @return string The language code, or '' when none is known.
	 */
	private function readerLanguage(): string {
		if ($this->readerLanguage !== null) {
			return $this->readerLanguage;
		}

		$this->readerLanguage = '';
		if ($this->language !== null) {
			try {
				$this->readerLanguage = $this->language->languageFor();
			} catch (Throwable $e) {
				$this->logger->debug('Portaliq: the reader language could not be worked out, rows keep their own words: ' . $e->getMessage());
			}
		}

		return $this->readerLanguage;
	}//end readerLanguage()

	/**
	 * Re-attach the row identifier(s) a projection must never strip (detail
	 * links depend on them): flat `id`/`uuid` pass through, and an `@self`
	 * envelope — unless explicitly declared — reduces to its `id`/`uuid`
	 * members only, so envelope metadata stays suppressed.
	 *
	 * @param array<string, mixed> $row The original verified row.
	 * @param array<string, mixed> $projected The whitelisted projection so far.
	 *
	 * @return array<string, mixed> The projection with identifiers preserved.
	 *
	 * @spec openspec/changes/archive/2026-09-07-field-projection/tasks.md#T1
	 */
	private function preserveIdentifiers(array $row, array $projected): array {
		$projected += $this->identifiersOf(values: $row);
		if (array_key_exists('@self', $projected) === true || is_array(($row['@self'] ?? null)) === false) {
			return $projected;
		}

		$self = $this->identifiersOf(values: $row['@self']);
		if (count($self) > 0) {
			$projected['@self'] = $self;
		}

		return $projected;
	}//end preserveIdentifiers()

	/**
	 * The `id` and `uuid` members a map carries, in that order.
	 *
	 * @param array<string, mixed> $values The map.
	 *
	 * @return array<string, mixed>
	 */
	private function identifiersOf(array $values): array {
		$ids = [];
		foreach (['id', 'uuid'] as $idKey) {
			if (array_key_exists($idKey, $values) === true) {
				$ids[$idKey] = $values[$idKey];
			}
		}

		return $ids;
	}//end identifiersOf()

	/**
	 * Normalise a raw `fields` declaration to a list of usable property
	 * names: only non-empty strings survive. A malformed declaration (not an
	 * array at all) yields the empty whitelist — identifiers-only downstream.
	 *
	 * @param mixed $fields The raw `fields` declaration.
	 *
	 * @return array<int, string>
	 */
	private function fieldWhitelist(mixed $fields): array {
		$whitelist = [];
		if (is_array($fields) === true) {
			foreach ($fields as $field) {
				if (is_string($field) === true && $field !== '') {
					$whitelist[] = $field;
				}
			}
		}

		if (count($whitelist) === 0) {
			$this->logger->debug('Portaliq: fields declaration yielded an empty whitelist — projecting to identifiers only');
		}

		return $whitelist;
	}//end fieldWhitelist()
}//end class
