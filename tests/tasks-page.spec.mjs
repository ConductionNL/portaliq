#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// tasks-page.spec.mjs: "My tasks" on the site (portal-task-delivery,
// site-reaches-portal-parity REQ-SRP-035). A resident sees their open tasks,
// arrives on one task straight from the inbox's "View task", and completes it
// with a comment and files within the task's upload rules. A refusal from the
// proxy reads as a plain sentence. The React portal's TasksPage.jsx had no
// node test; this one covers the Vue port.
//
// Usage:
//   node --test tests/tasks-page.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	checklistProblems,
	checklistResponses,
	taskChecklist,
	withoutChecklistField,
} from '../src/site/pages/inbox/checklist.js'
import {
	keepTaskToOpen,
	takeTaskToOpen,
	TASK_STORAGE_KEY,
	TASKS_ROUTE,
} from '../src/site/pages/inbox/inbox.js'
import { pages } from '../src/site/pages/inbox/index.js'
import {
	acceptAttribute,
	completeViaAction,
	refusalKey,
	typeAccepted,
	uploadRules,
	validateFiles,
} from '../src/site/pages/inbox/tasks.js'
import { instance, inState, t } from './support/page-instance.mjs'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const TasksPage = await loadSfc('src/site/pages/inbox/TasksPage.vue')
const InboxPage = await loadSfc('src/site/pages/inbox/InboxPage.vue')

const TASK = {
	uuid: 'task-1',
	title: 'Lever het formulier in',
	description: 'Stuur het ingevulde formulier terug.',
	// Midday, so the rendered date is 15/10 in any runner timezone (CI is
	// UTC, where midnight +02:00 is still the 14th).
	dueAt: '2026-10-15T12:00:00+02:00',
	overdue: false,
	metadata: {
		upload: {
			required: true,
			maxFiles: 2,
			maxSizeBytes: 2 * 1024 * 1024,
			acceptedTypes: ['application/pdf', 'image/*', 'docx'],
		},
	},
}

/**
 * A storage that keeps what it is given, like sessionStorage.
 *
 * @return {object} The storage.
 */
function memoryStorage() {
	const map = new Map()
	return {
		getItem: (key) => (map.has(key) ? map.get(key) : null),
		setItem: (key, value) => map.set(key, String(value)),
		removeItem: (key) => map.delete(key),
	}
}

/**
 * A fake portal api for the task proxy, recording every call.
 *
 * @param {object} [options] How it answers.
 * @param {string} [options.refuse] A refusal code for completeTask.
 * @param {string} [options.missing] A task uuid fetchTask refuses.
 * @return {object} The api with `calls`.
 */
function fakeApi({ refuse = '', missing = '' } = {}) {
	const calls = []
	return {
		calls,
		async fetchTasks() {
			calls.push(['fetchTasks'])
			return { results: [TASK], total: 1 }
		},
		async fetchTask(uuid) {
			calls.push(['fetchTask', uuid])
			return uuid === missing
				? { ok: false, status: 404, code: 'no-such-task', task: null }
				: { ok: true, status: 200, code: '', task: { ...TASK, uuid } }
		},
		async completeTask(uuid, payload) {
			calls.push(['completeTask', uuid, payload])
			return refuse
				? { ok: false, status: 409, code: refuse, body: {} }
				: { ok: true, status: 200, code: '', body: {} }
		},
	}
}

const PDF = { name: 'formulier.pdf', type: 'application/pdf', size: 1024 }

test('the upload rules are read as frozen on the task', () => {
	assert.deepEqual(uploadRules({}), {
		required: false,
		maxFiles: 1,
		maxSizeBytes: 0,
		acceptedTypes: [],
	})
	assert.deepEqual(uploadRules(TASK), {
		required: true,
		maxFiles: 2,
		maxSizeBytes: 2097152,
		acceptedTypes: ['application/pdf', 'image/*', 'docx'],
	})
	assert.equal(
		acceptAttribute(['application/pdf', 'image/*', 'docx', '.odt']),
		'application/pdf,image/*,.docx,.odt',
	)
	assert.equal(acceptAttribute([]), undefined)
})

