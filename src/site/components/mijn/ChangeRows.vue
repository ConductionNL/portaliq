<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	Recent changes as the board draws them (conduction/PtEnvironment,
	"Laatste wijzigingen"): per change its label and day; an incident is
	marked apart with a data badge whose text says so, never by colour alone
	(client-environment-status task 2, REQ-CES-009).
-->
<template>
	<ul class="pq-changes">
		<li
			v-for="item in items"
			:key="item.key"
			class="pq-changes__row"
			:data-tone="item.incident ? 'incident' : 'change'"
			data-testid="nl-own-changes-row">
			<span class="pq-changes__label">{{ item.label }}</span>
			<DataBadge
				v-if="item.incident"
				:text="
					item.duration
						? `${incidentText} · ${item.duration}`
						: incidentText
				"
				state="error" />
			<time
				v-if="item.date"
				class="pq-changes__date"
				:datetime="item.datetime"
				>{{ item.date }}</time
			>
		</li>
	</ul>
</template>

<script>
import DataBadge from './DataBadge.vue'

/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-the-recent-changes-to-the-environment-req-ces-009
 */
export default {
	name: 'ChangeRows',

	components: { DataBadge },

	props: {
		/** The changes: `{key, label, date, datetime, incident, duration}`. */
		items: { type: Array, default: () => [] },
		/** The word an incident's badge carries. */
		incidentText: { type: String, default: 'Incident' },
	},
}
</script>

<style scoped>
.pq-changes {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-changes__row {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.25rem 0.75rem;
	padding-block: 0.5rem;
	border-block-end: 1px solid
		var(
			--nldesign-website-record-pairs-rule-color,
			color-mix(in srgb, CanvasText 6%, Canvas)
		);
}

.pq-changes__label {
	flex: 1 1 12rem;
}

.pq-changes__date {
	color: var(--utrecht-document-muted-color, inherit);
	font-size: 0.875rem;
}
</style>
