<?php

/**
 * The inbox fields and the notice kinds My details sums up, of a portal's shell.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * The inbox's own fields of a portal's shell and the notice kinds My details sums up.
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
 */
class PortalInboxShell {

	/**
	 * The notice kinds a resident chooses for (portal-notifications-and-preferences).
	 */
	private const NOTICE_KINDS = ['case.updated', 'message.created', 'news'];

	/**
	 * Constructor.
	 *
	 * @param PortalGreetingShell $greeting The per-language line cleaner.
	 */
	public function __construct(
		private readonly PortalGreetingShell $greeting=new PortalGreetingShell(),
	) {
	}//end __construct()

	/**
	 * The inbox fields and the notice kinds My details sums up.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed> `inboxTabs`, `inboxFromLine`, `inboxSplit` and `detailsNotices`.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
	 */
	public function project(array $portal): array {
		return [
			// Filter chips above the messages (board zuidwaard/PtMessages).
			'inboxTabs'      => (($portal['inboxTabs'] ?? false) === true),
			// Sender and record on one line under the text (board warmtepompacademie/Berichten).
			'inboxFromLine'  => (($portal['inboxFromLine'] ?? false) === true),
			// The messages as a list beside the open message (board kvk/PtMessages); null keeps the cards.
			'inboxSplit'     => $this->inboxSplit(split: ($portal['inboxSplit'] ?? null)),
			// The notice kinds My details sums up in one line (board zuidwaard/PtAccount: Berichten en meldingen).
			'detailsNotices' => $this->detailsNotices(notices: ($portal['detailsNotices'] ?? null)),
		];
	}//end project()

	/**
	 * The inbox drawn as a list beside the open message, or null for the
	 * list of cards: its texts trimmed and capped, per language.
	 *
	 * @param mixed $split The portal's `inboxSplit`.
	 *
	 * @return array<string, mixed>|null `intro`, `listNote`, `detailNote`, `senderMark`, `detailNoteIconPath` and their language maps.
	 *
	 * @spec openspec/changes/archive/2026-12-06-inbox-split/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-show-its-messages-as-a-list-beside-the-open-message
	 */
	private function inboxSplit(mixed $split): ?array {
		if (is_array($split) === false) {
			return null;
		}

		$out = [];
		foreach (['intro', 'listNote', 'detailNote'] as $key) {
			$out[$key]       = mb_substr($this->text(value: ($split[$key] ?? '')), 0, 300);
			$out[$key.'s']   = $this->greeting->lines(lines: ($split[$key.'s'] ?? null));
		}

		$out['senderMark'] = mb_substr($this->text(value: ($split['senderMark'] ?? '')), 0, 8);

		// A mark before the note: an SVG path only, anything else draws none.
		// inbox-message-details: marks on the file, the download buttons and
		// the notice settings, each an SVG path only.
		foreach (['detailNoteIconPath', 'fileIconPath', 'downloadIconPath', 'settingsIconPath'] as $key) {
			$out[$key] = $this->svgPath(value: ($split[$key] ?? ''));
		}

		// Inbox-mark-unread: opt-in, off unless the portal says true.
		$out['readOnOpen'] = (($split['readOnOpen'] ?? false) === true);
		$out['markUnread'] = (($split['markUnread'] ?? false) === true);
		// Inbox-open-file: an Open button beside Download, opt-in.
		$out['openFiles'] = (($split['openFiles'] ?? false) === true);
		// Inbox-message-details: the letter's download again at the end, and
		// the attachment's buttons at the set's compact height; opt-in.
		$out['downloadAtEnd']      = (($split['downloadAtEnd'] ?? false) === true);
		$out['compactFileButtons'] = (($split['compactFileButtons'] ?? false) === true);

		// The list head, tabs and open message layout (inbox-split-record-filters).
		return $out + (new PortalInboxSplitLayout())->project(split: $split);
	}//end inboxSplit()

	/**
	 * An SVG path on a 24 px grid, or '' for anything else.
	 *
	 * @param mixed $value The configured path.
	 *
	 * @return string The path, capped at 2000 characters, or ''.
	 *
	 * @spec openspec/changes/archive/2026-12-06-inbox-message-details/specs/portal-notifications-and-preferences/spec.md#requirement-a-split-inbox-may-mark-its-file-download-and-settings-with-an-icon
	 */
	private function svgPath(mixed $value): string {
		$icon = substr($this->text(value: $value), 0, 2000);
		if (preg_match('/^[MmLlHhVvCcSsQqTtAaZz0-9 ,.eE-]+$/', $icon) === 1) {
			return $icon;
		}

		return '';
	}//end svgPath()

	/**
	 * The notice kinds My details sums up, in the portal's order: only kinds
	 * the resident can choose for, each once.
	 *
	 * @param mixed $notices The portal's `detailsNotices`.
	 *
	 * @return array<int, string> The kinds; empty shows no summary.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-sum-up-the-residents-notice-choices-on-my-details
	 */
	private function detailsNotices(mixed $notices): array {
		if (is_array($notices) === false || array_is_list($notices) === false) {
			return [];
		}

		$out = [];
		foreach ($notices as $kind) {
			if (in_array($kind, self::NOTICE_KINDS, true) === true && in_array($kind, $out, true) === false) {
				$out[] = $kind;
			}
		}

		return $out;
	}//end detailsNotices()

	/**
	 * A scalar as trimmed text; anything else as empty.
	 *
	 * @param mixed $value The authored value.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/specs/portal-notifications-and-preferences/spec.md
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end text()
}//end class
