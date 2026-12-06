#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// greeting-intro-and-organisation.spec.mjs: the greeting line's bold values
// and the organisation button under it (greeting-intro-and-organisation-chooser).
//
// Usage:
//   node --test tests/greeting-intro-and-organisation.spec.mjs
//
// @spec openspec/changes/greeting-intro-and-organisation-chooser/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { greetingLinePartsFor, greetingOrganisationFor } from '../src/site/components/mijn/greeting.js'

const session = {
	organisationName: 'Bakkerij De Gouden Korst',
	organisationFacts: { kvkNumber: '90412736' },
}
const line = 'Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736.'

test('a named value is set apart in bold, the rest stays plain', () => {
	assert.deepEqual(greetingLinePartsFor(line, session, ['organisationName']), [
		{ text: 'Je bent ingelogd voor ', strong: false },
		{ text: 'Bakkerij De Gouden Korst', strong: true },
		{ text: ', KVK-nummer 90412736.', strong: false },
	])
})

test('two named values both turn bold, in line order', () => {
	const parts = greetingLinePartsFor(line, session, ['kvkNumber', 'organisationName'])
	assert.deepEqual(parts.filter((part) => part.strong).map((part) => part.text), ['Bakkerij De Gouden Korst', '90412736'])
	assert.equal(parts.map((part) => part.text).join(''), line)
})

test('without names, or with a name the session lacks, the line is one plain part', () => {
	assert.deepEqual(greetingLinePartsFor(line, session, []), [{ text: line, strong: false }])
	assert.deepEqual(greetingLinePartsFor(line, session, ['legalForm']), [{ text: line, strong: false }])
	assert.deepEqual(greetingLinePartsFor('', session, ['organisationName']), [])
})

test('the organisation button is filled from the session, in the page language', () => {
	const organisation = {
		label: 'Organisatie: {organisationName}, eigenaar',
		labels: { en: 'Organisation: {organisationName}, owner' },
		route: '/mijn/details',
	}
	assert.deepEqual(greetingOrganisationFor(organisation, session, 'nl'), {
		label: 'Organisatie: Bakkerij De Gouden Korst, eigenaar',
		route: '/mijn/details',
	})
	assert.equal(greetingOrganisationFor(organisation, session, 'en-GB').label, 'Organisation: Bakkerij De Gouden Korst, owner')
})

test('no button without a label, an in-site route or a value', () => {
	assert.equal(greetingOrganisationFor(null, session, 'nl'), null)
	assert.equal(greetingOrganisationFor({ label: 'Organisatie', route: 'https://example.org' }, session, 'nl'), null)
	assert.equal(greetingOrganisationFor({ label: 'Organisatie: {organisationName}', route: '/mijn' }, {}, 'nl'), null)
})
