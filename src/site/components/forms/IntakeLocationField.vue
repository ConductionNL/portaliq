<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<!--
	A `location` field on the request form (board FormMap, "Waar is het
	buurtfeest?"): an address search, the sketch map with a marker the
	resident clicks into place, drags or moves with the arrow keys, and the
	"Gekozen plek" line. A postcode and house number are looked up in the
	register when the portal has the address lookup on; any other search is
	kept as the resident's own description. The sketch is the location map
	block's ground, drawn without a map service, so nothing about the place
	leaves the portal; the address is the place, the marker shows where on it.
-->
<template>
	<div class="pq-intake-location" :data-testid="testid">
		<div class="pq-intake-location__search">
			<label class="utrecht-form-label" :for="`${id}-search`">{{
				words.search
			}}</label>
			<p :id="`${id}-search-hint`" class="utrecht-form-field-description">
				{{ words.searchHint }}
			</p>
			<div class="pq-intake-location__search-row">
				<input
					:id="`${id}-search`"
					:value="search"
					class="utrecht-textbox utrecht-textbox--html-input"
					type="search"
					autocomplete="street-address"
					:maxlength="maxAddress"
					:aria-invalid="invalid ? 'true' : 'false'"
					:aria-describedby="`${id}-search-hint`"
					:data-testid="`${testid}-search`"
					@input="type($event.target.value)"
					@keydown.enter.prevent="find" />
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					:data-testid="`${testid}-find`"
					@click="find">
					{{ words.find }}
				</button>
			</div>
			<p
				v-if="missed"
				class="utrecht-form-field-description"
				role="status"
				:data-testid="`${testid}-not-found`">
				{{ words.notFound }}
			</p>
		</div>

		<div class="pq-intake-location__map">
			<svg
				ref="sketch"
				:viewBox="`0 0 ${box.width} ${box.height}`"
				class="pq-intake-location__sketch"
				role="application"
				tabindex="0"
				:aria-label="words.map"
				:data-testid="`${testid}-map`"
				@pointerdown="grab"
				@pointermove="drag"
				@pointerup="drop"
				@pointercancel="drop"
				@keydown="key">
				<rect
					:width="box.width"
					:height="box.height"
					class="pq-intake-location__ground" />
				<rect
					:x="ground.park.x"
					:y="ground.park.y"
					:width="ground.park.width"
					:height="ground.park.height"
					rx="18"
					class="pq-intake-location__park" />
				<path :d="ground.water" class="pq-intake-location__water" />
				<path
					v-for="(street, index) in ground.streets"
					:key="`street-${index}`"
					:d="street"
					class="pq-intake-location__street" />
				<g
					v-if="place.point"
					:transform="`translate(${place.point.x * box.width} ${place.point.y * box.height})`"
					class="pq-intake-location__marker"
					:data-testid="`${testid}-marker`">
					<path
						d="M0 0 C -6 -12 -14 -18 -14 -28 A 14 14 0 1 1 14 -28 C 14 -18 6 -12 0 0 Z" />
					<circle cy="-28" r="5" class="pq-intake-location__marker-dot" />
				</g>
			</svg>
			<p class="pq-intake-location__caption">
				{{ words.caption }}
			</p>
		</div>

		<p
			v-if="chosenLine"
			class="utrecht-paragraph pq-intake-location__chosen"
			aria-live="polite"
			:data-testid="`${testid}-chosen`">
			<strong>{{ words.chosen }}:</strong> {{ chosenLine }}
			<button
				type="button"
				class="utrecht-button utrecht-button--subtle pq-intake-location__clear"
				:data-testid="`${testid}-clear`"
				@click="clear">
				{{ words.clear }}
			</button>
		</p>
	</div>
</template>

<script>
import { lookupAddress } from '../../lib/intakeApi.js'
import { MAP_BOX, sketchGround } from '../../widgets/nlLocationMap/locationMap.js'
import {
	foundLine,
	locationWords,
	MAX_ADDRESS,
	movedPoint,
	placeAnswer,
	pointAt,
	postcodeSearch,
	storedPlace,
} from './locationAnswer.js'

import '@utrecht/button-css/dist/index.css'
import '@utrecht/form-label-css/dist/index.css'
import '@utrecht/paragraph-css/dist/index.css'
import '@utrecht/textbox-css/dist/index.css'

/**
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export default {
	name: 'IntakeLocationField',

	props: {
		/** The input's id. */
		id: { type: String, required: true },
		/** The stored place: `{address, point}`, or '' before one is chosen. */
		modelValue: { type: [Object, String], default: '' },
		/** Whether a postcode and house number are looked up in the register. */
		lookup: { type: Boolean, default: false },
		/** The portal api base the lookup route lives under. */
		base: { type: String, default: '' },
		/** The resident's bearer for the lookup; '' sends none. */
		token: { type: String, default: '' },
		/** Whether the server refused the answer. */
		invalid: { type: Boolean, default: false },
		/** The test id. */
		testid: { type: String, default: '' },
	},

	emits: ['update:modelValue'],

	data() {
		return {
			search: storedPlace(this.modelValue).address,
			missed: false,
			dragging: false,
			maxAddress: MAX_ADDRESS,
		}
	},

	computed: {
		/** @return {{address: string, point: object|null}} The place held. */
		place() {
			return storedPlace(this.modelValue)
		},

		/** @return {string} The "Gekozen plek" line: the address, or that a point is set. */
		chosenLine() {
			const address = this.place.address.trim()
			if (address !== '') {
				return address
			}
			return this.place.point ? this.words.onMap : ''
		},

		/** @return {object} The drawing box. */
		box() {
			return MAP_BOX
		},

		/** @return {object} The streets, water and park of the sketch. */
		ground() {
			return sketchGround()
		},

		/** @return {Record<string, string>} The words in the page language. */
		words() {
			return locationWords(globalThis.document?.documentElement?.lang)
		},
	},

	watch: {
		modelValue(value) {
			const address = storedPlace(value).address
			if (address !== this.search && (address !== '' || value === '')) {
				this.search = address
			}
		},
	},

	methods: {
		/**
		 * Hand the place up: the address and the marker, or null while there
		 * is no address yet (the marker waits beside it).
		 *
		 * @param {string} address The address.
		 * @param {object|null} point The marker.
		 * @return {void}
		 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
		 */
		emitPlace(address, point) {
			const answer = placeAnswer(address, point)
			this.$emit(
				'update:modelValue',
				answer || (point ? { address: '', point } : ''),
			)
		},

		/**
		 * The resident types: the text is the place until a search finds one.
		 *
		 * @param {string} value The typed text.
		 * @return {void}
		 */
		type(value) {
			this.search = value
			this.missed = false
			this.emitPlace(value, this.place.point)
		},

		/**
		 * Look a postcode and house number up and write the address found.
		 * Anything else stays as typed.
		 *
		 * @return {Promise<void>} Resolves when answered.
		 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
		 */
		async find() {
			this.missed = false
			const block = postcodeSearch(this.search)
			if (!block || !this.lookup) {
				return
			}
			const asked = this.search
			const found = await lookupAddress(
				{ base: this.base, token: this.token },
				block,
			)
			if (asked !== this.search) {
				return
			}
			const line = found ? foundLine(found, block) : ''
			if (line === '') {
				this.missed = true
				return
			}
			this.search = line
			this.emitPlace(line, this.place.point || { x: 0.5, y: 0.5 })
		},

		/**
		 * Put the marker where the pointer went down, and follow it.
		 *
		 * @param {PointerEvent} event The pointer.
		 * @return {void}
		 */
		grab(event) {
			this.dragging = true
			event.currentTarget?.setPointerCapture?.(event.pointerId)
			this.drag(event, true)
		},

		/**
		 * Move the marker with the pointer while it is held.
		 *
		 * @param {PointerEvent} event The pointer.
		 * @param {boolean} force Move even when not dragging.
		 * @return {void}
		 */
		drag(event, force = false) {
			if (!this.dragging && !force) {
				return
			}
			const rect = this.$refs.sketch?.getBoundingClientRect?.()
			this.emitPlace(this.search, pointAt(rect, event.clientX, event.clientY))
		},

		/** Let go of the marker. */
		drop() {
			this.dragging = false
		},

		/**
		 * Move the marker with the arrow keys.
		 *
		 * @param {KeyboardEvent} event The key.
		 * @return {void}
		 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
		 */
		key(event) {
			const point = movedPoint(this.place.point, event.key)
			if (point === null) {
				return
			}
			event.preventDefault()
			this.emitPlace(this.search, point)
		},

		/** Forget the place. */
		clear() {
			this.search = ''
			this.missed = false
			this.$emit('update:modelValue', '')
		},
	},
}
</script>

