// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The part the appointments, messages, steps and timeline blocks share: the
// heading and its id, the read on arrival and on another record.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { recordBlock } from '../src/site/components/mijn/recordBlock.js'
import { mijnTranslator } from '../src/site/components/mijn/translator.js'
import { instance } from './support/page-instance.mjs'
import { loadSfc } from './support/render-sfc.mjs'

const BLOCKS = {
	appointments: {
		file: 'AppointmentsBlock',
		fetch: 'fetchAppointments',
		list: 'appointments',
		fallback: '',
	},
	messages: {
		file: 'MessagesBlock',
		fetch: 'fetchCaseMessages',
		list: 'messages',
		fallback: 'Messages',
	},
	steps: { file: 'StepsBlock', fetch: 'fetchSteps', list: 'steps', fallback: '' },
	timeline: {
		file: 'TimelineBlock',
		fetch: 'fetchTimeline',
		list: 'entries',
		fallback: 'What happened',
	},
}

for (const [kind, spec] of Object.entries(BLOCKS)) {
	const component = await loadSfc(`src/site/components/mijn/${spec.file}.vue`)
	const props = {
		block: { collection: 'mijn zaken!' },
		collection: null,
		record: { id: 'r1' },
	}

	test(`${kind}: the heading is the block's label, else the answer's, else the declaration's, else its own`, () => {
		const ctx = instance(component, props)
		assert.equal(
			ctx.heading,
			spec.fallback ? mijnTranslator(null, 'nl')(spec.fallback) : '',
		)
		ctx.collection = { [kind]: { label: 'Declared' } }
		assert.equal(ctx.heading, 'Declared')
		ctx.answer = { label: 'Answered' }
		assert.equal(ctx.heading, 'Answered')
		ctx.block = { ...ctx.block, label: 'Own' }
		assert.equal(ctx.heading, 'Own')
	})

	test(`${kind}: the heading id names the kind and the collection, without unsafe characters`, () => {
		assert.equal(instance(component, props).headingId, `pq-${kind}-mijnzaken`)
	})

	test(`${kind}: reads on arrival and on another record, but not when it starts with an answer`, async () => {
		const [mixin] = recordBlock({
			kind,
			fetch: spec.fetch,
			list: spec.list,
		}).mixins
		const calls = []
		const api = {
			[spec.fetch]: async (...args) => {
				calls.push(args[1])
				return { [spec.list]: [] }
			},
		}
		const ctx = instance(component, { ...props, collection: { id: 'c' }, api })
		mixin.created.call(ctx)
		ctx.record = { id: 'r2' }
		mixin.watch.recordId.call(ctx)
		assert.deepEqual(calls, ['r1', 'r2'])

		const ready = instance(component, {
			...props,
			collection: { id: 'c' },
			api,
			initialAnswer: { [spec.list]: [] },
		})
		mixin.created.call(ready)
		assert.deepEqual(calls, ['r1', 'r2'])
	})
}
