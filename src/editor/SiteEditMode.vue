<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
  SiteEditMode: edit the page on screen, on the portal itself.

  LOADED ONLY FOR AN EDITOR. This is the root of the editor bundle
  (`js/portaliq-site-editor.js`, entry `siteEditorMain.js`), which the site
  loads with a script tag when an editor chooses "Deze pagina bewerken" and
  mounts where the page was. So the grid engine, the widget forms and this
  toolbar never reach a visitor's first load (REQ-PIE-007). It is the second
  host of the shared editor: the grid, the inspector, undo, the payloads and
  the version-checked save are the SAME createPageEditor() and
  PageGridEditor.vue the admin designer uses.

  IN THE PORTAL'S THEME. It renders inside the site's own root, so the portal's
  design tokens apply; the Nextcloud tokens the shared components read are
  given portal-neutral values below, because the site loads no Nextcloud CSS.

  @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
-->
<template>
	<div v-if="!ready" class="pq-site-editor__loading">
		<NcLoadingIcon :size="32" />
	</div>
	<section
		v-else
		class="pq-site-editor"
		data-testid="site-edit-mode"
		:aria-label="t('portaliq', 'Edit this page')">
		<!-- The edit bar of REQ-PGW-006 (boards portaliq/PtSiteEditMode,
		     kvk/PtHomeEdit): launchpad's bar without its dashboard controls.
		     Pages, Menu and Cancel are in the buildiq square. -->
		<header
			class="pq-site-editor__bar"
			role="toolbar"
			:aria-label="t('portaliq', 'Edit page')"
			data-testid="site-edit-bar">
			<svg
				class="pq-site-editor__pencil"
				viewBox="0 0 24 24"
				width="20"
				height="20"
				aria-hidden="true"
				focusable="false">
				<path
					fill="currentColor"
					d="M20.71,7.04C21.1,6.65 21.1,6 20.71,5.63L18.37,3.29C18,2.9 17.35,2.9 16.96,3.29L15.12,5.12L18.87,8.87M3,17.25V21H6.75L17.81,9.93L14.06,6.18L3,17.25Z" />
			</svg>
			<strong class="pq-site-editor__title" data-testid="site-edit-title">{{
				t('portaliq', 'You are editing {page}', {
					page: state.page?.title || '',
				})
			}}</strong>
			<span
				class="pq-site-editor__state"
				role="status"
				data-testid="site-edit-state">
				<span class="pq-site-editor__dot" aria-hidden="true" />{{
					draftState
				}}
			</span>
			<span class="pq-site-editor__spacer" />
			<NcButton
				data-testid="site-edit-undo"
				:disabled="!state.canUndo || state.saving"
				:title="t('portaliq', 'Undo (Ctrl+Z)')"
				@click="editor.undo()">
				{{ t('portaliq', 'Undo') }}
			</NcButton>
			<NcButton
				data-testid="site-edit-redo"
				:disabled="!state.canRedo || state.saving"
				:title="t('portaliq', 'Redo (Ctrl+Shift+Z)')"
				@click="editor.redo()">
				{{ t('portaliq', 'Redo') }}
			</NcButton>
			<!-- Opens the widget picker; the disclosure says whether it is open. -->
			<NcButton
				data-testid="site-edit-add"
				:disabled="state.loading || state.kind !== 'grid'"
				:aria-expanded="paletteOpen"
				aria-haspopup="dialog"
				@click="paletteOpen = !paletteOpen">
				{{ t('portaliq', 'Add widget') }}
			</NcButton>
			<NcButton
				data-testid="site-edit-save"
				:disabled="state.loading || state.saving"
				@click="editor.saveDraft()">
				{{ t('portaliq', 'Save draft') }}
			</NcButton>
			<NcButton
				data-testid="site-edit-discard"
				:disabled="
					state.loading
					|| state.saving
					|| (!state.hasDraft && !state.dirty)
				"
				@click="confirmingDiscard = true">
				{{ t('portaliq', 'Discard') }}
			</NcButton>
			<NcButton
				variant="primary"
				data-testid="site-edit-publish"
				:disabled="state.loading || state.saving"
				@click="confirmingPublish = true">
				{{ t('portaliq', 'Publish') }}
			</NcButton>
		</header>
		<!-- The page's versions, below the bar: the board's six actions stay six. -->
		<p class="pq-site-editor__line">
			<NcButton
				v-if="!mijn"
				variant="tertiary"
				data-testid="site-edit-history"
				:disabled="state.loading"
				@click="historyOpen = true">
				{{ t('portaliq', 'History') }}
			</NcButton>
			<!-- A Mijn page back to its blocks (REQ-MPG-005). -->
			<NcButton
				v-else
				variant="tertiary"
				data-testid="site-edit-restore-layout"
				:disabled="state.loading || state.saving || converting"
				@click="confirmingRestore = true">
				{{ t('portaliq', 'Restore the standard layout') }}
			</NcButton>
			<!-- The page as an offered account sees it (REQ-MPG-006, REQ-MPG-009). -->
			<template v-if="mijn && previewAccounts.length > 0">
				<label
					class="pq-site-editor__preview"
					data-testid="site-edit-preview">
					{{ t('portaliq', 'View as') }}
					<select
						:value="previewAccount"
						:disabled="state.loading || previewing"
						data-testid="site-edit-preview-account"
						@change="choosePreview($event.target.value)">
						<option value="">
							{{ t('portaliq', 'Sample content') }}
						</option>
						<option
							v-for="account in previewAccounts"
							:key="account.id"
							:value="account.id">
							{{
								account.role
									? `${account.name}, ${account.role}`
									: account.name
							}}
						</option>
					</select>
				</label>
				<span
					v-if="viewedAs"
					class="pq-site-editor__viewed-as"
					role="status"
					data-testid="site-edit-viewed-as">
					<strong>{{ viewedAs }}</strong>
					{{
						t('portaliq', 'Each widget shows the data of {name}.', {
							name: previewRead.account.name,
						})
					}}
				</span>
			</template>
		</p>
		<NcNoteCard
			v-if="previewFailed"
			type="warning"
			data-testid="site-edit-preview-failed">
			{{ t('portaliq', 'This page cannot be previewed as this account.') }}
		</NcNoteCard>

		<!-- A Mijn page not yet published on the grid (REQ-MPG-005). -->
		<NcNoteCard
			v-if="mijn && !state.loading && !state.page?.body"
			type="info"
			data-testid="site-edit-converted">
			<p>
				{{
					t('portaliq', 'This page was converted from blocks to the grid.')
				}}
			</p>
			<p>
				{{
					t('portaliq', 'Until you publish, visitors see the old layout.')
				}}
			</p>
		</NcNoteCard>

		<NcNoteCard v-if="state.error" type="error" data-testid="site-edit-error">
			<p>{{ state.error }}</p>
			<NcButton v-if="state.conflict" @click="editor.load()">
				{{ t('portaliq', 'Reload the page') }}
			</NcButton>
		</NcNoteCard>
		<NcNoteCard
			v-else-if="state.notice"
			type="success"
			data-testid="site-edit-notice">
			{{ state.notice }}
		</NcNoteCard>
		<NcNoteCard v-else-if="state.dirty" type="warning">
			{{ t('portaliq', 'Unsaved changes. Save the draft to keep them.') }}
		</NcNoteCard>

		<!-- The rest of the portal, from the portal (A3). -->
		<SitePagesPanel
			v-if="panel === 'pages'"
			:portal="portal"
			:currentPageId="pageId" />
		<SiteMenuPanel v-if="panel === 'menu'" :portal="portal" />

		<div v-if="state.loading" class="pq-site-editor__loading">
			<NcLoadingIcon :size="32" />
		</div>
		<PageGridEditor
			v-else
			v-model:paletteOpen="paletteOpen"
			:editor="editor"
			:loadCatalogueKinds="loadCatalogueKinds"
			:excludedPaths="excludedPaths"
			:formRows="formRows"
			:mijnPage="mijnPage"
			:language="editorLanguage"
			publicOnly />

		<CnPageHistoryDialog
			:open="historyOpen"
			:pageName="state.page?.title || ''"
			:load="loadHistory"
			:busy="state.saving"
			published
			@restore="restore"
			@close="historyOpen = false" />
		<!-- Leaving with unsaved changes asks the page builder's question
		     (nextcloud-vue CnPageLeaveDialog, board LpEdit): Do not save,
		     Keep editing or Save. -->
		<CnPageLeaveDialog
			:open="leaving"
			:pageName="state.page?.title || ''"
			data-testid="site-edit-leave"
			@choose="onLeaveChoice" />
		<CnPublishPageDialog
			:open="confirmingPublish"
			:pageName="state.page?.title || ''"
			:public="!mijn"
			:address="publicAddress"
			@close="publish" />
		<CnConfirmDialog
			v-if="confirmingDiscard"
			:dialogTitle="t('portaliq', 'Discard the draft?')"
			:message="
				t(
					'portaliq',
					'Your changes and the saved draft are discarded. Visitors keep seeing the published page.',
				)
			"
			:confirmLabel="t('portaliq', 'Discard')"
			variant="error"
			data-testid="site-edit-discard-confirm"
			@confirm="discard"
			@close="confirmingDiscard = false" />
		<CnConfirmDialog
			v-if="confirmingRestore"
			:dialogTitle="t('portaliq', 'Restore the standard layout?')"
			:message="
				t(
					'portaliq',
					'The grid of this page is deleted, its draft too. Residents see the page as the blocks lay it out.',
				)
			"
			:confirmLabel="t('portaliq', 'Restore the standard layout')"
			variant="error"
			data-testid="site-edit-restore-confirm"
			@confirm="restoreLayout"
			@close="confirmingRestore = false" />
	</section>
