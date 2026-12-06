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
		<!-- A link-styled button beside the step buttons, as board FormMap
		     draws "Opslaan en later verder gaan": saving is not a step. -->
		<button
			type="button"
			class="utrecht-link utrecht-link--button pq-draft-save__button"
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
import { followResumedCode, saveDraftInto } from '../../lib/formDrafts.js'
import { DRAFT_WORDS, savedSentence } from './draftWords.js'

/**
 * The save button and what it answers.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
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
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		words() {
			return DRAFT_WORDS
		},

		/**
		 * The sentence after the save.
		 *
		 * @return {string}
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		sentence() {
			return savedSentence(this.saved, this.signedIn)
		},
	},

	watch: followResumedCode,

	methods: {
		/**
		 * Save the answers so far.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		async save() {
			const outcome = await saveDraftInto(this)
			if (outcome) {
				this.$emit('saved', outcome)
			}
		},
	},
}
</script>

<style scoped>
/* In the step navigation's row: on the buttons' line, not a line below it
   (board FormMap). What saving reports wraps under the row. */
.pq-draft-save {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: var(--pq-space-s, 0.5rem) var(--pq-space-m, 1rem);
	min-block-size: var(--utrecht-button-min-block-size, 44px);
}

.pq-draft-save__button {
	min-block-size: 44px;
	padding-inline: 0.25rem;
	background: none;
	border: 0;
	cursor: pointer;
	font: inherit;
	text-decoration: underline;
}

.pq-draft-save__button:disabled {
	cursor: progress;
}

.pq-draft-save > [role='status']:not(:empty) {
	flex-basis: 100%;
}
</style>
