#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// inbox-empty-state.spec.mjs: what the inbox shows while it holds no message,
// as the portal words it (inbox-empty-state, board conduction/PtMessagesEmpty):
// a mark, a sentence, a line under it and at most two in-site buttons.
//
// Usage:
//   node --test tests/inbox-empty-state.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { inboxEmptyStateFor } from '../src/site/components/inbox/emptyState.js'

const empty = {
	title: 'Je hebt nog geen berichten',
	titles: { en: 'You have no messages yet' },
	lede: 'Hier zie je je gesprekken met je team.',
	ledes: { en: 'Your conversations with your team show here.' },
	iconPath: 'M12 2L21 7V17L12 22L3 17V7Z',
	actions: [
		{
			label: 'Stuur je eerste bericht',
			labels: { en: 'Send your first message' },
			route: '/mijn/inbox',
		},
		{ label: 'Naar je tickets', route: '/mijn/pipelinq/organisationRequests' },
		{ label: 'Derde', route: '/derde' },
	],
}

test('the sentence, line and buttons follow the page language', () => {
	const nl = inboxEmptyStateFor(empty, 'nl')
	assert.equal(nl.title, 'Je hebt nog geen berichten')
	assert.equal(nl.lede, 'Hier zie je je gesprekken met je team.')
	assert.equal(nl.iconPath, empty.iconPath)
	assert.deepEqual(
		nl.actions.map((action) => [action.label, action.primary]),
		[
			['Stuur je eerste bericht', true],
			['Naar je tickets', false],
		],
	)
	const en = inboxEmptyStateFor(empty, 'en')
	assert.equal(en.title, 'You have no messages yet')
	assert.equal(en.actions[0].label, 'Send your first message')
})

test('without a sentence there is no empty state', () => {
	assert.equal(inboxEmptyStateFor(null, 'nl'), null)
	assert.equal(inboxEmptyStateFor({ lede: 'Alleen een regel' }, 'nl'), null)
})

test('the inbox draws the empty state before its plain line', () => {
	const page = readFileSync(
		new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url),
		'utf8',
	)
	assert.match(
		page,
		/<InboxEmptyState\s+v-if="messages\.length === 0 && emptyState"/,
	)
	assert.match(
		page,
		/<p v-else-if="messages\.length === 0" class="utrecht-paragraph pq-empty">/,
	)
})

test('mijn-conduction words its empty inbox', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const state = inboxEmptyStateFor(site.portal.inboxSplit.empty, 'nl')
	assert.equal(state.title, 'Je hebt nog geen berichten')
	assert.deepEqual(
		state.actions.map((action) => [action.route, action.primary]),
		[
			['/bericht', true],
			['/mijn/pipelinq/organisationRequests', false],
		],
	)
	const en = inboxEmptyStateFor(site.portal.inboxSplit.empty, 'en')
	assert.equal(en.title, 'You have no messages yet')
	assert.equal(en.actions[0].label, 'Send your first message')
})

// Board conduction/PtMessagesEmpty: beside the empty card stand the people of
// the client's team, under "Wie leest je bericht".
test('mijn-conduction places its team beside the empty inbox', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const { aside } = inboxEmptyStateFor(site.portal.inboxSplit.empty, 'nl')
	assert.equal(aside.widgetKey, 'nlOwnPeople')
	assert.equal(aside.props.label, 'Wie leest je bericht')
	assert.equal(aside.props.app, 'pipelinq')
})

// "Stuur je eerste bericht" opens a page whose message becomes a pipelinq
// ticket filed under Support: a ticket keeps its own conversation.
test('mijn-conduction sends a first message as a ticket through pipelinq createRequest', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const pages = site.pages.filter((entry) => entry.route === '/bericht')
	assert.deepEqual(pages.map((entry) => entry.locale).sort(), ['en', 'nl'])
	for (const page of pages) {
		const form = page.body.widgets.find(
			(widget) => widget.widgetKey === 'contactForm',
		)
		assert.ok(form, `${page.locale} has the form`)
		assert.equal(form.props.app, 'pipelinq')
		assert.equal(form.props.action, 'createRequest')
		assert.deepEqual(form.props.preset, { category: 'Support' })
		assert.equal(
			form.props.questionsRoute,
			'/mijn/pipelinq/organisationRequests',
		)
		assert.doesNotMatch(JSON.stringify(page), /\u2014/, 'no em-dash')
	}
})

// Board conduction/PtMessagesEmpty "Wie leest je bericht": a live widget
// beside the empty card; a key that is no public site widget draws nothing.
test('the empty inbox keeps a public live widget beside it', () => {
	const people = inboxEmptyStateFor(
		{
			title: 'Leeg',
			aside: {
				widgetKey: 'nlOwnPeople',
				props: { label: 'Wie leest je bericht' },
			},
		},
		'nl',
	)
	assert.equal(people.aside.widgetKey, 'nlOwnPeople')
	assert.equal(people.aside.props.label, 'Wie leest je bericht')
	assert.equal(inboxEmptyStateFor({ title: 'Leeg' }, 'nl').aside, null)
	assert.equal(
		inboxEmptyStateFor(
			{ title: 'Leeg', aside: { widgetKey: 'notAWidget' } },
			'nl',
		).aside,
		null,
	)
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	assert.equal(
		inboxEmptyStateFor(site.portal.inboxSplit.empty, 'nl').aside.widgetKey,
		'nlOwnPeople',
	)
})
