<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<!--
		THE PAGE AFTER "SEND ME A SIGN-IN LINK" (board zuidwaard/PtSignIn).

		On the left the heading, the intro, the numbered steps and the help
		when no mail comes; on the right the card with the theme's line along
		its top: the address on the light tint, when it was sent, the button
		to send it again (after a minute, with the wait counting down) and the
		way back to another address. Under both the portal's tiles and a line
		for staff. Every sentence is the portal's (`signInPage.linkSent`); the
		page is the same for a known and an unknown address (REQ-IWI-007).
	-->
	<div class="pq-link-sent" data-testid="site-link-sent">
		<div class="pq-link-sent__row">
			<div class="pq-link-sent__main">
				<h1
					ref="heading"
					class="utrecht-heading-1 pq-link-sent__title"
					tabindex="-1"
					data-testid="site-link-sent-title">
					{{ page.title }}
				</h1>
				<p v-if="page.intro" class="utrecht-paragraph pq-link-sent__intro">
					{{ page.intro }}
				</p>
				<ol v-if="steps.length" class="pq-link-sent__steps">
					<li
						v-for="(step, index) in steps"
						:key="index"
						class="pq-link-sent__step"
						data-testid="site-link-sent-step">
						<span
							class="pq-link-sent__number"
							:class="{ 'pq-link-sent__number--first': index === 0 }"
							aria-hidden="true"
							>{{ index + 1 }}</span
						>
						<div>
							<p class="utrecht-paragraph pq-link-sent__step-title">
								{{ step.title }}
							</p>
							<p
								v-if="step.text"
								class="utrecht-paragraph pq-link-sent__step-text">
								{{ step.text }}
							</p>
						</div>
					</li>
				</ol>
				<div
					v-if="page.help"
					class="pq-link-sent__help"
					data-testid="site-link-sent-help">
					<h2 v-if="page.help.title" class="utrecht-heading-3">
						{{ page.help.title }}
					</h2>
					<p class="utrecht-paragraph">
						{{ page.help.text }}
					</p>
				</div>
			</div>

			<div class="pq-link-sent__card" data-testid="site-link-sent-card">
				<h2 class="utrecht-heading-3 pq-link-sent__card-title">
					{{ card.title }}
				</h2>
				<p
					class="pq-link-sent__address"
					data-testid="site-link-sent-address">
					{{ address }}
				</p>
				<p v-if="sentLine" class="utrecht-paragraph pq-link-sent__meta">
					{{ sentLine }}
				</p>
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action pq-link-sent__resend"
					:disabled="waiting > 0 || busy"
					data-testid="site-link-sent-resend"
					@click="resend">
					{{ resendLabel }}
				</button>
				<p
					v-if="outcome"
					class="utrecht-paragraph pq-link-sent__outcome"
					:role="outcome.role"
					data-testid="site-link-sent-outcome">
					{{ outcome.text }}
				</p>
				<p class="pq-link-sent__other">
					<a
						class="utrecht-link"
						href="#"
						data-testid="site-link-sent-other"
						@click.prevent="$emit('back')">
						{{ card.otherAddress || say('Use another e-mail address') }}
					</a>
				</p>
				<p v-if="card.note" class="pq-link-sent__note">
					{{ card.note }}
				</p>
			</div>
		</div>

		<ul v-if="tiles.length" class="pq-link-sent__tiles">
			<li
				v-for="(tile, index) in tiles"
				:key="index"
				class="pq-link-sent__tile"
				data-testid="site-link-sent-tile">
				<h2 class="utrecht-heading-3 pq-link-sent__tile-title">
					{{ tile.title }}
				</h2>
				<p v-if="tile.text" class="utrecht-paragraph">
					{{ tile.text }}
				</p>
				<a v-if="tile.link" class="utrecht-link" :href="tile.link.href">
					{{ tile.link.label }}
				</a>
			</li>
		</ul>

		<p v-if="page.staffLink" class="utrecht-paragraph pq-link-sent__staff">
			<template v-if="page.staffLink.text">
				{{ page.staffLink.text }}
			</template>
			<a class="utrecht-link" :href="page.staffLink.href">{{
				page.staffLink.label
			}}</a>
		</p>
	</div>
</template>

<script>
import { clockTime, filled, secondsLeft, waitText } from '../lib/linkSent.js'
import { emailLinkSentText, wayInRefusalText, waysInApi } from '../lib/waysIn.js'
import { waysInTranslator } from '../lib/waysInTranslator.js'
import { pageLocale } from '../pages/inbox/translate.js'

/**
 * The status page after a sign-in link was asked for (board
 * zuidwaard/PtSignIn). Shown by the site in place of the page when the
 * portal writes `authentication.signInPage.linkSent`.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-portal-may-show-a-status-page-after-a-sign-in-link-is-asked-for
 */
