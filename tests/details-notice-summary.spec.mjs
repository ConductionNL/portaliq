#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// details-notice-summary.spec.mjs: My details sums up the resident's notice
// choices in one line, per kind the portal names in `detailsNotices`, with a
// link to the messages page (board zuidwaard/PtAccount, 'Berichten en
// meldingen'). News is said only when an app on the portal sends news.
//
// Usage: node --test tests/details-notice-summary.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { noticeIsOn, noticeSentences } from '../src/site/pages/e/noticeSummary.js'

const { mountSfc } = await import('./support/mount-sfc.mjs')

const PAGE = 'src/site/pages/e/RegisteredDetailsPage.vue'
const t = (key, vars = {}) => key.replace(/\{(\w+)\}/g, (_, n) => String(vars[n] ?? ''))
const PERSON = { available: true, kind: 'person', person: { name: 'Wilma Brands' } }
const NEWS = { contributions: [{ app: 'pipelinq', notifications: ['pipelinq.news'] }] }

test('a kind without a choice is on, except news; news is on through any channel', () => {
	assert.equal(noticeIsOn({}, 'message.created'), true)
	assert.equal(noticeIsOn({ 'message.created': { email: false, push: true } }, 'message.created'), false)
	assert.equal(noticeIsOn({}, 'news'), false)
	assert.equal(noticeIsOn({ news: { push: true } }, 'news'), true)
	assert.equal(noticeIsOn(null, 'case.updated'), true)
})

test('the sentences follow the portal order; news only when sent; nothing without choices', () => {
	const answer = { preferences: { 'message.created': { email: true } } }
	assert.deepEqual(noticeSentences(['message.created', 'news'], answer, true), [
		'E-mail about a new message is on.',
		'News is off.',
	])
	assert.deepEqual(noticeSentences(['news', 'message.created'], answer, false), ['E-mail about a new message is on.'])
	assert.deepEqual(noticeSentences(['case.updated', 'sms'], { preferences: { 'case.updated': { email: false } } }, true), [
		'E-mail about a change on a case is off.',
	])
	assert.deepEqual(noticeSentences(['message.created'], null, true), [])
	assert.deepEqual(noticeSentences(null, answer, true), [])
})

test('My details draws the card with the link to the messages page, only when the portal names kinds', async () => {
	const navigated = []
	const props = {
		api: {},
		t,
		locale: 'nl',
		initialDetails: PERSON,
		contributions: NEWS,
		navigate: (route) => navigated.push(route),
		initialNotices: { preferences: { 'message.created': { email: true }, news: { email: false } } },
	}
	const page = await mountSfc(PAGE, { ...props, portal: { detailsNotices: ['message.created', 'news'] } })
	await page.flush()
	const card = page.find('details-notices')
	assert.ok(card, 'the card shows')
	assert.match(page.textOf(card), /Messages and notifications/)
	assert.equal(
		page.textOf(page.find('details-notices-text')).trim(),
		'E-mail about a new message is on. News is off. You change this under Messages.',
	)
	const link = page.find('details-notices-link')
	assert.equal(page.textOf(link), 'Messages')
	await page.fire(link, 'click')
	assert.deepEqual(navigated, ['/mijn/inbox'])

	const none = await mountSfc(PAGE, { ...props, portal: {} })
	await none.flush()
	assert.equal(none.find('details-notices'), null, 'no detailsNotices: no card')
})

test('the page reads the choices itself when the portal names kinds', async () => {
	let asked = 0
	const api = {
		fetchNotificationPreferences: async () => {
			asked++
			return { preferences: {} }
		},
	}
	const page = await mountSfc(PAGE, { api, t, locale: 'en', initialDetails: PERSON, portal: { detailsNotices: ['message.created'] } })
	await page.flush()
	await page.flush()
	assert.equal(asked, 1)
	assert.match(page.textOf(page.find('details-notices-text')), /E-mail about a new message is on\./)

	let other = 0
	const quiet = await mountSfc(PAGE, { api: { fetchNotificationPreferences: async () => { other++ } }, t, initialDetails: PERSON, portal: {} })
	await quiet.flush()
	assert.equal(other, 0, 'no kinds named: nothing fetched')
})

test('the four catalogues word the card; Dutch as the board', () => {
	const keys = [
		'Messages and notifications',
		'E-mail about a new message is on.',
		'E-mail about a new message is off.',
		'E-mail about a change on a case is on.',
		'E-mail about a change on a case is off.',
		'News is on.',
		'News is off.',
		'You change this under Messages.',
	]
	for (const lang of ['nl', 'en', 'de', 'fr']) {
		const catalogue = JSON.parse(readFileSync(new URL(`../src/shared/i18n/${lang}.json`, import.meta.url), 'utf8'))
		for (const key of keys) {
			assert.ok(catalogue[key], `${lang} words ${key}`)
		}
	}
	const nl = JSON.parse(readFileSync(new URL('../src/shared/i18n/nl.json', import.meta.url), 'utf8'))
	assert.equal(nl['Messages and notifications'], 'Berichten en meldingen')
	assert.equal(nl['E-mail about a new message is on.'], 'E-mail bij een nieuw bericht staat aan.')
})

test('Mijn Zuidwaard sums up new messages and news, worded as the board', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-zuidwaard.json', import.meta.url), 'utf8'))
	const portal = site.portal || site
	assert.deepEqual(portal.detailsNotices, ['message.created', 'news'])
	assert.equal(portal.texts.nl['News is off.'], 'Nieuws van Zuidwaard staat uit.')
	assert.equal(portal.texts.nl['You change this under Messages.'], 'Je past dit aan bij je berichten.')
})
