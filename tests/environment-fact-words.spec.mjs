// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Mijn Conduction words the environment facts as board conduction/PtEnvironment
// does (Nextcloud, Host), and gives the English page English words for every
// stackiq environment label and value that rendered in Dutch.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { portalTextsFor } from '../src/site/lib/portalTexts.js'

const site = JSON.parse(
	readFileSync(
		new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		'utf8',
	),
)
const texts = site.portal.texts

test('the Dutch page words two environment facts as the board does', () => {
	const nl = portalTextsFor(texts, 'nl')
	assert.equal(nl['Nextcloud-versie'], 'Nextcloud')
	assert.equal(nl['Gehost door'], 'Host')
})

test('the English page has English words for the environment labels and values', () => {
	const en = portalTextsFor(texts, 'en')
	const expected = {
		Soort: 'Kind',
		'Gehost door': 'Host',
		Locatie: 'Location',
		Ondersteuning: 'Support',
		'Certificaat geldig tot': 'Certificate valid until',
		'Klant sinds': 'Client since',
		'Eigen omgeving': 'Own environment',
		'Zelf gehost': 'Self-hosted',
		Gepland: 'Planned',
		Opgeheven: 'Closed down',
		Nederland: 'Netherlands',
		'Europese Unie': 'European Union',
		'Verenigde Staten': 'United States',
		Elders: 'Elsewhere',
	}
	for (const [dutch, english] of Object.entries(expected)) {
		assert.equal(en[dutch], english, dutch)
	}
})
