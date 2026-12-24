// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtEnvironment draws "Open de omgeving" beside the title:
// a head button that opens the host of the visitor's own environment. The
// button names a field of the head's rows (`linkField`); the site opens it
// over https and never another scheme.

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	drawableHeadButtons,
	headActions,
	headRecord,
	linkedHeadButtons,
	rowLinkHref,
} from '../src/site/lib/pageHead.js'

test('a bare host opens over https, an https address as it is', () => {
	assert.equal(
		rowLinkHref('zuiddrecht.conduction.cloud'),
		'https://zuiddrecht.conduction.cloud/',
	)
	assert.equal(
		rowLinkHref(' Zuiddrecht.Conduction.Cloud '),
		'https://zuiddrecht.conduction.cloud/',
	)
	assert.equal(
		rowLinkHref('https://zuiddrecht.conduction.cloud/apps/files'),
		'https://zuiddrecht.conduction.cloud/apps/files',
	)
})

test('any other value gives no address', () => {
	for (const value of [
		'',
		null,
		42,
		'localhost',
		'javascript:alert(1)',
		'http://zuiddrecht.conduction.cloud',
		'https://user:pw@zuiddrecht.conduction.cloud',
		'//zuiddrecht.conduction.cloud',
		'zuiddrecht.conduction.cloud/apps',
		'data:text/html,hi',
	]) {
		assert.equal(rowLinkHref(value), '', String(value))
	}
})

test('a head keeps a link button only with words and a plain field name', () => {
	const buttons = headActions(
		[
			{
				linkField: 'host',
				label: 'Open de omgeving',
				labels: { en: 'Open the environment' },
				tone: 'primary',
			},
			{ linkField: 'not a field', label: 'Weg' },
			{ linkField: 'host', label: '' },
			{ route: '/aanvragen', label: 'Vraag een app aan' },
		],
		'en',
	)
	assert.deepEqual(buttons, [
		{
			action: '',
			linkField: 'host',
			label: 'Open the environment',
			tone: 'primary',
		},
		{
			action: '',
			route: '/aanvragen',
			label: 'Vraag een app aan',
			tone: 'secondary',
		},
	])
})

test('a link button takes its address from the first own row and drops without one', () => {
	const buttons = headActions(
		[
			{ linkField: 'host', label: 'Open de omgeving', tone: 'primary' },
			{ route: '/aanvragen', label: 'Vraag een app aan' },
		],
		'nl',
	)
	const record = headRecord([
		[{ host: 'zuiddrecht.conduction.cloud' }, { host: 'other.example.nl' }],
	])
	const linked = linkedHeadButtons(buttons, record)
	assert.equal(linked[0].href, 'https://zuiddrecht.conduction.cloud/')
	assert.equal(linked[1].route, '/aanvragen')
	assert.equal(drawableHeadButtons({ actions: linked }).length, 2)

	assert.deepEqual(
		linkedHeadButtons(
			buttons,
			headRecord([[{ host: 'javascript:alert(1)' }]]),
		).map((one) => one.label),
		['Vraag een app aan'],
	)
	assert.deepEqual(
		linkedHeadButtons(buttons, headRecord([null])).map((one) => one.label),
		['Vraag een app aan'],
	)
	assert.deepEqual(linkedHeadButtons(null, {}), [])
})

test('an unlinked link button is never drawn', () => {
	assert.equal(
		drawableHeadButtons({
			actions: [{ action: '', linkField: 'host', label: 'Open' }],
		}).length,
		0,
	)
})

test('the merged row lets an earlier collection win a field both carry', () => {
	assert.deepEqual(
		headRecord([
			[{ host: 'a.example.nl' }],
			[{ host: 'b.example.nl', kind: 'x' }],
		]),
		{
			host: 'a.example.nl',
			kind: 'x',
		},
	)
	assert.deepEqual(headRecord(undefined), {})
})

test('the link button draws the open-in-new arrow of the board', async () => {
	const { headIconPath } = await import('../src/site/lib/pageHead.js')
	assert.match(headIconPath({ icon: 'OpenInNew' }), /^M14,3V5H17\.59/)
})
