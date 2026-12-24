// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

import { noteWidgetOf } from '../mijn/blockNotes.js'
import { greetingActionsFor, portalTextIn } from '../mijn/greeting.js'

/**
 * What the inbox shows while it holds no message, in the page language
 * (inbox-empty-state, board conduction/PtMessagesEmpty): the sentence, the
 * line under it, the mark and at most two buttons, the first (or the one
 * marked primary) the main one, and the live widget the portal places beside
 * it (`aside`, such as the people who read the message). Null when the portal
 * words no sentence, so the inbox keeps its plain line.
 *
 * @param {object|null} empty The portal's `inboxSplit.empty`, as the shell projects it.
 * @param {string} locale The page language.
 * @return {{title: string, lede: string, iconPath: string, actions: Array<{label: string, route: string, primary: boolean}>, aside: {id: string, widgetKey: string, props: object}|null}|null} The empty state.
 * @spec openspec/changes/inbox-empty-state/specs/portal-notifications-and-preferences/spec.md#requirement-a-portal-may-word-what-an-empty-inbox-shows
 */
export function inboxEmptyStateFor(empty, locale) {
	if (!empty || typeof empty !== 'object') {
		return null
	}
	const title = portalTextIn(empty.title, empty.titles, locale)
	if (title === '') {
		return null
	}
	return { title, ...shapeOf(empty, locale) }
}

/**
 * Everything of a worded empty state but its sentence.
 *
 * @param {object} empty The portal's `inboxSplit.empty`.
 * @param {string} locale The page language.
 * @return {object} `lede`, `iconPath`, `actions` and `aside`.
 */
function shapeOf(empty, locale) {
	return {
		lede: portalTextIn(empty.lede, empty.ledes, locale),
		iconPath: typeof empty.iconPath === 'string' ? empty.iconPath : '',
		actions: greetingActionsFor(empty.actions, locale),
		aside: noteWidgetOf({ widget: empty.aside }),
	}
}
