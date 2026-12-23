#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sign-in-emblem-hex-cell.spec.mjs: on the full-bleed sign-in the set's light
// emblem takes the hex wave's origin cell, as on the workplace login (thematiq
// change login-hex-wave), and the account help in the panel reads in the
// panel's own text colour (lane portal-signin-logo-1221).
//
// Usage:
//   node --test tests/sign-in-emblem-hex-cell.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import {
	cssUrl,
	FULL_BLEED_ORIGIN,
	NARROW,
	PANEL_ORIGIN,
	waveOptions,
} from '../src/site/lib/signInWave.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const css = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')
const sfc = readFileSync(
	join(ROOT, 'src/site/components/chrome/SignInPage.vue'),
	'utf8',
)

/**
 * A computed style that answers custom properties from a map.
 *
 * @param {object} props Property name to value.
 * @return {{getPropertyValue: function(string): string}} The style.
 */
function style(props) {
	return { getPropertyValue: (name) => props[name] ?? '' }
}

test('cssUrl reads the address from a url() value', () => {
	assert.equal(cssUrl('url("/apps/x/emblem.svg")'), '/apps/x/emblem.svg')
	assert.equal(cssUrl(" url('/a b.svg') "), '/a b.svg')
	assert.equal(cssUrl('url(/plain.svg)'), '/plain.svg')
	assert.equal(cssUrl('none'), '')
	assert.equal(cssUrl(''), '')
	assert.equal(cssUrl(undefined), '')
})

test('the full-bleed wave beats from the origin the stylesheet names, with the emblem in it', () => {
	const options = waveOptions(
		style({
			'--pq-signin-wave-origin-x': ' 48px',
			'--pq-signin-wave-origin-y': '52px ',
			'--nldesign-emblem-inverse-url':
				' url("/apps/portaliq/img/emblem-white.svg")',
		}),
		true,
	)
	assert.deepEqual(options, {
		originX: '48px',
		originY: '52px',
		emblem: '/apps/portaliq/img/emblem-white.svg',
	})
})

test('without the stylesheet the workplace origin applies, and no emblem without a light one', () => {
	assert.deepEqual(waveOptions(style({}), true), {
		...FULL_BLEED_ORIGIN,
		emblem: '',
	})
	assert.deepEqual(waveOptions(null, true), { ...FULL_BLEED_ORIGIN, emblem: '' })
	assert.deepEqual(FULL_BLEED_ORIGIN, { originX: '100px', originY: '84px' })
})

test('a half panel keeps its own origin and draws no emblem', () => {
	assert.deepEqual(
		waveOptions(
			style({ '--nldesign-emblem-inverse-url': 'url(/e.svg)' }),
			false,
		),
		PANEL_ORIGIN,
	)
})

test('the narrow origin is the workplace login one, under the same width', () => {
	assert.equal(NARROW, '(max-width: 719px)')
	const narrow = css.slice(
		css.indexOf('@media (max-width: 719px) {\n\t/* the workplace login'),
	)
	assert.match(narrow, /--pq-signin-wave-origin-x: 48px;/)
	assert.match(narrow, /--pq-signin-wave-origin-y: 52px;/)
	assert.match(css, /--pq-signin-wave-origin-x: 100px;/)
	assert.match(css, /--pq-signin-wave-origin-y: 84px;/)
})

test('the lockup is the wordmark beside the origin cell, no emblem of its own', () => {
	const start = css.indexOf('.pq-signin__lockup {\n')
	const rule = css.slice(start, css.indexOf('\n}\n', start))
	assert.match(
		rule,
		/var\(--pq-signin-wave-origin-x\) \+ var\(--pq-signin-wordmark-gap\)/,
	)
	assert.match(rule, /var\(--nldesign-logo-inverse-url, none\)/)
	assert.doesNotMatch(rule, /var\(--nldesign-emblem/)
})

test('the sign-in hands the wave its options and follows the narrow width', () => {
	assert.match(
		sfc,
		/import \{ NARROW, waveOptions \} from '\.\.\/\.\.\/lib\/signInWave\.js'/,
	)
	assert.match(sfc, /mountHexWave\(host, this\.waveOrigin\(\)\)/)
	assert.match(sfc, /matchMedia\(NARROW\)/)
	assert.match(sfc, /this\.wave\?\.update\(this\.waveOrigin\(\)\)/)
})

test('the account help in the panel takes the panel text colour, paragraph and link too', () => {
	assert.match(
		css,
		/\.pq-signin__account-help--panel \.pq-signin__account-help-text\.utrecht-paragraph \{\n\tcolor: inherit;/,
	)
	assert.match(
		css,
		/\.pq-signin__account-help--panel \.utrecht-link \{\n\tcolor: inherit;\n\ttext-decoration: underline;/,
	)
})

test('a full-page sign-in keeps room above the panel for the emblem below the wide layout', () => {
	const rule =
		/\.pq-signin--full-bleed,\n\t\.pq-site--full-page-signin \.pq-signin--split\.pq-signin--full-bleed \{\n\t\tpadding-block-start: (\d+)px;/g
	const found = [...css.matchAll(rule)].map((m) => Number(m[1]))
	assert.deepEqual(found, [144, 112])
})