</template>

<script>
import {
	CnConfirmDialog,
	CnPageHistoryDialog,
	CnPageLeaveDialog,
	CnPublishPageDialog,
} from '@conduction/nextcloud-vue'
import axios from '@nextcloud/axios'
import { register, translate, translatePlural } from '@nextcloud/l10n'
import { NcButton, NcLoadingIcon, NcNoteCard } from '@nextcloud/vue'
import { reactive } from 'vue'
import PageGridEditor from './PageGridEditor.vue'
import SiteMenuPanel from './SiteMenuPanel.vue'
import SitePagesPanel from './SitePagesPanel.vue'
import { pageHistoryLoader } from '../lib/pageHistory.js'
import { defaultSizeFor } from '../lib/pageWidgetCatalogue.js'
import { fetchCatalogueKinds } from '../site/lib/publicCatalogue.js'
import { libraryEntries } from './editorLanguage.js'
import {
	conflictFailure,
	createFormRowFields,
	createPageEditor,
	createPageSaver,
	isConflict,
	kindsFrom,
} from './index.js'
import { instanceUrl } from './instanceUrl.js'
import { blockTitles, createMijnGridSaver, mijnFirstGrid } from './mijnEditing.js'
import { createPreviewReader, previewLine } from './mijnPreview.js'
import { loadExcludedPaths } from './reportExclusion.js'
import { signedInLanguage } from './signedInLanguage.js'

