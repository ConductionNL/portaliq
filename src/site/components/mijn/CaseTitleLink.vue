<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A case card's title: a link to its page, a button when the card opens in
	place, or plain text. The click falls through to the root, so the card's
	own handler decides what opening means.
-->
<template>
	<component
		:is="tag"
		:class="tag === 'span' ? undefined : 'pq-case-card__link'"
		:href="tag === 'a' ? href : undefined"
		:type="tag === 'button' ? 'button' : undefined"
		>{{ title }}</component
	>
</template>

<script>
/**
 * Shared by the four layouts of CaseCard.
 *
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-case-card-must-show-what-a-resident-needs-to-decide-whether-to-open-it-req-smo-002
 */
export default {
	name: 'CaseTitleLink',

	props: {
		/** 'a', 'button' or 'span'. */
		tag: { type: String, default: 'span' },
		/** The link's address, for an 'a'. */
		href: { type: String, default: '' },
		/** The case's title. */
		title: { type: String, default: '' },
	},
}
</script>
