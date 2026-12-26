<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The split inbox's download button (inbox-split): the portal's icon, when
	it set one, before the words. The page handles the click.
-->
<template>
	<button
		type="button"
		class="utrecht-button utrecht-button--primary-action"
		:disabled="busy">
		<svg
			v-if="iconPath"
			class="pq-inbox-split__button-icon"
			viewBox="0 0 24 24"
			aria-hidden="true"
			focusable="false">
			<path :d="iconPath" fill="currentColor" /></svg
		>{{ label }}
	</button>
</template>

<script>
/**
 * @spec openspec/changes/archive/2026-12-06-inbox-split/tasks.md#t2
 */
export default {
	name: 'DownloadButton',
	props: {
		/** The words on the button. */
		label: { type: String, default: '' },
		/** The icon's path, '' for none. */
		iconPath: { type: String, default: '' },
		/** Whether the download is running. */
		busy: { type: Boolean, default: false },
	},
}
</script>
