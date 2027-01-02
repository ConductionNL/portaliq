<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<div class="pq-reveal" data-testid="sensitive-reveal">
		<template v-if="shown.length > 0">
			<nav
				v-if="trail.length > 0"
				class="pq-reveal__trail"
				:aria-label="translate('You are here')"
				data-testid="sensitive-reveal-trail">
				<ol>
					<li
						v-for="(label, index) in trail"
						:key="index"
						:aria-current="index === trail.length - 1 ? 'page' : null">
						{{ label }}
					</li>
				</ol>
			</nav>
			<ol
				class="pq-reveal__steps"
				:aria-label="translate('Steps of the handover')"
				data-testid="sensitive-reveal-steps">
				<li class="pq-reveal__step pq-reveal__step--done">
					{{ translate('Read it') }}
				</li>
				<li
					class="pq-reveal__step pq-reveal__step--current"
					aria-current="step">
					{{ translate('Show') }}
				</li>
				<li
					class="pq-reveal__step"
					:class="{ 'pq-reveal__step--done': saved }">
					{{ translate('Confirm') }}
				</li>
			</ol>
			<header class="pq-reveal__head">
				<span class="pq-reveal__lock" aria-hidden="true">
					<svg
						width="20"
						height="20"
						viewBox="0 0 24 24"
						fill="currentColor">
						<path
							d="M12,17A2,2 0 0,0 14,15C14,13.89 13.1,13 12,13A2,2 0 0,0 10,15A2,2 0 0,0 12,17M18,8A2,2 0 0,1 20,10V20A2,2 0 0,1 18,22H6A2,2 0 0,1 4,20V10C4,8.89 4.9,8 6,8H7V6A5,5 0 0,1 12,1A5,5 0 0,1 17,6V8H18M12,3A3,3 0 0,0 9,6V8H15V6A3,3 0 0,0 12,3Z" />
					</svg>
				</span>
				<div class="pq-reveal__intro">
					<h3 class="pq-reveal__title">
						{{ translate('This is what you see now, and only now') }}
					</h3>
					<p class="pq-reveal__sub">
						{{ translate('Shown at {time}', { time: shownAt }) }}.
						{{ translate('Hides in {time}', { time: left }) }}.
						{{
							translate(
								'We see that you showed it, not what you do with it.',
							)
						}}
					</p>
				</div>
				<span
					class="pq-reveal__clock"
					role="status"
					aria-live="polite"
					:aria-label="translate('Hides in {time}', { time: left })"
					>{{ left }}</span
				>
			</header>
			<aside
				v-if="note"
				class="pq-reveal__note"
				data-testid="sensitive-reveal-note">
				<strong class="pq-reveal__note-author">{{
					note.author !== ''
						? translate('Note from {author}', { author: note.author })
						: translate('Note')
				}}</strong>
				<p class="pq-reveal__note-text">
					{{ note.text }}
				</p>
			</aside>
			<div
				class="pq-reveal__bar"
				role="progressbar"
				:aria-label="translate('Time until it hides')"
				aria-valuemin="0"
				:aria-valuemax="seconds"
				:aria-valuenow="Math.max(0, remaining)">
				<span class="pq-reveal__fill" :style="{ width: progress }" />
			</div>
			<dl class="pq-reveal__values">
				<div
					v-for="(field, index) in shown"
					:key="index"
					class="pq-reveal__row">
					<dt class="pq-reveal__label">
						{{ field.label }}
					</dt>
					<dd class="pq-reveal__value">
						<code data-testid="sensitive-reveal-value">{{
							field.value
						}}</code>
						<button
							type="button"
							class="utrecht-button utrecht-button--secondary-action"
							:aria-label="
								translate('Copy {label}', { label: field.label })
							"
							@click="copy(index)">
							{{
								copied === index
									? translate('Copied')
									: translate('Copy')
							}}
						</button>
					</dd>
				</div>
			</dl>
			<footer class="pq-reveal__foot">
				<span class="pq-reveal__hint">{{
					translate(
						'Copied? Paste it into your password vault right away, then close this screen.',
					)
				}}</span>
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					data-testid="sensitive-reveal-hide"
					@click="hide">
					{{ translate('Hide now') }}
				</button>
			</footer>
			<label class="pq-reveal__confirm" data-testid="sensitive-reveal-confirm">
				<input v-model="saved" type="checkbox" />
				<span>{{
					translate(
						'I saved it in a password vault, not in mail, chat or a document.',
					)
				}}</span>
			</label>
			<div class="pq-reveal__done">
				<button
					type="button"
					class="utrecht-button utrecht-button--primary-action"
					data-testid="sensitive-reveal-done"
					:disabled="!saved"
					@click="confirm">
					{{ translate('I saved it') }}
				</button>
			</div>
		</template>
		<p
			v-else
			class="utrecht-paragraph"
			role="status"
			data-testid="sensitive-reveal-hidden">
			{{ translate('Hidden. It is not shown again here.') }}
		</p>
	</div>
