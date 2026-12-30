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
	A block with `stateFirst` opens each figure with its state chip, then its
	value and note, and keeps the label for screen readers only (board
	commonground/PtStart); the reading order stays label, value, state, note.
	A figure without a chip (an empty value) keeps its label visible, since
	nothing else on the card would say what it is.
-->
<template>
	<section
		class="pq-figures"
		:class="{
			'pq-figures--over-edge': block.display === 'overEdge',
			'pq-figures--state-first': block.stateFirst === true,
		}"
		:aria-label="label || null"
		data-testid="mijn-figures">
		<dl class="pq-figures__row">
			<div
				v-for="figure in shown"
				:key="figure.key"
				class="pq-figures__figure"
				:class="{
					'pq-figures__figure--empty': !figure.known,
					'pq-figures__figure--stated': Boolean(figure.state),
					'pq-figures__figure--linked': Boolean(figure.link),
					'pq-figures__figure--unavailable': figure.unavailable,
				}"
				:data-figure="figure.key"
				data-testid="mijn-figure">
				<dt class="pq-figures__label">
					<!-- A figure with a link is one link: its label, stretched over
					     the whole card, so a screen reader announces it by its label. -->
					<a
						v-if="figure.link"
						class="utrecht-link pq-figures__link"
						:href="figure.link.href"
						data-testid="mijn-figure-link"
						@click="follow($event, figure.link)"
						>{{ figure.label }}</a
					>
					<template v-else>
						{{ figure.label }}
					</template>
				</dt>
				<dd class="pq-figures__value" aria-live="polite">
					{{ figure.value }}
				</dd>
				<!-- The state chip beside the label (board conduction/PtHome),
				     only over a real value: a state under "Nog niet gemeten"
				     would vouch for a figure that is not there. -->
				<dd
					v-if="figure.state"
					class="pq-figures__state"
					:class="
						figure.stateTone
							? `pq-figures__state--${figure.stateTone}`
							: null
					"
					data-testid="mijn-figure-state">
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
	figureShownOf,
	figuresIn,
	figureSources,
} from './figures.js'
import { staysInSite } from './links.js'

/**
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 * @spec openspec/changes/archive/2026-12-26-figure-state-first/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-may-open-each-figure-with-its-state
 * @spec openspec/changes/archive/2026-12-26-figure-empty-label/specs/site-mijn-omgeving/spec.md#requirement-an-empty-figure-keeps-its-label-visible
 */
