// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the public pages behind a link share (a shared dossier, a survey
// answer): the translator, a stand-in fetch for a test, the instance root,
// an answer handed in for a server render, and a read on mount unless an
// answer was handed in. Each page keeps its own link prop, its own load()
// and declares its own `loaded` event (eslint reads emits per component).

/**
 * @spec openspec/specs/site-shared-dossier/spec.md#requirement-a-shared-dossier-link-must-open-a-public-page-req-ssd-001
 */
export const publicAnswerPage = {
	props: {
		/** The translator. */
		t: { type: Function, required: true },
		/** `fetch`, or a stand-in in a test. */
		fetchImpl: { type: Function, default: null },
		/** The Nextcloud instance root the owning app is reached under. */
		instanceRoot: { type: String, default: '/index.php' },
		/** The answer to start from, for a server render or a test. */
		initialAnswer: { type: Object, default: null },
	},

	data() {
		return {
			answer: this.initialAnswer,
		}
	},

	/**
	 * Read the page unless an answer was handed in.
	 *
	 * @return {void}
	 * @spec openspec/specs/site-shared-dossier/spec.md#requirement-a-shared-dossier-link-must-open-a-public-page-req-ssd-001
	 */
	mounted() {
		if (this.answer === null) {
			this.load()
		}
	},

	methods: {
		/**
		 * The fetch to use.
		 *
		 * @return {(url: string, init: object) => Promise<object>} The fetch.
		 * @spec openspec/specs/site-shared-dossier/spec.md#requirement-a-shared-dossier-link-must-open-a-public-page-req-ssd-001
		 */
		fetcher() {
			return this.fetchImpl || ((url, init) => window.fetch(url, init))
		},
	},
}
