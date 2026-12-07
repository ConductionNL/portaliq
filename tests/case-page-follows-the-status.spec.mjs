#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// case-page-follows-the-status.spec.mjs: an open case page reads the case
// again in place when the portal sets caseRefreshSeconds, so a status the
// handler sets shows without a reload; a read is skipped while the resident is
// typing or confirming, and with the setting at 0 nothing is read again.
//
// Usage:
//   node --test tests/case-page-follows-the-status.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { mountSfc } from './support/mount-sfc.mjs'
import { t } from './support/page-instance.mjs'

const VUE = 'src/site/components/e/CitizenCase.vue'

/**
 * A case read with the given status label.
 *
 * @param {string} label The status label.
 * @return {object} The read.
 */
function caseRead(label) {
	return {
		case: { id: 'c-1' },
		writableSet: { fields: {}, writable: [], window: { open: false, reason: '' }, documents: { open: false, reason: '' }, status: { label } },
		documents: [],
		withdrawal: { declared: false },
		questions: [],
	}
}

/**
 * A portal api whose case reads answer `reads` in turn.
 *
 * @param {Array<object>} reads The reads.
 * @return {object} The api, counting `reads`.
 */
function api(reads) {
	return {
		count: 0,
		async fetchCitizenCase() {
			this.count++
			return reads.shift() || null
		},
		async fetchCollection() {
			return []
		},
	}
}

/**
 * Mount the case page over one first read.
 *
 * @param {object} portal The api.
 * @return {Promise<object>} The page.
 */
function mount(portal) {
	return mountSfc(VUE, {
		api: portal,
		t,
		locale: 'nl',
		collection: { id: 'cases', register: 'dossiq', schema: 'case' },
		row: { id: 'c-1' },
		taskCollections: [],
		initialTaskReads: [],
		initialData: caseRead('Ontvangen'),
	})
}

test('site: a refresh shows the status the handler set, without a loading state', async () => {
	const portal = api([caseRead('In behandeling')])
	const page = await mount(portal)

	await page.vm.refresh()
	await page.flush()

	assert.equal(portal.count, 1)
	assert.equal(page.vm.loading, false)
	assert.equal(page.vm.data.writableSet.status.label, 'In behandeling')
})

test('site: no refresh while the resident is confirming or typing', async () => {
	const portal = api([caseRead('In behandeling')])
	const page = await mount(portal)

	page.vm.confirming = true
	await page.vm.refresh()
	page.vm.confirming = false
	page.vm.draft = { omschrijving: 'half getypt' }
	await page.vm.refresh()

	assert.equal(portal.count, 0)
	assert.equal(page.vm.data.writableSet.status.label, 'Ontvangen')
})

test('site: a failed read keeps what the page shows', async () => {
	const portal = api([])
	const page = await mount(portal)

	await page.vm.refresh()

	assert.equal(portal.count, 1)
	assert.equal(page.vm.data.writableSet.status.label, 'Ontvangen')
})

test('site: without the portal setting the page sets no timer', async () => {
	const page = await mount(api([]))

	page.vm.startFollowing()

	assert.ok(!page.vm.followTimer)
})
