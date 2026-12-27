// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The display scheme a person chose (board conduction/PtAccount and
// PtAccountDark): read and stored over the bearer's own route, and applied
// to the page body as data-theme-dark or data-theme-light (the attributes
// thematiq's dark sets key on), or left to the device.
//
// @spec openspec/changes/portal-display-scheme/specs/portal-profile/spec.md#requirement-you-choose-light-dark-or-your-devices-scheme-req-ipp-009

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	applyScheme,
	fetchOwnScheme,
	knownScheme,
	saveOwnScheme,
	schemeOptions,
	themeOf,
} from '../src/site/displayScheme.js'

/** A body element that records its attributes. */
function fakeRoot() {
	const attributes = {}
	return {
		attributes,
		setAttribute(name, value) {
			attributes[name] = value
		},
		removeAttribute(name) {
			delete attributes[name]
		},
	}
}

/** A portal api that answers every call with this answer and records the calls. */
function fakeApi(answer) {
	const calls = []
	return {
		calls,
		async request(method, path, body = null) {
			calls.push({ method, path, body })
			return answer
		},
	}
}

test('a known scheme is kept and anything else follows the device', () => {
	assert.equal(knownScheme('dark'), 'dark')
	assert.equal(knownScheme('light'), 'light')
	assert.equal(knownScheme('device'), 'device')
	assert.equal(knownScheme('sepia'), 'device')
	assert.equal(knownScheme(undefined), 'device')
})

test('light and dark set their body attribute, following the device sets none', () => {
	assert.equal(themeOf('dark'), 'data-theme-dark')
	assert.equal(themeOf('light'), 'data-theme-light')
	assert.equal(themeOf('device'), null)
	assert.equal(themeOf('sepia'), null)
})

test('the scheme is applied on the body, one attribute at a time, and following the device removes both', () => {
	const body = fakeRoot()
	applyScheme(body, 'dark')
	assert.deepEqual(body.attributes, { 'data-theme-dark': '' })
	applyScheme(body, 'light')
	assert.deepEqual(body.attributes, { 'data-theme-light': '' })
	applyScheme(body, 'device')
	assert.deepEqual(body.attributes, {})
	assert.doesNotThrow(() => applyScheme(null, 'dark'))
})

test('the choice offers follow my device, light and dark, translated', () => {
	const dutch = {
		'Follow my device': 'Volg mijn apparaat',
		Light: 'Licht',
		Dark: 'Donker',
	}
	assert.deepEqual(
		schemeOptions((text) => dutch[text] ?? text),
		[
			{ value: 'device', label: 'Volg mijn apparaat' },
			{ value: 'light', label: 'Licht' },
			{ value: 'dark', label: 'Donker' },
		],
	)
})

test('the own scheme is read over the bearer route, and null when it fails', async () => {
	const api = fakeApi({ ok: true, json: { displayScheme: 'dark' } })
	assert.equal(await fetchOwnScheme(api), 'dark')
	assert.deepEqual(api.calls, [
		{ method: 'GET', path: '/identity/display-scheme', body: null },
	])
	assert.equal(await fetchOwnScheme(fakeApi({ ok: false, status: 401 })), null)
	assert.equal(await fetchOwnScheme(null), null)
})

test('a chosen scheme is stored over the bearer route; an unknown one never is', async () => {
	const api = fakeApi({ ok: true, json: { displayScheme: 'light' } })
	assert.equal(await saveOwnScheme(api, 'light'), 'light')
	assert.deepEqual(api.calls, [
		{
			method: 'PUT',
			path: '/identity/display-scheme',
			body: { displayScheme: 'light' },
		},
	])

	const never = fakeApi({ ok: true, json: { displayScheme: 'dark' } })
	assert.equal(await saveOwnScheme(never, 'sepia'), null)
	assert.equal(never.calls.length, 0)
	assert.equal(
		await saveOwnScheme(fakeApi({ ok: false, status: 400 }), 'dark'),
		null,
	)
})

test('the Weergave choice speaks Dutch, English, French and German', async () => {
	const { default: strings } =
		await import('../src/site/components/mijn/strings.js')
	assert.equal(strings.nl.Display, 'Weergave')
	assert.equal(
		strings.nl['Light, dark or follow your device.'],
		'Licht, donker of volg je apparaat.',
	)
	for (const locale of ['nl', 'en', 'fr', 'de']) {
		for (const option of schemeOptions((text) => strings[locale][text])) {
			assert.equal(
				typeof option.label,
				'string',
				`${locale} names ${option.value}`,
			)
			assert.notEqual(option.label, '', `${locale} names ${option.value}`)
		}
	}
	assert.deepEqual(
		schemeOptions((text) => strings.nl[text]).map((option) => option.label),
		['Volg mijn apparaat', 'Licht', 'Donker'],
	)
})

test('only a language card that shows the Weergave choice gets the signed-in shell', async () => {
	const { choosesScheme } = await import('../src/site/lib/blockProps.js')
	assert.equal(
		choosesScheme({
			widgetKey: 'nlLanguageNav',
			props: { cards: true, showScheme: true },
		}),
		true,
	)
	assert.equal(
		choosesScheme({ widgetKey: 'nlLanguageNav', props: { cards: true } }),
		false,
	)
	assert.equal(
		choosesScheme({ widgetKey: 'nlLinkList', props: { showScheme: true } }),
		false,
	)
	assert.equal(choosesScheme(null), false)
})

test('the language card draws the Weergave choice from the shell, and the editor offers it', async () => {
	const { readFileSync } = await import('node:fs')
	const vue = readFileSync(
		new URL(
			'../src/site/widgets/nlLanguageNav/NlLanguageNav.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(vue, /v-if="schemeShell"/)
	assert.match(vue, /data-testid="nl-display-scheme"/)
	assert.match(vue, /saveOwnScheme\(this\.schemeShell\?\.api, scheme\)/)
	assert.match(vue, /fetchOwnScheme\(this\.schemeShell\.api\)/)
	const { metaOf } = await import('../src/site/widgets/nlLanguageNav/meta.js')
	assert.ok(
		metaOf.fields.some(
			(field) => field.name === 'showScheme' && field.kind === 'boolean',
		),
	)
	assert.ok(
		!metaOf.fields.some((field) => field.name === 'mijn'),
		'the shell is never authored',
	)
})

test('the stored scheme is applied on every page once the person is signed in', async () => {
	const { applyOwnScheme } = await import('../src/site/displayScheme.js')
	const root = fakeRoot()
	assert.equal(
		await applyOwnScheme(
			fakeApi({ ok: true, json: { displayScheme: 'dark' } }),
			root,
		),
		'dark',
	)
	assert.deepEqual(root.attributes, { 'data-theme-dark': '' })
	assert.equal(
		await applyOwnScheme(fakeApi({ ok: false, status: 401 }), root),
		null,
	)
	assert.deepEqual(
		root.attributes,
		{ 'data-theme-dark': '' },
		'an unreadable scheme leaves the page as it is',
	)

	const { readFileSync } = await import('node:fs')
	const app = readFileSync(new URL('../src/site/App.vue', import.meta.url), 'utf8')
	assert.match(app, /'mijnContext\.api': \{\s*immediate: true,/)
	assert.match(app, /applyOwnScheme\(api, document\.body\)/)
})
