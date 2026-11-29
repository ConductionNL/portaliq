<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	"Save and continue later" in the embed frame (intake-conditional-questions-
	and-drafts REQ-ICQ-005). The frame reads no session, so every save is
	anonymous: the visitor gets a code once, in a field to select, and the
	frame never stores it. On a later visit the code brings the answers back.
	The frame's own words (strings.js), not the site's.
-->
<template>
	<div class="pq-embed-draft" data-testid="embed-draft">
		<details v-if="mode === 'resume'" class="pq-embed-draft__resume">
			<summary>{{ t('Did you save answers earlier? Enter your code.') }}</summary>
			<label class="utrecht-form-label" for="embed-draft-code">{{ t('Code') }}</label>
			<input
				id="embed-draft-code"
				v-model="typed"
				class="utrecht-textbox utrecht-textbox--html-input"
				type="text"
				autocomplete="off"
				data-testid="embed-draft-code-input" />
			<p
				v-if="notFound"
				class="utrecht-form-field-error-message"
				role="alert"
				data-testid="embed-draft-code-not-found">
				{{ t('We could not find answers for this code.') }}
			</p>
			<button
				type="button"
				class="utrecht-button utrecht-button--secondary-action"
				:disabled="busy"
				data-testid="embed-draft-resume"
				@click="resume">
				{{ t('Continue with this code') }}
			</button>
		</details>
		<template v-else>
			<button
				type="button"
				class="utrecht-button utrecht-button--secondary-action"
				:disabled="busy"
				data-testid="embed-draft-save"
				@click="save">
				{{ busy ? t('Saving…') : t('Save and continue later') }}
			</button>
			<div role="status" aria-live="polite">
				<template v-if="saved">
					<label class="utrecht-form-label" for="embed-draft-code-value">{{ t('Your code') }}</label>
					<input
						id="embed-draft-code-value"
						class="utrecht-textbox utrecht-textbox--html-input"
						type="text"
						readonly
						:value="code"
						data-testid="embed-draft-code-value"
						@focus="$event.target.select()" />
					<p class="utrecht-paragraph" data-testid="embed-draft-saved">
						{{ savedText }}
					</p>
				</template>
				<p v-else-if="failed" class="utrecht-paragraph" data-testid="embed-draft-save-failed">
					{{ t('Saving did not work. Your answers are still in this form.') }}
				</p>
			</div>
		</template>
	</div>
</template>

<script>
import { resumeFormDraft, saveFormDraft } from '../shared/formDrafts.js'
import { draftTranslator } from './draftStrings.js'

/**
 * The frame's save button, or its code entry.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export default {
	name: 'EmbedDraft',

	props: {
		/** `save`: the button under the form; `resume`: the code entry above it. */
		mode: { type: String, default: 'save' },
		/** The draft connection (`base`, `portal`, `token`). */
		conn: { type: Object, required: true },
		/** The form page being answered. */
		route: { type: String, required: true },
		/** The answers to save. */
		values: { type: Object, default: () => ({}) },
		/** The code of an earlier save or resume in this visit. */
		initialCode: { type: String, default: '' },
		/** The frame's language, for the kept-until date. */
		locale: { type: String, default: 'nl' },
	},

	emits: ['restore'],

	data() {
		return { busy: false, saved: null, failed: false, notFound: false, typed: '', code: this.initialCode }
	},

	computed: {
		/**
		 * The block's translator, in the frame's language.
		 *
		 * @return {(key: string, vars?: object) => string}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		t() {
			return draftTranslator(this.locale)
		},

		/**
		 * The sentence under the code, with the kept-until day when there is one.
		 *
		 * @return {string}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		savedText() {
			const day = keptUntilWords(this.saved?.keptUntil, this.locale)
			return day
				? this.t('Keep this code to continue. We keep your answers until {date}.', { date: day })
				: this.t('Keep this code to continue.')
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
		 * Save the answers so far and show the code.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		async save() {
			this.busy = true
			this.failed = false
			const outcome = await saveFormDraft(this.conn, { route: this.route, answers: this.values, code: this.code })
			this.busy = false
			if (!outcome.ok) {
				this.failed = true
				return
			}
			if (outcome.code) {
				this.code = outcome.code
			}
			this.saved = outcome
		},

		/**
		 * Bring the answers back by the code the visitor kept; one sentence for every miss.
		 *
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		async resume() {
			this.busy = true
			this.notFound = false
			const code = this.typed.trim()
			const draft = await resumeFormDraft(this.conn, { route: this.route, code })
			this.busy = false
			if (draft === null) {
				this.notFound = true
				return
			}
			this.$emit('restore', { answers: draft.answers, code })
		},
	},
}

/**
 * A `YYYY-MM-DD` day in the frame's language, "29 december 2026", or ''.
 *
 * @param {string|null|undefined} value The day.
 * @param {string} locale The frame's language.
 * @return {string} The day in words.
 */
export function keptUntilWords(value, locale) {
	const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(value || ''))
	if (!match) {
		return ''
	}
	const day = new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])))
	return day.toLocaleDateString(String(locale || 'nl').slice(0, 2) === 'en' ? 'en-GB' : 'nl-NL', {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
		timeZone: 'UTC',
	})
}
</script>

<style scoped>
.pq-embed-draft {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-sm, 0.5rem);
	align-items: flex-start;
}
</style>
