<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A row of key figures (portal-declared-overview, boards conduction/PtHome,
	conduction/PtHomeMkb, commonground/PtStart): each a label, a value read
	from the collection the portal names, a state and a note. A figure
	without a source, or whose source cannot be read, shows the portal's calm
	empty value, never an error and never a zero it cannot vouch for. Display
	`overEdge` draws the row over the lower edge of the greeting band above.
-->
<template>
	<section
		class="pq-figures"
		:class="{ 'pq-figures--over-edge': block.display === 'overEdge' }"
		:aria-label="label || null"
		data-testid="mijn-figures">
		<dl class="pq-figures__row">
			<div
				v-for="figure in shown"
				:key="figure.key"
				class="pq-figures__figure"
				:class="{ 'pq-figures__figure--empty': !figure.known }"
				:data-figure="figure.key"
				data-testid="mijn-figure">
				<dt class="pq-figures__label">
					{{ figure.label }}
				</dt>
				<dd class="pq-figures__value" aria-live="polite">
					{{ figure.value }}
				</dd>
				<dd v-if="figure.state" class="pq-figures__state">
					{{ figure.state }}
				</dd>
				<dd v-if="figure.note" class="pq-figures__note">
					{{ figure.note }}
				</dd>
			</div>
		</dl>
	</section>
</template>

<script>
import {
	figureCollectionOf,
	figureNoteOf,
	figuresIn,
	figureSources,
	figureValueOf,
} from './figures.js'

/**
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */
export default {
	name: 'FiguresBlock',

	props: {
		/** The block: `figures`, `display`, `label`, `labels`. */
		block: { type: Object, required: true },
		/** The contributions, to find each source's collection. */
		contributions: { type: Array, default: () => [] },
		/** The shared portal api (`fetchCollection`). */
		api: { type: Object, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	data() {
		return {
			/** Rows per `app:collection`; null while unknown, 'failed' on a failed read. */
			rows: {},
		}
	},

	computed: {
		/** @return {Array<object>} The figures in the page language. */
		figures() {
			return figuresIn(this.block?.figures, this.locale)
		},

		/** @return {string} The block's own label, for the region. */
		label() {
			const lang = String(this.locale || '').split('-')[0]
			return (
				this.block?.labels?.[this.locale]
				|| this.block?.labels?.[lang]
				|| this.block?.label
				|| ''
			)
		},

		/** @return {Array<object>} The figures with their values. */
		shown() {
			return this.figures.map((figure) => {
				const key = figure.source
					? `${figure.source.app}:${figure.source.collection}`
					: ''
				const rows = this.rows[key]
				const { value, known } = figureValueOf(
					figure,
					Array.isArray(rows) ? rows : null,
					rows === 'failed',
					this.locale,
				)
				return { ...figure, value, known, note: figureNoteOf(figure, known) }
			})
		},
	},

	watch: {
		figures: { handler: 'load', immediate: true },
	},

	methods: {
		/** Read each source once; a source the api cannot read stays empty. */
		async load() {
			if (typeof this.api?.fetchCollection !== 'function') {
				return
			}
			await Promise.all(
				figureSources(this.figures).map(async (source) => {
					const key = `${source.app}:${source.collection}`
					const collection = figureCollectionOf(source, this.contributions)
					if (!collection) {
						return
					}
					let answer
					try {
						answer = await this.api.fetchCollection(collection, {
							orNull: true,
						})
					} catch {
						answer = null
					}
					this.rows = {
						...this.rows,
						[key]: Array.isArray(answer) ? answer : 'failed',
					}
				}),
			)
		},
	},
}
</script>

<style scoped>
.pq-figures {
	position: relative;
	z-index: 1;
}

.pq-figures--over-edge {
	margin-block-start: calc(-1 * var(--pq-figures-overlap, 2.5rem));
	padding-inline: var(--utrecht-space-inline-lg, 1.5rem);
}

.pq-figures__row {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));
	gap: var(--utrecht-space-column-md, 1rem);
	margin: 0;
}

.pq-figures__figure {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-row-2xs, 0.25rem);
	padding: var(--utrecht-space-block-md, 1rem)
		var(--utrecht-space-inline-md, 1.25rem);
	background: var(--utrecht-document-background-color, #fff);
	border: var(--utrecht-border-width-sm, 1px) solid
		var(--utrecht-color-grey-90, #e5e7eb);
	border-radius: var(--utrecht-border-radius-md, 0.5rem);
	box-shadow: var(--pq-figures-shadow, 0 1px 3px rgb(0 0 0 / 8%));
}

.pq-figures__label {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-color-grey-40, #4b5563))
	);
	font-size: var(--utrecht-typography-scale-sm, 0.875rem);
}

.pq-figures__value {
	margin: 0;
	color: var(--utrecht-document-color, #111827);
	font-size: var(--utrecht-typography-scale-2xl, 1.75rem);
	font-weight: var(--utrecht-typography-weight-scale-bold, 700);
	line-height: 1.15;
}

.pq-figures__figure--empty .pq-figures__value {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-color-grey-40, #4b5563))
	);
	font-size: var(--utrecht-typography-scale-lg, 1.125rem);
	font-weight: var(--utrecht-typography-weight-scale-normal, 400);
}

.pq-figures__state,
.pq-figures__note {
	margin: 0;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-color-grey-40, #4b5563))
	);
	font-size: var(--utrecht-typography-scale-sm, 0.875rem);
}

@media (max-width: 40em) {
	.pq-figures--over-edge {
		margin-block-start: var(--utrecht-space-block-md, 1rem);
		padding-inline: 0;
	}
}
</style>
