<?php

/**
 * Portaliq Portal Block Layout History
 *
 * What the blocks that draw a record's history take in a portal's block
 * layout: a messages block's conversation and reply form, a timeline
 * block's order, steps still to come and their word.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use Closure;

/**
 * Keeps a messages or timeline block's own keys in shape. Built by PortalBlockLayoutTyped.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
 */
final class PortalBlockLayoutHistory {
	/**
	 * Constructor, with the two text helpers of the layout that builds it.
	 *
	 * @param Closure(mixed): array<string, string> $labels Texts per language.
	 * @param Closure(mixed): string                $text   A scalar as trimmed, capped text.
	 */
	public function __construct(
		private readonly Closure $labels,
		private readonly Closure $text,
	) {
	}//end __construct()

	/**
	 * What a messages block (its conversation) or a timeline block (its lifecycle) takes.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 * @param string               $type  The block type, messages or timeline.
	 *
	 * @return array<string, mixed> The block's own keys, each only when kept.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
	 */
	public function forEntry(array $entry, string $type): array {
		if ($type === 'timeline') {
			return $this->lifecycle(entry: $entry);
		}

		return $this->conversation(entry: $entry);
	}//end forEntry()

	/**
	 * What a messages block takes (board conduction/PtTicket): its reply form
	 * open under the conversation (`askOpen`), the conversation oldest first
	 * (`oldestFirst`), each kept only as true, and the reply form's own label
	 * (`askLabel`, `askLabels` per language) and its words per field
	 * (`askForm`, the shape of an action block's `form`: the placeholder in
	 * 'Je antwoord').
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The askOpen, oldestFirst, askLabel, askLabels, staffOrganisation(s), askForm and askNotices, each only when kept.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-list-a-records-conversation-oldest-first
	 */
	private function conversation(array $entry): array {
		$out = [];
		foreach (['askOpen', 'oldestFirst'] as $key) {
			if (($entry[$key] ?? null) === true) {
				$out[$key] = true;
			}
		}

		// The reply form's label, and the words beside a staff post's name when the app names no organisation.
		$out = array_merge(
			$out,
			$this->worded(entry: $entry, one: 'askLabel'),
			$this->worded(entry: $entry, one: 'staffOrganisation')
		);

		// The reply form in the portal's own words, the same shape as an action block's form.
		$form = (new PortalBlockLayoutForm())->forEntry(entry: ['form' => ($entry['askForm'] ?? null)]);
		if ($form !== []) {
			$out['askForm'] = $form['form'];
		}

		$notices = $this->notices(raw: ($entry['askNotices'] ?? null));
		if ($notices !== []) {
			$out['askNotices'] = $notices;
		}

		return $out;
	}//end conversation()

	/**
	 * The notices a messages block shows above its reply form, by the open
	 * record's status: at most twelve, each `{text, texts?}` as plain text.
	 * A status without text is left out.
	 *
	 * @param mixed $raw The `askNotices` as stored.
	 *
	 * @return array<string, array<string, mixed>> Status => `{text, texts?}`.
	 *
	 * @spec openspec/changes/reply-notice-per-status/specs/portal-contribution-contract/spec.md#requirement-a-messages-block-may-show-a-notice-for-the-open-records-status
	 */
	private function notices(mixed $raw): array {
		if (is_array($raw) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($raw, 0, 12, true) as $status => $notice) {
			$worded = $this->worded(entry: (array)$notice, one: 'text');
			if (is_string($status) === true && isset($worded['text']) === true) {
				$out[$status] = $worded;
			}
		}

		return $out;
	}//end notices()

	/**
	 * One text key of an entry and its per-language twin (`<one>s`), each kept
	 * only when it holds text: `askLabel`/`askLabels`, `staffOrganisation`/`staffOrganisations`.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 * @param string               $one   The single key; its per-language twin is `<one>s`.
	 *
	 * @return array<string, mixed> The kept keys.
	 */
	private function worded(array $entry, string $one): array {
		$out  = [];
		$text = ($this->text)(($entry[$one] ?? ''));
		if ($text !== '') {
			$out[$one] = $text;
		}

		$labels = ($this->labels)(($entry[$one.'s'] ?? null));
		if ($labels !== []) {
			$out[$one.'s'] = $labels;
		}

		return $out;
	}//end worded()

	/**
	 * What a timeline block takes (board conduction/PtTicket 'Tijdlijn'): oldest
	 * first (`oldestFirst`, kept only as true), the steps still to come after
	 * what happened (`upcoming`, at most twelve `{label, labels?}`) and the word
	 * where their moment would stand (`notYet`, `notYets` per language).
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, mixed> The oldestFirst, upcoming, notYet and notYets, each only when kept.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
	 */
	private function lifecycle(array $entry): array {
		$out = [];
		if (($entry['oldestFirst'] ?? null) === true) {
			$out['oldestFirst'] = true;
		}

		$steps = $this->upcoming(given: ($entry['upcoming'] ?? null));
		if ($steps !== []) {
			$out['upcoming'] = $steps;
		}

		$notYet = ($this->text)(($entry['notYet'] ?? ''));
		if ($notYet !== '') {
			$out['notYet'] = $notYet;
		}

		$notYets = ($this->labels)(($entry['notYets'] ?? null));
		if ($notYets !== []) {
			$out['notYets'] = $notYets;
		}

		return $out;
	}//end lifecycle()

	/**
	 * A timeline block's steps still to come: at most twelve, each kept only
	 * with a label, with its labels per language when given.
	 *
	 * @param mixed $given The steps as stored.
	 *
	 * @return array<int, array<string, mixed>> The steps kept.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
	 */
	private function upcoming(mixed $given): array {
		if (is_array($given) === false) {
			return [];
		}

		$steps = array_map(fn (mixed $step): ?array => $this->step(step: $step), array_slice(array_values($given), 0, 12));
		return array_values(array_filter($steps));
	}//end upcoming()

	/**
	 * One step still to come: its label and labels per language, or null without a label.
	 *
	 * @param mixed $step The step as stored.
	 *
	 * @return array<string, mixed>|null The step.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-records-timeline-as-a-lifecycle
	 */
	private function step(mixed $step): ?array {
		if (is_array($step) === false) {
			return null;
		}

		$label = ($this->text)(($step['label'] ?? ''));
		if ($label === '') {
			return null;
		}

		$kept   = ['label' => $label];
		$labels = ($this->labels)(($step['labels'] ?? null));
		if ($labels !== []) {
			$kept['labels'] = $labels;
		}

		return $kept;
	}//end step()
}//end class
