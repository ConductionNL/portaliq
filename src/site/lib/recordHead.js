// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own head over an open record (`recordHeads`): a status badge
// from one of the record's fields, a meta line and an intro, filled from the
// record, so a case page reads like the portal's board (rijkshuisstijl/PtCase:
// "In behandeling", "Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187",
// "Ingediend op 4 november 2026. U krijgt uiterlijk 30 december een besluit.").
// The app's page stays generic. Plain functions without Vue, so node tests them.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record

import { fillTemplate } from '../components/mijn/template.js'

const NAMES_A_FIELD = /\{[A-Za-z_][A-Za-z0-9_]*\}/

/**
 * The words of a head in the page language: `translations[locale]` (or its
 * language) wins per word over the head's own.
 *
 * @param {object} head The head.
 * @param {string} locale The page language.
 * @return {{meta: string, intro: string}} The words.
 */
function wordsIn(head, locale) {
	const all =
		head.translations && typeof head.translations === 'object'
			? head.translations
			: {}
	const lang = String(locale || '')
	const own = all[lang] || all[lang.split('-')[0]] || {}
	const pick = (key) => String(own[key] || head[key] || '').trim()
	return {
		meta: pick('meta'),
		intro: pick('intro'),
		trailCurrent: pick('trailCurrent'),
	}
}

/**
 * The portal's head for one record page: the first entry whose `collection`
 * is the page's record collection and whose `app` (when it names one) is the
 * contributing app, or null.
 *
 * @param {Array<object>|null} heads The portal's `recordHeads`.
 * @param {{app?: string, collection?: string}} where The contributing app and the record's collection.
 * @return {object|null} The entry.
 */
export function recordHeadFor(heads, where) {
	const collection = String(where?.collection || '')
	if (!Array.isArray(heads) || collection === '') {
		return null
	}
	const app = String(where?.app || '')
	return (
		heads.find(
			(head) =>
				head
				&& typeof head === 'object'
				&& head.collection === collection
				&& (!head.app || head.app === app),
		) || null
	)
}

/**
 * A line of parts joined by a middle dot, filled from a record: each part is
 * one "sentence", filled whole or left out whole when a field it names is
 * empty ("{identifier} · ingediend {startDate}"). Also the line under a case
 * row (blockLayout `line`).
 *
 * @param {string} line The line with `{field}` placeholders.
 * @param {object} record The record.
 * @param {string} locale The page language.
 * @return {string} The filled line, or ''.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
export function filledLine(line, record, locale) {
	if (!record || typeof record !== 'object') {
		return ''
	}
	return String(line || '')
		.split(' · ')
		.map((part) => part.trim())
		.filter(Boolean)
		.map((part) =>
			NAMES_A_FIELD.test(part)
				? fillTemplate(`${part}.`, record, { locale }).map((filled) =>
						filled.replace(/\.$/, ''),
					)[0]
				: part,
		)
		.filter((part) => typeof part === 'string' && part !== '')
		.join(' · ')
}

/**
 * The head over the open record, filled from it: `badge` (the value of its
 * `badgeField`), `meta` (the meta line's parts joined with ` · `, a part
 * whose field is empty left out) and `intro` (its sentences, a sentence whose
 * field is empty left out). Null without a record or when nothing is left.
 *
 * @param {object|null} head The portal's head for the page.
 * @param {object|null} record The open record.
 * @param {string} locale The page language.
 * @return {{badge: string, meta: string, intro: Array<string>}|null} The head to draw.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
 */
export function filledHead(head, record, locale) {
	if (!head || !record || typeof record !== 'object') {
		return null
	}
	const words = wordsIn(head, locale)
	const badgeValue = head.badgeField ? record[String(head.badgeField)] : ''
	const badge =
		typeof badgeValue === 'string' || typeof badgeValue === 'number'
			? String(badgeValue).trim()
			: ''
	const meta = filledLine(words.meta, record, locale)
	const intro = fillTemplate(words.intro, record, { locale })
	if (badge === '' && meta === '' && intro.length === 0) {
		return null
	}
	return { badge, meta, intro }
}