export default {
	name: 'EmailLinkSent',

	props: {
		/** The portal's `signInPage.linkSent`, in the page language. */
		page: { type: Object, required: true },
		/** The address the visitor typed. */
		address: { type: String, required: true },
		/** When the link was asked for. */
		at: { type: Date, required: true },
		/** The portal API base (`.../portal/api`). */
		authBase: { type: String, required: true },
		/** The serving portal's slug, or ''. */
		portal: { type: String, default: '' },
	},

	emits: ['back', 'resent'],

	data() {
		return {
			now: Date.now(),
			timer: null,
			busy: false,
			outcome: null,
		}
	},

	computed: {
		card() {
			return this.page.card || {}
		},

		steps() {
			return Array.isArray(this.page.steps) ? this.page.steps : []
		},

		tiles() {
			return Array.isArray(this.page.tiles) ? this.page.tiles : []
		},

		sentLine() {
			return filled(this.card.sentLine, { time: clockTime(this.at) })
		},

		waiting() {
			return secondsLeft(this.at, this.now)
		},

		resendLabel() {
			if (this.waiting > 0) {
				return filled(
					this.card.resendWait || this.say('Send again in {time}'),
					{
						time: waitText(this.waiting),
					},
				)
			}
			return this.card.resend || this.say('Send again')
		},
	},

	mounted() {
		this.timer = setInterval(() => {
			this.now = Date.now()
		}, 1000)
		this.$refs.heading?.focus?.()
	},

	beforeUnmount() {
		clearInterval(this.timer)
	},

	methods: {
		/**
		 * @param {string} key The English source.
		 * @return {string} The words in the page language.
		 */
		say(key) {
			return waysInTranslator(null, pageLocale())(key)
		},

		/**
		 * Ask for the link again; the wait starts over.
		 *
		 * @return {Promise<void>}
		 */
		async resend() {
			this.busy = true
			this.outcome = null
			const answer = await waysInApi(
				this.authBase,
				this.portal,
			).requestEmailLink(this.address)
			this.busy = false
			if (answer.ok) {
				this.outcome = {
					role: 'status',
					text: this.say(emailLinkSentText()),
				}
				this.$emit('resent', new Date())
				return
			}
			this.outcome = {
				role: 'alert',
				text: this.say(wayInRefusalText(answer.error)),
			}
		},
	},
}
</script>

<style scoped>
.pq-link-sent {
	display: grid;
	gap: 2.5rem;
	padding-block: 1.5rem 3rem;
}

.pq-link-sent__row {
	display: grid;
	grid-template-columns: minmax(0, 7fr) minmax(0, 5fr);
	gap: 2.5rem;
	align-items: start;
}

.pq-link-sent__title,
.pq-link-sent__intro,
.pq-link-sent__step-title,
.pq-link-sent__step-text,
.pq-link-sent__help .utrecht-heading-3,
.pq-link-sent__help .utrecht-paragraph,
.pq-link-sent__card-title,
.pq-link-sent__meta,
.pq-link-sent__other,
.pq-link-sent__note,
.pq-link-sent__tile .utrecht-heading-3,
.pq-link-sent__tile .utrecht-paragraph {
	margin: 0;
}

.pq-link-sent__main {
	display: grid;
	gap: 1.25rem;
}

.pq-link-sent__steps {
	display: grid;
	gap: 1rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-link-sent__step {
	display: flex;
	gap: 0.875rem;
}

.pq-link-sent__step-title {
	font-weight: 600;
}

.pq-link-sent__number {
	display: inline-grid;
	flex: none;
	place-items: center;
	inline-size: 2rem;
	block-size: 2rem;
	border: 2px solid var(--nldesign-color-primary, currentcolor);
	border-radius: 50%;
	color: var(--nldesign-color-primary, currentcolor);
	font-weight: 700;
}

.pq-link-sent__number--first {
	background: var(--nldesign-color-primary, CanvasText);
	color: var(--nldesign-color-primary-text, Canvas);
}

.pq-link-sent__help {
	display: grid;
	gap: 0.375rem;
	padding-block-start: 1rem;
	border-block-start: 1px solid var(--nldesign-color-border, currentcolor);
}

/* The card opens on the theme's accent line, the one bright element. */
.pq-link-sent__card {
	display: grid;
	gap: 0.875rem;
	padding: 1.5rem;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, currentcolor)
		);
	border-block-start: 4px solid
		var(--nldesign-color-accent, var(--nldesign-color-primary, currentcolor));
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
	background: var(--utrecht-document-background-color, Canvas);
}

.pq-link-sent__address {
	margin: 0;
	padding: 0.75rem 1rem;
	border-radius: var(--utrecht-border-radius-md, 0.5rem);
	background: var(--nldesign-color-primary-light, transparent);
	font-weight: 600;
	overflow-wrap: anywhere;
}

.pq-link-sent__meta,
.pq-link-sent__note {
	font-size: 0.875rem;
}

.pq-link-sent__resend {
	justify-self: start;
}

.pq-link-sent__tiles {
	display: grid;
	grid-template-columns: repeat(auto-fit, minmax(14rem, 1fr));
	gap: 1.5rem;
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-link-sent__tile {
	display: grid;
	gap: 0.5rem;
	align-content: start;
	padding: 1.25rem;
	border: 1px solid
		var(
			--nldesign-website-card-border-color,
			var(--nldesign-color-border, currentcolor)
		);
	border-radius: var(
		--nldesign-website-border-radius-large,
		var(--utrecht-border-radius-md, 0.75rem)
	);
}

.pq-link-sent__staff {
	margin: 0;
}

@media (width <= 48rem) {
	.pq-link-sent__row {
		grid-template-columns: minmax(0, 1fr);
	}
}
</style>