</template>

<script>
import { timeLeft } from '../../../shared/sensitiveReveal.js'
import { translatorOr } from '../../components/c/forms.js'

/**
 * Shows the values a sensitive action answered, once (keepiq portal-handover;
 * boards conduction/PtCredentialReveal, commonground/PtCredentialReveal).
 * Each value stands in a monospace face with its own copy button. The block
 * counts down and hides at zero, on "Hide now" and when it leaves the page,
 * and then drops the values: they live in this component only, never in a
 * store, a draft or browser storage.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
export default {
	name: 'SensitiveReveal',

	props: {
		/** The values, `[{label, value}]`. Read once into the component. */
		fields: { type: Array, required: true },
		/** The sender's note, `{author, text}`, or null without one. */
		note: { type: Object, default: null },
		/** The breadcrumb labels, the last being this page; none draws no trail. */
		trail: { type: Array, default: () => [] },
		/** Seconds before the values hide. */
		seconds: { type: Number, default: 60 },
		/** The translator `t(key, vars)`. */
		t: { type: Function, default: null },
	},

	emits: ['hidden', 'confirmed'],

	data() {
		return {
			shown: this.fields.map((field) => ({
				label: field.label,
				value: field.value,
			})),

			remaining: this.seconds,
			shownAt: new Date().toLocaleTimeString([], {
				hour: '2-digit',
				minute: '2-digit',
				second: '2-digit',
			}),

			copied: -1,
			saved: false,
			timer: null,
		}
	},

	computed: {
		translate() {
			return translatorOr(this.t)
		},

		left() {
			return timeLeft(this.remaining)
		},

		/**
		 * The share of the time that is left, as a CSS width.
		 *
		 * @spec openspec/changes/reveal-card-board/specs/portal-contribution-contract/spec.md#requirement-the-reveal-card-draws-the-boards-head-countdown-and-foot
		 */
		progress() {
			const share = this.seconds > 0 ? this.remaining / this.seconds : 0
			return `${Math.round(Math.min(1, Math.max(0, share)) * 100)}%`
		},
	},

	mounted() {
		this.timer = setInterval(this.tick, 1000)
	},

	beforeUnmount() {
		this.hide()
	},

	methods: {
		tick() {
			this.remaining -= 1
			if (this.remaining <= 0) {
				this.hide()
			}
		},

		/**
		 * Drop the values and stop the clock. Once hidden, the block never
		 * shows them again.
		 */
		hide() {
			if (this.timer !== null) {
				clearInterval(this.timer)
				this.timer = null
			}
			if (this.shown.length > 0) {
				this.shown = []
				this.$emit('hidden')
			}
		},

		/**
		 * The client confirmed the values are saved: drop them and tell the page.
		 *
		 * @spec openspec/changes/reveal-card-board/specs/portal-contribution-contract/spec.md#requirement-the-reveal-card-draws-the-boards-head-countdown-and-foot
		 */
		confirm() {
			if (this.saved) {
				this.hide()
				this.$emit('confirmed')
			}
		},

		/**
		 * @param {number} index The value to copy.
		 */
		copy(index) {
			const field = this.shown[index]
			if (field && typeof navigator !== 'undefined' && navigator.clipboard) {
				navigator.clipboard.writeText(field.value)
				this.copied = index
			}
		},
	},
}
</script>

<style scoped>
.pq-reveal__trail ol {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-xs, 0.5rem);
	margin: 0;
	padding: var(--utrecht-space-block-sm, 0.75rem)
		var(--utrecht-space-inline-lg, 1.5rem) 0;
	list-style: none;
	font-size: 0.8125rem;
}

.pq-reveal__trail li + li::before {
	content: '›';
	margin-inline-end: var(--utrecht-space-inline-xs, 0.5rem);
}

.pq-reveal__trail li[aria-current='page'] {
	font-weight: 700;
}

