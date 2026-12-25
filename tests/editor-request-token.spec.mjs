// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
// The editor's request token on the site page, fetched from the instance
// address rather than a guessed webroot (portal-in-place-editing REQ-PIE-006).
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { primeRequestToken } from '../src/editor/requestToken.js'

const answer = (ok, body) => async () => ({ ok, json: async () => body })

test('the token from the instance is set', async () => {
	const set = []
	const asked = []
	const fetch = async (url, init) => {
		asked.push([url, init.credentials])
		return { ok: true, json: async () => ({ token: 'tok-1' }) }
	}
	assert.equal(await primeRequestToken({ fetch, url: 'http://nc/csrftoken', set: (t) => set.push(t) }), true)
	assert.deepEqual(set, ['tok-1'])
	assert.deepEqual(asked, [['http://nc/csrftoken', 'same-origin']])
})

test('a refused, empty or failed answer sets nothing', async () => {
	const set = []
	const keep = (t) => set.push(t)
	assert.equal(await primeRequestToken({ fetch: answer(false, {}), url: 'u', set: keep }), false)
	assert.equal(await primeRequestToken({ fetch: answer(true, { token: '' }), url: 'u', set: keep }), false)
	assert.equal(await primeRequestToken({ fetch: async () => { throw new Error('offline') }, url: 'u', set: keep }), false)
	assert.deepEqual(set, [])
})

test('the editor primes the token at the instance address when it mounts', () => {
	const main = readFileSync(new URL('../src/editor/siteEditorMain.js', import.meta.url), 'utf8')
	assert.match(main, /primeRequestToken\(\s*\{\s*fetch:\s*window\.fetch\.bind\(\s*window,?\s*\),\s*url:\s*instanceUrl\(\s*'\/csrftoken',?\s*\),\s*set:\s*setRequestToken\s*,?\s*\},?\s*\)/)
})
