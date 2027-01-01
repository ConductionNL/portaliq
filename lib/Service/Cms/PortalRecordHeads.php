<?php

/**
 * Portaliq Portal Record Heads
 *
 * The portal's own head over an open record of a contributed page: the
 * record field shown as a status badge, a meta line and an intro, both
 * filled from the record by the site, optionally in other languages, and
 * buttons that open a call to action of the page from the head. The
 * page is named by its record collection, and optionally by the app that
 * contributes it, so the app's page stays generic and the portal draws it
 * the way its own board does. An entry without a collection, or with
 * nothing to show, is left out.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's record heads to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
 */
class PortalRecordHeads {

	/**
	 * The shared text fields.
	 *
	 * @var PortalSiteText
	 */
	private readonly PortalSiteText $siteText;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->siteText = new PortalSiteText();
	}//end __construct()

	/**
	 * At most this many heads per portal.
	 */
	public const MAX = 12;

	/**
	 * The longest meta line, in characters.
	 */
	private const META_LENGTH = 200;

	/**
	 * The longest intro, in characters.
	 */
	private const INTRO_LENGTH = 400;

	/**
	 * The words of a head and their longest length: the meta line, the
	 * intro, a fixed eyebrow over the title (board commonground/PtEnvironment:
	 * "Omgeving en apps") and the trail's last crumb ("{identifier}").
	 */
	private const WORD_LENGTHS = [
		'meta'         => self::META_LENGTH,
		'intro'        => self::INTRO_LENGTH,
		'eyebrow'      => self::META_LENGTH,
		'trailCurrent' => self::META_LENGTH,
	];

	/**
	 * A head is kept only when it draws at least one of these.
	 */
	private const DRAWN = ['badgeField', 'badgeFields', 'eyebrow', 'meta', 'intro', 'buttons', 'trail', 'foot', 'menu', 'back', 'hint'];

	/**
	 * The heads, well formed: `[{collection, app?, badgeField?, badgeFields?, badgeLabels?, moments?,
	 * eyebrow?, meta?, intro?, valueLabels?, buttons?, back?, hint?, ...}]`.
	 *
	 * @param mixed $heads The portal's `recordHeads`.
	 *
	 * @return array<int, array<string, mixed>> The heads, at most {@see self::MAX}.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
	 */
	public function project(mixed $heads): array {
		if (self::isHeadList(heads: $heads) === false) {
			return [];
		}

		$out = [];
		foreach ($heads as $head) {
			$one = $this->head(head: $head);
			if ($one !== null) {
				$out[] = $one;
			}

			if (count($out) === self::MAX) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * Whether the stored `recordHeads` is a list.
	 *
	 * @param mixed $heads The portal's `recordHeads`.
	 *
	 * @return bool
	 */
	private static function isHeadList(mixed $heads): bool {
		return is_array($heads) === true && array_is_list($heads) === true;
	}//end isHeadList()

	/**
	 * One head, or null when it names no collection or shows nothing.
	 *
	 * @param mixed $head One entry.
	 *
	 * @return array<string, mixed>|null The head.
	 */
	private function head(mixed $head): ?array {
		if (is_array($head) === false) {
			return null;
		}

		$collection = $this->siteText->text(value: ($head['collection'] ?? ''), length: 80);
		if ($this->isName(name: $collection) === false) {
			return null;
		}

		$one = array_merge(
			$this->naming(head: $head, collection: $collection),
			$this->words(words: $head),
			(new PortalRecordHeadLinks())->project(head: $head),
			(new PortalRecordHeadBadges())->project(head: $head),
			$this->extras(head: $head)
		);

		$shown = array_intersect_key($one, array_flip(self::DRAWN));
		if ($shown === []) {
			return null;
		}

		return $one;
	}//end head()

	/**
	 * The parts a head may leave out: its buttons, an explicit no back link, an explicit no hint and its translations.
	 *
	 * @param array<string, mixed> $head The head as stored.
	 *
	 * @return array<string, mixed> Only the parts the head sets, in that order.
	 */
	private function extras(array $head): array {
		$extras  = [];
		$buttons = (new PortalRecordHeadButtons())->project(buttons: ($head['buttons'] ?? null));
		if ($buttons !== []) {
			$extras['buttons'] = $buttons;
		}

		$extras += $this->explicitOffs(head: $head);

		$translations = $this->translations(translations: ($head['translations'] ?? null));

		if ($translations === []) {
			return $extras;
		}

		return ($extras + ['translations' => $translations]);
	}//end extras()

	/**
	 * The parts a head explicitly switches off: no way back of the page's own
	 * where the trail is the way back (board rijkshuisstijl/PtCase) and no
	 * 'Open a name' hint over the list where the board draws none (board
	 * conduction/PtTicket); only an explicit false says so.
	 *
	 * @param array<string, mixed> $head The head as stored.
	 *
	 * @return array<string, false> The parts set to false, in that order.
	 */
	private function explicitOffs(array $head): array {
		$offs = [];
		foreach (['back', 'hint'] as $part) {
			if (($head[$part] ?? true) === false) {
				$offs[$part] = false;
			}
		}

		return $offs;
	}//end explicitOffs()

	/**
	 * What the head is for: its collection, the app that owns it and the
	 * field its badge reads, each only when well formed.
	 *
	 * @param array<string, mixed> $head       The head as stored.
	 * @param string               $collection The head's collection, already checked.
	 *
	 * @return array<string, string> The collection, app and badgeField.
	 */
	private function naming(array $head, string $collection): array {
		$one = ['collection' => $collection];
		$app = $this->siteText->text(value: ($head['app'] ?? ''), length: 80);
		if (preg_match('/^[a-z][a-z0-9_]*$/', $app) === 1) {
			$one['app'] = $app;
		}

		$badge = $this->siteText->text(value: ($head['badgeField'] ?? ''), length: 80);
		if ($this->isName(name: $badge) === true) {
			$one['badgeField'] = $badge;
		}

		return $one;
	}//end naming()

	/**
	 * The words of a head or of one of its languages: `{meta?, intro?, eyebrow?, trailCurrent?, valueLabels?}`.
	 *
	 * @param array<string, mixed> $words The entry, or one language of it.
	 *
	 * @return array<string, mixed> The words that are set.
	 */
	private function words(array $words): array {
		$out = [];
		foreach (self::WORD_LENGTHS as $word => $length) {
			$text = $this->siteText->text(value: ($words[$word] ?? ''), length: $length);
			if ($text !== '') {
				$out[$word] = $text;
			}
		}

		// Words for stored values ("NL" reads "Nederland"), held to the
		// same shape as a table block's.
		return array_merge($out, (new PortalBlockLayoutValueLabels())->forEntry(entry: $words));
	}//end words()

	/**
	 * The words per language: keys are language tags, values `{meta?, intro?}`.
	 *
	 * @param mixed $translations The entry's `translations`.
	 *
	 * @return array<string, array<string, string>> The translations.
	 */
	private function translations(mixed $translations): array {
		if (is_array($translations) === false) {
			return [];
		}

		$out = [];
		foreach ($translations as $locale => $words) {
			if (is_string($locale) === false || preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) !== 1 || is_array($words) === false) {
				continue;
			}

			$one = $this->words(words: $words);
			if ($one !== []) {
				$out[$locale] = $one;
			}
		}

		return $out;
	}//end translations()

	/**
	 * Whether a name is a collection or field name.
	 *
	 * @param string $name The name.
	 *
	 * @return bool True for a name.
	 */
	private function isName(string $name): bool {
		return preg_match('/^[A-Za-z_][A-Za-z0-9_-]{0,79}$/', $name) === 1;
	}//end isName()
}//end class
