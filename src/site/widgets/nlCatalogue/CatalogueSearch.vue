<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	The catalogue's search field and its button (portal-public-catalogue),
	above the results or in the rail. In the rail (board Cursusaanbod) the
	button carries only the magnifier, its word for screen readers only.
-->
<template>
	<form
		class="nl-catalogue__search"
		:class="{ 'nl-catalogue__search--rail': rail }"
		role="search"
		data-testid="nl-catalogue-search"
		@submit.prevent="$emit('search')">
		<label
			class="utrecht-form-label"
			:class="{ 'nl-catalogue__hidden': labelHidden }"
			:for="fieldId">
			{{ label }}
		</label>
		<span class="nl-catalogue__search-row">
			<input
				:id="fieldId"
				:value="modelValue"
				class="utrecht-textbox nl-catalogue__input"
				type="search"
				:placeholder="placeholder"
				@input="$emit('update:modelValue', $event.target.value)" />
			<button
				v-if="rail"
				type="submit"
				class="utrecht-button utrecht-button--primary-action nl-catalogue__submit nl-catalogue__submit--icon">
				<PathGlyph :d="magnifier" fill="currentColor" />
				<span class="nl-catalogue__hidden">{{ button }}</span>
			</button>
			<button
				v-else
				type="submit"
				class="utrecht-button utrecht-button--primary-action nl-catalogue__submit">
				{{ button }}
			</button>
		</span>
	</form>
</template>

<script>
import PathGlyph from '../../components/PathGlyph.vue'
/**
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-catalogue-block-searches-and-filters-the-portals-public-catalogue
 */
export default {
	name: 'CatalogueSearch',

	components: { PathGlyph },
	props: {
		/** The words typed so far. */
		modelValue: { type: String, default: '' },
		/** The id of the field, so the label points at it. */
		fieldId: { type: String, required: true },
		/** The label above the field. */
		label: { type: String, default: '' },
		/** Whether the label is for screen readers only. */
		labelHidden: { type: Boolean, default: false },
		/** The field's placeholder. */
		placeholder: { type: String, default: '' },
		/** The button's word. */
		button: { type: String, default: '' },
		/** Whether the search sits in the rail, the button a magnifier. */
		rail: { type: Boolean, default: false },
		/** The magnifier's path. */
		magnifier: { type: String, default: '' },
	},

	emits: ['search', 'update:modelValue'],
}
</script>

<style scoped>
.nl-catalogue__search {
	display: grid;
	gap: 0.375rem;
	max-inline-size: 33rem;
	margin-block: 1.5rem;
}

.nl-catalogue__search--rail {
	margin-block: 0 1.5rem;
}

.nl-catalogue__search-row {
	display: flex;
}

/* THE FIELD AND ITS BUTTON AS ONE (boards Zoeken): the field's strong edge,
   the button against it at the same height. */
.nl-catalogue__input.utrecht-textbox {
	flex: 1;
	min-inline-size: 0;
	max-inline-size: none;
	block-size: 3rem;
	padding-inline: 0.875rem;
	border: 2px solid
		var(--nldesign-color-border-dark, var(--utrecht-document-color, CanvasText));
	border-start-end-radius: 0;
	border-end-end-radius: 0;
	font-size: 1.0625rem;
}

.nl-catalogue__submit.utrecht-button {
	flex: none;
	block-size: 3rem;
	min-block-size: 3rem;
	padding-block: 0;
	padding-inline: 1.375rem;
	border-start-start-radius: 0;
	border-end-start-radius: 0;
	font-weight: 600;
}

.nl-catalogue__submit--icon.utrecht-button {
	inline-size: 3rem;
	padding-inline: 0;
	justify-content: center;
}

.nl-catalogue__submit--icon svg {
	inline-size: 1.25rem;
	block-size: 1.25rem;
}
</style>
