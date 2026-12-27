/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The brand header's one action resolved to a link (board
 * commonground/PtHeader): a site route, an https address on another site,
 * or nothing.
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { brandActionLink } from '../src/site/components/chrome/brandAction.js'

const ctx = { locale: 'nl', session: null, hrefFor: (route) => `/site${route}` }

test('a site route resolves through hrefFor', () => {
	assert.deepEqual(
		brandActionLink({ route: ' /aanvragen ', label: 'Aanvragen' }, ctx),
		{
			route: '/aanvragen',
			href: '/site/aanvragen',
			label: 'Aanvragen',
			primary: false,
		},
	)
})

test('an https address on another site is an ordinary link, filled when primary', () => {
	const action = {
		href: 'https://commonground.nu/aanvragen',
		label: { nl: 'Omgeving aanvragen', en: 'Request an environment' },
		appearance: 'primary',
	}
	assert.deepEqual(brandActionLink(action, ctx), {
		route: '',
		href: 'https://commonground.nu/aanvragen',
		label: 'Omgeving aanvragen',
		primary: true,
	})
})

test('anything else draws nothing', () => {
	assert.equal(brandActionLink({ route: '//evil.example', label: 'x' }, ctx), null)
	assert.equal(
		brandActionLink({ route: 'https://example.org', label: 'x' }, ctx),
		null,
		'a route off the site',
	)
	assert.equal(
		brandActionLink({ href: 'http://plain.example', label: 'x' }, ctx),
		null,
	)
	assert.equal(
		brandActionLink({ href: 'javascript:alert(1)', label: 'x' }, ctx),
		null,
	)
	assert.equal(brandActionLink({ route: '/x' }, ctx), null)
	assert.equal(brandActionLink(null, ctx), null)
})

test('a visitors-only action is gone once signed in', () => {
	const action = { route: '/aanvragen', label: 'Aanvragen', signedOutOnly: true }
	assert.notEqual(brandActionLink(action, ctx), null)
	assert.equal(brandActionLink(action, { ...ctx, session: { uid: 'a' } }), null)
})