import 'gridstack/dist/gridstack.css'
import '@conduction/nextcloud-vue/css/index.css'

/**
 * Load the Dutch catalogues of the app and of nextcloud-vue into the
 * translator, when the editor's Nextcloud language is Dutch.
 *
 * The site is a standalone document: Nextcloud's layout, which normally
 * delivers the translations, is not on it. So the editor brings its own, as a
 * chunk of its own, and only for a Dutch editor: English is the source text.
 * The library's catalogue comes along, or every label nextcloud-vue draws in
 * the editor (the widget picker, the publish and history dialogs) stays English.
 *
 * @return {Promise<string>} The editor's language, once registered.
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
 */
async function loadCatalogue() {
	const lang = await signedInLanguage(document.documentElement.lang || 'nl')
	if (lang !== 'nl') {
		return lang
	}
	const [own, library, english] = await Promise.all([
		import(/* webpackChunkName: "site-editor-nl" */ '../../l10n/source/nl.json'),
		import(
			/* webpackChunkName: "site-editor-nl" */ '@conduction/nextcloud-vue/l10n/nl.json'
		),
		import(
			/* webpackChunkName: "site-editor-nl" */ '@conduction/nextcloud-vue/l10n/en.json'
		),
	])
	register('portaliq', (own.default || own).translations || {})
	register(
		'nextcloud-vue',
		libraryEntries(library.default || library, english.default || english),
	)
	return lang
}

