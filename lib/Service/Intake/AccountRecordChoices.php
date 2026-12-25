<?php

/**
 * Portaliq Account Record Choices (choices-from-the-accounts-own-records)
 *
 * A choice field may offer the signed-in account's own records: a field whose
 * `options.collection` names a collection an app contributes to the portal
 * gets the rows that collection shows this account as its options, read on
 * the server through the same scoped read as the collection's own page. The
 * value is the row's id; the label, the second line and a small status badge
 * come from the field's templates. Without a session, or when the collection
 * shows the account nothing, the field offers nothing and so takes nothing.
 *
 * @category Intake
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
 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use DateTimeImmutable;
use DateTimeZone;
use OCA\Portaliq\Contribution\ContributionLanguage;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use OCP\IL10N;
use OCP\L10N\IFactory;
use Throwable;

/**
 * Fills the options of a field that names a contributed collection.
 *
 * Nothing here names an app or a procedure: the collection, the templates and
 * the badge words are the published form's configuration.
 *
 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
 */
class AccountRecordChoices {
	/**
	 * The most rows one field offers.
	 */
	private const LIMIT = 50;

	/**
	 * Constructor.
	 *
	 * @param PortalContributionRegistryInterface $registry The contributions the subject may see.
	 * @param ScopedCollectionReaderInterface     $reader   Reads a collection scoped to the subject.
	 * @param IL10N                               $l10n     Writes a date when the portal's language is unknown.
	 * @param IFactory|null                       $factory  Gives the date words in the portal's language.
	 * @param ContributionLanguage|null           $language The language the portal speaks to this visitor.
	 */
	public function __construct(
		private readonly PortalContributionRegistryInterface $registry,
		private readonly ScopedCollectionReaderInterface $reader,
		private IL10N $l10n,
		private readonly ?IFactory $factory = null,
		private readonly ?ContributionLanguage $language = null,
	) {
	}//end __construct()

	/**
	 * The rendered form with every account-record field's options filled.
	 *
	 * @param array<string, mixed>      $render  The rendered form, with its `fields`.
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public function filled(array $render, ?array $subject): array {
		$fields = ($render['fields'] ?? null);
		if (is_array($fields) === false) {
			return $render;
		}

		$this->speakThePortalsLanguage(subject: (array)$subject);

		$render['fields'] = $this->withFieldOptions(fields: $fields, subject: $subject);

		return $render;
	}//end filled()

	/**
	 * The fields with every account-record field's options filled.
	 *
	 * @param array<int|string, mixed>  $fields  The rendered form's fields.
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 *
	 * @return array<int|string, mixed>
	 */
	private function withFieldOptions(array $fields, ?array $subject): array {
		foreach ($fields as $index => $field) {
			if (is_array($field) === true && self::sourceOf(field: $field) !== null) {
				$fields[$index] = $this->withOptions(field: $field, subject: $subject);
			}
		}

		return $fields;
	}//end withFieldOptions()

	/**
	 * Write dates in the language the portal speaks to this visitor (the
	 * site's chosen language), not the instance's or a Nextcloud user's.
	 *
	 * @param array<string, mixed> $subject The signed-in subject, or [].
	 *
	 * @return void
	 */
	private function speakThePortalsLanguage(array $subject): void {
		if ($this->factory === null || $this->language === null) {
			return;
		}

		$language = $this->language->languageFor(subject: $subject);
		if ($language !== '') {
			$this->l10n = $this->factory->get('portaliq', $language);
		}
	}//end speakThePortalsLanguage()

	/**
	 * The field's `options` when it names a collection, else null.
	 *
	 * @param array<string, mixed> $field The field.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public static function sourceOf(array $field): ?array {
		$options = ($field['options'] ?? null);
		if (is_array($options) === false || is_string($options['collection'] ?? null) === false || trim($options['collection']) === '') {
			return null;
		}

		return $options;
	}//end sourceOf()

	/**
	 * One field with the account's rows as its options; none closes it.
	 *
	 * @param array<string, mixed>      $field   The field.
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 *
	 * @return array<string, mixed>
	 */
	private function withOptions(array $field, ?array $subject): array {
		$source  = (array)self::sourceOf(field: $field);
		$options = [];
		foreach ($this->rows(source: $source, subject: $subject) as $row) {
			$option = $this->option(row: $row, source: $source);
			if ($option !== null) {
				$options[] = $option;
			}
		}

		$field['options'] = $options;
		if ($options === []) {
			// Offers nothing, so the validator takes nothing (as an empty reference list).
			$field['referenceListEmpty'] = true;
		}

		return $field;
	}//end withOptions()

