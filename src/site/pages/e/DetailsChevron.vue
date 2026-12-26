<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The arrow at the end of a details card row that leads somewhere.
-->
<template>
	<svg
		class="pq-details-card__chevron"
		width="18"
		height="18"
		viewBox="0 0 24 24"
		aria-hidden="true">
		<path d="M8.59,16.58L13.17,12L8.59,7.41L10,6L16,12L10,18L8.59,16.58Z" />
	</svg>
</template>

<script>
/**
 * Shared by the link and the action rows of RegisteredDetailsPage's cards.
 *
 * @spec openspec/specs/registered-details/spec.md
 */
export default {
	name: 'DetailsChevron',
}
</script>

<style scoped>
.pq-details-card__chevron {
	flex: none;
	fill: currentColor;
}
</style>
