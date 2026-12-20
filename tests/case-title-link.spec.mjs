// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { mountSfc } from './support/mount-sfc.mjs'

const CARD = { title: 'Kapvergunning', number: 'Z-1' }

async function titleOf(props) {
	const w = await mountSfc('src/site/components/mijn/CaseCard.vue', { card: CARD, ...props })
	await w.flush()
	const title = w.findAll((n) => n.parent?.props?.class?.includes?.('pq-case-card__title'))[0]
	return { w, title }
}

for (const display of ['', 'compact', 'row', 'tile']) {
	test(`a ${display || 'folder'} case card with a page opens it from its title link`, async () => {
		const { w, title } = await titleOf({ route: '/mijn/dossiq/zaken/z-1', display })
		assert.equal(title.tag, 'a')
		assert.equal(title.props.class, 'pq-case-card__link')
		assert.equal(title.props.href, '/mijn/dossiq/zaken/z-1')
		await w.fire(title, 'click')
		assert.deepEqual(w.emitted.open, [['/mijn/dossiq/zaken/z-1']])
	})
}

test('a case card that opens in place has a button title, one without either plain text', async () => {
	const { w, title } = await titleOf({ button: true })
	assert.equal(title.tag, 'button')
	assert.equal(title.props.type, 'button')
	assert.ok(!title.props.href, 'a button has no address')
	await w.fire(title, 'click')
	assert.equal(w.emitted.open.length, 1)

	const plain = await titleOf({})
	assert.equal(plain.title.tag, 'span')
	assert.ok(!plain.title.props.class, 'plain text is not styled as a link')
	await plain.w.fire(plain.title, 'click')
	assert.equal(plain.w.emitted.open, undefined, 'plain text opens nothing')
})

test('every layout of the case card draws its title through the shared piece', () => {
	const card = readFileSync('src/site/components/mijn/CaseCard.vue', 'utf8')
	assert.equal(card.match(/<CaseTitleLink/g).length, 4)
})
