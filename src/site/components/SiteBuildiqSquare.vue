<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!-- Absent, not hidden: nothing renders for a visitor who may not edit. -->
	<CnBuildiqSquare
		class="pq-buildiq-square"
		:available="Boolean(context)"
		:editing="editing"
		label="Bouwen met buildiq"
		menuLabel="Pagina beheren"
		:actions="actions"
		data-testid="site-buildiq-square"
		@action="$emit('action', $event)" />
</template>

<script>
import { CnBuildiqSquare } from '@conduction/nextcloud-vue/public'
import { buildiqSquareActions } from '../lib/buildiqSquareActions.js'

/**
 * The site's editing entry point: the shared buildiq square in the header's
 * utility row (pages-on-shared-widget-gallery REQ-PGW-004, board
 * portaliq/PtSitePage). Its menu follows the edit state; an action with an
 * address is a link, any other is emitted for the shell to run.
 *
 * Loaded on demand, only once the editing context said this session may
 * edit, so a visitor never downloads it (REQ-PIE-007).
 *
 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-the-buildiq-squares-menu-must-follow-the-edit-state-req-pgw-004
 */
export default {
	name: 'SiteBuildiqSquare',

	components: { CnBuildiqSquare },

	props: {
		/** The editing context, `{pageId, designerUrl, pagesUrl}`; null renders nothing. */
		context: { type: Object, default: null },
		/** Whether the page is in edit mode. */
		editing: { type: Boolean, default: false },
	},

	emits: ['action'],

	computed: {
		/**
		 * @return {Array<object>} The menu for this context and edit state.
		 * @spec openspec/changes/pages-on-shared-widget-gallery/specs/portal-page-designer/spec.md#requirement-the-buildiq-squares-menu-must-follow-the-edit-state-req-pgw-004
		 */
		actions() {
			return buildiqSquareActions(this.context, this.editing)
		},
	},
}
</script>

<style scoped>
/* The square sits in the header row, beside the signed-in pill. */
.pq-buildiq-square {
	flex-shrink: 0;
	align-self: center;
}
</style>