<style scoped>
/* Board FormMap: the search above the map, the chosen place under it. */
.pq-intake-location {
	display: grid;
	gap: var(--utrecht-space-block-md, 1rem);
}

/* A column, not a grid: the Utrecht description claims a grid area of its own. */
.pq-intake-location__search {
	display: flex;
	flex-direction: column;
	gap: 0.5rem;
}

.pq-intake-location__search-row {
	display: flex;
	flex-wrap: wrap;
	gap: 0.5rem;
}

.pq-intake-location__search-row .utrecht-textbox {
	box-sizing: border-box;
	flex: 1 1 14rem;
	max-inline-size: none;
	min-inline-size: 0;
}

.pq-intake-location__sketch {
	aspect-ratio: 640 / 400;
	block-size: auto;
	border: 1px solid var(--utrecht-color-grey-80, CanvasText);
	border-radius: var(--utrecht-border-radius-md, 8px);
	cursor: crosshair;
	display: block;
	inline-size: 100%;
	touch-action: none;
}

.pq-intake-location__sketch:focus-visible {
	outline: var(--utrecht-focus-outline-width, 2px) solid
		var(--utrecht-focus-outline-color, Highlight);
	outline-offset: 2px;
}

.pq-intake-location__ground {
	fill: var(--nldesign-color-primary-light, var(--utrecht-color-grey-90, #eef1f4));
}

.pq-intake-location__park {
	fill: var(
		--nldesign-color-success-light,
		var(--utrecht-color-green-90, #d9eedb)
	);
}

.pq-intake-location__water {
	fill: var(--nldesign-color-info-light, var(--utrecht-color-blue-90, #d4e6f4));
}

.pq-intake-location__street {
	fill: none;
	stroke: var(--utrecht-color-white, #ffffff);
	stroke-linecap: round;
	stroke-width: 14;
}

.pq-intake-location__marker {
	fill: var(
		--utrecht-button-primary-action-background-color,
		var(--nldesign-color-primary, LinkText)
	);
}

.pq-intake-location__marker-dot {
	fill: var(--utrecht-color-white, Canvas);
}

.pq-intake-location__caption {
	color: var(--utrecht-color-grey-30, GrayText);
	font-size: 0.875rem;
	margin-block: 0.25rem 0;
}

.pq-intake-location__chosen {
	align-items: baseline;
	display: flex;
	flex-wrap: wrap;
	gap: 0.25rem 0.75rem;
	margin-block: 0;
}

.pq-intake-location__clear {
	margin-inline-start: auto;
}
</style>
