<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		THE SIGNED-IN ORGANISATION in a designed header (board
		commonground/PtHeader): a building, the client's name and a chevron,
		left of the languages. It opens the route the portal names in
		headerTools.organisation, such as the organisation's registered details.
	-->
	<a
		class="pq-header-organisation"
		:href="hrefFor(organisation.route)"
		:aria-label="organisation.label"
		data-testid="site-header-organisation"
		@click.prevent="$emit('navigate', organisation.route)">
		<svg
			class="pq-header-organisation__icon"
			viewBox="0 0 24 24"
			aria-hidden="true"
			focusable="false">
			<path :d="BUILDING" fill="currentColor" />
		</svg>
		<span class="pq-header-organisation__name">{{ organisation.name }}</span>
		<svg
			class="pq-header-organisation__chevron"
			viewBox="0 0 24 24"
			aria-hidden="true"
			focusable="false">
			<path :d="CHEVRON" fill="currentColor" />
		</svg>
	</a>
</template>

<script>
/**
 * The chip with the signed-in organisation's name. Every string is a prop,
 * so it mounts at a public origin.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-a-designed-header-names-the-signed-in-organisation
 */
export default {
	name: 'OrganisationChip',

	props: {
		/** `{route, name, label}` from headerToolsOf(). */
		organisation: { type: Object, required: true },
		/** A route's address. */
		hrefFor: { type: Function, default: (route) => '#' + route },
	},

	emits: ['navigate'],

	data() {
		return {
			BUILDING:
				'M18,15H16V17H18M18,11H16V13H18M20,19H12V17H14V15H12V13H14V11H12V9H20M10,7H8V5H10M10,11H8V9H10M10,15H8V13H10M10,19H8V17H10M6,7H4V5H6M6,11H4V9H6M6,15H4V13H6M6,19H4V17H6M12,7V3H2V21H22V7H12Z',

			CHEVRON: 'M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z',
		}
	},
}
</script>
