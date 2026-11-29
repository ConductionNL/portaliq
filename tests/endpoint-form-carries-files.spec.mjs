// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// an-endpoint-form-may-carry-files (T2): an endpoint form on a page may
// declare `files: {field, max, maxBytes, label}`. The one-page form then
// offers a file input under its fields, refuses too many or too large files
// before it sends, and sends the picked files multipart beside the fields;
// without files the forward stays JSON (learniq bpv-hours-per-day T4, the
// photo of a day of hours).
//
// Usage:
//   node --test tests/endpoint-form-carries-files.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { createPortalApi } from '../src/shared/portalApi.js'
import { endpointFileSlot, fileSlotRefusal } from '../src/site/components/c/forms.js'
import { postAction } from '../src/site/lib/residentActions.js'
import { mountSfc } from './support/mount-sfc.mjs'

const FORM = 'src/site/components/c/SchemaForm.vue'

/**
 * The day-of-hours endpoint form as learniq declares it.
 *
 * @return {object} The action.
 */
function dayAction() {
	return {
		id: 'writeHourDay',
		type: 'endpoint-forward',
		label: 'Uren van een dag schrijven',
		fields: ['date', 'description'],
		fieldConfigs: {
			date: { label: 'Dag', input: 'date' },
			description: { label: 'Wat deed je?' },
		},
		files: { field: 'photo', max: 1, maxBytes: 1000, label: 'Foto van het bord' },
	}
}

test('only an endpoint-forward action with a file field offers a slot', () => {
	assert.deepEqual(endpointFileSlot(dayAction()), dayAction().files)
	assert.equal(endpointFileSlot({ ...dayAction(), type: 'create' }), null)
	assert.equal(endpointFileSlot({ ...dayAction(), files: { field: '' } }), null)
	assert.equal(endpointFileSlot({ ...dayAction(), files: undefined }), null)
	assert.equal(endpointFileSlot(null), null)
})

test('too many or too large files are refused before sending', () => {
	const slot = dayAction().files
	assert.equal(fileSlotRefusal(slot, []), null)
	assert.equal(fileSlotRefusal(slot, [{ name: 'bord.jpg', size: 900 }]), null)
	assert.deepEqual(fileSlotRefusal(slot, [{ name: 'a.jpg', size: 1 }, { name: 'b.jpg', size: 1 }]), {
		key: 'Add up to {max} files.',
		vars: { max: 1 },
	})
	assert.deepEqual(fileSlotRefusal(slot, [{ name: 'groot.jpg', size: 2000 }]), {
		key: 'These files are too large: {files}',
		vars: { files: 'groot.jpg' },
	})
})

test('the form offers the file input and hands the picked photo to the sender', async () => {
	const sent = []
	const send = async (body, options) => {
		sent.push({ body, options })
		return { ok: true, object: {} }
	}
	const form = await mountSfc(FORM, { action: dayAction(), api: {}, send, locale: 'nl' })
	await form.flush()
	const slot = form.find('schema-field-photo')
	assert.ok(slot !== undefined, 'the file input shows')
	assert.match(form.textOf(slot), /Foto van het bord/)

	await form.fire(form.find('schema-form'), 'submit')
	assert.equal(sent.length, 1)
	assert.equal(sent[0].options.upload, undefined, 'without a photo nothing extra is sent')

	const input = form.findAll((n) => n.tag === 'input' && n.props.type === 'file')[0]
	await form.fire(input, 'change', { files: [{ name: 'bord.jpg', size: 500 }] })
	await form.fire(form.find('schema-form'), 'submit')
	assert.equal(sent.length, 2)
	assert.equal(sent[1].options.upload.field, 'photo')
	assert.deepEqual(sent[1].options.upload.files.map((f) => f.name), ['bord.jpg'])

	await form.fire(form.findAll((n) => n.tag === 'input' && n.props.type === 'file')[0], 'change', {
		files: [{ name: 'groot.jpg', size: 5000 }],
	})
	await form.fire(form.find('schema-form'), 'submit')
	assert.equal(sent.length, 2, 'a file over the limit is not sent')
})

test('a form without an endpoint offers no file slot', async () => {
	const action = { ...dayAction(), type: 'create', register: 'learniq', schema: 'x' }
	const form = await mountSfc(FORM, { action, api: { async fetchOptions() { return [] } }, locale: 'nl' })
	await form.flush()
	assert.equal(form.findAll((n) => n.props['data-testid'] === 'schema-field-photo').length, 0)
})

test('the forward goes multipart with files and JSON without', async () => {
	const calls = []
	const realFetch = globalThis.fetch
	globalThis.fetch = async (url, init) => {
		calls.push({ url, init })
		return { ok: true, status: 200, json: async () => ({ ok: true }) }
	}
	try {
		const api = createPortalApi({ apiBase: '/portal/api' }, { getToken: () => 'tok', setToken: () => {} })
		await api.forwardAction('learniq', 'writeHourDay', { date: '2026-10-05' })
		assert.equal(calls[0].init.headers['Content-Type'], 'application/json')
		assert.equal(calls[0].init.body, JSON.stringify({ date: '2026-10-05' }))

		const photo = new Blob(['x'], { type: 'image/jpeg' })
		await api.forwardAction('learniq', 'writeHourDay', { date: '2026-10-05', werkprocesCodes: ['B1-K1-W1'] }, {
			upload: { field: 'photo', files: [new File([photo], 'bord.jpg')] },
		})
		const body = calls[1].init.body
		assert.ok(body instanceof FormData)
		assert.equal(calls[1].init.headers['Content-Type'], undefined, 'the browser sets the boundary')
		assert.equal(body.get('date'), '2026-10-05')
		assert.equal(body.get('werkprocesCodes[0]'), 'B1-K1-W1')
		assert.equal(body.getAll('photo[]')[0].name, 'bord.jpg')
	} finally {
		globalThis.fetch = realFetch
	}
})

test('a site page forward sends the same multipart body', async () => {
	const calls = []
	const fetchImpl = async (url, init) => {
		calls.push({ url, init })
		return { ok: true, status: 200, json: async () => ({}) }
	}
	const upload = { field: 'photo', files: [new File(['x'], 'bord.jpg')] }
	await postAction({ authBase: '/portal/api', appId: 'learniq', actionId: 'writeHourDay', body: { date: '2026-10-05' }, token: 't', options: { upload } }, fetchImpl)
	assert.ok(calls[0].init.body instanceof FormData)
	assert.equal(calls[0].init.headers['Content-Type'], undefined)
	assert.equal(calls[0].init.headers.Authorization, 'Bearer t')

	await postAction({ authBase: '/portal/api', appId: 'learniq', actionId: 'writeHourDay', body: { date: '2026-10-05' }, token: 't' }, fetchImpl)
	assert.equal(calls[1].init.headers['Content-Type'], 'application/json')
	assert.equal(calls[1].init.body, JSON.stringify({ date: '2026-10-05' }))
})
