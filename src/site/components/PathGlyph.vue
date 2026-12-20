<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A decorative 24x24 icon of one path, sized by the parent's class (passed
	through and kept first in the tag). The text beside it says what it means.
	`fill` goes on the path when the icon fills in the text colour instead of
	taking its colour from the parent's CSS.
-->
<template>
	<svg v-bind="$attrs" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
		<path :d="d" :fill="fill || null" />
	</svg>
</template>

<script>
/**
 * Shared by the chrome, the mijn blocks, the e-pages, their modals and the nl* widgets.
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export default {
	name: 'PathGlyph',

	inheritAttrs: false,

	props: {
		/** The svg path data. */
		d: {
			type: String,
			required: true,
		},

		/** The path's fill, for instance 'currentColor'; none leaves it to CSS. */
		fill: {
			type: String,
			default: '',
		},
	},
}
</script>
