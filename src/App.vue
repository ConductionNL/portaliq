<!-- SPDX-License-Identifier: EUPL-1.2 -->
<!-- Copyright (C) 2026 Conduction B.V. -->

<!--
 App template app shell. Mounts CnAppRoot with the bundled manifest and
 the customComponents registry; provides the `objectSidebarState` channel
 so detail pages (CnDetailPage) can drive a single host-rendered
 CnObjectSidebar through the #sidebar slot.

 This file is the canonical Tier-4 scaffold for the JSON manifest
 renderer pattern (hydra ADR-024). New apps cloning this template
 inherit the pattern unchanged.

 The Settings menu entry uses action: "user-settings" → opens
 NcAppSettingsDialog via CnAppRoot's cnOpenUserSettings inject.
 No #user-settings slot is filled on purpose: CnAppRoot's default sections
 (Meldingen, Inloggegevens, Integraties) are what the board
 PtPersoonlijkeInstellingen draws. A slot here replaces them.

 Point @spec at the canonical spec under openspec/specs/, never at
 openspec/changes/<name>/ — a change directory is archived or deleted when the
 change completes, and every tag into it dangles from that moment on
 (ConductionNL/.github#228).

 @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-003
-->
<template>
	<CnAppRoot
		:aiCompanion="true"
		:manifest="manifest"
		:customComponents="customComponents"
		:pageTypes="pageTypes"
		:registry="registry"
		:cellWidgets="cellWidgets"
		appId="portaliq"
		:translate="translateForApp"
		:permissions="permissions"
		:requiresApps="[]">
		<template #sidebar="{ pageSidebarComponent }">
			<CnObjectSidebar
				v-if="objectSidebarState.active"
				:title="objectSidebarState.title"
				:subtitle="objectSidebarState.subtitle"
				:objectType="objectSidebarState.objectType"
				:objectId="objectSidebarState.objectId"
				:register="objectSidebarState.register"
				:schema="objectSidebarState.schema"
				:hiddenTabs="objectSidebarState.hiddenTabs"
				:tabs="objectSidebarState.tabs"
				:open="objectSidebarState.open"
				@update:open="objectSidebarState.open = $event" />
			<!-- The manifest page's own sidebar (pages[].sidebarComponent). Passed in
			     as a slot prop because filling this slot suppresses CnAppRoot's
			     fallback, which is what hid the flow sidebar. -->
			<component :is="pageSidebarComponent" v-if="pageSidebarComponent" />
		</template>
	</CnAppRoot>
</template>

<script>
import { CnAppRoot } from '@conduction/nextcloud-vue'
import { translate as ncT } from '@nextcloud/l10n'
import { defineAsyncComponent, reactive } from 'vue'
import ActionTitleCell from './cellRenderers/ActionTitleCell.vue'
import NewsTargetCell from './cellRenderers/NewsTargetCell.vue'

/**
 * The object sidebar, loaded the first time a detail page opens it.
 *
 * A static import from the library's index put the sidebar and everything
 * its tabs need (files browser with webdav, notes with the rich text box and
 * the emoji data, audit trail, ...) in the first bundle of every page, though
 * it only renders while `objectSidebarState.active`. CnAppRoot already loads
 * this same module on demand for its own fallback sidebar, so both share one
 * chunk.
 *
 * @spec openspec/specs/dashboard-page/spec.md#REQ-DASH-003
 */
const CnObjectSidebar = defineAsyncComponent(() =>
	import('@conduction/nextcloud-vue/dist/esm/components/CnObjectSidebar/CnObjectSidebar.vue.js').then(
		(m) => m.default,
	),
)

export default {
	name: 'App',

	components: {
		CnAppRoot,
		CnObjectSidebar,
	},

	/**
	 * @spec exclude provide/inject wiring — exposes the reactive
	 *   objectSidebarState channel to descendants (CnDetailPage). Pure
	 *   framework plumbing with no domain behaviour of its own; the behaviour
	 *   that uses this channel lives in the consumers. This is the canonical
	 *   example of a legitimately-excluded provide() for template-derived apps.
	 */
	provide() {
		return {
			// Channel for CnDetailPage → host-rendered CnObjectSidebar.
			// `reactive()` (Vue 3's replacement for Vue.observable) makes the
			// plain object reactive, so the injected reference stays live for
			// descendants rather than being a one-shot snapshot.
			objectSidebarState: this.objectSidebarState,
		}
	},

	props: {
		/**
		 * Manifest object — passed from main.js bootstrap. CnAppRoot reads
		 * `manifest.dependencies` for the dependency-check phase and
		 * `manifest.menu` for the default CnAppNav.
		 */
		manifest: {
			type: Object,
			required: true,
		},

		/**
		 * Registry of consumer-injected components used by:
		 *   - `type: "custom"` pages (`page.component`)
		 *   - `headerComponent` / `actionsComponent` slot overrides
		 *   - `pages[].config.sidebarTabs[].component` (detail tab tabs)
		 *   - `pages[].config.sections[].component` (settings rich sections)
		 */
		customComponents: {
			type: Object,
			default: () => ({}),
		},

		/**
		 * Page-type registry — `{ index, detail, dashboard, settings, ... }`.
		 * Wired through to descendant `CnPageRenderer` instances via
		 * provide/inject.
		 */
		pageTypes: {
			type: Object,
			default: null,
		},

		/**
		 * v2 five-kind component registry — `{ "<key>": { kind, component, ...metadata } }`.
		 * Introduced by hydra ADR-036; passed through to CnAppRoot which provides
		 * it via `cnRegistry` for v2 manifest widget resolution.
		 * Both `customComponents` (v1) and `registry` (v2) can coexist during
		 * the transition period. Once fully migrated to v2, `customComponents`
		 * can be removed.
		 */
		registry: {
			type: Object,
			default: () => ({}),
		},
	},

	/**
	 * Component state: the object sidebar channel.
	 *
	 * @return {object} The state.
	 * @spec openspec/changes/adopt-connection-registry/specs/app-connections/spec.md#requirement-req-portaliq-conn-004-an-admin-reads-the-connections-on-an-integrations-page
	 */
	data() {
		return {
			// Column widgets by id, for `columns[].widget` in the manifest:
			// `news-target` shows who a news item is for (staff-news-screen).
			// `action-title` names a submission by its action's title (PtInzendingen).
			cellWidgets: {
				'news-target': NewsTargetCell,
				'action-title': ActionTitleCell,
			},

			objectSidebarState: reactive({
				active: false,
				open: true,
				objectType: '',
				objectId: '',
				title: '',
				subtitle: '',
				register: '',
				schema: '',
				hiddenTabs: [],
				tabs: undefined,
			}),
		}
	},

	computed: {
		/**
		 * @spec exclude framework passthrough — surfaces the current user's
		 *   Nextcloud permission list (window.OC.currentUser.permissions) to
		 *   CnAppRoot unchanged. No domain logic; the permission semantics are
		 *   owned by the Nextcloud session and by CnAppRoot's consumers.
		 */
		permissions() {
			return window.OC?.currentUser?.permissions ?? []
		},
	},

	methods: {
		/**
		 * Translate function passed down to CnAppRoot / CnAppNav /
		 * CnPageRenderer. Closes over the Nextcloud `translate` import so
		 * the lib never has to know our app id.
		 *
		 * @spec exclude i18n wrapper — binds the Nextcloud `translate` import
		 *   to this app's id so the shared lib stays app-agnostic. Pure
		 *   localisation plumbing, no domain behaviour; the canonical example
		 *   of an excludable i18n wrapper for template-derived apps.
		 * @param {string} key Translation key.
		 * @return {string} Translated string (or the key on miss).
		 */
		translateForApp(key) {
			return ncT('portaliq', key)
		},
	},
}
</script>
