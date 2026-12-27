/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The environment users page state and filters (client-organisation-users REQ-COU-007 to REQ-COU-011).
 */

import assert from 'node:assert/strict'
import test from 'node:test'
import {
	filterUsers,
	notSignedIn,
	pageState,
} from '../src/site/widgets/nlEnvironmentUsers/environmentUsers.js'

const NOW = 1798416000
const DAY = 86400

test('a read list offers the actions the answer allows', () => {
	assert.deepEqual(pageState({ status: 200, state: 'read', actions: true }), {
		view: 'list',
		actions: true,
	})
	assert.deepEqual(pageState({ status: 200, state: 'read', actions: false }), {
		view: 'list',
		actions: false,
	})
})

test('no consent keeps the ticket notice and offers no action', () => {
	assert.deepEqual(
		pageState({ status: 200, state: 'no-consent', actions: false }),
		{ view: 'ticket', actions: false },
	)
	assert.deepEqual(
		pageState({ status: 403, state: 'unavailable', actions: false }),
		{ view: 'ticket', actions: false },
	)
})

test('an environment that does not answer shows no list and no actions', () => {
	assert.deepEqual(
		pageState({ status: 503, state: 'unavailable', actions: false }),
		{ view: 'unavailable', actions: false },
	)
	assert.deepEqual(
		pageState({ status: 0, state: 'unavailable', actions: false }),
		{ view: 'unavailable', actions: false },
	)
	assert.deepEqual(pageState({ status: 500, state: 'read', actions: true }), {
		view: 'unavailable',
		actions: false,
	})
})

test('the filters select status, 90 days without a sign-in and a name', () => {
	const users = [
		{
			id: 'a',
			displayName: 'Sanne de Vries',
			status: 'active',
			lastLogin: NOW - DAY,
		},
		{
			id: 'b',
			displayName: 'Piet Jansen',
			email: 'piet@noorderwaard.nl',
			status: 'active',
			lastLogin: NOW - 91 * DAY,
		},
		{ id: 'c', displayName: 'Kees Mulder', status: 'guest' },
		{ id: 'd', displayName: 'New', status: 'invited' },
	]
	assert.deepEqual(
		filterUsers(users, { status: 'active', now: NOW }).map((u) => u.id),
		['a', 'b'],
	)
	assert.deepEqual(
		filterUsers(users, { inactiveOnly: true, now: NOW }).map((u) => u.id),
		['b', 'c'],
	)
	assert.deepEqual(
		filterUsers(users, { search: 'NOORDERWAARD', now: NOW }).map((u) => u.id),
		['b'],
	)
	assert.deepEqual(filterUsers(null), [])
})

test('ninety days is the boundary, as on the server', () => {
	assert.equal(notSignedIn({ lastLogin: NOW - 90 * DAY + 1 }, NOW), false)
	assert.equal(notSignedIn({ lastLogin: NOW - 90 * DAY }, NOW), true)
	assert.equal(notSignedIn({}, NOW), true)
})

test('the commonground users page places nlEnvironmentUsers with the ticket as its no-consent view', async () => {
	const { readFileSync } = await import('node:fs')
	const site = JSON.parse(
		readFileSync('lib/Settings/sites/mijn-commonground.json', 'utf8'),
	)
	const pages = site.pages.filter(
		(entry) => entry.route === '/gebruikers-en-groepen',
	)
	assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'])
	for (const page of pages) {
		const block = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlEnvironmentUsers',
		)
		assert.ok(block, `${page.locale} places the users block`)
		assert.ok(
			block.props.ticketText !== ''
				&& block.props.ticketHref === '/mijn/pipelinq/organisationRequests',
		)
		assert.doesNotMatch(JSON.stringify(page), /—/, 'no em-dash')
	}
})
