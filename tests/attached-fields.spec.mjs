/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A request form attaches the current settings (client-environment-status REQ-CES-010).
 */

import assert from 'node:assert/strict'
import test from 'node:test'
import {
	attachedRow,
	attachedText,
	authoredAttachment,
	withAttached,
} from '../src/site/lib/attachedFields.js'

const ATTACH = {
	app: 'stackiq',
	collection: 'clientEnvironments',
	heading: 'Huidige instellingen',
	headings: { en: 'Current settings' },
	fields: [
		{ field: 'host', label: 'Adres', labels: { en: 'Address' } },
		{
			field: 'otherHosts',
			label: 'Ook bereikbaar op',
			labels: { en: 'Also answers on' },
		},
		{
			field: 'identityProvider',
			label: 'Inlogdienst',
			labels: { en: 'Identity provider' },
		},
		{
			field: 'secondFactorForAdmins',
			label: 'Tweede stap voor beheerders',
			labels: { en: 'Second step for administrators' },
		},
		'groupSync',
	],
}

const ROW = {
	host: 'werkplek.noorderwaard.nl',
	otherHosts: ['noorderwaard.cloud', ''],
	identityProvider: 'Keycloak',
	secondFactorForAdmins: true,
	groupSync: '',
}

test('a settings-change ticket starts from the current settings, in the page language', () => {
	assert.equal(
		attachedText(ROW, authoredAttachment(ATTACH, 'nl')),
		'Huidige instellingen\nAdres: werkplek.noorderwaard.nl\nOok bereikbaar op: noorderwaard.cloud\nInlogdienst: Keycloak\nTweede stap voor beheerders: ja',
	)
	assert.equal(
		attachedText(ROW, authoredAttachment(ATTACH, 'en')),
		'Current settings\nAddress: werkplek.noorderwaard.nl\nAlso answers on: noorderwaard.cloud\nIdentity provider: Keycloak\nSecond step for administrators: yes',
	)
})

test('no row or no values attaches nothing, and the form starts as the page says', () => {
	const attachment = authoredAttachment(ATTACH, 'nl')
	assert.equal(attachedText(null, attachment), '')
	assert.equal(attachedText({ groupSync: '' }, attachment), '')
	assert.deepEqual(
		withAttached(
			{ title: 'Instelling wijzigen: ' },
			{ text: '', into: 'description' },
		),
		{ title: 'Instelling wijzigen: ' },
	)
})

test('the attached text goes below what the page starts the field with', () => {
	assert.deepEqual(
		withAttached({ title: 'T' }, { text: 'A: b', into: 'description' }),
		{
			title: 'T',
			description: 'A: b',
		},
	)
	assert.deepEqual(
		withAttached(
			{ description: 'Wat ik wil:' },
			{ text: 'A: b', into: 'description' },
		),
		{ description: 'Wat ik wil:\n\nA: b' },
	)
})

test('an attachment without an app, a collection or a field is no attachment', () => {
	assert.equal(authoredAttachment(null), null)
	assert.equal(authoredAttachment({ app: 'stackiq', fields: ['host'] }), null)
	assert.equal(
		authoredAttachment({
			app: 'stackiq',
			collection: 'clientEnvironments',
			fields: [],
		}),
		null,
	)
	assert.equal(
		authoredAttachment({
			app: 'stackiq',
			collection: 'clientEnvironments',
			fields: ['host'],
		}).into,
		'description',
	)
})

test('with next, the attached record is the first planned update still to come', () => {
	const attachment = authoredAttachment({
		app: 'stackiq',
		collection: 'clientMaintenance',
		next: 'startsAt',
		fields: ['title'],
	})
	const now = Date.parse('2026-12-15T12:00:00Z')
	const rows = [
		{ title: 'Nextcloud 32.0.4', startsAt: '2026-11-22T02:00:00Z' },
		{ title: 'Nextcloud 33.0.3', startsAt: '2027-01-17T02:00:00Z' },
		{ title: 'Nextcloud 33.0.2', startsAt: '2026-12-20T02:00:00Z' },
	]
	assert.equal(attachedRow(rows, { ...attachment, now }).title, 'Nextcloud 33.0.2')
	assert.equal(
		attachedRow([rows[0]], { ...attachment, now }).title,
		'Nextcloud 32.0.4',
		'none to come: the first record',
	)
	assert.equal(
		attachedRow(rows, {
			...authoredAttachment({ app: 'a', collection: 'b', fields: ['title'] }),
			now,
		}).title,
		'Nextcloud 32.0.4',
	)
	assert.equal(attachedRow([], { ...attachment, now }), null)
})
