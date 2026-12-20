#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// notification-settings-rows.spec.mjs: which rows the notification settings
// show. Case changes and new messages always; news only when an app on the
// portal sends it (portal-notifications-and-preferences REQ-NAP-014).
//
// Usage:
//   node --test tests/notification-settings-rows.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const FILE = 'src/site/components/inbox/NotificationSettings.vue'
const t = (key) => key

/**
 * Render the settings with the given contributions.
 *
 * @param {object|null} contributions The portal's contributions.
 * @return {Promise<string>} The HTML.
 */
async function render(contributions) {
	const settings = await loadSfc(FILE)
	return renderComponent(settings, {
		api: {},
		t,
		initial: { preferences: {} },
		contributions,
	})
}

/**
 * The row labels, in order.
 *
 * @param {string} html The rendered settings.
 * @return {Array<string>} The labels.
 */
function rows(html) {
	return [
		...html.matchAll(
			/<th scope="row" class="utrecht-table__header-cell">([^<]*)<\/th>/g,
		),
	].map((match) => match[1])
}

test('a portal where no app sends news shows the two default rows only', async () => {
	const none = await render({
		contributions: [{ app: 'dossiq', notifications: ['dossiq.status.changed'] }],
	})
	assert.deepEqual(rows(none), ['Changes on your cases', 'New messages'])
	assert.deepEqual(rows(await render(null)), [
		'Changes on your cases',
		'New messages',
	])
})

test('a portal where an app sends news shows the news row as well', async () => {
	const withNews = await render({
		contributions: [{ app: 'pipelinq', notifications: ['pipelinq.news'] }],
	})
	assert.deepEqual(rows(withNews), [
		'Changes on your cases',
		'New messages',
		'News',
	])
})
