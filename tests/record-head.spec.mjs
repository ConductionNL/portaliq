// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own head over an open record (recordHeads): board
// rijkshuisstijl/PtCase's status badge, meta line and intro.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { filledHead, recordHeadFor } from '../src/site/lib/recordHead.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const HEAD = {
	collection: 'mijnZaken',
	app: 'dossiq',
	badgeField: 'statusPublicLabel',
	meta: 'Ministerie van Voorbeeldzaken · zaaknummer {identifier} · {caseTypeTitle}',
	intro: 'Ingediend op {startDate}. De termijn staat stil: {termNote}. U krijgt uiterlijk {deadline} een besluit.',
	translations: { en: { meta: 'Ministry of Example Affairs · case number {identifier}', intro: 'Submitted on {startDate}.' } },
}

const CASE = {
	identifier: 'MVZ-2026-1187',
	statusPublicLabel: 'In behandeling',
	startDate: '2026-11-04T16:12:00+01:00',
	deadline: '2026-12-30',
}

test('the head for its page, named by collection and app', () => {
	assert.equal(recordHeadFor([HEAD], { app: 'dossiq', collection: 'mijnZaken' }), HEAD)
	assert.equal(recordHeadFor([HEAD], { app: 'pipelinq', collection: 'mijnZaken' }), null)
	assert.equal(recordHeadFor([HEAD], { app: 'dossiq', collection: 'berichten' }), null)
	assert.equal(recordHeadFor(null, { collection: 'mijnZaken' }), null)
})

test('filled from the record, a part or sentence without its value left out', () => {
	assert.deepEqual(filledHead(HEAD, CASE, 'nl'), {
		badge: 'In behandeling',
		meta: 'Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187',
		intro: ['Ingediend op 4 november 2026.', 'U krijgt uiterlijk 30 december 2026 een besluit.'],
	})
})

test('in English', () => {
	assert.deepEqual(filledHead(HEAD, CASE, 'en-GB'), {
		badge: 'In behandeling',
		meta: 'Ministry of Example Affairs · case number MVZ-2026-1187',
		intro: ['Submitted on 4 November 2026.'],
	})
})

test('no record, or nothing to show, draws no head', () => {
	assert.equal(filledHead(HEAD, null, 'nl'), null)
	assert.equal(filledHead(null, CASE, 'nl'), null)
	assert.equal(filledHead({ collection: 'mijnZaken', meta: 'zaaknummer {identifier}' }, {}, 'nl'), null)
})

test('the ministry portal words its case head, nl and en, and the page draws it', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijnoverheid-voorbeeld.json'))
	const head = recordHeadFor(site.portal.recordHeads, { app: 'dossiq', collection: 'mijnZaken' })
	assert.equal(head.badgeField, 'statusPublicLabel')
	assert.equal(filledHead(head, CASE, 'nl').meta, 'Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187')
	assert.equal(filledHead(head, CASE, 'en').intro.join(' '), 'Submitted on 4 November 2026. You will get a decision by 30 December 2026.')
	assert.ok(!JSON.stringify(site.portal.recordHeads).includes('—'), 'no em-dash')
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /data-testid="record-head-badge"/)
	assert.match(page, /data-testid="record-head-intro"/)
	assert.match(page, /recordHeadFor\(this\.portal\?\.recordHeads/)
})
