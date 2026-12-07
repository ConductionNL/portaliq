#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// record-cards-finished-case.spec.mjs: the blocks a record page draws as cards
// (record-cards, steps-reached-and-count, detail-facts-as-pairs) render a
// FINISHED case when the data holds one: every step done with its words and
// date, the count line "5 van 5 stappen klaar", a checklist of open and done
// tasks (tasks-checklist-display), the facts as label-over-value pairs and four documents with their
// download. The demo seed keeps its case open (the staff screens need it), so
// this fixture is the proof that the generic blocks draw the finished state
// the board kvk/PtStatus shows (coordinator decision 6 Dec 23:14).
//
// Usage:
//   node --test tests/site-look/record-cards-finished-case.spec.mjs
//   RECORD_CARDS_HTML=out.html node --test tests/site-look/record-cards-finished-case.spec.mjs
//
// @spec openspec/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { writeFileSync } from 'node:fs'
import { test } from 'node:test'
import { loadSfc, renderComponent } from '../support/render-sfc.mjs'

const StepsBlock = await loadSfc('src/site/components/mijn/StepsBlock.vue')
const TasksBlock = await loadSfc('src/site/components/mijn/TasksBlock.vue')
const DocumentsBlock = await loadSfc('src/site/components/mijn/DocumentsBlock.vue')
const DetailCard = await loadSfc('src/site/components/collections/DetailCard.vue')

const TODAY = new Date(2026, 11, 3, 12, 0, 0)

const CASES = {
	id: 'mijnZaken',
	register: 'dossiq',
	schema: 'case',
	kind: 'cases',
	label: 'Mijn zaken',
	closedField: 'isFinalStatus',
	steps: { label: 'Zo is het gegaan', provider: 'caseSteps' },
	documents: { label: 'Documenten', provider: 'caseDocuments' },
	detail: { fields: ['kvkNumber', 'branchNumber', 'legalForm', 'tradeNames', 'owner', 'address'] },
	fieldConfigs: {
		kvkNumber: { label: 'KVK-nummer' },
		branchNumber: { label: 'Vestigingsnummer' },
		legalForm: { label: 'Rechtsvorm' },
		tradeNames: { label: 'Handelsnamen' },
		owner: { label: 'Eigenaar' },
		address: { label: 'Vestigingsadres' },
	},
}

const RECORD = {
	id: 'c-0412',
	identifier: 'HR-2026-0412',
	title: 'Inschrijving Bakkerij De Gouden Korst',
	isFinalStatus: true,
	kvkNumber: '90412736',
	branchNumber: '990000412701',
	legalForm: 'Eenmanszaak',
	tradeNames: 'Bakkerij De Gouden Korst',
	owner: 'F. (Fenna) Roelofs, zelfstandig bevoegd',
	address: 'Broodmarkt 12, 3811 KX Amersfoort',
}

const STEPS = [
	{ label: 'Opgave ontvangen', state: 'done', date: '2026-11-25T14:02:00', description: 'Via Mijn KVK. We stuurden je meteen een ontvangstbevestiging.' },
	{ label: 'Afspraak gemaakt', state: 'done', date: '2026-11-26', description: 'Voor de identiteitscontrole op 30 november.' },
	{ label: 'Identiteit gecontroleerd en opgave beoordeeld', state: 'done', date: '2026-11-30T11:05:00', description: 'Aan de balie. De opgave was bevoegd en juist.' },
	{ label: 'KVK-nummer toegekend', state: 'done', date: '2026-11-30T11:24:00' },
	{ label: 'Inschrijving gepubliceerd', state: 'done', date: '2026-12-03T09:14:00', description: 'Je gegevens staan nu in het Handelsregister.' },
]

const TASKS = [
	{ id: 't1', summary: 'Download je uittreksel', caseTitle: 'Gratis bij je inschrijving' },
	{ id: 't2', summary: 'Wacht op je btw-id van de Belastingdienst', caseTitle: 'Die komt binnen twee weken per post' },
	{ id: 't3', summary: 'Controleer je gegevens in het Handelsregister', caseTitle: 'Wat er staat, geldt' },
	{ id: 't4', summary: 'Stuur het huurcontract van Marktplein 4 mee', caseTitle: 'Voor je nevenvestiging' },
	{ id: 't5', summary: 'Handelsnaam De Gouden Korst Banket toegevoegd', caseTitle: 'Op jouw verzoek', done: true },
]

