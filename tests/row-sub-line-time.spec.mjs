/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A row's sub line may name the time of a moment with `:time`
 * (row-sub-line-time). Keepiq's handover list uses it: once Fatima revealed
 * an item, Joris reads "Bekeken, nog niet bevestigd" with her name and the
 * time she opened it, and the row offers no reveal (keepiq portal-handover,
 * "Joris opens it after Fatima", board conduction/PtCredentials).
 */

process.env.TZ = 'Europe/Amsterdam'

const { test } = await import('node:test')
const assert = (await import('node:assert/strict')).default
const { dayAndTime, statusText, subtitleOf } = await import(
	'../src/site/components/mijn/displays.js'
)
const { offersRowAction } = await import('../src/shared/rowAction.js')

const now = new Date('2026-12-23T12:00:00+01:00')

// The block and the reveal action as keepiq's contribution declares them.
const block = {
	statusField: 'status',
	statusLabels: { shown: 'Bekeken, nog niet bevestigd' },
	subtitleTemplate: '{type} · Van {sentByName} · Verloopt {expiresAt}',
	subtitleTemplates: { shown: '{revealedByName} · {revealedAt:time}' },
}
const reveal = {
	id: 'revealCredential',
	rowField: 'itemId',
	rowWhen: { field: 'canReveal', in: [true] },
}

const shown = {
	itemId: 'item-1',
	label: 'API-sleutel OpenRegister',
	type: 'API-sleutel',
	status: 'shown',
	sentByName: 'Noor de Vries',
	expiresAt: '2026-12-30',
	revealedByName: 'Fatima el Idrissi',
	revealedAt: '2026-12-23T09:48:12+01:00',
	canReveal: false,
}

test('Joris reads who viewed the item and when, and gets no reveal', () => {
	assert.equal(
		statusText(shown, block, null, 'nl'),
		'Bekeken, nog niet bevestigd',
	)
	assert.equal(
		subtitleOf(shown, block, null, 'nl', now),
		'Fatima el Idrissi · 23 december om 09:48',
	)
	assert.equal(offersRowAction(reveal, shown), false)
})

test('an item still waiting reads its own sub line and offers the reveal', () => {
	const sent = {
		...shown,
		status: 'sent',
		revealedByName: '',
		revealedAt: '',
		canReveal: true,
	}
	assert.equal(
		subtitleOf(sent, block, null, 'nl', now),
		'API-sleutel · Van Noor de Vries · Verloopt 30 december',
	)
	assert.equal(offersRowAction(reveal, sent), true)
})

test('a moment reads its day and time, a date its day, nothing else', () => {
	const place = (field) => ({ field, locale: 'nl', now })
	assert.equal(dayAndTime(shown, place('revealedAt')), '23 december om 09:48')
	assert.equal(
		dayAndTime({ at: '2025-03-14T16:05:00+01:00' }, place('at')),
		'14 maart 2025 om 16:05',
	)
	assert.equal(dayAndTime({ at: '2026-12-23' }, place('at')), '23 december')
	assert.equal(dayAndTime({ at: '' }, place('at')), '')
	assert.equal(dayAndTime({ at: 'gisteren' }, place('at')), '')
	assert.equal(
		dayAndTime(shown, { field: 'revealedAt', locale: 'en', now }),
		'23 December at 09:48',
	)
})