export default {
	name: 'SiteEditMode',

	components: {
		NcButton,
		NcLoadingIcon,
		NcNoteCard,
		PageGridEditor,
		CnConfirmDialog,
		CnPageHistoryDialog,
		CnPageLeaveDialog,
		CnPublishPageDialog,
		SiteMenuPanel,
		SitePagesPanel,
	},

	props: {
		/** The page object's id, from the editing context; '' on a Mijn page. */
		pageId: {
			type: String,
			default: '',
		},

		/** The portal slug, for the pages and the menu panels. */
		portal: {
			type: String,
			default: '',
		},

		/**
		 * The Mijn page being edited, from the editing context: `{app, page,
		 * grid, outline}`; null on a public page (mijn-pages-on-grid REQ-MPG-006).
		 */
		mijn: {
			type: Object,
			default: null,
		},

		/** The portal's blockLayout, for a Mijn page's first grid. */
		blockLayout: {
			type: Array,
			default: () => [],
		},

		/** A panel to open at once (`pages` or `menu`), chosen in the buildiq square. */
		initialPanel: {
			type: String,
			default: '',
		},
	},

	emits: ['leave', 'saved'],

	data() {
		const lang = String(document.documentElement.lang || 'nl').toLowerCase()
		// A Mijn page's first grid, from its blocks and blockLayout (REQ-MPG-005).
		const first = this.mijn
			? mijnFirstGrid(this.mijn, this.blockLayout, lang)
			: null
		const saver = this.mijn
			? createMijnGridSaver({
					mijn: this.mijn,
					portal: this.portal,
					firstDraft: () => structuredClone(first.body),
					get: (url, config) => axios.get(url, config),
					post: (url, payload) => axios.post(url, payload),
					put: (url, payload, config) => axios.put(url, payload, config),
					del: (url, config) => axios.delete(url, config),
					instanceUrl,
				})
			: createPageSaver({
					get: (url) => axios.get(url),
					put: (url, payload, config) => axios.put(url, payload, config),
					url: (id) =>
						instanceUrl(
							`/apps/openregister/api/objects/portaliq/page/${encodeURIComponent(id)}`,
						),
				})
		return {
			first,
			saver,
			titleOf: blockTitles(this.mijn),
			// The bound form row a form widget's field list edits (T11b, option b).
			formRows: createFormRowFields({
				get: (url) => axios.get(url),
				put: (url, payload, config) => axios.put(url, payload, config),
				url: (id) =>
					instanceUrl(
						`/apps/openregister/api/objects/portaliq/form/${encodeURIComponent(id)}`,
					),
			}),

			editor: createPageEditor({
				saver,
				pageId: this.pageId,
				t: translate,
				reactive,
				defaultSizeFor,
			}),

			ready: false,
			// The signed-in editor's language once read; the picker's cards read in it.
			editorLanguage: '',
			paletteOpen: false,
			historyOpen: false,
			confirmingPublish: false,
			confirmingDiscard: false,
			confirmingRestore: false,
			// Whether the Mijn page has no stored grid yet.
			converting: false,
			// The accounts the portal offers to preview a Mijn page as, the
			// chosen one ('' for sample content) and the page read as it.
			previewAccounts: [],
			previewAccount: '',
			previewRead: null,
			previewing: false,
			previewFailed: false,
			previewReader: createPreviewReader(
				async (url) => (await axios.get(url)).data,
				(path) => instanceUrl('/apps/portaliq' + path),
				this.portal,
			),

			leaving: false,
			panel: ['pages', 'menu'].includes(this.initialPanel)
				? this.initialPanel
				: '',

			/**
			 * The portal's `traffic.excludedPaths`, or null until read and
			 * when it cannot be read.
			 *
			 * @type {Array<string>|null}
			 */
			excludedPaths: null,
		}
	},

	computed: {
		/**
		 * The address the edited page is served at: the page the editor is on.
		 *
		 * @return {string} The address, without a fragment.
		 *
		 * @spec openspec/changes/archive/2026-11-24-page-public-on-purpose/tasks.md#1.1
		 */
		publicAddress() {
			return typeof window === 'undefined'
				? ''
				: String(window.location.href).split('#')[0]
		},

		/**
		 * The bar's state: "Concept · n wijzigingen", or "Concept" with none
		 * (REQ-PGW-006).
		 *
		 * @return {string} The state.
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-edit-bar-must-be-launchpads-edit-bar-without-its-dashboard-controls-req-pgw-006
		 */
		draftState() {
			const count = this.state.changes || 0
			if (count === 0) {
				return translate('portaliq', 'Draft')
			}
			return translatePlural(
				'portaliq',
				'Draft · %n change',
				'Draft · %n changes',
				count,
			)
		},

		/**
		 * The Mijn page for the shared grid editor, or null on a public page.
		 *
		 * @return {object|null} `{app, first, titleOf, published}`.
		 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-an-editor-must-be-able-to-convert-a-mijn-page-by-editing-it-req-mpg-005
		 */
		mijnPage() {
			if (!this.mijn) {
				return null
			}
			return {
				app: this.mijn.app,
				first: this.first,
				titleOf: this.titleOf,
				published: Boolean(this.state.page?.body),
				preview: this.previewRead,
			}
		},

		/**
		 * "Bekeken als {name}, {role}" while the page is previewed as an
		 * account, else '' (REQ-MPG-006).
		 *
		 * @return {string} The line.
		 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-mijn-page-must-be-editable-in-place-previewed-as-a-chosen-account-or-with-sample-content-req-mpg-006
		 */
		viewedAs() {
			return previewLine(this.previewRead?.account || null, translate)
		},

		/**
		 * @return {object} The editor's state.
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
		 */
		state() {
			return this.editor.state
		},
	},

	/**
	 * Bring the Dutch catalogues, then load the page into the editor. The
	 * editor's language also names the picker's cards.
	 *
	 * @return {Promise<void>} Resolves when the page is loaded.
	 *
	 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
	 */
	async mounted() {
		try {
			this.editorLanguage = await loadCatalogue()
		} catch {
			// Without the catalogue the editor speaks English. That is a worse
			// editor, not a broken one, so it still opens.
		}
		this.ready = true
		await this.editor.load()
		this.converting = this.mijn ? this.saver.converting() : false
		if (this.mijn) {
			this.previewAccounts = await this.previewReader
				.accounts()
				.catch(() => [])
		}
		this.excludedPaths = await loadExcludedPaths(
			(url, config) => axios.get(url, config),
			instanceUrl('/apps/openregister/api/objects/portaliq/portal'),
			this.portal || this.state.page?.portal,
		)
	},

	methods: {
		/**
		 * Preview the Mijn page as an offered account, or back to sample
		 * content for ''. The server reads it read only and audits it.
		 *
		 * @param {string} id The offered account's id, '' for none.
		 * @return {Promise<void>} Resolves when read.
		 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
		 */
		async choosePreview(id) {
			this.previewAccount = id
			this.previewFailed = false
			if (id === '') {
				this.previewRead = null
				return
			}
			this.previewing = true
			const read = await this.previewReader.read(
				id,
				this.mijn.app,
				this.mijn.page,
			)
			this.previewing = false
			if (this.previewAccount !== id) {
				return
			}
			this.previewRead = read
			this.previewFailed = read === null
		},

		/**
		 * The kinds the apps declare for this portal's public index, for the
		 * blocks that read one.
		 *
		 * @return {Promise<Array<object>>} The kinds.
		 * @spec openspec/changes/archive/2026-11-29-editor-blocks-read-public-app-data/tasks.md#task-4
		 */
		async loadCatalogueKinds() {
			return kindsFrom(await fetchCatalogueKinds(this.portal))
		},

		/**
		 * Translate.
		 *
		 * @param {string} app The app id.
		 * @param {string} text The source text.
		 * @param {object} vars The placeholders.
		 * @return {string} The translation.
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
		 */
		t(app, text, vars) {
			return translate(app, text, vars)
		},

		/**
		 * Open or close the pages or the menu panel.
		 *
		 * @param {string} name The panel.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-pages-must-form-a-tree-an-editor-manages-from-the-portal-req-pie-010
		 */
		toggle(name) {
			this.panel = this.panel === name ? '' : name
		},

		/**
		 * Run a choice from the site's buildiq square in edit mode
		 * (pages-on-shared-widget-gallery REQ-PGW-004): Concept opslaan saves
		 * the draft, Widget toevoegen… opens the picker, Pagina's… and Menu…
		 * open their panel, Annuleren leaves (asking first with unsaved changes).
		 *
		 * @param {string} key The action's key.
		 * @return {void}
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-buildiq-squares-menu-must-follow-the-edit-state-req-pgw-004
		 */
		/**
		 * Discard the draft once confirmed; the published page stays (REQ-PGW-006).
		 *
		 * @return {Promise<void>} Resolves when discarded or refused.
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-edit-bar-must-be-launchpads-edit-bar-without-its-dashboard-controls-req-pgw-006
		 */
		async discard() {
			this.confirmingDiscard = false
			await this.editor.discard()
		},

		/**
		 * "Standaardindeling herstellen": delete the Mijn page's grid, checked
		 * against the version loaded, and open the first grid again
		 * (mijn-pages-on-grid REQ-MPG-005).
		 *
		 * @return {Promise<void>} Resolves when deleted or refused.
		 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-an-editor-must-be-able-to-convert-a-mijn-page-by-editing-it-req-mpg-005
		 */
		async restoreLayout() {
			this.confirmingRestore = false
			try {
				await this.saver.remove(this.state.version)
			} catch (error) {
				if (isConflict(error)) {
					Object.assign(this.state, conflictFailure(translate, error))
				} else {
					this.state.error = translate(
						'portaliq',
						'The standard layout could not be restored.',
					)
					this.state.conflict = null
				}
				return
			}
			await this.editor.load()
			this.converting = this.saver.converting()
			this.state.notice = translate(
				'portaliq',
				'The standard layout is back. Residents see the page as the blocks lay it out.',
			)
			this.$emit('saved')
		},

		command(key) {
			if (key === 'save') {
				if (!this.state.loading && !this.state.saving) {
					this.editor.saveDraft()
				}
			} else if (key === 'add') {
				if (!this.state.loading && this.state.kind === 'grid') {
					this.paletteOpen = true
				}
			} else if (key === 'pages' || key === 'menu') {
				this.panel = key
			} else if (key === 'cancel') {
				this.leave()
			}
		},

		/**
		 * Publish once the editor confirmed that anyone may read the page,
		 * and tell the site to show the published page again. Cancelled, the
		 * page stays as it is.
		 *
		 * @param {boolean} confirmed Whether the editor chose Publish.
		 * @return {Promise<void>} Resolves when published, refused or cancelled.
		 *
		 * @spec openspec/changes/archive/2026-11-24-page-public-on-purpose/tasks.md#1.1
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
		 */
		async publish(confirmed) {
			this.confirmingPublish = false
			if (confirmed !== true) {
				return
			}
			await this.editor.publish()
			if (!this.state.error) {
				this.$emit('saved')
			}
		},

		/**
		 * Put an earlier version in the draft.
		 *
		 * @param {object} version A version from the page history.
		 * @return {Promise<void>} Resolves when written.
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
		 */
		/**
		 * The history the kit's dialog reads: this page's published versions.
		 *
		 * @return {Promise<Array>} The versions, newest first.
		 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
		 */
		loadHistory() {
			return pageHistoryLoader(
				{
					get: (url) => axios.get(url),
					// The public site carries no webroot for generateUrl.
					url: (path, params) =>
						instanceUrl(
							'/apps/portaliq'
								+ path.replace(
									'{id}',
									encodeURIComponent(String(params?.id ?? '')),
								),
						),
				},
				this.pageId,
			)()
		},

		async restore(version) {
			this.historyOpen = false
			await this.editor.restore(version)
		},

		/**
		 * The answer to Save changes?: Do not save leaves and drops the
		 * changes, Keep editing stays, Save writes the draft and leaves once
		 * it is saved (a refused save keeps the editor open with its error).
		 *
		 * @param {string} choice `discard`, `keep` or `save`.
		 * @return {Promise<void>}
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
		 */
		async onLeaveChoice(choice) {
			this.leaving = false
			if (choice === 'discard') {
				this.leave(true)
			} else if (choice === 'save') {
				await this.editor.saveDraft()
				if (!this.state.dirty) {
					this.leave(true)
				}
			}
		},

		/**
		 * Leave edit mode. With unsaved changes it asks first (Save
		 * changes?); a forced leave drops them.
		 *
		 * @param {boolean} force Leave even with unsaved changes.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-an-editor-must-be-able-to-edit-a-page-in-place-on-the-portal-req-pie-006
		 */
		leave(force = false) {
			if (this.state.dirty && force !== true) {
				this.leaving = true
				return
			}
			this.$emit('leave')
		},
	},
}
</script>