test('a file type matches by media type, wildcard or extension, as the server matches', () => {
	const accepted = uploadRules(TASK).acceptedTypes
	assert.equal(typeAccepted(PDF, accepted), true)
	assert.equal(
		typeAccepted({ name: 'foto.jpg', type: 'image/jpeg' }, accepted),
		true,
	)
	assert.equal(typeAccepted({ name: 'brief.DOCX', type: '' }, accepted), true)
	assert.equal(
		typeAccepted({ name: 'film.mp4', type: 'video/mp4' }, accepted),
		false,
	)
	assert.equal(
		typeAccepted({ name: 'x.exe', type: '' }, []),
		true,
		'no rule accepts anything',
	)
})

test('the first broken rule is named before anything is sent', () => {
	assert.equal(validateFiles(TASK, [], t), 'A file is required for this task.')
	assert.equal(
		validateFiles(TASK, [PDF, PDF, PDF], t),
		'You can add at most 2 file(s).',
	)
	assert.equal(
		validateFiles(TASK, [{ ...PDF, size: 3 * 1024 * 1024 }], t),
		'This file is too large. The limit is 2 MB.',
	)
	assert.equal(
		validateFiles(TASK, [{ name: 'film.mp4', type: 'video/mp4', size: 1 }], t),
		'This file type is not accepted. Allowed: application/pdf, image/*, docx.',
	)
	assert.equal(validateFiles(TASK, [PDF], t), null)
	assert.equal(validateFiles({}, [], t), null, 'an optional upload may stay empty')
})

test('each proxy refusal reads as a plain sentence', () => {
	assert.equal(
		refusalKey('no-such-task'),
		'This task does not exist or is not yours.',
	)
	assert.equal(refusalKey('task-closed'), 'This task is already closed.')
	assert.equal(
		refusalKey('upload-constraint'),
		'The upload was refused. Check the file rules above.',
	)
	assert.equal(
		refusalKey('task-service-unreachable'),
		'The tasks are not available right now. Please try again later.',
	)
})

test('the task to open is handed over once', () => {
	const storage = memoryStorage()
	keepTaskToOpen(storage, 'task-9')
	assert.equal(storage.getItem(TASK_STORAGE_KEY), 'task-9')
	assert.equal(takeTaskToOpen(storage), 'task-9')
	assert.equal(takeTaskToOpen(storage), null, 'forgotten once read')
	assert.equal(takeTaskToOpen(null), null)
})

test('"View task" in the inbox opens My tasks with that task open', async () => {
	const storage = memoryStorage()
	globalThis.window = { sessionStorage: storage }
	try {
		const inbox = instance(InboxPage, { api: {}, t, locale: 'en' })
		inbox.openTask('task-7')
		assert.deepEqual(inbox.emitted, [['navigate', TASKS_ROUTE]])
		assert.equal(TASKS_ROUTE, '/mijn/tasks')

		const asked = []
		const withNavigate = instance(InboxPage, {
			api: {},
			t,
			navigate: (route) => asked.push(route),
		})
		withNavigate.openTask('task-7')
		assert.deepEqual(asked, [TASKS_ROUTE])

		const api = fakeApi()
		const page = instance(TasksPage, { api, t, locale: 'en' })
		TasksPage.created.call(page)
		await new Promise((resolve) => setTimeout(resolve, 5))
		assert.deepEqual(
			api.calls.map((c) => c.slice(0, 2)),
			[['fetchTasks'], ['fetchTask', 'task-7']],
		)
		assert.equal(page.detail.task.uuid, 'task-7')
		assert.equal(
			storage.getItem(TASK_STORAGE_KEY),
			null,
			'a reload opens the list again',
		)
	} finally {
		delete globalThis.window
	}
})

test('completing a task sends the comment and the files, then says thank you', async () => {
	const api = fakeApi()
	const page = instance(TasksPage, { api, t, locale: 'en' })
	await page.openTask('task-1')

	await page.submit()
	assert.equal(page.formError, 'A file is required for this task.')
	assert.equal(
		api.calls.some((c) => c[0] === 'completeTask'),
		false,
		'nothing is sent while a rule is broken',
	)

	page.pick([PDF])
	page.comment = 'Zie bijlage.'
	await page.submit()
	const sent = api.calls.find((c) => c[0] === 'completeTask')
	assert.deepEqual(sent, [
		'completeTask',
		'task-1',
		{ comment: 'Zie bijlage.', files: [PDF] },
	])
	assert.equal(page.completed, true)
	assert.equal(page.formError, '')
	assert.deepEqual(page.emitted, [['refresh', undefined]])
})

