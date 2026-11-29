<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	"Save and continue later" in the embed frame (intake-conditional-questions-
	and-drafts REQ-ICQ-005): the code entry (`top`, above the questions) or
	the save button (under them). Loaded as its
	own chunk by main.js, so the frame's entry stays inside its budget
	(webpack.site.js) and only a form that keeps drafts downloads it. A frame
	reads no session, so a visitor always saves and resumes by code.
-->
<template>
	<DraftResume
		v-if="top"
		:conn="drafts.conn"
		:route="drafts.route"
		:signedIn="false"
		:lang="drafts.lang"
		@restore="restore" />
	<DraftSave
		v-else
		:conn="drafts.conn"
		:route="drafts.route"
		:values="answers"
		:signedIn="false"
		:lang="drafts.lang"
		:initialCode="code" />
</template>

<script>
import DraftResume from '../shared/forms/DraftResume.vue'
import DraftSave from '../shared/forms/DraftSave.vue'
import { restoredAnswers } from './drafts.js'

/**
 * The code entry or the save button of the embedded form.
 *
 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
export default {
	name: 'EmbedDrafts',

	components: { DraftResume, DraftSave },

	props: {
		/** True for the code entry above the questions; false for the save button. */
		top: { type: Boolean, default: false },
		/** `{conn, route, lang}` from EmbedFrame. */
		drafts: { type: Object, required: true },
		/** The form's fields. */
		fields: { type: Array, default: () => [] },
		/** The answers so far (the shown fields' only, when saving). */
		answers: { type: Object, default: () => ({}) },
		/** The code of an earlier save or resume in this visit. */
		code: { type: String, default: '' },
	},

	emits: ['restore'],

	methods: {
		/**
		 * Hand the form its answers with the saved ones put back, and the code.
		 *
		 * @param {{answers: object, code: string}} resumed The saved answers and their code.
		 * @return {void}
		 *
		 * @spec openspec/changes/intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		restore(resumed) {
			this.$emit('restore', {
				answers: restoredAnswers(this.fields, this.answers, resumed.answers),
				code: resumed.code,
			})
		},
	},
}
</script>