<style scoped>
.pq-site-editor__preview {
	display: inline-flex;
	align-items: center;
	gap: var(--default-grid-baseline, 4px);
	margin-inline-start: calc(2 * var(--default-grid-baseline, 4px));
}

.pq-site-editor__viewed-as {
	margin-inline-start: calc(2 * var(--default-grid-baseline, 4px));
	color: var(--color-text-maxcontrast);
}

.pq-site-editor {
	padding: 24px 24px 64px;
	margin: 0 auto;
	max-width: 1280px;
}

/* The bar as boards portaliq/PtSiteEditMode and kvk/PtHomeEdit draw it: one
   band in the portal's deep primary, the pencil and "Je bewerkt …" first, the
   draft state as a chip, then white outlined 40px buttons with Publiceren
   filled white. Square corners, as in every demo style. */
.pq-site-editor__bar {
	position: sticky;
	top: 0;
	z-index: 10;
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 12px;
	padding: 12px 28px;
	background: var(--nldesign-color-primary-hover, #234a78);
	color: var(--color-primary-element-text, #ffffff);
}

.pq-site-editor__pencil {
	flex: none;
}

.pq-site-editor__title {
	font-size: 16px;
	font-weight: 600;
}

.pq-site-editor__state {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	padding: 3px 10px;
	background: rgba(255, 255, 255, 0.16);
	font-size: 13px;
	font-weight: 600;
}

.pq-site-editor__dot {
	width: 8px;
	height: 8px;
	background: var(--nldesign-color-warning, #f0b400);
}

.pq-site-editor__spacer {
	flex: 1;
}

.pq-site-editor__bar .button-vue {
	height: 40px;
	min-height: 40px;
	padding: 0 14px;
	border: 1px solid currentColor;
	border-radius: 0;
	background: transparent;
	color: var(--color-primary-element-text, #ffffff);
}

.pq-site-editor__bar .button-vue:disabled {
	opacity: 0.55;
}

.pq-site-editor__bar .button-vue :deep(.button-vue__wrapper),
.pq-site-editor__bar .button-vue :deep(.button-vue__text) {
	margin: 0;
	padding: 0;
	font-weight: 600;
}

.pq-site-editor__bar .button-vue--primary {
	padding: 0 16px;
	border-color: transparent;
	background: var(--color-primary-element-text, #ffffff);
	color: var(--nldesign-color-primary-hover, #234a78);
}

.pq-site-editor__line {
	display: flex;
	justify-content: flex-end;
	margin: 8px 0 16px;
}

.pq-site-editor__loading {
	display: flex;
	justify-content: center;
	padding: 48px 0;
}
</style>

<style>
/*
 * THE NEXTCLOUD TOKENS THE SHARED COMPONENTS READ, for a page that loads no
 * Nextcloud CSS. The site is a standalone document in the portal's own theme,
 * so buttons, dialogs and the grid would otherwise draw with no colours at all.
 * Set on `body` because dialogs are teleported out of the editor's root. The
 * portal's own NL Design System tokens are used where one exists. This
 * stylesheet only ever reaches an editor: it is part of the editor chunk.
 */
body {
	--color-main-background: var(--utrecht-document-background-color, #fff);
	--color-main-text: var(--utrecht-document-color, #1d1d1d);
	--color-text-maxcontrast: #5c5c5c;
	--color-border: #c7c7c7;
	--color-border-dark: #8f8f8f;
	--color-background-hover: #f2f2f2;
	--color-background-dark: #e6e6e6;
	--color-primary-element: var(
		--utrecht-button-primary-action-background-color,
		#0b5ea8
	);
	--color-primary-element-hover: var(
		--utrecht-button-primary-action-hover-background-color,
		#094d8a
	);
	--color-primary-element-text: var(--utrecht-button-primary-action-color, #fff);
	--color-primary-element-light: #e3eef8;
	--color-primary-element-light-hover: #d0e2f3;
	--color-primary-element-light-text: #0b5ea8;
	/*
	 * A status colour is a light tint UNDER text, and its `-text` colour is
	 * the text and the edge drawn on it: NcNoteCard and NcButton paint
	 * `--color-success` as the background behind the main text. The tint is
	 * mixed from the text colour and the page background, so both read at AA
	 * (tests/site-edit-mode.spec.mjs measures it).
	 */
	--color-error-text: #a8201a;
	--color-error: color-mix(
		in srgb,
		var(--color-error-text) 12%,
		var(--color-main-background)
	);
	--color-error-hover: color-mix(
		in srgb,
		var(--color-error-text) 20%,
		var(--color-main-background)
	);
	--color-success-text: #256a37;
	--color-success: color-mix(
		in srgb,
		var(--color-success-text) 12%,
		var(--color-main-background)
	);
	--color-success-hover: color-mix(
		in srgb,
		var(--color-success-text) 20%,
		var(--color-main-background)
	);
	--color-warning-text: #7a5000;
	--color-warning: color-mix(
		in srgb,
		var(--color-warning-text) 12%,
		var(--color-main-background)
	);
	--color-warning-hover: color-mix(
		in srgb,
		var(--color-warning-text) 20%,
		var(--color-main-background)
	);
	--color-info-text: #0b5ea8;
	--color-info: color-mix(
		in srgb,
		var(--color-info-text) 12%,
		var(--color-main-background)
	);
	--border-radius: 3px;
	--border-radius-element: 8px;
	--border-radius-large: 10px;
	--border-radius-container: 12px;
	--border-radius-pill: var(--border-radius-container);
	--default-clickable-area: 34px;
	--clickable-area-small: 24px;
	--default-grid-baseline: 4px;
	--default-font-size: 15px;
	--font-face: inherit;
}
</style>
