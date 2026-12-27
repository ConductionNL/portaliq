// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// client-organisation-users REQ-COU-011: the admin settings' "Client
// environment users" section loads the broker settings, consent per
// environment and each client's environment, never shows the token, and
// sends only what staff typed.
//
// Usage:
//   node --test tests/environment-users-settings.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	loadEnvironmentUsersSettings,
	refusedFields,
	saveEnvironmentUsersSettings,
	settingsBody,
	settingsForm,
} from '../src/lib/environmentUsersSettings.js'

const ANSWER = {
	brokerUrl: 'https://broker.example',
	tokenSet: true,
	timeout: 15,
	environments: [{ environment: 'noorderwaard', consent: true }],
	clients: [{ organisation: 'org-1', environment: 'noorderwaard' }],
}

test('the form starts from the answer with an empty token field', () => {
	assert.deepEqual(settingsForm(ANSWER), {
		brokerUrl: 'https://broker.example',
		token: '',
		tokenSet: true,
		clearToken: false,
		timeout: '15',
		environments: [{ environment: 'noorderwaard', consent: true }],
		clients: [{ organisation: 'org-1', environment: 'noorderwaard' }],
	})
})

test('an empty answer gives the defaults', () => {
	const form = settingsForm({})
	assert.equal(form.timeout, '10')
	assert.equal(form.tokenSet, false)
	assert.deepEqual(form.environments, [])
	assert.deepEqual(form.clients, [])
})

test('an empty token is left out so the stored one stays', () => {
	const body = settingsBody(settingsForm(ANSWER))
	assert.equal('token' in body, false)
	assert.equal('clearToken' in body, false)
	assert.equal(body.timeout, '15')
})

test('a typed token is sent, and clearing wins over a typed token', () => {
	const form = settingsForm(ANSWER)
	form.token = ' new '
	assert.equal(settingsBody(form).token, 'new')
	form.clearToken = true
	assert.deepEqual(
		[settingsBody(form).clearToken, 'token' in settingsBody(form)],
		[true, false],
	)
})

test('rows without a name are left out and names are trimmed', () => {
	const form = settingsForm(ANSWER)
	form.environments.push({ environment: ' ', consent: true })
	form.environments.push({ environment: ' westerbrug ', consent: false })
	form.clients.push({ organisation: '', environment: 'x' })
	form.clients[0].environment = ''
	const body = settingsBody(form)
	assert.deepEqual(body.environments, [
		{ environment: 'noorderwaard', consent: true },
		{ environment: 'westerbrug', consent: false },
	])
	assert.deepEqual(body.clients, [{ organisation: 'org-1', environment: '' }])
})

test('a 400 names the refused fields; any other failure names none', () => {
	assert.deepEqual(
		refusedFields({
			response: { status: 400, data: { refused: ['brokerUrl'] } },
		}),
		['brokerUrl'],
	)
	assert.deepEqual(refusedFields({ response: { status: 500 } }), [])
	assert.deepEqual(refusedFields(new Error('network')), [])
})

test('load and save go through the given http client', async () => {
	const calls = []
	const http = {
		get: async (url) => {
			calls.push(['get', url])
			return { data: ANSWER }
		},
		put: async (url, body) => {
			calls.push(['put', url, body])
			return { data: { ...ANSWER, tokenSet: false } }
		},
	}
	const form = await loadEnvironmentUsersSettings(http, '/s')
	form.clearToken = true
	const stored = await saveEnvironmentUsersSettings(http, '/s', form)
	assert.equal(stored.tokenSet, false)
	assert.equal(calls[1][0], 'put')
	assert.equal(calls[1][2].clearToken, true)
})
