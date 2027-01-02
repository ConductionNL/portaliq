<?php

/**
 * Portaliq Portal Block Layout Form
 *
 * The portal's own steps and words for the form of an action an app contributes
 * (board conduction/PtRequest: 'Wat wil je', 'Details', 'Bevestig'): each step's
 * id, title, description and field names, or a review step; per field its
 * question, help line, placeholder, the label of its other-choice, a known widget
 * and its choice cards' words; and the words of the action's own button and of
 * its submit button. Per language under the plural keys. The site
 * applies it only to fields and option values the action declares; anything
 * else is left out here, never guessed.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds an action block's form to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayoutForm {

	/**
	 * A step or field id.
	 */
	private const ID = '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/';

	/**
	 * The field widgets a portal may ask for.
	 */
	private const WIDGETS = ['choices'];

	/**
	 * The words a step may carry, singular => per language.
	 */
	private const STEP_WORDS = ['title' => 'titles', 'description' => 'descriptions'];

	/**
	 * The words of the action's own button and of its submit button, singular => per language.
	 */
	private const BUTTON_WORDS = ['label' => 'labels', 'submitLabel' => 'submitLabels'];

	/**
	 * The words a field may carry, singular => per language.
	 */
	private const FIELD_WORDS = [
		'label'        => 'labels',
		'help'         => 'helps',
		'fallbackHelp' => 'fallbackHelps',
		'placeholder'  => 'placeholders',
		'otherLabel'   => 'otherLabels',
	];

	/**
	 * The words an option may carry, singular => per language.
	 */
	private const OPTION_WORDS = ['label' => 'labels', 'text' => 'texts'];

	/**
	 * A language key: `nl`, `en`, `en-GB`.
	 */
	private const LOCALE = '/^[a-z]{2}(-[A-Za-z]{2})?$/';

	/**
	 * The longest a step description or help line may be.
	 */
	private const TEXT_LENGTH = 240;

	/**
	 * The entry's `form` as `{steps?, fields?, label?, submitLabel?}`, or nothing when it keeps none.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, array<string, mixed>> `['form' => ...]`, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function forEntry(array $entry): array {
		$form = ($entry['form'] ?? null);
		if (is_array($form) === false) {
			return [];
		}

		// The steps and fields, then the words of the action's own button and of its submit button.
		$out = array_merge($this->structure(form: $form), $this->wordsOf(raw: $form, keys: self::BUTTON_WORDS));
		if ($out === []) {
			return [];
		}

		return ['form' => $out];
	}//end forEntry()

	/**
	 * The form's well formed steps and fields, each only when it keeps any.
	 *
	 * @param array<string, mixed> $form The form as stored.
	 *
	 * @return array<string, array<int|string, mixed>> `steps` and `fields`, or empty.
	 */
	private function structure(array $form): array {
		$out   = [];
		$steps = $this->steps(steps: ($form['steps'] ?? null));
		if ($steps !== []) {
			$out['steps'] = $steps;
		}

		$fields = $this->fields(fields: ($form['fields'] ?? null));
		if ($fields !== []) {
			$out['fields'] = $fields;
		}

		return $out;
	}//end structure()

	/**
	 * At most eight steps, each with an id and a title, and either field names or
	 * `review: true`.
	 *
	 * @param mixed $steps The steps as stored.
	 *
	 * @return array<int, array<string, mixed>> The steps.
	 */
	private function steps(mixed $steps): array {
		if (is_array($steps) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice(array_values($steps), 0, 8) as $step) {
			$kept = $this->step(step: $step);
			if ($kept !== null) {
				$out[] = $kept;
			}
		}

		return $out;
	}//end steps()

	/**
	 * One step with an id and a title, and either `review: true` or field names;
	 * null when it keeps neither.
	 *
	 * @param mixed $step The step as stored.
	 *
	 * @return array<string, mixed>|null The step.
	 */
	private function step(mixed $step): ?array {
		if (is_array($step) === false || $this->isId(value: ($step['id'] ?? null)) === false) {
			return null;
		}

		$kept = array_merge(['id' => $step['id']], $this->wordsOf(raw: $step, keys: self::STEP_WORDS));
		if (isset($kept['title']) === false) {
			return null;
		}

		if (($step['review'] ?? null) === true) {
			return array_merge($kept, ['review' => true]);
		}

		return $this->fieldStep(kept: $kept, step: $step);
	}//end step()

	/**
	 * A step with at most thirty field names and its note; null without a field name.
	 *
	 * @param array<string, mixed> $kept The step's id and words.
	 * @param array<string, mixed> $step The step as stored.
	 *
	 * @return array<string, mixed>|null The step.
	 */
	private function fieldStep(array $kept, array $step): ?array {
		$names = [];
		if (is_array($step['fields'] ?? null) === true) {
			$names = $step['fields'];
		}

		$fields = array_values(array_filter($names, fn (mixed $name): bool => $this->isId(value: $name)));
		if ($fields === []) {
			return null;
		}

		return array_merge($kept, (new PortalBlockLayoutNote())->keep(note: ($step['note'] ?? null)), ['fields' => array_slice($fields, 0, 30)]);
	}//end fieldStep()

	/**
	 * At most thirty fields by name, each with its words, a known widget and its
	 * choice cards; a field that keeps nothing is left out.
	 *
	 * @param mixed $fields The fields as stored.
	 *
	 * @return array<string, array<string, mixed>> The fields.
	 */
	private function fields(mixed $fields): array {
		if (is_array($fields) === false || array_is_list($fields) === true) {
			return [];
		}

		$out = [];
		foreach (array_slice($fields, 0, 30, true) as $name => $field) {
			if ($this->isFieldEntry(name: $name, field: $field) === false) {
				continue;
			}

			$kept = $this->fieldWords(field: $field);
			if ($kept !== []) {
				$out[$name] = $kept;
			}
		}

		return $out;
	}//end fields()

	/**
	 * Whether a stored entry of the field map has an id as name and a field as value.
	 *
	 * @param mixed $name  The key as stored.
	 * @param mixed $field The value as stored.
	 *
	 * @return bool
	 */
	private function isFieldEntry(mixed $name, mixed $field): bool {
		return $this->isId(value: $name) === true && is_array($field) === true;
	}//end isFieldEntry()

	/**
	 * One field's words, widget and options, each only when known.
	 *
	 * @param array<string, mixed> $field The field as stored.
	 *
	 * @return array<string, mixed> What was kept; empty when nothing was.
	 */
	private function fieldWords(array $field): array {
		$kept = $this->wordsOf(raw: $field, keys: self::FIELD_WORDS);
		if (in_array(($field['widget'] ?? null), self::WIDGETS, true) === true) {
			$kept['widget'] = $field['widget'];
		}

		$options = $this->options(options: ($field['options'] ?? null));
		if ($options !== []) {
			$kept['options'] = $options;
		}

		return $kept;
	}//end fieldWords()

	/**
	 * At most twelve choice cards, each with a value and a label.
	 *
	 * @param mixed $options The options as stored.
	 *
	 * @return array<int, array<string, mixed>> The options.
	 */
	private function options(mixed $options): array {
		if (is_array($options) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice(array_values($options), 0, 12) as $option) {
			if (is_array($option) === false || is_string($option['value'] ?? null) === false) {
				continue;
			}

			$value = $this->text(value: $option['value']);
			$kept  = $this->wordsOf(raw: $option, keys: self::OPTION_WORDS);
			if ($value !== '' && isset($kept['label']) === true) {
				$out[] = array_merge(['value' => $value], $kept);
			}
		}

		return $out;
	}//end options()

	/**
	 * The words an object carries: each singular key as text, each per-language
	 * key only with well formed languages; empty ones are left out.
	 *
	 * @param array<string, mixed>  $raw  The object as stored.
	 * @param array<string, string> $keys Singular => per-language key.
	 *
	 * @return array<string, mixed> The words.
	 */
	private function wordsOf(array $raw, array $keys): array {
		$out = [];
		foreach ($keys as $one => $many) {
			$text = $this->text(value: ($raw[$one] ?? ''));
			if ($text !== '') {
				$out[$one] = $text;
			}

			$per = $this->labels(labels: ($raw[$many] ?? null));
			if ($per !== []) {
				$out[$many] = $per;
			}
		}

		return $out;
	}//end wordsOf()

	/**
	 * Per-language words: well formed language keys with non-empty text.
	 *
	 * @param mixed $labels The words as stored.
	 *
	 * @return array<string, string> The words per language.
	 */
	private function labels(mixed $labels): array {
		if (is_array($labels) === false) {
			return [];
		}

		$out = [];
		foreach ($labels as $locale => $text) {
			$text = $this->text(value: $text);
			if (is_string($locale) === true && preg_match(self::LOCALE, $locale) === 1 && $text !== '') {
				$out[$locale] = $text;
			}
		}

		return $out;
	}//end labels()

	/**
	 * A scalar as trimmed text, capped.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text, or '' for anything else.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string) $value), 0, self::TEXT_LENGTH);
	}//end text()

	/**
	 * Whether a value is a step or field id.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isId(mixed $value): bool {
		return is_string($value) === true && preg_match(self::ID, $value) === 1;
	}//end isId()
}//end class
