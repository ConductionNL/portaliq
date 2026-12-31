// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// Saving the notification settings on the inbox page (REQ-NAP-008, "A
// resident changes a setting"): a saved choice is taken from the server's
// answer and the page says "Uw keuzes zijn opgeslagen."; a refused save keeps
// the choices and says so.
//
// Usage:
//   node --test tests/notification-settings-save.spec.mjs
//
// @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-choices-live-on-the-inbox-page-req-nap-008

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { loadSfc } from './support/render-sfc.mjs'

const FILE = 'src/site/components/inbox/NotificationSettings.vue'

/**
 * A stand-in component whose api answers the save with `answer`.
 *
 * @param {object|null} answer What saveNotificationPreferences resolves to.
 * @return {object} The stand-in, with the choices it sent in `sent`.
 */
function settingsWith(answer) {
	const self = {
		busy: false,
		status: '',
		choices: { 'message.created': { email: false, push: true } },
		sent: null,
		t: (key) => key,
		api: {
			saveNotificationPreferences: async (choices) => {
				self.sent = choices
				assert.equal(self.busy, true, 'busy while the save runs')
				return answer
			},
		},
	}
	return self
}

test('a saved choice is the server answer, and the page says it is saved', async () => {
	const { methods } = await loadSfc(FILE)
	const answer = {
		preferences: {
			'case.updated': { email: true, push: true },
			'message.created': { email: false, push: true },
		},
	}
	const self = settingsWith(answer)

	await methods.save.call(self)

	assert.deepEqual(self.sent, { 'message.created': { email: false, push: true } })
	assert.deepEqual(self.choices, answer.preferences)
	assert.equal(self.status, 'Your choices are saved.')
	assert.equal(self.busy, false)
})

test('a refused save keeps the choices and says it could not save', async () => {
	const { methods } = await loadSfc(FILE)
	const self = settingsWith(null)

	await methods.save.call(self)

	assert.deepEqual(self.choices, { 'message.created': { email: false, push: true } })
	assert.equal(self.status, 'Your choices could not be saved. Try again.')
	assert.equal(self.busy, false)
})

test('the Dutch page says "Uw keuzes zijn opgeslagen." as board Berichten does', () => {
	const nl = JSON.parse(
		readFileSync(new URL('../src/shared/i18n/nl.json', import.meta.url), 'utf8'),
	)
	assert.equal(nl['Your choices are saved.'], 'Uw keuzes zijn opgeslagen.')
})
