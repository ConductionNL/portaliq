// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

import { greetingActionsFor, portalTextIn } from '../mijn/greeting.js'

/**
 * What the inbox shows while it holds no message, in the page language
 * (inbox-empty-state, board conduction/PtMessagesEmpty): the sentence, the
 * line under it, the mark and at most two buttons, the first (or the one
 * marked primary) the main one. Null when the portal words no sentence, so
 * the inbox keeps its plain line.
 *
 * @param {object|null} empty The portal's `inboxSplit.empty`, as the shell projects it.
 * @param {string} locale The page language.
 * @return {{title: string, lede: string, iconPath: string, actions: Array<{label: string, route: string, primary: boolean}>}|null} The empty state.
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
	return {
		title,
		lede: portalTextIn(empty.lede, empty.ledes, locale),
		iconPath: typeof empty.iconPath === 'string' ? empty.iconPath : '',
		actions: greetingActionsFor(empty.actions, locale),
	}
}
