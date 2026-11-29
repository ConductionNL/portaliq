<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	"Save and continue later" under a bound form (intake-conditional-questions-
	and-drafts REQ-ICQ-005). Saves the answers so far; a signed-in resident is
	told until when they are kept, an anonymous visitor gets the code once, in
	a field they can select. The code is never stored in the page or the
	browser: only the visitor keeps it.
-->
<template>
	<div class="pq-draft-save" data-testid="intake-draft-save">
		<button
			type="button"
			class="utrecht-button utrecht-button--secondary-action"
			:disabled="busy"
			data-testid="intake-draft-save-button"
			@click="save">
			{{ busy ? words.saving : words.saveLater }}
		</button>
		<div role="status" aria-live="polite">
			<template v-if="saved">
				<div
					v-if="code"
					class="utrecht-form-field"
					data-testid="intake-draft-code">
					<label class="utrecht-form-label" for="pq-draft-code">{{
						words.yourCode
					}}</label>
					<input
						id="pq-draft-code"
						class="utrecht-textbox utrecht-textbox--html-input"
						type="text"
						readonly
						:value="code"
						data-testid="intake-draft-code-value"
						@focus="$event.target.select()" />
				</div>
				<p class="utrecht-paragraph" data-testid="intake-draft-saved">
					{{ sentence }}
				</p>
			</template>
			<p
				v-else-if="failed"
				class="utrecht-paragraph"
				data-testid="intake-draft-save-failed">
				{{ words.saveFailed }}
			</p>
		</div>
	</div>
</template>

<script>
import { saveFormDraft } from '../formDrafts.js'
import { draftWordsFor, savedSentence } from './draftWords.js'

/**
 * The save button and what it answers.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export default {
	name: 'DraftSave',

	props: {
		/** The intake connection (`base`, `portal`, `token`). */
		conn: { type: Object, required: true },
		/** The binding route. */
		route: { type: String, required: true },
		/** The answers so far. */
		values: { type: Object, required: true },
		/** Whether the resident is signed in. */
		signedIn: { type: Boolean, default: false },
		/** The language of the words: `en` for English, Dutch otherwise (the site's). */
		lang: { type: String, default: 'nl' },
		/** The code of an earlier save in this visit, so a second save updates the same run. */
		initialCode: { type: String, default: '' },
	},

	emits: ['saved'],

	data() {
		return { busy: false, saved: null, failed: false, code: this.initialCode }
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
		 * The sentence after the save.
		 *
		 * @return {string}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		sentence() {
			return savedSentence(this.saved, this.signedIn, this.words)
		},
	},

	watch: {
		/**
		 * A code resumed after this mounted: later saves update that run.
		 *
		 * @param {string} code The code.
		 * @return {void}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		initialCode(code) {
			if (code) {
				this.code = code
			}
		},
	},

	methods: {
		/**
		 * Save the answers so far.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		async save() {
			this.busy = true
			this.failed = false
			const outcome = await saveFormDraft(this.conn, {
				route: this.route,
				answers: this.values,
				code: this.code,
			})
			this.busy = false
			if (!outcome.ok) {
				this.failed = true
				return
			}
			if (outcome.code) {
				this.code = outcome.code
			}
			this.saved = outcome
			this.$emit('saved', outcome)
		},
	},
}
</script>

<style scoped>
.pq-draft-save {
	margin-block-start: var(--pq-space-m, 1rem);
}
</style>
