<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	"Verklaringen" on the review step (form-statements-intro-and-confirmation-
	mail REQ-FCI-002), drawn on the board WooRequestReview: the statement
	of truth and the privacy consent the form asks, unchecked. A required
	statement without a text is shown as blocked, never as ticked.
-->
<template>
	<fieldset class="pq-statements" data-testid="form-statements">
		<legend
			class="utrecht-heading-3"
			:class="{ 'pq-statements__legend--hidden': hideHeading }">
			{{ words.heading }}
		</legend>
		<div
			v-for="statement in statements"
			:key="statement.key"
			class="pq-statements__item">
			<label>
				<input
					type="checkbox"
					:checked="modelValue.includes(statement.key)"
					:disabled="!statement.text"
					:aria-invalid="errors[statement.key] ? 'true' : 'false'"
					:data-testid="`statement-${statement.key}`"
					@change="toggle(statement.key)" />
				<span v-if="statement.text"
					><LinkedText
						:text="wordsOf(statement).text"
						:links="wordsOf(statement).links"
						:name="name"
				/></span>
				<span v-else>{{ words.noText }}</span>
			</label>
			<p
				v-if="errors[statement.key]"
				class="utrecht-paragraph pq-statements__error"
				role="alert"
				:data-testid="`statement-error-${statement.key}`">
				{{ errors[statement.key] }}
			</p>
		</div>
	</fieldset>
</template>

<script>
import LinkedText from './LinkedText.vue'
import { pageLocale } from '../../pages/inbox/translate.js'
import { toggleRef } from './family.js'

import '@utrecht/paragraph-css/dist/index.css'

const WORDS = {
	nl: { heading: 'Verklaringen', noText: 'Deze verklaring heeft nog geen tekst.' },
	en: { heading: 'Statements', noText: 'This statement has no text yet.' },
}

/**
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
 */
export default {
	name: 'StatementsBlock',

	components: { LinkedText },

	props: {
		/** The statements the form asks: `[{key, required, text, version}]`. */
		statements: { type: Array, default: () => [] },
		/** The keys ticked. */
		modelValue: { type: Array, default: () => [] },
		/** The error per statement key. */
		errors: { type: Object, default: () => ({}) },
		/** The applicant's name for a statement's `{name}`. */
		name: { type: String, default: '' },
		/** "Verklaringen" is only read out, not shown, as on a step (board rijkshuisstijl/PtForm). */
		hideHeading: { type: Boolean, default: false },
		/** The reader's locale; the page language when empty. */
		locale: { type: String, default: '' },
	},

	emits: ['update:modelValue'],

	computed: {
		/**
		 * @return {object} The words in the page language.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
		 */
		words() {
			return WORDS[pageLocale(this.locale)] || WORDS.en
		},
	},

	methods: {
		/**
		 * A statement's text and links in the page language, else the portal's own.
		 *
		 * @param {object} statement The statement.
		 * @return {{text: string, links: Array}} The words.
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		wordsOf(statement) {
			const lang = pageLocale(this.locale)
			const own = statement.translations && statement.translations[lang]
			if (own && typeof own.text === 'string' && own.text !== '') {
				return {
					text: own.text,
					links: Array.isArray(own.links) ? own.links : [],
				}
			}
			return {
				text: statement.text,
				links: Array.isArray(statement.links) ? statement.links : [],
			}
		},

		/**
		 * @param {string} key The statement ticked or unticked.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
		 */
		toggle(key) {
			this.$emit('update:modelValue', toggleRef(this.modelValue, key))
		},
	},
}
</script>

<style scoped>
.pq-statements {
	border: 0;
	display: flex;
	flex-direction: column;
	gap: 12px;
	margin: 0;
	padding: 0;
}

/* On a step the statements stand without a heading; the legend is still read out. */
.pq-statements__legend--hidden {
	block-size: 1px;
	clip-path: inset(50%);
	inline-size: 1px;
	overflow: hidden;
	position: absolute;
	white-space: nowrap;
}

.pq-statements__item label {
	align-items: flex-start;
	display: flex;
	gap: 12px;
}

.pq-statements__item input {
	block-size: 22px;
	flex: none;
	inline-size: 22px;
	margin: 0;
}
</style>
