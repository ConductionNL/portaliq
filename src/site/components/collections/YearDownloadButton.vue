<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The papers of one year as one zip, under a table whose foot offers it
	(blockLayout `foot.download`, client-support-contract "The year in one
	download"). The server packs the visitor's own rows of that year; this
	button only asks and saves the file. A failure says so in words.
-->
<template>
	<p
		class="utrecht-paragraph pq-year-download"
		data-testid="contribution-page-year-download">
		<button
			type="button"
			class="utrecht-button utrecht-button--secondary-action"
			:disabled="busy"
			@click="download">
			{{ offer.label }}
		</button>
		<span
			v-if="failed"
			role="alert"
			data-testid="contribution-page-year-download-failed">
			{{ words.failed }}
		</span>
	</p>
</template>

<script>
import { documentsExtrasApi } from '../../../shared/documentsExtrasApi.js'
import { readsEnglish } from '../../../shared/readingLanguage.js'

// This component loads on demand, so its words are its own rather than part of the
// site's shared bundle, which has a size budget.
const STRINGS = {
	nl: { failed: 'De download is niet gelukt.' },
	en: { failed: 'The download did not work.' },
}

/**
 * @spec openspec/changes/client-support-contract/tasks.md#task-7
 */
export default {
	name: 'YearDownloadButton',
	props: {
		/** The collection: `register` and `schema`. */
		collection: { type: Object, required: true },
		/** The foot's year download: `label` and `year`. */
		offer: { type: Object, required: true },
		/** The portal api, with its `request` door. */
		api: { type: Object, default: null },
		/** The language, `nl` or `en`. */
		locale: { type: String, default: 'nl' },
	},

	data() {
		return { busy: false, failed: false }
	},

	computed: {
		/**
		 * @return {{failed: string}} The words in the page language.
		 * @spec openspec/changes/client-support-contract/tasks.md#task-7
		 */
		words() {
			return STRINGS[readsEnglish(this.locale) ? 'en' : 'nl']
		},
	},

	methods: {
		/**
		 * Ask for the year's zip and save it; a failure says so.
		 *
		 * @return {Promise<void>} Resolves when the file is saved or the failure is shown.
		 * @spec openspec/changes/client-support-contract/tasks.md#task-7
		 */
		async download() {
			this.busy = true
			this.failed = false
			const result = await this.save()
			this.busy = false
			this.failed = result?.ok !== true
		},

		/**
		 * @return {Promise<object|null>} The answer, or null when there is no api or it threw.
		 * @spec openspec/changes/client-support-contract/tasks.md#task-7
		 */
		async save() {
			if (typeof this.api?.request !== 'function') {
				return null
			}
			try {
				return await documentsExtrasApi(this.api).downloadDocumentsYear(
					this.collection,
					this.offer,
				)
			} catch {
				return null
			}
		},
	},
}
</script>

<style scoped>
.pq-year-download {
	display: flex;
	flex-wrap: wrap;
	gap: 8px;
	align-items: center;
	margin: var(--nldesign-website-table-foot-margin, 0);
	padding: 0 16px 12px;
}
</style>