/**
 * The head's buttons in the page language (board rijkshuisstijl/PtCase:
 * "Vraag stellen", "Verzoek aanvullen"): each opens the call to action of
 * the page that runs its `action`, with its own label over the form and its
 * `preset` fields filled in. A language in `translations` wins per word. A
 * button whose action no call to action on the page runs is left out, so a
 * page that offers no write (a case read under a mandate) draws none.
 *
 * A button may also name a row action the open record offers (`rowActions`,
 * board conduction/PtTicket: "Zet op opgelost"): it runs that action on the
 * record, as the record's own row button would, and is marked `row`.
 *
 * @param {object|null} head The portal's head for the page.
 * @param {string} locale The page language.
 * @param {Array<string>} actions The actions the page's calls to action run.
 * @param {Array<string>} [rowActions] The row actions the open record offers.
 * @return {Array<{key: string, action: string, label: string, preset: object, primary: boolean, row: boolean}>} The buttons, the first one primary.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 */
export function headButtons(head, locale, actions, rowActions = []) {
	if (!head || !Array.isArray(head.buttons) || !Array.isArray(actions)) {
		return []
	}
	const lang = String(locale || '')
	const onRecord = Array.isArray(rowActions) ? rowActions : []
	return head.buttons
		.filter(
			(button) =>
				button
				&& typeof button === 'object'
				&& (actions.includes(String(button.action || ''))
					|| onRecord.includes(String(button.action || ''))),
		)
		.map((button, i) => {
			const all =
				button.translations && typeof button.translations === 'object'
					? button.translations
					: {}
			const own = all[lang] || all[lang.split('-')[0]] || {}
			const label = String(own.label || button.label || '').trim()
			const preset =
				own.preset && typeof own.preset === 'object'
					? own.preset
					: button.preset && typeof button.preset === 'object'
						? button.preset
						: {}
			return {
				key: `${button.action}:${i}`,
				action: String(button.action),
				label,
				preset: { ...preset },
				primary: false,
				// An outlined button even when it is the first (`secondary`).
				secondary: button.secondary === true,
				// Runs a row action on the open record, not a call to action.
				row:
					!actions.includes(String(button.action))
					&& onRecord.includes(String(button.action)),
			}
		})
		.filter((button) => button.label !== '')
		.map((button, i, all) => ({
			...button,
			primary:
				!button.secondary && all.findIndex((one) => !one.secondary) === i,
		}))
}

/**
 * A head's `trail` or `foot` links in the page language: `{label, route}`,
 * the ones with both (record-head-trail-and-foot, board kvk/PtStatus).
 *
 * @param {object|null} head The head.
 * @param {'trail'|'foot'} key Which links.
 * @param {string} locale The page language.
 * @return {Array<{label: string, route: string}>} The links.
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
export function headLinks(head, key, locale) {
	const links = head && Array.isArray(head[key]) ? head[key] : []
	const lang = String(locale || '')
	return links
		.filter(
			(link) =>
				link
				&& typeof link === 'object'
				&& typeof link.route === 'string'
				&& link.route.startsWith('/')
				&& !link.route.startsWith('//'),
		)
		.map((link) => {
			const labels =
				link.labels && typeof link.labels === 'object' ? link.labels : {}
			const label = String(
				labels[lang] || labels[lang.split('-')[0]] || link.label || '',
			).trim()
			return { label, route: link.route }
		})
		.filter((link) => link.label !== '')
}

/**
 * The trail's last crumb, filled from the open record ("HR-2026-0412"), or ''.
 *
 * @param {object|null} head The head.
 * @param {object|null} record The open record.
 * @param {string} locale The page language.
 * @return {string} The crumb.
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */
export function trailCurrentOf(head, record, locale) {
	if (!head || !record) {
		return ''
	}
	return filledLine(wordsIn(head, locale).trailCurrent, record, locale)
}
