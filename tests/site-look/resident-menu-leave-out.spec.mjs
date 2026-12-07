#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// resident-menu-leave-out.spec.mjs: a portal may leave items of the own area
// out of the resident menu by name, so the school portals have no generic
// "Mijn zaken en verzoeken" group their boards do not draw (resident-menu-leave-out).
//
// Usage:
//   node --test tests/site-look/resident-menu-leave-out.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { buildNav, shellSections } from '../../src/shared/portalNav.js'
import { residentMenuGroups } from '../../src/site/lib/residentMenu.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..')
const t = (key) => ({ 'My cases and requests': 'Mijn zaken en verzoeken' })[key] || key
const CONTRIBUTIONS = {
	contributions: [],
	tasks: { enabled: true },
}

/**
 * The menu's groups with the given items left out.
 *
 * @param {Array<string>|null} leaveOut The names.
 * @return {Array<{title: string, names: Array<string>}>} Title and item names per group.
 */
function menu(leaveOut) {
	const nav = buildNav(
		CONTRIBUTIONS.contributions,
		t,
		shellSections({
			session: { subjectRef: 's1' },
			contributions: CONTRIBUTIONS,
			threads: [],
			news: [],
		}),
	)
	return residentMenuGroups(nav, { t, unread: 0, hrefFor: (route) => route, recordRows: {}, layout: null, leaveOut }).map(
		(group) => ({
			title: group.title,
			names: group.items.map((item) => item.name),
		}),
	)
}

test('without leaveOut the site builds its "Mijn zaken en verzoeken" group', () => {
	assert.ok(menu(null).some((group) => group.title === 'Mijn zaken en verzoeken'))
})

test('leaving its items out removes the group and nothing else', () => {
	const before = menu(null).filter((group) => group.title !== 'Mijn zaken en verzoeken')
	const after = menu(['cases', 'tasks', 'access'])
	assert.ok(!after.some((group) => group.title === 'Mijn zaken en verzoeken'))
	assert.deepEqual(after, before)
})

test('the site hands the portal list to the menu in every place', () => {
	const app = readFileSync(join(ROOT, 'src/site/App.vue'), 'utf8')
	assert.match(app, /residentMenuSource\(\) \{[^}]*leaveOut: this\.site\?\.residentMenu\?\.leaveOut,/)
	// Beside the content, in the menu block, in the header bar
	// (residentMenu.inHeader), and where the header bar marks the current
	// route (Mijn zaken on a case page, #3876).
	assert.equal(app.split('residentMenuGroups(this.nav, this.residentMenuSource)').length - 1, 4)
})

test('Zuiddrecht leaves out the contributed pages its MyMenu board does not draw', () => {
	const site = JSON.parse(
		readFileSync(join(ROOT, 'lib/Settings/sites/zuiddrecht.json'), 'utf8'),
	)
	const find = (node) => {
		if (node === null || typeof node !== 'object') return null
		if (node.residentMenu) return node.residentMenu
		for (const value of Object.values(node)) {
			const found = find(value)
			if (found) return found
		}
		return null
	}
	const leaveOut = find(site).leaveOut
	for (const name of [
		'decidiq:citizenReactions',
		'decidiq:motionsOpenForAdvice',
		'opencatalogi:dossiers',
		'pipelinq:requests',
		'zaakafhandelapp:citizenZaken',
	]) {
		assert.ok(leaveOut.includes(name), name)
	}
	// The board's own items stay.
	for (const name of ['cases', 'tasks', 'access', 'inbox', 'details', 'account']) {
		assert.ok(!leaveOut.includes(name), name)
	}
})

test('a locked (step-up) entry goes by app:collection, so leaveOut reaches it', () => {
	// Mijn Zuidwaard: pipelinq's "Mijn afspraken" stayed in the menu although
	// the portal left out pipelinq:customerBookings (its name was "pipelinq:").
	const nav = buildNav([], t, {
		...shellSections({ session: { subjectRef: 's1' }, contributions: CONTRIBUTIONS, threads: [], news: [] }),
		stepUp: [{ app: 'pipelinq', collection: 'customerBookings', label: 'Mijn afspraken', minTrust: 'substantial' }],
	})
	const groups = (leaveOut) =>
		residentMenuGroups(nav, { hrefFor: (route) => route, layout: null, leaveOut, recordRows: {}, t, unread: 0 }).map((group) => group.title)
	assert.ok(groups(null).includes('pipelinq'))
	assert.ok(!groups(['pipelinq:customerBookings']).includes('pipelinq'))
})

test('a name is made distinct only against an item still in the menu', () => {
	// Mijn Zuidwaard: planninq's "Mijn afspraken" read "Mijn afspraken (Mijn project)"
	// after pipelinq's same-named entry was left out.
	const contributions = [
		{ app: 'planninq', label: 'Planninq', pages: [{ id: 'clientAppointments', label: 'Mijn afspraken', group: 'Mijn project' }] },
		{ app: 'pipelinq', label: 'Pipelinq', pages: [{ id: 'customerBookings', label: 'Mijn afspraken', group: 'Afspraken en klantenkaart' }] },
	]
	const fill = (key, vars) => (vars ? key.replace(/\{(\w+)\}/g, (match, name) => vars[name]) : key)
	const nav = buildNav(contributions, fill, shellSections({ session: { subjectRef: 's1' }, contributions: CONTRIBUTIONS, threads: [], news: [] }))
	const names = (leaveOut) =>
		residentMenuGroups(nav, { hrefFor: (route) => route, layout: null, leaveOut, recordRows: {}, t: fill, unread: 0 })
			.flatMap((group) => group.items.map((item) => item.name))
	assert.equal(names(null).filter((name) => String(name).startsWith('Mijn afspraken (')).length, 2)
	assert.ok(names(['pipelinq:customerBookings']).includes('Mijn afspraken'))
})
