// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What every Mijn block that reads one answer about the open record shares
// (appointments, messages, steps, timeline): its props, the answer and the
// failed flag, the translator, the record's id, the heading and its id, and
// the read on arrival and on another record. Plain JavaScript, so the node
// tests mount the blocks as they are.

import { loadRecordAnswer, recordIdOf } from './recordAnswer.js'
import { mijnTranslator } from './translator.js'

/**
 * The shared part of a block that reads one answer about the open record; the
 * block's own `recordRead` names what it reads (see recordBlock()).
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
 */
const recordBlockBase = {
	props: {
		/** The normalised block: `collection`, `label?`. */
		block: { type: Object, required: true },
		/** The collection, with its declaration for this block. */
		collection: { type: Object, default: null },
		/** The open record (the case). */
		record: { type: Object, default: null },
		/** The shared portal api. */
		api: { type: Object, default: null },
		/** The heading level. */
		level: { type: Number, default: 2 },
		/** The site translator. */
		t: { type: Function, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
		/** An answer to start from, for a test. */
		initialAnswer: { type: Object, default: null },
	},

	data() {
		return { answer: this.initialAnswer, failed: false }
	},

	computed: {
		/**
		 * @return {(key: string, vars?: object) => string} The translator.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		tr() {
			return mijnTranslator(this.t, this.locale)
		},

		/**
		 * @return {string} The open record's id, or ''.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		recordId() {
			return recordIdOf(this.record)
		},

		/**
		 * @return {string} The heading when nobody names one; a block may say its own.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		headingFallback() {
			return ''
		},

		/**
		 * @return {string} The block's label, else the provider's, else the declaration's.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		heading() {
			return (
				this.block?.label
				|| this.answer?.label
				|| this.collection?.[this.recordRead.kind]?.label
				|| this.headingFallback
			)
		},

		/**
		 * @return {string} The heading's id.
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		headingId() {
			return `pq-${this.recordRead.kind}-${String(this.block?.collection || '').replace(/[^A-Za-z0-9_-]/g, '')}`
		},
	},

	watch: {
		/**
		 * Another record opened: read its answer.
		 *
		 * @return {void}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		recordId() {
			this.load()
		},
	},

	/**
	 * Read the open record's answer on arrival.
	 *
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
	 */
	created() {
		if (this.answer === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * Read the answer; a read that fails says so, it is not "none".
		 *
		 * @return {Promise<void>}
		 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
		 */
		load() {
			return loadRecordAnswer(this, {
				api: this.api,
				fetch: this.recordRead.fetch,
				list: this.recordRead.list,
			})
		},
	},
}

/**
 * The shared part of a block that reads one answer about the open record.
 *
 * @param {{kind: string, fetch: string, list: string}} read The block's kind (the
 *   collection's declaration key and the heading id's prefix), the api's read and
 *   the list a good answer carries.
 * @return {object} The mixin.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
 */
export function recordBlock(read) {
	return {
		mixins: [recordBlockBase],
		computed: {
			/**
			 * @return {{kind: string, fetch: string, list: string}} What the block reads.
			 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
			 */
			recordRead() {
				return read
			},
		},
	}
}