.pq-reveal__note {
	margin: var(--utrecht-space-block-md, 1rem)
		var(--utrecht-space-inline-lg, 1.5rem) 0;
	padding: var(--utrecht-space-block-sm, 0.75rem)
		var(--utrecht-space-inline-md, 1rem);
	border-inline-start: 3px solid var(--pq-reveal-accent, #c64e0b);
	background: var(--pq-reveal-note-background, #f4f6fa);
}

.pq-reveal__note-text {
	margin: var(--utrecht-space-block-xs, 0.25rem) 0 0;
	overflow-wrap: anywhere;
}

.pq-reveal__steps {
	display: flex;
	gap: var(--utrecht-space-inline-md, 1rem);
	margin: 0;
	padding: var(--utrecht-space-block-sm, 0.75rem)
		var(--utrecht-space-inline-lg, 1.5rem);
	list-style: none;
	font-size: 0.875rem;
}

.pq-reveal__step--done {
	color: var(--pq-reveal-step-done, #4a5878);
}

.pq-reveal__step--current {
	font-weight: 700;
	border-block-end: 2px solid var(--pq-reveal-accent, #c64e0b);
}

.pq-reveal__head {
	display: flex;
	align-items: center;
	gap: var(--utrecht-space-inline-md, 0.875rem);
	padding: var(--utrecht-space-block-md, 1rem)
		var(--utrecht-space-inline-lg, 1.5rem);
	background: var(--pq-reveal-head-background, #0a172f);
	color: var(--pq-reveal-head-color, #fff);
}

.pq-reveal__lock {
	display: inline-flex;
	flex: none;
	align-items: center;
	justify-content: center;
	width: 36px;
	height: 41px;
	background: var(--pq-reveal-accent, #c64e0b);
	clip-path: var(--nldesign-website-house-mark-clip-path, none);
}

.pq-reveal__intro {
	flex: 1 1 auto;
	min-width: 0;
}

.pq-reveal__title {
	margin: 0;
	font-size: 1.0625rem;
	font-weight: 700;
	color: inherit;
}

.pq-reveal__sub {
	margin: 2px 0 0;
	font-size: 0.875rem;
}

.pq-reveal__clock {
	flex: none;
	font-family: var(--utrecht-code-font-family, ui-monospace, monospace);
	font-size: 1.25rem;
}

.pq-reveal__bar {
	display: flex;
	height: 6px;
	background: var(--pq-reveal-track, #dce3f0);
}

.pq-reveal__fill {
	background: var(--pq-reveal-accent, #c64e0b);
	transition: width 1s linear;
}

@media (prefers-reduced-motion: reduce) {
	.pq-reveal__fill {
		transition: none;
	}
}

.pq-reveal__foot {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: var(--utrecht-space-inline-md, 1rem);
	padding: var(--utrecht-space-block-sm, 0.75rem)
		var(--utrecht-space-inline-lg, 1.5rem);
	border-block-start: 1px solid var(--utrecht-textbox-border-color, #b6c2dd);
}

.pq-reveal__hint {
	font-size: 0.875rem;
}

.pq-reveal__confirm {
	display: flex;
	align-items: flex-start;
	gap: var(--utrecht-space-inline-sm, 0.75rem);
	padding: var(--utrecht-space-block-md, 1rem)
		var(--utrecht-space-inline-lg, 1.5rem);
	border-block-start: 1px solid var(--utrecht-textbox-border-color, #b6c2dd);
	cursor: pointer;
}

.pq-reveal__done {
	padding: 0 var(--utrecht-space-inline-lg, 1.5rem)
		var(--utrecht-space-block-md, 1rem);
}

.pq-reveal__values {
	display: grid;
	gap: var(--utrecht-space-block-sm, 0.5rem);
	margin: 0;
	padding: var(--utrecht-space-block-md, 1rem)
		var(--utrecht-space-inline-lg, 1.5rem);
}

.pq-reveal__label {
	font-weight: var(--utrecht-heading-font-weight, 600);
}

.pq-reveal__value {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: var(--utrecht-space-inline-sm, 0.5rem);
	margin: 0;
}

.pq-reveal__value code {
	font-family: var(--utrecht-code-font-family, ui-monospace, monospace);
	word-break: break-all;
	padding: 0.25rem 0.5rem;
	border: 1px solid var(--utrecht-textbox-border-color, currentColor);
	border-radius: var(--utrecht-textbox-border-radius, 4px);
}
</style>
