/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A member's answer link for a written decision: the page reads the round
 * through the contributing app's `readWrittenRound` member action and answers
 * through `answerWrittenRound`, both forwarded by the portal's
 * `POST /portal/api/actions/{appId}/{actionId}`. Nothing here is specific to
 * one app beyond the two action ids the contribution declares.
 *
 * Imports only shared site code, so tests/site-written-answer.spec.mjs runs it as node.
 *
 * @spec openspec/changes/written-round-answer-links
 */

import { submitAction } from './contributionApi.js'

/** The answers a member can give, in the order the page offers them. */
export const ANSWERS = ['for', 'against', 'abstain', 'objection']

/** The member action that reads the round. */
export const READ_ACTION = 'readWrittenRound'

/** The member action that answers it. */
export const ANSWER_ACTION = 'answerWrittenRound'

/**
 * The round and token of an answer link, or null when the path is not one.
 *
 * Accepts `/written-answer/{roundId}/{token}` with or without a leading
 * `/apps/portaliq` or `/index.php/apps/portaliq`. The token is 64 hex characters.
 *
 * @param {string} path The link's path.
 * @return {{roundId: string, token: string}|null} The link.
 */
export function parseAnswerLink(path) {
	const match = /(?:^|\/)written-answer\/([^/?#]+)\/([0-9a-f]{64})\/?$/i.exec(String(path || ''))
	if (match === null) {
		return null
	}
	return { roundId: decodeURIComponent(match[1]), token: match[2].toLowerCase() }
}

/**
 * Read the round a link is for.
 *
 * @param {object} options           The call.
 * @param {string} options.apiBase   The portal auth/API base.
 * @param {string} options.appId     The contributing app.
 * @param {{roundId: string, token: string}} options.link The answer link.
 * @param {string} options.bearer    The signed-in session's bearer.
 * @return {Promise<object>} The round as the app projects it.
 */
export function readRound({ apiBase, appId, link, bearer }) {
	return submitAction({
		apiBase,
		appId,
		action: { id: READ_ACTION },
		payload: { roundId: link.roundId, token: link.token },
		token: bearer,
	})
}

/**
 * Answer the round a link is for.
 *
 * @param {object} options           The call.
 * @param {string} options.apiBase   The portal auth/API base.
 * @param {string} options.appId     The contributing app.
 * @param {{roundId: string, token: string}} options.link The answer link.
 * @param {string} options.value     One of ANSWERS.
 * @param {string} options.bearer    The signed-in session's bearer.
 * @return {Promise<object>} The app's answer.
 */
export function answerRound({ apiBase, appId, link, value, bearer }) {
	if (!ANSWERS.includes(value)) {
		return Promise.reject(new Error('unknown_answer'))
	}
	return submitAction({
		apiBase,
		appId,
		action: { id: ANSWER_ACTION },
		payload: { roundId: link.roundId, token: link.token, value },
		token: bearer,
	})
}

/**
 * What the page shows for a read round or a failed read.
 *
 * `refused` is a link that is not the signed-in member's (403); `closed` is a
 * round that no longer takes answers. Only an open round offers the answers.
 *
 * @param {object|null} round The projected round, or null after an error.
 * @param {{status?: number}|null} error The failed read, if any.
 * @return {{state: 'open'|'answered'|'closed'|'refused'|'unavailable', canAnswer: boolean, answered: number, electorate: number}} The view.
 */
export function roundView(round, error = null) {
	const empty = { canAnswer: false, answered: 0, electorate: 0 }
	if (error) {
		return { ...empty, state: error.status === 403 ? 'refused' : 'unavailable' }
	}
	if (!round) {
		return { ...empty, state: 'unavailable' }
	}
	const counts = { answered: Number(round.answered || 0), electorate: Number(round.electorate || 0) }
	if (round.open !== true) {
		return { ...counts, state: 'closed', canAnswer: false }
	}
	const answered = round.myAnswer !== null && round.myAnswer !== undefined
	return { ...counts, state: answered ? 'answered' : 'open', canAnswer: true }
}
