// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The counter of the "Conversations" menu entry: the number of the staff
// member's threads with unread messages. The menu reads `count` from the
// manifest entry, and the app shell holds the manifest raw, not reactive, so
// the entry's `count` is a getter over a ref: the menu reads it while it
// renders and follows it, and a clone of the manifest still sees a plain
// number. The page sets it whenever its threads change; the app's start sets
// it once from the staff thread list.
//
// @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply

import { ref } from 'vue'
import { staffMessaging } from '../../shared/portalApi.js'

/**
 * The number of threads with unread messages: the menu entry's counter.
 *
 * @param {Array<object>} threads The threads with their `summary`.
 * @return {number}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function unreadThreadCount(threads) {
	return (threads || []).filter((thread) => Math.max(0, Number(thread?.summary?.unread) || 0) > 0).length
}

/** The manifest menu entry that carries the counter. */
export const CONVERSATIONS_MENU_ID = 'ConversationsMenu'

/** The number the menu entry shows. */
const unread = ref(0)

/**
 * Give the manifest's "Conversations" entry a `count` that follows the
 * counter. Call it before the app mounts, with the manifest the app gets.
 *
 * @param {object} manifest The manifest; its `menu` is replaced by a copy.
 * @return {void}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function bindConversationsCounter(manifest) {
	if (!manifest || !Array.isArray(manifest.menu)) {
		return
	}
	manifest.menu = manifest.menu.map((item) => {
		if (item?.id !== CONVERSATIONS_MENU_ID) {
			return item
		}
		const entry = { ...item }
		Object.defineProperty(entry, 'count', {
			get: () => unread.value,
			enumerable: true,
			configurable: true,
		})
		return entry
	})
}

/**
 * Set the counter from the threads: the ones with unread messages.
 *
 * @param {Array<object>} threads The staff member's threads.
 * @return {void}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function setConversationsCounter(threads) {
	unread.value = unreadThreadCount(threads)
}

/**
 * The number the menu entry shows now.
 *
 * @return {number}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export function conversationsCounter() {
	return unread.value
}

/**
 * Read the staff thread list once and set the counter from it; a failed read
 * leaves the counter as it is.
 *
 * @param {{appRoot?: string, requestToken?: string}} session The app root and request token.
 * @return {Promise<void>}
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */
export async function refreshConversationsCounter(session) {
	const result = await staffMessaging('GET', '/threads', null, session)
	if (result.ok && Array.isArray(result.data)) {
		setConversationsCounter(result.data)
	}
}