test('a refusal on completion and on opening reads as a sentence', async () => {
	const closed = instance(TasksPage, {
		api: fakeApi({ refuse: 'task-closed' }),
		t,
		locale: 'en',
	})
	await closed.openTask('task-1')
	closed.pick([PDF])
	await closed.submit()
	assert.equal(closed.completed, false)
	assert.equal(closed.formError, 'This task is already closed.')

	const missing = instance(TasksPage, {
		api: fakeApi({ missing: 'gone' }),
		t,
		locale: 'en',
	})
	await missing.openTask('gone')
	assert.deepEqual(missing.detail, {
		refusal: 'This task does not exist or is not yours.',
	})
})

test('the completion form labels every control and ties the rules to the file field', async () => {
	const html = await renderComponent(
		inState(TasksPage, {
			loading: false,
			detail: { task: TASK },
			formError: 'A file is required for this task.',
		}),
		{ api: fakeApi(), t, locale: 'en' },
	)
	assert.match(
		html,
		/<h1 class="utrecht-heading-2 pq-task-detail__title">Lever het formulier in<\/h1>/,
	)
	assert.match(html, /Finish before 15\/10\/2026/)
	assert.match(
		html,
		/<label class="utrecht-form-label" for="portaliq-task-files">Add a file \(required\)<\/label>/,
	)
	assert.match(
		html,
		/<ul id="portaliq-task-file-rules" class="pq-task-upload-rules">/,
	)
	assert.match(html, /You can add at most 2 file\(s\)\./)
	assert.match(html, /Maximum file size: 2 MB\./)
	assert.match(
		html,
		/<input id="portaliq-task-files" type="file" class="pq-task-file-input" multiple accept="application\/pdf,image\/\*,\.docx" aria-required="true" aria-describedby="portaliq-task-file-rules">/,
	)
	assert.match(
		html,
		/<label class="utrecht-form-label" for="portaliq-task-comment">Comment \(optional\)<\/label>/,
	)
	assert.match(
		html,
		/<p class="utrecht-paragraph pq-error" role="alert">A file is required for this task\.<\/p>/,
	)
	assert.match(
		html,
		/<button type="submit" class="utrecht-button utrecht-button--primary-action">Submit task<\/button>/,
	)
})

test('the list shows each open task as an action row with its deadline badge, and an empty list says so', async () => {
	// site-mijn-omgeving-components REQ-SMO-004 and REQ-SMO-009.
	const soon = new Date(Date.now() + 3 * 24 * 60 * 60 * 1000)
	const list = await renderComponent(
		inState(TasksPage, {
			loading: false,
			tasks: [
				{ ...TASK, overdue: true },
				{
					uuid: 'task-2',
					title: 'Stuur uw bewijs',
					dueAt: soon.toISOString(),
				},
			],
		}),
		{ api: fakeApi(), t, locale: 'en' },
	)
	const rows = list.split('<li class="pq-action-row"').slice(1)
	assert.equal(rows.length, 2, 'one action row per task')
	for (const row of rows) {
		assert.match(
			row,
			/^ data-testid="mijn-action-row"><button class="denhaag-action denhaag-action--single pq-action-row__control" type="button">/,
			'each task is one button that opens it on this page',
		)
	}
	// The badge sits inside the button, so it is read with the task's name,
	// and it is text, not colour alone.
	assert.match(
		rows[0],
		/<span class="pq-action-row__title">Lever het formulier in<\/span>.*nl-data-badge--error[^>]*>(<!--\[-->)?Overdue(<!--\]-->)?<\/span>.*<\/button>/,
	)
	const day = [
		soon.getFullYear(),
		String(soon.getMonth() + 1).padStart(2, '0'),
		String(soon.getDate()).padStart(2, '0'),
	].join('-')
	assert.match(
		rows[1],
		new RegExp(
			`nl-data-badge--warning[^>]*><time datetime="${day}">3 days left</time>.*</button>`,
		),
	)

	const empty = await renderComponent(
		inState(TasksPage, { loading: false, tasks: [] }),
		{ api: fakeApi(), t, locale: 'nl' },
	)
	assert.match(
		empty,
		/data-testid="mijn-empty-state"><p class="utrecht-paragraph pq-empty-state__text">U heeft geen open taken\.<\/p>/,
	)
	assert.doesNotMatch(empty, /<ul/, 'no empty list')

	const loading = await renderComponent(inState(TasksPage, { loading: true }), {
		api: fakeApi(),
		t,
		locale: 'nl',
	})
	assert.match(loading, /<p class="sr-only" role="status">Bezig met laden<\/p>/)
	assert.match(loading, /class="pq-skeleton__rows" aria-hidden="true"/)
	assert.equal(typeof pages.tasks, 'function')
})

