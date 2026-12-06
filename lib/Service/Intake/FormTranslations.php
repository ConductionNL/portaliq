<?php

/**
 * Portaliq Form Translations (a published form reads in the page's language)
 *
 * A published form, and the binding that places it, may carry
 * `translations: {<lang>: {formName, confirmationText, intro, fields: {<name>:
 * {label, description, placeholder, optionLabels, optionDescriptions}},
 * steps: {<id>: {title, description, note}}}}`. The render carries them to
 * the site, which shows the words of the page's language. This keeps only
 * text: strings, lists of strings and maps of those, to a fixed depth, with
 * the binding's words over the form's.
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
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-published-form-reads-in-the-pages-language
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * The text-only translations of a form and its binding.
 *
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-published-form-reads-in-the-pages-language
 */
class FormTranslations {
	/**
	 * How deep a translation may nest (lang > fields > name > optionLabels > value).
	 */
	private const DEPTH = 5;

	/**
	 * The longest text kept.
	 */
	private const LENGTH = 4000;

	/**
	 * The translations of a form with its binding's over them, text only, by language.
	 *
	 * @param array<string, mixed> $form    The published form.
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return array<string, mixed> The translations, or [] when there are none.
	 *
	 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-published-form-reads-in-the-pages-language
	 */
	public function forForm(array $form, array $binding): array {
		$out = [];
		foreach ([($form['translations'] ?? null), ($binding['translations'] ?? null)] as $declared) {
			if (is_array($declared) === false) {
				continue;
			}

			foreach ($declared as $lang => $words) {
				$code  = strtolower(trim((string)$lang));
				$clean = $this->text(value: $words, depth: 1);
				if (preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8})?$/', $code) !== 1 || is_array($clean) === false || $clean === []) {
					continue;
				}

				$out[$code] = array_replace_recursive(($out[$code] ?? []), $clean);
			}
		}

		return $out;
	}//end forForm()

	/**
	 * A value as text: a trimmed string, or an array of such values, else null.
	 *
	 * @param mixed $value The declared value.
	 * @param int   $depth How deep this value sits.
	 *
	 * @return string|array<int|string, mixed>|null
	 */
	private function text(mixed $value, int $depth): string|array|null {
		if (is_string($value) === true) {
			$value = trim($value);
			if ($value === '') {
				return null;
			}

			return mb_substr($value, 0, self::LENGTH);
		}

		if (is_array($value) === false || $depth > self::DEPTH) {
			return null;
		}

		$out = [];
		foreach ($value as $key => $item) {
			$clean = $this->text(value: $item, depth: ($depth + 1));
			if ($clean !== null && $clean !== []) {
				$out[$key] = $clean;
			}
		}

		return $out;
	}//end text()
}//end class
