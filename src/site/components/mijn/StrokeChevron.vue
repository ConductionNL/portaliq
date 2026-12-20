<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The drawn arrow at the end of a row or tile that leads somewhere;
	decorative, the row's own text names where it goes. The parent gives it
	its class (and so its size and place) as a fallthrough attribute.
-->
<template>
	<svg v-bind="$attrs" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" />
	</svg>
</template>

<script>
/**
 * Shared by ActionRow, QuickTiles and the theme page's action cards.
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export default {
	name: 'StrokeChevron',

	// The class comes first in the drawn tag, as it did when each parent
	// drew the svg itself.
	inheritAttrs: false,
}
</script>