const VIA_TASK = {
	...TASK,
	uuid: 'task-9',
	metadata: { completeVia: { app: 'dossiq', action: 'completeChecklistTask' } },
}

const CHECKLIST_ACTION = {
	id: 'completeChecklistTask',
	label: 'Checklist indienen',
	endpoint: '/index.php/apps/dossiq/api/portal/checklist-tasks',
	method: 'POST',
	fields: ['taskId', 'remarks'],
	requiredFields: ['taskId'],
	fieldConfigs: { taskId: { visible: false } },
}

const AGGREGATE = {
	unreadCount: 0,
	contributions: [
		{ app: 'pipelinq', actions: [{ ...CHECKLIST_ACTION, endpoint: '/other' }] },
		{
			app: 'dossiq',
			actions: [{ id: 'other', endpoint: '/x' }, CHECKLIST_ACTION],
		},
	],
}

test("a task that names its app action resolves to that action in the subject's own aggregate", () => {
	assert.deepEqual(completeViaAction(TASK, AGGREGATE), {
		named: false,
		app: '',
		action: null,
		taskField: 'taskId',
	})
	assert.deepEqual(completeViaAction(VIA_TASK, AGGREGATE), {
		named: true,
		app: 'dossiq',
		action: CHECKLIST_ACTION,
		taskField: 'taskId',
	})
	assert.equal(
		completeViaAction(VIA_TASK, { contributions: [] }).action,
		null,
		'an action this subject may not run is not offered',
	)
	assert.equal(completeViaAction(VIA_TASK, null).named, true)
	const create = {
		contributions: [
			{ app: 'dossiq', actions: [{ ...CHECKLIST_ACTION, type: 'create' }] },
		],
	}
	assert.equal(
		completeViaAction(VIA_TASK, create).action,
		null,
		'only an endpoint action completes a task',
	)
	const ownField = {
		contributions: [
			{ app: 'dossiq', actions: [{ ...CHECKLIST_ACTION, taskField: 'run' }] },
		],
	}
	assert.equal(completeViaAction(VIA_TASK, ownField).taskField, 'run')
	assert.equal(
		completeViaAction(
			{ metadata: { completeVia: { app: 'dossiq' } } },
			AGGREGATE,
		).named,
		false,
		'half a route names nothing',
	)
	assert.equal(
		refusalKey('complete-via-app'),
		'This task has its own form. Open the task again to fill it in.',
	)
})

test('a task that names its app action sends the answers there with the task preset, then says thank you', async () => {
	const calls = []
	const api = {
		...fakeApi(),
		async fetchTask(uuid) {
			return { ok: true, status: 200, code: '', task: { ...VIA_TASK, uuid } }
		},
		async forwardAction(app, actionId, body) {
			calls.push([app, actionId, body])
			return { ok: true, status: 200, body: { completed: true } }
		},
	}
	const page = instance(TasksPage, {
		api,
		t,
		locale: 'en',
		contributions: AGGREGATE,
	})
	await page.openTask('task-9')
	assert.equal(page.via.action, CHECKLIST_ACTION)

	const answer = await page.sendVia({ taskId: 'task-9', remarks: 'ok' })
	assert.deepEqual(calls, [
		['dossiq', 'completeChecklistTask', { taskId: 'task-9', remarks: 'ok' }],
	])
	assert.equal(answer.ok, true)

	page.viaDone()
	assert.equal(page.completed, true)
	assert.deepEqual(page.emitted, [['refresh', undefined]])
})

