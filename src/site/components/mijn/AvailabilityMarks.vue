<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	Availability as the boards draw it (conduction/PtEnvironment,
	"Beschikbaarheid, laatste 30 dagen"): the figure, one mark per day whose
	label names the day and its figure, and each incident as a line with its
	date and duration. The colour of a mark is never the only signal: the
	incidents are written out (client-environment-status task 2, REQ-CES-004).
-->
<template>
	<div class="pq-availability" :class="{ 'pq-availability--card': card }">
		<div v-if="card" class="pq-availability__head">
			<div class="pq-availability__title">
				<slot name="heading" />
				<p
					v-if="incidents.length > 0"
					class="utrecht-paragraph pq-availability__summary"
					data-testid="nl-own-availability-summary">
					<template
						v-for="(incident, index) in incidents"
						:key="incident.key">
						<time :datetime="incident.day">{{ incident.text }}</time
						>{{ index < incidents.length - 1 ? '. ' : '' }}
					</template>
				</p>
			</div>
			<p
				class="utrecht-paragraph pq-availability__figure"
				data-testid="nl-own-availability-figure">
				{{ figure }}
			</p>
		</div>
		<p
			v-else
			class="utrecht-paragraph pq-availability__figure"
			data-testid="nl-own-availability-figure">
			{{ figure }}
		</p>
		<ol
			v-if="marks.length > 0"
			class="pq-availability__marks"
			:aria-label="marksLabel">
			<li
				v-for="mark in marks"
				:key="mark.day"
				class="pq-availability__mark"
				:class="`pq-availability__mark--${mark.tone}`"
				:data-day="mark.day"
				:data-tone="mark.tone"
				:title="mark.label"
				data-testid="nl-own-availability-mark">
				<span class="pq-availability__hidden">{{ mark.label }}</span>
			</li>
		</ol>
		<p
			v-if="card && range"
			class="utrecht-paragraph pq-availability__range"
			data-testid="nl-own-availability-range">
			<time :datetime="range.from">{{ range.fromText }}</time>
			<time :datetime="range.to">{{ range.toText }}</time>
		</p>
		<ul v-if="!card && incidents.length > 0" class="pq-availability__incidents">
			<li
				v-for="incident in incidents"
				:key="incident.key"
				data-testid="nl-own-availability-incident">
				<time :datetime="incident.day">{{ incident.text }}</time>
			</li>
		</ul>
	</div>
</template>

<script>
/**
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-availability-over-a-period-req-ces-004
 */
export default {
	name: 'AvailabilityMarks',

	props: {
		/** The figure over the period: "99,98%". */
		figure: { type: String, required: true },
		/** One mark per day: `{day, tone, label}`. */
		marks: { type: Array, default: () => [] },
		/** Each incident: `{key, day, text}`. */
		incidents: { type: Array, default: () => [] },
		/** What the row of marks is, for a screen reader. */
		marksLabel: { type: String, default: '' },
		/** Draw as board conduction/PtEnvironment's card: the heading slot and the incidents beside the figure, the period's first and last day under the marks. */
		card: { type: Boolean, default: false },
		/** The period's first and last day, for the card: `{from, to, fromText, toText}`, or null. */
		range: { type: Object, default: null },
	},
}
</script>

<style scoped>
.pq-availability__figure {
	font-size: 1.75rem;
	font-weight: 600;
	margin-block: 0 0.5rem;
}

.pq-availability__head {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 0.5rem 1rem;
	margin-block-end: 0.75rem;
}

.pq-availability__title {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
	min-inline-size: 0;
}

.pq-availability__summary {
	margin: 0;
	font-size: 0.875rem;
	color: var(--utrecht-document-muted-color, inherit);
}

.pq-availability--card .pq-availability__figure {
	margin: 0;
}

/* The card comes from the theme (board conduction/PtEnvironment); unthemed it stays plain. */
.pq-availability--card {
	padding: var(--nldesign-website-collection-card-padding, 0);
	border: var(--nldesign-website-collection-card-border-width, 0) solid
		var(--nldesign-website-collection-card-border-color, transparent);
	border-radius: var(--nldesign-website-collection-card-border-radius, 0);
	background: var(--nldesign-website-collection-card-background, transparent);
}

.pq-availability__range {
	display: flex;
	justify-content: space-between;
	margin: 0;
	font-size: 0.8125rem;
	color: var(--utrecht-document-muted-color, inherit);
}

.pq-availability__marks {
	display: flex;
	gap: 2px;
	margin: 0 0 0.75rem;
	padding: 0;
	list-style: none;
}

.pq-availability__mark {
	flex: 1 1 0;
	min-inline-size: 2px;
	block-size: 2rem;
	border-radius: 2px;
	background: var(--nl-data-badge-neutral-background-color, GrayText);
}

.pq-availability__mark--success {
	background: var(
		--nldesign-color-success,
		var(--nl-data-badge-success-color, Highlight)
	);
}

.pq-availability__mark--error {
	background: var(--nldesign-color-error, var(--nl-data-badge-error-color, Mark));
}

.pq-availability__incidents {
	margin: 0;
	padding-inline-start: 1.25rem;
}

.pq-availability__hidden {
	position: absolute;
	inline-size: 1px;
	block-size: 1px;
	overflow: hidden;
	clip-path: inset(50%);
	white-space: nowrap;
}
</style>
