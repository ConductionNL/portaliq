<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A `file` field on the request form (board FormMap, "Plattegrond van het
	feest"): the NL Design System file input in a dashed zone a file can also
	be dropped on ("Sleep een bestand hierheen of"), each chosen file read into the
	answers as a data address, as a signature is. A file over the limit is
	not taken; the field says which one and why.
-->
<template>
	<div class="pq-intake-file" :data-testid="testid">
		<FileUpload
			:id="id"
			:files="files"
			:multiple="multiple"
			:accept="accept"
			:required="required"
			:invalid="invalid || refused !== ''"
			:labelledBy="labelledBy"
			:describedBy="describedBy"
			:buttonLabel="words.chooseOne"
			:dropText="words.dropHere"
			:limitText="ownLimit ? '' : words.limit"
			:removeLabel="words.remove"
			@pick="pick" />
		<p
			v-if="refused"
			class="utrecht-form-field-error-message"
			role="alert"
			data-testid="intake-file-refused">
			{{ refused }}
		</p>
	</div>
</template>

<script>
import FileUpload from './FileUpload.vue'
import {
	fileWords,
	isStoredFile,
	MAX_FILE_BYTES,
	MAX_FILES,
	readFile,
	storedFiles,
} from './fileAnswer.js'

/**
 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
 */
export default {
	name: 'IntakeFileField',

	components: { FileUpload },

	props: {
		/** The input's id. */
		id: { type: String, required: true },
		/** The stored files: `{name, type, size, data}`. */
		modelValue: { type: Array, default: () => [] },
		/** Whether several files may be chosen. */
		multiple: { type: Boolean, default: false },
		/** The accepted types, comma separated, '' for any. */
		accept: { type: String, default: '' },
		/** Whether the field's own description says the limits; the built-in line is then left out. */
		ownLimit: { type: Boolean, default: false },
		/** Whether a file is required. */
		required: { type: Boolean, default: false },
		/** Whether the server refused the answer. */
		invalid: { type: Boolean, default: false },
		/** The label's id. */
		labelledBy: { type: String, default: '' },
		/** The description's id. */
		describedBy: { type: String, default: '' },
		/** The test id. */
		testid: { type: String, default: '' },
	},

	emits: ['update:modelValue'],

	data() {
		return { refused: '' }
	},

	computed: {
		/** @return {Array<object>} The stored files. */
		files() {
			return storedFiles(this.modelValue)
		},

		/** @return {Record<string, string>} The words in the page language. */
		words() {
			return fileWords(globalThis.document?.documentElement?.lang)
		},
	},

	methods: {
		/**
		 * Keep the files still listed, read the newly chosen ones, refuse one
		 * over the limit.
		 *
		 * @param {Array<File|object>} picked What the input hands over.
		 * @return {Promise<void>}
		 * @spec openspec/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-file
		 */
		async pick(picked) {
			this.refused = ''
			const kept = picked.filter(isStoredFile)
			const fresh = picked.filter((file) => !isStoredFile(file))
			const read = []
			for (const file of fresh) {
				if (Number(file.size) > MAX_FILE_BYTES) {
					this.refused = this.words.tooLarge.replace('{file}', file.name)
					continue
				}
				read.push(await readFile(file))
			}
			const all = this.multiple
				? [...kept, ...read]
				: [...read, ...kept].slice(0, 1)
			this.$emit('update:modelValue', all.slice(0, MAX_FILES))
		},
	},
}
</script>