test('a task that names its app action shows that form, never the upload form', async () => {
	const withAction = await renderComponent(
		inState(TasksPage, { loading: false, detail: { task: VIA_TASK } }),
		{ api: fakeApi(), t, locale: 'en', contributions: AGGREGATE },
	)
	assert.doesNotMatch(withAction, /portaliq-task-files/)
	assert.match(
		withAction,
		/<form class="pq-schema-form" aria-label="Checklist indienen" data-testid="schema-form"/,
	)
	assert.match(withAction, /data-testid="schema-field-remarks"/)
	assert.doesNotMatch(
		withAction,
		/schema-field-taskId/,
		'the task uuid is preset, never asked',
	)

	const without = await renderComponent(
		inState(TasksPage, { loading: false, detail: { task: VIA_TASK } }),
		{ api: fakeApi(), t, locale: 'en', contributions: { contributions: [] } },
	)
	assert.doesNotMatch(without, /portaliq-task-files/)
	assert.match(
		without,
		/<p class="utrecht-paragraph pq-task-refusal" role="status">The form for this task is not available to you right now\.<\/p>/,
	)
})

// a-task-opens-the-app-action-that-completes-it 2.1: dossiq's external
// inspection task carries its checklist items, so the inspector answers each
// item instead of typing the whole list into one text field.
const CHECKLIST_TASK = {
	...VIA_TASK,
	metadata: {
		...VIA_TASK.metadata,
		checklist: {
			field: 'responses',
			items: [
				{ itemId: 'q1', label: 'Wapening', kind: 'yes_no_na', required: true },
				{ itemId: 'q2', label: 'Temperatuur', kind: 'number', required: false, helpText: 'In graden' },
				{ itemId: 'q3', label: 'Vloer', kind: 'choice', required: false, choices: ['tegels', 'beton'] },
				{ itemId: 'q4', label: '', kind: 'text' },
				{ itemId: 'q5', label: 'Keuze zonder keuzes', kind: 'choice' },
				{ label: 'zonder id', kind: 'text' },
			],
		},
	},
}
const RESPONSES_ACTION = {
	...CHECKLIST_ACTION,
	fields: ['taskId', 'responses', 'remarks'],
	requiredFields: ['taskId', 'responses'],
}

test('the task uuid reaches the app also when its action does not list the task field', async () => {
	// dossiq's completeChecklistTask declares fields [responses, remarks]
	// and names taskId only as its taskField.
	const calls = []
	const declared = { ...CHECKLIST_ACTION, taskField: 'taskId', fields: ['responses', 'remarks'], requiredFields: ['responses'] }
	const api = {
		...fakeApi(),
		async fetchTask(uuid) {
			return { ok: true, status: 200, code: '', task: { ...CHECKLIST_TASK, uuid } }
		},
		async forwardAction(app, actionId, body) {
			calls.push([app, actionId, body])
			return { ok: true, status: 200, body: { completed: true } }
		},
	}
	const aggregate = { contributions: [{ app: 'dossiq', actions: [declared] }] }
	const page = instance(TasksPage, { api, t, locale: 'en', contributions: aggregate })
	await page.openTask('task-9')
	page.answerItem('q1', 'ja')
	await page.sendVia({ remarks: '' })
	assert.equal(calls.length, 1)
	assert.equal(calls[0][2].taskId, 'task-9')
	assert.deepEqual(calls[0][2].responses, [{ itemId: 'q1', value: 'ja' }])
})

