<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section
		class="container pq-support"
		:aria-label="t('Support')"
		data-testid="support-block">
		<p v-if="block.hours" class="pq-support__hours" data-testid="support-hours">
			<strong>{{ t('Support hours') }}</strong>
			{{ t(block.hours) }}
		</p>
		<p
			v-if="block.outage"
			class="pq-support__outage"
			data-testid="support-outage">
			<a v-if="block.outage.href" :href="block.outage.href">{{
				t(block.outage.text)
			}}</a>
			<template v-else>
				{{ t(block.outage.text) }}
			</template>
		</p>
	</section>
</template>

<script>
/**
 * The support hours and the outage line of the site, on every signed-in page.
 * Shows only what the site configures: no hours or number lives in code.
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */
export default {
	name: 'SupportBlock',
	props: {
		/** The block from `supportBlockOf`: `{hours, outage}`. */
		block: { type: Object, required: true },
		/** The site translator. */
		t: { type: [Function], required: true },
	},
}
</script>

<style scoped>
.pq-support {
	padding-block: var(--default-grid-baseline, 4px)
		calc(var(--default-grid-baseline, 4px) * 4);
	color: var(--color-main-text);
}

.pq-support a {
	color: inherit;
	text-decoration: underline;
}

.pq-support p {
	margin: 0 0 var(--default-grid-baseline, 4px);
}
</style>