export default {
	name: 'FiguresBlock',

	props: {
		/** The block: `figures`, `display`, `stateFirst`, `label`, `labels`. */
		block: { type: Object, required: true },
		/** The contributions, to find each source's collection. */
		contributions: { type: Array, default: () => [] },
		/** The shared portal api (`fetchCollection`). */
		api: { type: Object, default: null },
		/** The page language. */
		locale: { type: String, default: 'nl' },
	},

	emits: ['navigate'],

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

		/**
		 * @return {Array<object>} The figures with their values, notes and states.
		 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
		 */
		shown() {
			return this.figures.map((figure) =>
				figureShownOf(figure, {
					rowsBySource: this.rows,
					locale: this.locale,
				}),
			)
		},
	},

	watch: {
		figures: { handler: 'load', immediate: true },
		// The contributions load apart from the page and may arrive after the
		// first read; read again then, so a source is not left marked as not
		// answering only because its contribution had not arrived yet.
		contributions: 'load',
	},

	methods: {
		/**
		 * A plain click on a figure's link stays in the site.
		 *
		 * @param {MouseEvent} event The click.
		 * @param {{route: string}} link The figure's link.
		 * @return {void}
		 * @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises
		 */
		follow(event, link) {
			if (staysInSite(event, link)) {
				event.preventDefault()
				this.$emit('navigate', link.route)
			}
		},

		/**
		 * Read each source once; a source the api cannot read stays empty.
		 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
		 */
		async load() {
			if (typeof this.api?.fetchCollection !== 'function') {
				return
			}
			await Promise.all(
				figureSources(this.figures).map(async (source) => {
					const key = `${source.app}:${source.collection}`
					const collection = figureCollectionOf(source, this.contributions)
					if (!collection) {
						// The app does not contribute it: the source does not answer.
						this.rows = { ...this.rows, [key]: 'failed' }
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
	padding-inline: var(
		--nldesign-website-account-figures-over-edge-padding-inline,
		var(--utrecht-space-inline-lg, 1.5rem)
	);
}

.pq-figures__row {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(11rem, 1fr));
	gap: var(
		--nldesign-website-account-figures-gap,
		var(--utrecht-space-column-md, 1rem)
	);
	margin: 0;
}

.pq-figures__figure {
	display: flex;
	flex-wrap: wrap;
	align-content: flex-start;
	align-items: flex-start;
	gap: var(
			--nldesign-website-account-figure-row-gap,
			var(--utrecht-space-row-2xs, 0.25rem)
		)
		var(--utrecht-space-column-sm, 0.5rem);
	padding: var(
			--nldesign-website-account-figure-padding-block,
			var(--utrecht-space-block-md, 1rem)
		)
		var(
			--nldesign-website-account-figure-padding-inline,
			var(--utrecht-space-inline-md, 1.25rem)
		);
	background: var(--utrecht-document-background-color, #fff);
	border: var(--utrecht-border-width-sm, 1px) solid
		var(
			--nldesign-website-account-figure-border-color,
			var(--utrecht-color-grey-90, #e5e7eb)
		);
	border-radius: var(
		--nldesign-website-account-figure-border-radius,
		var(--utrecht-border-radius-md, 0.5rem)
	);
	box-shadow: var(
		--nldesign-website-account-figure-box-shadow,
		var(--pq-figures-shadow, 0 1px 3px rgb(0 0 0 / 8%))
	);
}

.pq-figures__label {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-color-grey-40, #4b5563))
	);
	font-family: var(--nldesign-website-account-figure-label-font-family, inherit);
	font-size: var(
		--nldesign-website-account-figure-label-font-size,
		var(--utrecht-typography-scale-sm, 0.875rem)
	);
	font-weight: var(--nldesign-website-account-figure-label-font-weight, inherit);
	letter-spacing: var(
		--nldesign-website-account-figure-label-letter-spacing,
		normal
	);
	text-transform: var(
		--nldesign-website-account-figure-label-text-transform,
		none
	);
}

/* A linked figure is one link over the whole card: the label's link is
   stretched across it, and its focus ring is drawn around the card. */
.pq-figures__figure--linked {
	position: relative;
}

.pq-figures__link::after {
	position: absolute;
	inset: 0;
	content: '';
}

.pq-figures__link:focus-visible {
	outline: none;
}

.pq-figures__link:focus-visible::after {
	border-radius: inherit;
	outline: var(--utrecht-focus-outline-width, 2px) solid
		var(--utrecht-focus-outline-color, var(--color-primary-element, #01689b));
	outline-offset: 2px;
}

.pq-figures__value {
	margin: 0;
	color: var(
		--nldesign-website-account-figure-value-color,
		var(--utrecht-document-color, #111827)
	);
	font-size: var(
		--nldesign-website-account-figure-value-font-size,
		var(--utrecht-typography-scale-2xl, 1.75rem)
	);
	font-weight: var(
		--nldesign-website-account-figure-value-font-weight,
		var(--utrecht-typography-weight-scale-bold, 700)
	);
	letter-spacing: var(
		--nldesign-website-account-figure-value-letter-spacing,
		normal
	);
	line-height: var(--nldesign-website-account-figure-value-line-height, 1.15);
}

.pq-figures__figure--empty .pq-figures__value {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-color-grey-40, #4b5563))
	);
	font-size: var(--utrecht-typography-scale-lg, 1.125rem);
	font-weight: var(--utrecht-typography-weight-scale-normal, 400);
}

/* Label and state chip share the first row; value and note run across.
   When the card is too narrow for both (two cards a row at 390 px), the
   chip wraps under the label instead of covering it. */
.pq-figures__label {
	flex: 1 0 auto;
	order: 0;
	margin: 0;
}

.pq-figures__value,
.pq-figures__note {
	flex: 0 0 100%;
	order: 2;
}

.pq-figures__note {
	order: 3;
}

.pq-figures__state {
	display: inline-flex;
	flex: none;
	order: 1;
	align-items: center;
	gap: 6px;
	margin: 0;
	padding: var(--nldesign-website-account-figure-state-padding, 2px 10px 2px 8px);
	border-radius: 999px;
	background: var(
		--nldesign-website-account-figure-state-background,
		var(--nldesign-color-background-subtle, #eef2f8)
	);
	color: var(--nldesign-color-text, var(--utrecht-document-color, #152d5c));
	font-size: var(
		--nldesign-website-account-figure-state-font-size,
		var(--utrecht-typography-scale-xs, 0.75rem)
	);
	font-weight: var(--nldesign-website-account-figure-state-font-weight, 600);
	white-space: nowrap;
}

/* A state that follows the value (stateRules) takes its rule's tone. */
.pq-figures__state--ok {
	background: var(--nldesign-website-account-figure-state-ok-background, #e8f5ec);
	color: var(--nldesign-website-account-figure-state-ok-color, #1a7f37);
}

.pq-figures__state--info {
	background: var(
		--nldesign-website-account-figure-state-info-background,
		#ebf8fd
	);
	color: var(--nldesign-website-account-figure-state-info-color, #006b99);
}

.pq-figures__state--warn {
	background: var(
		--nldesign-website-account-figure-state-warn-background,
		#fff4e5
	);
	color: var(--nldesign-website-account-figure-state-warn-color, #9a3412);
}

.pq-figures__state--bad {
	background: var(--nldesign-website-account-figure-state-bad-background, #fdecec);
	color: var(--nldesign-website-account-figure-state-bad-color, #b42318);
}

.pq-figures__state--ok::before,
.pq-figures__state--info::before,
.pq-figures__state--warn::before,
.pq-figures__state--bad::before {
	background: currentcolor;
}

/* The house mark before the state, in the portal's shape
   (--nldesign-website-house-mark-clip-path; none draws a plain block). */
.pq-figures__state::before {
	content: '';
	flex: none;
	inline-size: 8px;
	block-size: var(--nldesign-website-account-figure-state-mark-block-size, 9px);
	background: var(--nldesign-color-primary, currentcolor);
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
}

.pq-figures__note {
	margin: 0;
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, var(--utrecht-color-grey-40, #4b5563))
	);
	font-size: var(--utrecht-typography-scale-sm, 0.875rem);
}

/* stateFirst (board commonground/PtStart): the chip opens the card on its
   own line, the label stays in the reading order for screen readers only.
   A figure without a chip keeps its label visible (figure-empty-label). */
.pq-figures--state-first .pq-figures__state {
	order: -1;
}

.pq-figures--state-first .pq-figures__figure--stated .pq-figures__label {
	position: absolute;
	inline-size: 1px;
	block-size: 1px;
	overflow: hidden;
	clip-path: inset(50%);
	white-space: nowrap;
}

@media (max-width: 40em) {
	.pq-figures--over-edge {
		margin-block-start: var(--utrecht-space-block-md, 1rem);
		padding-inline: 0;
	}
}
</style>