test('a task that carries a checklist asks each item with its own kind of answer, and sends them as one list', () => {
	const checklist = taskChecklist(CHECKLIST_TASK)
	assert.equal(checklist.field, 'responses')
	assert.deepEqual(
		checklist.items.map((item) => [item.itemId, item.label, item.kind, item.required]),
		[
			['q1', 'Wapening', 'yes_no_na', true],
			['q2', 'Temperatuur', 'number', false],
			['q3', 'Vloer', 'choice', false],
			['q4', 'q4', 'text', false],
			['q5', 'Keuze zonder keuzes', 'text', false],
		],
		'an item without an id is left out, one without a label is named by its id, a choice without choices is text',
	)
	assert.equal(taskChecklist(VIA_TASK), null)
	assert.equal(taskChecklist({ metadata: { checklist: { field: 'responses', items: [] } } }), null)
	assert.equal(taskChecklist(null), null)

	const shown = withoutChecklistField(RESPONSES_ACTION, checklist)
	assert.deepEqual(shown.fields, ['taskId', 'remarks'])
	assert.deepEqual(shown.requiredFields, ['taskId'])
	assert.equal(withoutChecklistField(RESPONSES_ACTION, null), RESPONSES_ACTION)

	assert.deepEqual(checklistProblems(checklist, {}), { q1: 'Answer this item.' })
	assert.deepEqual(checklistProblems(checklist, { q1: 'ja', q2: 'warm' }), {
		q2: 'Fill in a number.',
	})
	assert.deepEqual(checklistProblems(checklist, { q1: 'nee', q2: '21,5' }), {})
	assert.deepEqual(
		checklistResponses(checklist, { q1: 'nee', q2: ' 21,5 ', q3: 'beton', q4: 'scheur', q5: '' }),
		[
			{ itemId: 'q1', value: 'nee' },
			{ itemId: 'q2', numericValue: 21.5 },
			{ itemId: 'q3', choice: 'beton' },
			{ itemId: 'q4', value: 'scheur' },
		],
	)
})

test('the checklist is checked before anything is sent, then travels in its field beside the preset task', async () => {
	const calls = []
	const api = {
		...fakeApi(),
		async fetchTask(uuid) {
			return { ok: true, status: 200, code: '', task: { ...CHECKLIST_TASK, uuid } }
		},
		async forwardAction(app, actionId, body) {
			calls.push([app, actionId, body])
			return { ok: true, status: 200, body: { completed: true } }
		},
	}
	const aggregate = { contributions: [{ app: 'dossiq', actions: [RESPONSES_ACTION] }] }
	const page = instance(TasksPage, { api, t, locale: 'en', contributions: aggregate })
	await page.openTask('task-9')
	assert.deepEqual(page.viaAction.fields, ['taskId', 'remarks'])

	const refused = await page.sendVia({ taskId: 'task-9' })
	assert.equal(refused.ok, false)
	assert.equal(refused.status, 422)
	assert.deepEqual(page.checklistErrors, { q1: 'Answer this item.' })
	assert.deepEqual(calls, [], 'nothing leaves while a required item is open')

	page.answerItem('q1', 'ja')
	assert.deepEqual(page.checklistErrors, {}, 'answering an item drops its error')
	page.answerItem('q2', '18')
	const sent = await page.sendVia({ taskId: 'task-9', remarks: 'ok' })
	assert.equal(sent.ok, true)
	assert.deepEqual(calls, [
		[
			'dossiq',
			'completeChecklistTask',
			{
				taskId: 'task-9',
				remarks: 'ok',
				responses: [
					{ itemId: 'q1', value: 'ja' },
					{ itemId: 'q2', numericValue: 18 },
				],
			},
		],
	])

	await page.openTask('task-9')
	assert.deepEqual(page.checklistAnswers, {}, 'another task starts with no answers')
})

test('the checklist draws radio buttons, a number box and a select, and the form no longer asks the field', async () => {
	const html = await renderComponent(
		inState(TasksPage, {
			loading: false,
			detail: { task: CHECKLIST_TASK },
			checklistErrors: { q1: 'Answer this item.' },
		}),
		{
			api: fakeApi(),
			t,
			locale: 'en',
			contributions: { contributions: [{ app: 'dossiq', actions: [RESPONSES_ACTION] }] },
		},
	)
	assert.match(html, /data-testid="task-checklist"/)
	assert.match(html, /<legend class="utrecht-form-fieldset__legend">\s*Wapening\s*<\/legend>/)
	assert.equal((html.match(/type="radio"/g) || []).length, 3)
	assert.match(html, /Answer this item\./)
	assert.match(html, /inputmode="decimal"/)
	assert.match(html, /<option value="beton">\s*beton\s*<\/option>/)
	assert.match(html, /In graden/)
	assert.doesNotMatch(html, /schema-field-responses/, 'the checklist field is not asked again as text')
	assert.match(html, /data-testid="schema-field-remarks"/)
})

