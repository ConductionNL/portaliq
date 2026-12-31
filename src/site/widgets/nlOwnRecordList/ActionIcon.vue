<!--
SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
SPDX-License-Identifier: EUPL-1.2
-->
<template>
	<span class="nl-own-record-list__icon-wrap">
		<svg
			class="nl-own-record-list__icon"
			viewBox="0 0 24 24"
			aria-hidden="true"
			focusable="false">
			<path fill="currentColor" :d="path" />
		</svg>
		<span class="nl-own-record-list__sr">{{ label }}</span>
	</span>
</template>

<script>
const PATHS = {
	download: 'M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z',
	share: 'M18 16.1c-.8 0-1.5.3-2 .8l-7.1-4.2c.1-.2.1-.5.1-.7s0-.5-.1-.7L16 7.2c.5.5 1.2.8 2 .8 1.7 0 3-1.3 3-3s-1.3-3-3-3-3 1.3-3 3c0 .2 0 .5.1.7L8 9.8C7.5 9.3 6.8 9 6 9c-1.7 0-3 1.3-3 3s1.3 3 3 3c.8 0 1.5-.3 2-.8l7.1 4.2c-.1.2-.1.4-.1.6 0 1.6 1.3 2.9 2.9 2.9s2.9-1.3 2.9-2.9-1.2-2.9-2.8-2.9z',
}

/**
 * An icon for a row action: a decorative glyph plus a visually hidden text that
 * carries the action's accessible name.
 */
export default {
	name: 'ActionIcon',

	props: {
		/** The glyph: `download` or `share`. */
		name: { type: String, default: 'download' },
		/** The accessible name, already translated. */
		label: { type: String, default: '' },
	},

	computed: {
		path() {
			return PATHS[this.name] || PATHS.download
		},
	},
}
</script>

<style scoped>
.nl-own-record-list__icon-wrap {
	display: inline-flex;
}

.nl-own-record-list__icon {
	width: 18px;
	height: 18px;
}

.nl-own-record-list__sr {
	position: absolute;
	width: 1px;
	height: 1px;
	overflow: hidden;
	margin: -1px;
	padding: 0;
	border: 0;
	clip-path: inset(50%);
	white-space: nowrap;
}
</style>