const DOCUMENTS = [
	{ id: 'd1', title: 'Bevestiging inschrijving Bakkerij De Gouden Korst.pdf', meta: 'Van KVK · vandaag 09.14 uur · 120 kB' },
	{ id: 'd2', title: 'Uittreksel Handelsregister, digitaal gewaarmerkt.pdf', meta: 'Van KVK · vandaag 09.40 uur · 210 kB' },
	{ id: 'd3', title: 'Afspraakbevestiging 30 november.pdf', meta: 'Van KVK · 26 november · 60 kB' },
	{ id: 'd4', title: 'Inschrijfformulier eenmanszaak.pdf', meta: 'Van jou · 25 november · 340 kB' },
]

const base = { collection: CASES, record: RECORD, api: {}, locale: 'nl', today: TODAY, t: (key) => key }

/** The blocks in the order mijn-kvk.json places them on the case page. */
async function renderAll() {
	const steps = await renderComponent(StepsBlock, {
		...base,
		block: { type: 'steps', collection: 'mijnZaken', display: 'list', reached: true, count: '{done} van {total} stappen klaar', label: 'Zo is het gegaan' },
		initialAnswer: { steps: STEPS },
	})
	const tasks = await renderComponent(TasksBlock, {
		...base,
		collection: { id: 'vragenAanU', fields: ['summary', 'caseTitle'] },
		block: { type: 'tasks', collection: 'vragenAanU', display: 'checklist', doneWhen: { field: 'done', in: ['true'] }, label: 'Dit kun je nu doen', titleFields: ['summary'], subtitleFields: ['caseTitle'] },
		rows: TASKS,
	})
	const facts = await renderComponent(DetailCard, {
		collection: CASES,
		row: RECORD,
		label: 'Wat KVK heeft vastgelegd',
		display: 'pairs',
		link: { label: 'Al je gegevens', route: '/mijn/details' },
		t: (key) => key,
		locale: 'nl',
	})
	const documents = await renderComponent(DocumentsBlock, {
		...base,
		block: { type: 'documents', collection: 'mijnZaken', label: 'Documenten', upload: false },
		initialAnswer: { documents: DOCUMENTS },
	})
	return { steps, tasks, facts, documents }
}

test('a finished case: every step done, its words and date, "5 van 5 stappen klaar"', async () => {
	const { steps } = await renderAll()
	if (process.env.RECORD_CARDS_HTML) {
		const all = await renderAll()
		writeFileSync(process.env.RECORD_CARDS_HTML, JSON.stringify(all))
	}
	assert.match(steps, /5 van 5 stappen klaar/)
	for (const step of STEPS) {
		assert.ok(steps.includes(step.label), step.label)
	}
	assert.match(steps, /Je gegevens staan nu in het Handelsregister\./)
	assert.equal((steps.match(/denhaag-step-marker--checked/g) || []).length, 5)
	assert.doesNotMatch(steps, /step-marker--(current|not-checked)/)
})

test('a finished case: the checklist lists every task, the facts stand as pairs, four documents', async () => {
	const { tasks, facts, documents } = await renderAll()
	for (const task of TASKS) {
		assert.ok(tasks.includes(task.summary), task.summary)
	}
	// The checklist (tasks-checklist-display): five boxes, the done one ticked.
	assert.equal((tasks.match(/data-testid="mijn-task-check"/g) || []).length, 5)
	assert.equal((tasks.match(/pq-tasks-block__check--done/g) || []).length, 1)
	assert.match(tasks, /Die komt binnen twee weken per post/)
	assert.match(facts, /KVK-nummer/)
	assert.match(facts, /90412736/)
	assert.match(facts, /Al je gegevens/)
	for (const doc of DOCUMENTS) {
		assert.ok(documents.includes(doc.title), doc.title)
	}
})
