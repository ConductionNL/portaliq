/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The sign-in link block of the team page (client-organisation-users REQ-COU-006).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import {
	readSignInLink,
	signInSentence,
	sinceText,
} from '../src/site/widgets/nlOwnSignIn/signIn.js'

function tr (key, vars = {}) {
  return key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name] ?? ''))
}
const voice = { tr, locale: 'en' }

// REQ-COU-006: the link to the identity provider is shown.
test('a configured link names the provider, the domain and the date', () => {
	const text = signInSentence(
		{
			configured: true,
			provider: 'Entra ID',
			domain: 'zuiddrecht.nl',
			since: '2024-05-02',
		},
		voice,
	)
	assert.equal(
		text,
		'Your organisation signs in through Entra ID of zuiddrecht.nl since May 2, 2024.',
	)
})

test('a link without a usable date leaves the date out', () => {
	const text = signInSentence(
		{
			configured: true,
			provider: 'Entra ID',
			domain: 'zuiddrecht.nl',
			since: '',
		},
		voice,
	)
	assert.equal(
		text,
		'Your organisation signs in through Entra ID of zuiddrecht.nl.',
	)
	assert.equal(sinceText('not a date', 'en'), '')
})

// REQ-COU-006: no provider configured yet.
test('an organisation without a provider signs in with portal accounts', () => {
	assert.equal(
		signInSentence(
			{ configured: false, provider: '', domain: '', since: '' },
			voice,
		),
		'Your organisation signs in with portal accounts.',
	)
	assert.equal(signInSentence(null, voice), '')
})

// REQ-COU-006: only an administrator sees the block.
test('the reader asks the team sign-in route and tells a refusal from a failure', async () => {
	const calls = []
	const api = (answer) => ({
		request: async (method, path) => {
			calls.push(`${method} ${path}`)
			return answer
		},
	})
	const link = {
		configured: true,
		provider: 'Entra ID',
		domain: 'zuiddrecht.nl',
		since: '2024-05-02',
	}
	assert.deepEqual(
		await readSignInLink(api({ ok: true, status: 200, json: link })),
		{ link, forbidden: false, failed: false },
	)
	assert.deepEqual(
		await readSignInLink(api({ ok: false, status: 403, json: {} })),
		{ link: null, forbidden: true, failed: false },
	)
	assert.deepEqual(await readSignInLink(api({ ok: false, status: 0, json: {} })), {
		link: null,
		forbidden: false,
		failed: true,
	})
	assert.deepEqual(calls, [
		'GET /team/sign-in',
		'GET /team/sign-in',
		'GET /team/sign-in',
	])
})

test('the team page of the Conduction client portal places the block in both languages with a ticket link', () => {
	const site = JSON.parse(
		readFileSync('lib/Settings/sites/mijn-conduction.json', 'utf8'),
	)
	const pages = site.pages.filter((entry) => entry.route === '/team')
	assert.equal(pages.length, 2)
	for (const page of pages) {
		const block = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlOwnSignIn',
		)
		assert.ok(block, `${page.locale} places the sign-in block`)
		assert.equal(block.props.ticketHref, '/tickets/nieuw')
	}
})
