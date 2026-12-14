<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A sentence with some words as links and the name in bold (linkedText.js);
	nothing in the configuration becomes markup.
-->
<template>
	<span class="pq-linked-text"
		><template v-for="(part, index) in parts" :key="index"
			><a v-if="part.href" class="utrecht-link" :href="addressOf(part.href)">{{
				part.text
			}}</a
			><strong v-else-if="part.strong">{{ part.text }}</strong
			><template v-else>{{ part.text }}</template></template
		></span
	>
</template>

<script>
import { runtimeConfig } from '../../lib/contentApi.js'
import { addressOfRoute } from '../../lib/siteAddress.js'
import { linkAddress, linkedParts } from './linkedText.js'

/**
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
 */
export default {
	name: 'LinkedText',

	props: {
		/** The sentence. */
		text: { type: String, default: '' },
		/** The words to link: `[{text, href}]`. */
		links: { type: Array, default: () => [] },
		/** The name for `{name}`. */
		name: { type: String, default: '' },
	},

	computed: {
		/**
		 * @return {Array<object>} The parts of the sentence.
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		parts() {
			return linkedParts(this.text, this.links, this.name)
		},
	},

	methods: {
		/**
		 * @param {string} href The configured address.
		 * @return {string} The address on this site.
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		addressOf(href) {
			return linkAddress(href, (route) =>
				addressOfRoute(
					route,
					globalThis.location?.href ?? '',
					runtimeConfig(),
				).toString(),
			)
		},
	},
}
</script>