// mijn-taken-lists-contributed-tasks: Sanne's "Stuur de bouwtekening" is a
// dossiq request for more information, shown on the overview as "Wat u nog
// moet doen", while "Mijn taken" read the portal tasks only and said there
// were none.
const DOSSIQ = {
	app: 'dossiq',
	collections: [
		{
			id: 'vragenAanU',
			register: 'dossiq',
			schema: 'aanvullingsverzoek',
			label: 'Wat wij nog van u nodig hebben',
			defaultFilters: { state: 'open' },
		},
		{ id: 'mijnZaken', register: 'dossiq', schema: 'case' },
	],
	pages: [
		{
			id: 'overzicht',
			blocks: [
				{
					type: 'tasks',
					collection: 'vragenAanU',
					dueField: 'hersteltermijn',
					titleFields: ['summary'],
				},
			],
		},
		{
			id: 'mijnZaken',
			record: { collection: 'mijnZaken' },
			blocks: [
				{ type: 'tasks', collection: 'vragenAanU', recordField: 'case' },
				{ type: 'steps', collection: 'mijnZaken' },
			],
		},
	],
}

const ASKED = [
	{
		id: 'av-2',
		summary: 'Stuur de bouwtekening van uw dakkapel',
		hersteltermijn: '2026-10-29',
		state: 'open',
		case: 'zaak-9',
	},
	{ id: 'av-1', summary: 'Al beantwoord', state: 'answered' },
]

test('my tasks reads every collection an app shows in a tasks block, once', async () => {
	const { contributedTaskSources, contributedTaskEntries, matchesDefaultFilters } =
		await import('../src/site/pages/inbox/contributedTasks.js')

	const sources = contributedTaskSources({ contributions: [DOSSIQ] })
	assert.equal(sources.length, 1, 'one collection, two blocks')
	assert.equal(sources[0].app, 'dossiq')
	assert.equal(sources[0].block.dueField, 'hersteltermijn', 'the first block wins')

	assert.equal(matchesDefaultFilters(ASKED[0], sources[0].collection), true)
	assert.equal(matchesDefaultFilters(ASKED[1], sources[0].collection), false)
	assert.equal(matchesDefaultFilters({ state: 'x' }, {}), true)

	assert.deepEqual(sources[0].record, { field: 'case', collection: 'mijnZaken' })

	const entries = contributedTaskEntries(sources[0], ASKED, [])
	assert.deepEqual(
		entries.map((entry) => [entry.title, entry.due]),
		[['Stuur de bouwtekening van uw dakkapel', '2026-10-29']],
		'only the open request, titled by the block',
	)

	// No page lists the requests, so the row opens the case it belongs to.
	const nav = [
		{
			key: 'dossiq:mijnZaken',
			label: 'Uw zaak',
			contribution: { app: 'dossiq' },
			page: DOSSIQ.pages[1],
		},
	]
	const [opened] = contributedTaskEntries(sources[0], ASKED, nav)
	assert.deepEqual(opened.link, {
		app: 'dossiq',
		collection: 'mijnZaken',
		id: 'zaak-9',
	})
	assert.match(opened.route, /mijnZaken\/zaak-9$/)
})

test('my tasks lists what an app asks beside the portal tasks, and is empty only when both are', async () => {
	const calls = []
	const api = {
		...fakeApi(),
		async fetchTasks() {
			return { results: [], total: 0 }
		},
		async fetchCollection(collection) {
			calls.push(collection.id)
			return ASKED
		},
	}
	const page = instance(TasksPage, {
		api,
		t,
		locale: 'nl',
		contributions: { contributions: [DOSSIQ] },
	})
	await page.loadList()
	assert.deepEqual(calls, ['vragenAanU'])
	assert.equal(page.contributed.length, 1)
	assert.equal(page.loading, false)

	const html = await renderComponent(
		inState(TasksPage, {
			loading: false,
			tasks: [],
			contributed: page.contributed,
		}),
		{ api, t, locale: 'nl' },
	)
	assert.match(html, /Stuur de bouwtekening van uw dakkapel/)
	assert.doesNotMatch(html, /U heeft geen open taken/)

	const failedRead = instance(TasksPage, {
		api: {
			...api,
			async fetchCollection() {
				throw new Error('down')
			},
		},
		t,
		locale: 'nl',
		contributions: { contributions: [DOSSIQ] },
	})
	await failedRead.loadList()
	assert.deepEqual(failedRead.contributed, [], 'a collection that fails adds nothing')
})