	/**
	 * The rows the named collection shows this subject, or none.
	 *
	 * @param array<string, mixed>      $source  The field's options declaration.
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function rows(array $source, ?array $subject): array {
		if (self::hasSubjectRef(subject: $subject) === false) {
			return [];
		}

		$match = $this->collection(subject: $subject, app: trim((string)($source['app'] ?? '')), id: trim((string)$source['collection']));
		if ($match === null) {
			return [];
		}

		try {
			return $this->read(match: $match, subject: $subject);
		} catch (Throwable) {
			return [];
		}
	}//end rows()

	/**
	 * Whether there is a signed-in subject that names a subject reference.
	 *
	 * @param array<string, mixed>|null $subject The signed-in subject, or null.
	 *
	 * @return bool
	 *
	 * @psalm-assert-if-true array<string, mixed> $subject
	 */
	private static function hasSubjectRef(?array $subject): bool {
		return $subject !== null && trim((string)($subject['subjectRef'] ?? '')) !== '';
	}//end hasSubjectRef()

	/**
	 * Read the matched collection's rows for the subject.
	 *
	 * @param array<string, mixed> $match   The matched collection and its app.
	 * @param array<string, mixed> $subject The signed-in subject.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function read(array $match, array $subject): array {
		$collection = $match['collection'];

		return $this->reader->readCollection(
			register: (string)($collection['register'] ?? ''),
			schema: (string)($collection['schema'] ?? ''),
			scopeField: (string)($collection['scopeField'] ?? 'subjectRef'),
			subjectRef: (string)$subject['subjectRef'],
			organisation: (string)($subject['organisation'] ?? ''),
			limit: self::LIMIT,
			scopeClaim: (string)($collection['scopeClaim'] ?? ''),
			contributingApp: $match['app'],
			via: ($collection['via'] ?? null),
			audience: (string)($subject['audience'] ?? ''),
			fields: ($collection['fields'] ?? null),
			filter: (array)($collection['filter'] ?? [])
		);
	}//end read()

	/**
	 * The subject's own collection with this id, from this app when one is named.
	 *
	 * A collection that is anonymous, or asks a higher trust than the session
	 * has, offers nothing: the field shows only the account's own rows.
	 *
	 * @param array<string, mixed> $subject The subject.
	 * @param string               $app     The contributing app, or '' for any.
	 * @param string               $id      The collection id.
	 *
	 * @return array{collection: array<string, mixed>, app: string}|null
	 */
	private function collection(array $subject, string $app, string $id): ?array {
		foreach (($this->registry->aggregateFor($subject)['contributions'] ?? []) as $contribution) {
			$from = (string)($contribution['app'] ?? '');
			if ($this->isFrom(from: $from, app: $app) === false) {
				continue;
			}

			$collection = $this->offered(contribution: $contribution, id: $id);
			if ($collection === null) {
				continue;
			}

			if ((new SessionTrust())->trustSatisfies(($subject['trust'] ?? ''), ($collection['minTrust'] ?? null)) === false) {
				return null;
			}

			return ['collection' => $collection, 'app' => $from];
		}

		return null;
	}//end collection()

	/**
	 * Whether a contribution of this app counts: any app does when none is named.
	 *
	 * @param string $from The contribution's app.
	 * @param string $app  The app asked for, or '' for any.
	 *
	 * @return bool
	 */
	private function isFrom(string $from, string $app): bool {
		return $app === '' || $from === $app;
	}//end isFrom()

	/**
	 * The contribution's non-anonymous collection with this id, or null.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 * @param string               $id           The collection id.
	 *
	 * @return array<string, mixed>|null
	 */
	private function offered(array $contribution, string $id): ?array {
		foreach ((array)($contribution['collections'] ?? []) as $collection) {
			if (self::isOffered(collection: $collection, id: $id) === true) {
				return $collection;
			}
		}

		return null;
	}//end offered()

