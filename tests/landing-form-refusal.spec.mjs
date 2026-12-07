import assert from 'node:assert/strict'
// REQ-LFE-002: the endpoint's answer is the visitor's answer (landing-form-posts-to-an-app-endpoint T5, found live).
import { test } from 'node:test'
import { refusalOf, submitLandingPageForm } from '../src/site/lib/formSubmission.js'

function stubSite(answer) {
	const store = { getItem: () => null, setItem() {}, removeItem() {} }
	globalThis.document = {
		referrer: '',
		getElementById: (id) => (id === 'portaliq-site-config' ? { textContent: JSON.stringify({ apiBase: '/apps/portaliq/api/content/site' }) } : null),
	}
	globalThis.window = { localStorage: store, sessionStorage: store, location: { origin: 'http://localhost', search: '', hash: '' } }
	globalThis.fetch = async () => ({ ok: answer.status < 300, status: answer.status, json: async () => answer.body })
}

test('a refused submit carries the destination answer', async () => {
	stubSite({ status: 422, body: { error: 'refused_by_destination', errors: { _form: 'Deze organisatie is al aangemeld' } } })
	await assert.rejects(submitLandingPageForm({ name: 'X' }, {}, 'f'), (failure) => {
		assert.equal(failure.status, 422)
		assert.deepEqual(refusalOf(failure, ['name']), { fields: {}, message: 'Deze organisatie is al aangemeld' })
		return true
	})
})

test('field errors land on the form fields, unknown keys are dropped, message is the fallback', () => {
	const failure = { status: 400, body: { message: 'Controleer de KvK', errors: { registrationNumber: 'Geen geldig KvK-nummer', isAdmin: 'x' } } }
	assert.deepEqual(refusalOf(failure, ['name', 'registrationNumber']), {
		fields: { registrationNumber: 'Geen geldig KvK-nummer' },
		message: 'Controleer de KvK',
	})
	assert.deepEqual(refusalOf({ status: 409, body: { message: 'Al aangemeld' } }, ['name']), { fields: {}, message: 'Al aangemeld' })
})

test('a 429, a 5xx, no body or an empty answer keeps the try-again refusal', () => {
	assert.equal(refusalOf({ status: 429, body: { message: 'slow down' } }, ['name']), null)
	assert.equal(refusalOf({ status: 502, body: { message: 'bad gateway' } }, ['name']), null)
	assert.equal(refusalOf({ status: 422, body: null }, ['name']), null)
	assert.equal(refusalOf({ status: 422, body: { errors: {} } }, ['name']), null)
	assert.equal(refusalOf(new TypeError('Failed to fetch'), ['name']), null)
})

test('a non-JSON refusal body still throws with its status', async () => {
	globalThis.fetch = async () => ({ ok: false, status: 500, json: async () => { throw new SyntaxError('no json') } })
	await assert.rejects(submitLandingPageForm({ name: 'X' }), (failure) => failure.status === 500 && failure.body === null)
})
