<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The download arrow before a details action's label; decorative, the
	label says what the button does.
-->
<template>
	<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<path d="M5,20H19V18H5M19,9H15V3H9V9H5L12,16L19,9Z" />
	</svg>
</template>

<script>
/**
 * Shared by the export button and the action links of RegisteredDetailsPage.
 *
 * @spec openspec/specs/registered-details/spec.md
 */
export default {
	name: 'DownloadGlyph',
}
</script>