	/**
	 * Whether a declared collection is the non-anonymous one with this id.
	 *
	 * @param mixed  $collection The declared collection.
	 * @param string $id         The collection id.
	 *
	 * @return bool
	 *
	 * @psalm-assert-if-true array<string, mixed> $collection
	 */
	private static function isOffered(mixed $collection, string $id): bool {
		return is_array($collection) === true && ($collection['id'] ?? '') === $id && ($collection['anonymous'] ?? false) !== true;
	}//end isOffered()

	/**
	 * One row as an option, or null when it has no id.
	 *
	 * @param array<string, mixed> $row    The row.
	 * @param array<string, mixed> $source The field's options declaration.
	 *
	 * @return array{value: string, label: string, description: string, badge?: string, badgeTone?: string}|null
	 */
	private function option(array $row, array $source): ?array {
		$id = self::idOf(row: $row);
		if ($id === '') {
			return null;
		}

		$badges = new RecordChoiceBadge();
		$state  = $badges->state(row: $row, source: $source);

		$option = [
			'value' => $id,
			'label' => $this->labelOf(row: $row, source: $source),
			'description' => $this->filledIn(template: $badges->descriptionTemplate(source: $source, state: $state), row: $row),
		];

		return $badges->withBadge(option: $option, source: $source, state: $state);
	}//end option()

	/**
	 * A row's id, from `id`, `uuid` or `@self.id`, or '' when it has none.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string
	 */
	private static function idOf(array $row): string {
		return (string)($row['id'] ?? $row['uuid'] ?? ($row['@self']['id'] ?? ''));
	}//end idOf()

	/**
	 * A row's option label: the field's label template filled in, else the row's id.
	 *
	 * @param array<string, mixed> $row    The row.
	 * @param array<string, mixed> $source The field's options declaration.
	 *
	 * @return string
	 */
	private function labelOf(array $row, array $source): string {
		$label = $this->filledIn(template: (string)($source['label'] ?? '{title}'), row: $row);
		if ($label === '') {
			return self::idOf(row: $row);
		}

		return $label;
	}//end labelOf()

	/**
	 * A template with each `{field}` replaced by the row's value; a date is
	 * written out in the visitor's language. A part between ` · ` separators
	 * whose fields are all empty is left out, so a missing note leaves no
	 * trailing separator.
	 *
	 * @param string               $template The template.
	 * @param array<string, mixed> $row      The row.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-form-data/spec.md#requirement-a-choice-field-may-offer-the-accounts-own-records-req-dif-007
	 */
	public function filledIn(string $template, array $row): string {
		$parts = [];
		foreach (explode(' · ', $template) as $part) {
			$filled = $this->filledPart(part: $part, row: $row);
			if ($filled !== '') {
				$parts[] = $filled;
			}
		}

		return implode(' · ', $parts);
	}//end filledIn()

	/**
	 * One part of a template filled in, or '' when one of its fields is empty.
	 *
	 * @param string               $part The part between ` · ` separators.
	 * @param array<string, mixed> $row  The row.
	 *
	 * @return string
	 */
	private function filledPart(string $part, array $row): string {
		preg_match_all('/\{([A-Za-z0-9_]+)\}/', $part, $found);
		$values = [];
		foreach ($found[1] as $field) {
			$values['{'.$field.'}'] = $this->valueText(value: ($row[$field] ?? null));
		}

		if (in_array('', $values, true) === true) {
			return '';
		}

		return trim(strtr($part, $values));
	}//end filledPart()

	/**
	 * A row value as text: a date in the visitor's language, any other scalar as is.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 */
	private function valueText(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		$text = trim((string)$value);
		if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) === 1) {
			// Noon UTC, so no time zone moves the day; IL10N takes a timestamp.
			try {
				$date = new DateTimeImmutable($text.' 12:00:00', new DateTimeZone('UTC'));
			} catch (Throwable) {
				return $text;
			}

			return (string)$this->l10n->l('date', $date->getTimestamp(), ['width' => 'long']);
		}

		return $text;
	}//end valueText()
}//end class
