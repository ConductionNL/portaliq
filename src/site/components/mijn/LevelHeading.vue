<!--
	SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
	SPDX-License-Identifier: EUPL-1.2

	A block's heading at the level the page hands down (h2 on a page, h3
	inside a card), with the id the block's aria-labelledby names.
-->
<template>
	<component :is="`h${level}`" :id="id" class="utrecht-heading-3">
		{{ text }}
	</component>
</template>

<script>
/**
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-process-steps-must-say-where-a-case-stands-in-order-req-smo-003
 */
export default {
	name: 'LevelHeading',

	props: {
		/** The heading level, 2 to 6. */
		level: { type: Number, default: 2 },
		/** The heading's id. */
		id: { type: String, default: undefined },
		/** The heading's words. */
		text: { type: String, default: '' },
	},
}
</script>
