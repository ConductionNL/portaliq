<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	Continuing a saved form (intake-conditional-questions-and-drafts
	REQ-ICQ-005). A signed-in resident with unsent answers is asked to continue
	or start again; an anonymous visitor may enter the code they kept. A code
	of no run reads the same as any other miss.
-->
<template>
	<div class="pq-draft-resume" data-testid="intake-draft-resume">
		<div
			v-if="signedIn && own"
			class="pq-draft-resume__unsent"
			role="status"
			data-testid="intake-draft-unsent">
			<p class="utrecht-paragraph">
				{{ unsent }}
			</p>
			<p class="pq-draft-resume__buttons">
				<button
					type="button"
					class="utrecht-button utrecht-button--primary-action"
					data-testid="intake-draft-continue"
					@click="restore(own)">
					{{ words.continue }}
				</button>
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					data-testid="intake-draft-start-again"
					@click="own = null">
					{{ words.startAgain }}
				</button>
			</p>
		</div>

		<details
			v-else-if="!signedIn"
			class="pq-draft-resume__code"
			data-testid="intake-draft-code-entry">
			<summary>{{ words.haveCode }}</summary>
			<div class="utrecht-form-field">
				<label class="utrecht-form-label" for="pq-draft-resume-code">{{
					words.code
				}}</label>
				<input
					id="pq-draft-resume-code"
					v-model="code"
					class="utrecht-textbox utrecht-textbox--html-input"
					type="text"
					autocomplete="off"
					:aria-describedby="notFound ? 'pq-draft-resume-error' : null"
					data-testid="intake-draft-code-input" />
			</div>
			<p
				v-if="notFound"
				id="pq-draft-resume-error"
				class="utrecht-form-field-error-message"
				role="alert"
				data-testid="intake-draft-code-not-found">
				{{ words.codeNotFound }}
			</p>
			<button
				type="button"
				class="utrecht-button utrecht-button--secondary-action"
				:disabled="busy"
				data-testid="intake-draft-code-continue"
				@click="resumeWithCode">
				{{ words.continueWithCode }}
			</button>
		</details>
	</div>
</template>

<script>
import { ownFormDraft, resumeFormDraft } from '../formDrafts.js'
import { draftWordsFor, unsentSentence } from './draftWords.js'

/**
 * The prompt for unsent answers, and the code entry.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export default {
	name: 'DraftResume',

	props: {
		/** The intake connection (`base`, `portal`, `token`). */
		conn: { type: Object, required: true },
		/** The binding route. */
		route: { type: String, required: true },
		/** Whether the resident is signed in. */
		signedIn: { type: Boolean, default: false },
		/** The language of the words: `en` for English, Dutch otherwise (the site's). */
		lang: { type: String, default: 'nl' },
		/** A signed-in resident's saved answers, already read; null reads them on mount. */
		initialDraft: { type: Object, default: null },
	},

	emits: ['restore'],

	data() {
		return { own: this.initialDraft, code: '', busy: false, notFound: false }
	},

	computed: {
		/**
		 * The words.
		 *
		 * @return {object}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		words() {
			return draftWordsFor(this.lang)
		},

		/**
		 * The prompt for the unsent answers.
		 *
		 * @return {string}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		unsent() {
			return unsentSentence(this.own, this.words)
		},
	},

	/**
	 * A signed-in resident's own saved answers are read once the form shows.
	 *
	 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	async mounted() {
		if (this.signedIn && this.own === null) {
			this.own = await ownFormDraft(this.conn, this.route)
		}
	},

	methods: {
		/**
		 * Hand the saved answers to the form, and the code they came with.
		 *
		 * @param {object} draft The saved answers.
		 * @param {string} [code] The code, for an anonymous resume.
		 * @return {void}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		restore(draft, code = '') {
			this.$emit('restore', { answers: draft.answers, code })
			this.own = null
		},

		/**
		 * Resume by the code the visitor typed.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		async resumeWithCode() {
			this.busy = true
			this.notFound = false
			const code = this.code.trim()
			const draft = await resumeFormDraft(this.conn, {
				route: this.route,
				code,
			})
			this.busy = false
			if (draft === null) {
				this.notFound = true
				return
			}
			this.restore(draft, code)
		},
	},
}
</script>

<style scoped>
.pq-draft-resume {
	margin-block-end: var(--pq-space-m, 1rem);
}

.pq-draft-resume__buttons {
	display: flex;
	flex-wrap: wrap;
	gap: var(--pq-space-s, 0.5rem);
}
</style>
