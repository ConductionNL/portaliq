// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The sign-in page may speak each language of the site: the cards and the
// page text come from `authentication.translations[locale]`.

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { signInRoutes } from '../src/site/lib/authApi.js'
import { authenticationIn } from '../src/site/lib/signInText.js'

const auth = {
	modes: ['public', 'digid'],
	modeLabels: { digid: { title: 'Met DigiD', button: 'Inloggen met DigiD' } },
	signInPage: {
		title: 'Inloggen op MijnOverheid (voorbeeld)',
		intro: 'Log in met DigiD.',
	},
	translations: {
		en: {
			modeLabels: {
				digid: { title: 'With DigiD', button: 'Log in with DigiD' },
			},
			signInPage: {
				title: 'Log in to MijnOverheid (example)',
				intro: 'Log in with DigiD.',
			},
		},
	},
}

test('an English page reads the English cards and page text', () => {
	const en = authenticationIn(auth, 'en')
	assert.equal(en.signInPage.title, 'Log in to MijnOverheid (example)')
	assert.equal(en.modeLabels.digid.button, 'Log in with DigiD')
	assert.deepEqual(en.modes, ['public', 'digid'])
})

test('a regional tag reads its language; another language keeps the site text', () => {
	assert.equal(
		authenticationIn(auth, 'en-GB').signInPage.intro,
		'Log in with DigiD.',
	)
	assert.equal(
		authenticationIn(auth, 'nl').signInPage.title,
		'Inloggen op MijnOverheid (voorbeeld)',
	)
	assert.equal(authenticationIn(auth, '').modeLabels.digid.title, 'Met DigiD')
	assert.deepEqual(authenticationIn(null, 'en'), {})
})

test('a translation that has no page text leaves the site text out, not in Dutch', () => {
	const only = {
		...auth,
		translations: { en: { modeLabels: auth.translations.en.modeLabels } },
	}
	assert.equal(authenticationIn(only, 'en').signInPage, undefined)
})

test('the DigiD route takes the English button', () => {
	const site = {
		slug: 'mijnoverheid-voorbeeld',
		authentication: authenticationIn(auth, 'en'),
	}
	const [way] = signInRoutes(site, { authBase: '/api', t: (s) => s })
	assert.equal(way.mode, 'digid')
	assert.equal(way.label, 'Log in with DigiD')
	assert.equal(way.card.title, 'With DigiD')
})
