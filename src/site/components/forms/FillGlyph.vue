<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A filled 24x24 icon drawn in the text colour: one path, a square size.
	Decorative; the text beside it says what it means. A parent class comes
	through as a fallthrough attribute and stays first in the tag.
-->
<template>
	<svg
		v-bind="$attrs"
		:width="size"
		:height="size"
		viewBox="0 0 24 24"
		fill="currentColor"
		aria-hidden="true"
		focusable="false">
		<path :d="d" />
	</svg>
</template>

<script>
/**
 * Shared by the intake form's confirmation, FormIntro and FormUnavailable.
 *
 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t02
 */
export default {
	name: 'FillGlyph',

	inheritAttrs: false,

	props: {
		/** The svg path data. */
		d: {
			type: String,
			required: true,
		},

		/** Width and height in pixels. */
		size: {
			type: Number,
			default: 24,
		},
	},
}
</script>
