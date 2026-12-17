<!--
  - SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
  - SPDX-License-Identifier: EUPL-1.2
  -->

<template>
	<section class="pq-intake-form" data-testid="intake-form">
		<p v-if="state === 'loading'" class="utrecht-paragraph" role="status">
			{{ loadingLabel }}
		</p>

		<p
			v-else-if="state === 'notFound'"
			class="utrecht-paragraph"
			data-testid="intake-form-not-found">
			{{ notFoundLabel }}
		</p>

		<p
			v-else-if="state === 'noForm'"
			class="utrecht-paragraph"
			data-testid="intake-form-no-form">
			{{ noFormLabel }}
		</p>

		<FormUnavailable
			v-else-if="state === 'unavailable'"
			:unavailable="render.unavailable" />

		<div v-else-if="state === 'signIn'" data-testid="intake-form-sign-in">
			<p v-if="feeAmountText" class="utrecht-paragraph">
				{{ text.signInFee.split('{amount}').join(feeAmountText) }}
			</p>
			<p class="utrecht-paragraph">
				{{ feeAmountText ? text.signInFirst : signInLabel }}
			</p>
			<!-- What a Yivi sign-in shares, listed before the Yivi app opens (REQ-RIF-004). -->
			<div
				v-if="yiviAttributes.length"
				data-testid="intake-form-yivi-attributes">
				<p class="utrecht-paragraph">
					{{ identity.yiviAsks }}
				</p>
				<ul class="utrecht-unordered-list">
					<li
						v-for="attribute in yiviAttributes"
						:key="attribute"
						class="utrecht-unordered-list__item">
						{{ yiviAttributeName(attribute) }}
					</li>
				</ul>
			</div>
			<DeskApplicant
				v-if="render.staffMayFill === true"
				:signInHref="deskSignInHref" />
		</div>

		<div v-else-if="state === 'external'" data-testid="intake-form-external">
			<p class="utrecht-paragraph">
				{{ externalLabel }}
				<strong>{{ render.destination }}</strong>
			</p>
			<a
				class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--primary-action"
				:href="render.externalUrl"
				rel="noopener"
				data-testid="intake-form-external-start">
				{{ startLabel }}
			</a>
		</div>

		<FormIntro
			v-else-if="state === 'intro'"
			:intro="render.settings && render.settings.intro"
			:formName="hideFormName ? '' : render.formName || ''"
			:helpPhone="helpPhone"
			@start="state = 'form'" />

		<div
			v-else-if="state === 'done'"
			class="pq-intake-done"
			data-testid="intake-form-done">
			<!-- Board WooRequestSent: the green panel with the thanks, the reference and the mail. -->
			<div class="pq-intake-done__panel">
				<div class="pq-intake-done__title">
					<svg
						class="pq-intake-done__success"
						width="44"
						height="44"
						viewBox="0 0 24 24"
						fill="currentColor"
						aria-hidden="true"
						focusable="false">
						<path :d="icons.success" />
					</svg>
					<h2
						ref="doneHeading"
						class="utrecht-heading-2"
						tabindex="-1"
						data-testid="intake-form-done-heading">
						{{ confirmationPage.title }}
					</h2>
				</div>
				<p
					v-if="confirmationPage.body"
					class="utrecht-paragraph"
					data-testid="intake-form-done-body">
					{{ confirmationPage.body }}
				</p>
				<p
					v-for="line in confirmationMoments"
					:key="line"
					class="utrecht-paragraph"
					data-testid="intake-form-moment">
					{{ line }}
				</p>
				<div class="pq-intake-done__reference" role="status">
					<span class="pq-intake-done__reference-name">
						<span class="pq-intake-done__reference-label">{{
							referenceLabel
						}}</span>
						<strong data-testid="intake-form-reference">{{
							reference
						}}</strong>
					</span>
					<span class="pq-intake-done__reference-keep">{{
						keepReferenceLabel
					}}</span>
				</div>
				<p
					v-if="mailedTo"
					class="utrecht-paragraph pq-intake-done__mailed"
					data-testid="intake-form-mailed">
					<svg
						width="22"
						height="22"
						viewBox="0 0 24 24"
						fill="currentColor"
						aria-hidden="true"
						focusable="false">
						<path :d="icons.mailSent" />
					</svg>
					<span
						>{{ mailedWords[0] }}<strong>{{ mailedTo }}</strong
						>{{ mailedWords[1] }}</span
					>
				</p>
			</div>
			<!-- The status lines that apply to this request: co-signing, the fee, the payment. -->
			<section
				v-if="hasStatusLines"
				class="pq-intake-done__section"
				data-testid="intake-form-status">
				<h3 class="utrecht-heading-3">
					{{ text.statusTitle }}
				</h3>
				<ul class="pq-intake-done__status">
					<li
						v-if="waiting"
						class="pq-intake-done__line"
						data-testid="intake-form-cosign-waiting">
						<span
							class="pq-intake-done__badge pq-intake-done__badge--waiting"
							aria-hidden="true">
							<svg
								width="20"
								height="20"
								viewBox="0 0 24 24"
								fill="currentColor"
								focusable="false">
								<path :d="icons.waiting" />
							</svg>
						</span>
						<strong class="pq-intake-done__line-text">{{
							waiting
						}}</strong>
					</li>
					<li v-if="feeAmountText" class="pq-intake-done__line">
						<span class="pq-intake-done__badge" aria-hidden="true">
							<svg
								width="20"
								height="20"
								viewBox="0 0 24 24"
								fill="currentColor"
								focusable="false">
								<path :d="icons.fee" />
							</svg>
						</span>
						<strong
							class="pq-intake-done__line-text"
							data-testid="intake-form-fee"
							>{{
								text.feeLine.split('{amount}').join(feeAmountText)
							}}</strong
						>
					</li>
					<li v-if="paymentWords" class="pq-intake-done__line">
						<span
							class="pq-intake-done__badge"
							:class="['pq-intake-done__badge--' + paymentTone]"
							aria-hidden="true">
							<svg
								width="20"
								height="20"
								viewBox="0 0 24 24"
								fill="currentColor"
								focusable="false">
								<path :d="icons[paymentTone]" />
							</svg>
						</span>
						<strong
							class="pq-intake-done__line-text"
							role="status"
							data-testid="intake-form-payment"
							>{{ text[paymentWords.key] }}</strong
						>
					</li>
					<li v-if="payFailed" class="pq-intake-done__line">
						<span
							class="pq-intake-done__badge pq-intake-done__badge--alert"
							aria-hidden="true">
							<svg
								width="20"
								height="20"
								viewBox="0 0 24 24"
								fill="currentColor"
								focusable="false">
								<path :d="icons.alert" />
							</svg>
						</span>
						<strong
							class="pq-intake-done__line-text"
							role="alert"
							data-testid="intake-form-pay-error"
							>{{ text.payUnavailable }}</strong
						>
					</li>
				</ul>
				<p v-if="canPay" class="pq-intake-done__pay">
					<button
						type="button"
						class="utrecht-button utrecht-button--primary-action"
						:disabled="paying"
						data-testid="intake-form-pay"
						@click="pay">
						{{ text.payNow.split('{amount}').join(feeAmountText) }}
					</button>
				</p>
				<p class="pq-intake-done__note">
					{{ text.statusNote }}
				</p>
			</section>
			<section
				v-if="confirmationPage.next.length > 0"
				class="pq-intake-done__section">
				<h3 class="utrecht-heading-3">
					{{ text.whatNow }}
				</h3>
				<ol
					class="pq-intake-done__steps"
					data-testid="intake-form-next-steps">
					<li
						v-for="(step, index) in confirmationPage.next"
						:key="index"
						class="pq-intake-done__step">
						<span class="pq-intake-done__number" aria-hidden="true">{{
							index + 1
						}}</span>
						<span class="pq-intake-done__step-text">
							<strong v-if="step.title">{{ step.title }}</strong>
							<span
								v-if="step.text"
								class="pq-intake-done__step-more"
								>{{ step.text }}</span
							>
						</span>
					</li>
				</ol>
			</section>
			<p class="pq-intake-form__done-actions">
				<template v-if="caseHref">
					<a
						:href="caseHref"
						class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--primary-action"
						data-testid="intake-form-your-case">
						{{ text.yourCase }}
					</a>
					<a
						:href="overviewHref"
						class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--secondary-action"
						data-testid="intake-form-overview">
						{{ text.overview }}
					</a>
				</template>
				<a
					v-else-if="myCasesHref"
					:href="myCasesHref"
					class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--primary-action"
					data-testid="intake-form-my-cases">
					{{ text.myCases }}
				</a>
				<button
					type="button"
					class="utrecht-button utrecht-button--secondary-action"
					data-testid="intake-form-print"
					@click="print">
					<svg
						width="20"
						height="20"
						viewBox="0 0 24 24"
						fill="currentColor"
						aria-hidden="true"
						focusable="false">
						<path :d="icons.print" />
					</svg>
					{{ text.print }}
				</button>
			</p>
			<p
				v-if="doneHelpLine"
				class="utrecht-paragraph pq-intake-done__help"
				data-testid="intake-form-help">
				{{ doneHelpLine }}
			</p>
		</div>

		<form
			v-else-if="state === 'form'"
			class="pq-intake-form__form"
			:class="{
				'pq-intake-form__form--tasks': tasksLayout,
				'pq-intake-form__form--cards': cardsLayout,
			}"
			:data-portaliq-form="trafficFormId"
			novalidate
			@submit.prevent="onSubmit">
			<!-- A form in parts may show them as a task list beside it (board frankendesk/PtForm). -->
			<aside
				v-if="tasksLayout"
				class="pq-intake-form__aside"
				data-testid="intake-form-aside">
				<FormTaskList
					:steps="flow"
					:current="stepIndex"
					:furthest="furthestStep"
					:label="text.tasksLabel"
					:countPattern="text.tasksDone"
					:doneLabel="text.stepDone"
					:nowLabel="text.taskNow"
					:todoLabel="text.taskTodo"
					:afterLabel="text.taskAfter"
					@open="revisitStep" />
			</aside>
			<div class="pq-intake-form__main">
				<!-- An employee fills it in for a resident (REQ-RIF-005): signed in, whom for; else the way in. -->
				<DeskApplicant
					v-if="render.staff || render.settings?.staffMayFill === true"
					:staff="render.staff || null"
					:signInHref="deskSignInHref"
					:lookUp="lookUpApplicant"
					@applicant="onApplicant" />
				<!-- Unsent answers, or a code kept from an earlier visit (REQ-ICQ-005). -->
				<DraftResume
					v-if="savesDrafts"
					:conn="draftConnection"
					:route="bindingRoute"
					:signedIn="signedInForDrafts"
					@restore="onDraftRestore" />
				<!-- The form's title with "Hulp nodig?" to its right (board FormHelp). -->
				<div
					v-if="
						(render.formName && !hideFormName && !tasksLayout)
						|| showsHelpLink
					"
					class="pq-intake-form__header">
					<h2
						v-if="render.formName && !hideFormName"
						class="utrecht-heading-2 pq-intake-form__title">
						{{ render.formName }}
					</h2>
					<FormHelp
						v-if="showsHelpLink"
						class="pq-intake-form__help"
						:portalHelp="portalHelp"
						:formHelp="formHelp"
						:title="render.formName || ''" />
				</div>

				<template v-if="hasSteps">
					<FormStepLine
						v-if="lineProgress"
						:steps="flow"
						:current="stepIndex"
						:from="progressFrom"
						:label="text.progress" />
					<FormProgress
						v-else-if="!tasksLayout"
						:steps="flow"
						:current="stepIndex"
						idBase="pq-intake-progress"
						:label="text.progress"
						:shortPattern="text.stepOf"
						:showLabel="text.showSteps"
						:hideLabel="text.hideSteps"
						:doneLabel="text.stepDone"
						:currentLabel="text.stepCurrent"
						:todoLabel="text.stepTodo" />
					<p
						v-if="tasksLayout && partLine"
						class="utrecht-paragraph pq-intake-form__part"
						data-testid="intake-form-part">
						{{ partLine }}
					</p>
					<h3
						ref="stepHeading"
						class="utrecht-heading-3 pq-intake-form__step-heading"
						tabindex="-1"
						data-testid="intake-form-step-heading">
						{{ stepHeadingText }}
					</h3>
					<p v-if="currentStep.description" class="utrecht-paragraph">
						{{ currentStep.description }}
					</p>
					<div
						v-for="check in stepChecks"
						:key="check.id"
						class="pq-intake-form__check"
						:data-testid="`intake-form-check-${check.id}`">
						<p
							v-if="check.label"
							class="utrecht-paragraph pq-intake-form__check-label">
							{{ check.label }}
						</p>
						<p class="utrecht-paragraph" role="status">
							{{ check.line }}
						</p>
					</div>
				</template>

				<p
					v-if="explainOptional"
					class="utrecht-paragraph pq-intake-form__note"
					data-testid="intake-form-optional-note">
					{{ text.optionalNote }}
				</p>

				<ErrorSummary
					ref="summary"
					:entries="summary"
					idBase="pq-intake-summary"
					:heading="summaryHeading"
					:intro="text.summaryIntro"
					:titlePrefix="text.titlePrefix" />

				<ReviewList
					v-if="onReview"
					:sections="reviewSections"
					:editLabel="text.change"
					:editPattern="text.changeStep"
					:emptyLabel="text.notAnswered"
					@edit="editStep" />

				<FieldShell
					v-for="field in shownFields"
					:id="elementId(field)"
					:key="field.name"
					v-slot="{ describedBy }"
					class="pq-intake-form__field"
					:label="field.label || field.name"
					:required="field.required === true"
					:optionalLabel="text.optional"
					:help="helpOf(field)"
					:error="errors[field.name] || ''"
					:group="isDate(field) || showsRadios(field)"
					:checkbox="isTick(field)"
					:errorTestid="`intake-field-error-${field.name}`">
					<RepeatingGroup
						v-if="field.type === 'group'"
						:id="elementId(field)"
						v-model="values[field.name]"
						:field="field"
						:invalid="!!errors[field.name]"
						:testid="`intake-field-${field.name}`" />
					<output
						v-else-if="isComputedField(field)"
						:id="elementId(field)"
						class="utrecht-paragraph pq-intake-form__output"
						:data-testid="`intake-field-${field.name}`">
						{{ computedText(field) }}
					</output>
					<AddressNL
						v-else-if="field.type === 'addressNL'"
						:id="elementId(field)"
						v-model="values[field.name]"
						:houseLetter="field.houseLetter === true"
						:lookup="
							render.settings && render.settings.addressLookup === true
						"
						:base="apiBase"
						:token="sessionToken()"
						:invalid="!!errors[field.name]"
						:testid="`intake-field-${field.name}`" />
					<FamilyMembers
						v-else-if="field.type === 'familyMembers'"
						v-model="values[field.name]"
						:base="apiBase"
						:sameAddressOnly="field.sameAddressOnly !== false"
						:testid="`intake-field-${field.name}`" />
					<SignatureField
						v-else-if="field.type === 'signature'"
						v-model="values[field.name]"
						:invalid="!!errors[field.name]"
						:testid="`intake-field-${field.name}`" />
					<IntakeFileField
						v-else-if="field.type === 'file'"
						:id="elementId(field)"
						v-model="values[field.name]"
						:multiple="field.multiple === true"
						:accept="
							typeof field.accept === 'string' ? field.accept : ''
						"
						:ownLimit="helpOf(field) !== ''"
						:required="field.required === true"
						:invalid="!!errors[field.name]"
						:testid="`intake-field-${field.name}`" />
					<IntakeLocationField
						v-else-if="field.type === 'location'"
						:id="elementId(field)"
						v-model="values[field.name]"
						:lookup="
							render.settings && render.settings.addressLookup === true
						"
						:base="apiBase"
						:token="sessionToken()"
						:invalid="!!errors[field.name]"
						:testid="`intake-field-${field.name}`" />
					<EmailCodeField
						v-else-if="field.type === 'email' && field.verify === true"
						:id="elementId(field)"
						v-model="values[field.name]"
						:base="apiBase"
						:route="bindingRoute"
						:portal="portal"
						:invalid="!!errors[field.name]"
						:testid="`intake-field-${field.name}`"
						@verified="onVerified" />
					<DateInputGroup
						v-else-if="isDate(field)"
						:id="elementId(field)"
						v-model="values[field.name]"
						:required="field.required === true"
						:invalid="!!errors[field.name]"
						:testid="`intake-field-${field.name}`" />

					<!-- A choice with `display: radios` as a plain list of radio buttons under its question (board zuidwaard/PtQuote). -->
					<div
						v-else-if="showsRadios(field)"
						class="pq-radio-list"
						:data-testid="`intake-field-${field.name}`">
						<div
							v-for="(option, index) in choiceCardOptions(field)"
							:key="option.value"
							class="utrecht-form-field utrecht-form-field--radio pq-radio-list__item">
							<input
								:id="
									index === 0
										? elementId(field)
										: `${elementId(field)}-${index}`
								"
								v-model="values[field.name]"
								class="utrecht-radio-button utrecht-radio-button--html-input"
								:class="{
									'utrecht-radio-button--invalid':
										!!errors[field.name],
								}"
								type="radio"
								:name="elementId(field)"
								:value="option.value"
								:aria-required="
									field.required === true ? 'true' : undefined
								"
								:aria-invalid="
									errors[field.name] ? 'true' : undefined
								"
								:aria-describedby="describedBy"
								:data-testid="`intake-field-${field.name}-${option.value}`" />
							<label
								:for="
									index === 0
										? elementId(field)
										: `${elementId(field)}-${index}`
								"
								class="utrecht-form-label utrecht-form-label--radio">
								{{ option.label }}
							</label>
						</div>
					</div>
					<!-- One tick, its label the sentence beside the box (board zuidwaard/PtQuote). -->
					<input
						v-else-if="isTick(field)"
						:id="elementId(field)"
						v-model="values[field.name]"
						class="utrecht-checkbox utrecht-checkbox--html-input"
						:class="{
							'utrecht-checkbox--invalid': !!errors[field.name],
						}"
						type="checkbox"
						:aria-labelledby="`${elementId(field)}-label`"
						:aria-invalid="errors[field.name] ? 'true' : undefined"
						:aria-describedby="describedBy"
						:data-testid="`intake-field-${field.name}`" />
					<!-- A product's variants with their price as radio cards (board PtFormPrice, REQ-DIF-006); the server fills the options from the catalogue.
					     A choice field with `display: cards` draws its options the same way, each with its explanation (board rijkshuisstijl/PtForm). -->
					<ChoiceCards
						v-else-if="
							(field.type === 'productVariant'
								&& Array.isArray(field.options))
							|| showsChoiceCards(field)
						"
						:id="elementId(field)"
						v-model="values[field.name]"
						:options="choiceCardOptions(field)"
						:required="field.required === true"
						:invalid="!!errors[field.name]"
						:selectPlaceholder="selectPlaceholder" />
					<select
						v-else-if="
							Array.isArray(field.options) && field.options.length
						"
						:id="elementId(field)"
						v-model="values[field.name]"
						class="utrecht-select"
						:aria-required="field.required === true ? 'true' : undefined"
						:aria-invalid="errors[field.name] ? 'true' : 'false'"
						:aria-labelledby="`${elementId(field)}-label`"
						:aria-describedby="describedBy"
						:data-testid="`intake-field-${field.name}`">
						<option value="" disabled>
							{{ selectPlaceholder }}
						</option>
						<option
							v-for="option in field.options"
							:key="String(option.value ?? option)"
							:value="String(option.value ?? option)">
							{{ option.label ?? option }}
						</option>
					</select>

					<textarea
						v-else-if="field.type === 'textarea'"
						:id="elementId(field)"
						v-model="values[field.name]"
						class="utrecht-textarea"
						:aria-required="field.required === true ? 'true' : undefined"
						:aria-invalid="errors[field.name] ? 'true' : 'false'"
						:aria-labelledby="`${elementId(field)}-label`"
						:aria-describedby="describedBy"
						:data-testid="`intake-field-${field.name}`" />

					<!-- An amount in euro with the board's euro sign before the box (FormFields). -->
					<span v-else-if="isAmount(field)" class="pq-intake-form__amount">
						<span
							:id="`${elementId(field)}-currency`"
							class="pq-intake-form__currency"
							>€</span
						>
						<input
							:id="elementId(field)"
							v-model="values[field.name]"
							class="utrecht-textbox pq-intake-form__amount-input"
							type="text"
							inputmode="decimal"
							:aria-required="
								field.required === true ? 'true' : undefined
							"
							:aria-invalid="errors[field.name] ? 'true' : 'false'"
							:aria-labelledby="`${elementId(field)}-label`"
							:aria-describedby="
								[`${elementId(field)}-currency`, describedBy]
									.filter(Boolean)
									.join(' ')
							"
							:data-testid="`intake-field-${field.name}`" />
					</span>

					<template v-else>
						<input
							:id="elementId(field)"
							v-model="values[field.name]"
							class="utrecht-textbox"
							:class="`pq-intake-form__input--${inputOf(field).width}`"
							:type="inputType(field)"
							:inputmode="inputOf(field).inputmode"
							:aria-required="
								field.required === true ? 'true' : undefined
							"
							:aria-invalid="errors[field.name] ? 'true' : 'false'"
							:aria-labelledby="`${elementId(field)}-label`"
							:aria-describedby="describedBy"
							:data-testid="`intake-field-${field.name}`" />
						<PlateHelp v-if="isPlate(field)" />
					</template>
				</FieldShell>

				<!-- The step's own note under its questions, "Goed om te weten" (board zuidwaard/PtQuote). -->
				<div
					v-if="hasSteps && !onReview && currentStep.note"
					class="pq-intake-form__step-note"
					data-testid="intake-form-step-note">
					<h4 v-if="currentStep.note.title" class="utrecht-heading-4">
						{{ currentStep.note.title }}
					</h4>
					<p v-if="currentStep.note.text" class="utrecht-paragraph">
						{{ currentStep.note.text }}
					</p>
					<ul
						v-if="
							currentStep.note.items && currentStep.note.items.length
						"
						class="utrecht-unordered-list">
						<li
							v-for="item in currentStep.note.items"
							:key="item"
							class="utrecht-unordered-list__item">
							{{ item }}
						</li>
					</ul>
				</div>

				<StatementsBlock
					v-if="statementsShown"
					v-model="accepted"
					:statements="shownStatements"
					:name="applicantName"
					:hideHeading="hasSteps && !onReview"
					:errors="statementErrors" />

				<div class="pq-intake-form__buttons">
					<button
						v-if="hasSteps && stepIndex > 0"
						type="button"
						class="utrecht-button utrecht-button--secondary-action"
						data-testid="intake-form-previous"
						@click="previousStep">
						{{ text.previousStep }}
					</button>
					<button
						v-if="hasSteps && !onReview"
						type="submit"
						class="utrecht-button utrecht-button--primary-action"
						data-testid="intake-form-next">
						{{ stepButtons.next || text.nextStep }}
					</button>
					<button
						v-else
						type="submit"
						class="utrecht-button utrecht-button--primary-action"
						:disabled="submitting"
						data-testid="intake-form-submit">
						{{ submitLabel }}
					</button>
					<!-- Save and continue later, in the step navigation after "Volgende stap"; saving creates no case (REQ-ICQ-005, REQ-SMF-012). -->
					<DraftSave
						v-if="savesDrafts"
						:conn="draftConnection"
						:route="bindingRoute"
						:values="values"
						:signedIn="signedInForDrafts"
						:initialCode="draftCode" />
					<!-- A step may name its own way back out, "Terug naar het overzicht" (binding setting `stepButtons`). -->
					<a
						v-if="stepButtons.back"
						class="utrecht-link pq-intake-form__way-back"
						:href="stepButtons.back.href"
						data-testid="intake-form-way-back">
						{{ stepButtons.back.label }}
					</a>
				</div>

				<div
					v-if="fetchDown"
					class="pq-intake-form__error"
					role="alert"
					data-testid="intake-form-fetch-down">
					<p class="utrecht-paragraph">
						<strong>{{ text.fetchDownTitle }}</strong>
					</p>
					<p class="utrecht-paragraph">
						{{ text.fetchDown }}
					</p>
					<p class="utrecht-paragraph">
						{{ text.draftKept }}
					</p>
					<button
						type="button"
						class="utrecht-button utrecht-button--subtle"
						:disabled="fetching"
						data-testid="intake-form-fetch-retry"
						@click="nextStep">
						{{ text.retry }}
					</button>
					<a
						v-if="fetchDownArea"
						class="utrecht-button-link utrecht-button-link--html-a utrecht-button-link--secondary-action"
						:href="fetchDownArea.href"
						data-testid="intake-form-fetch-area">
						{{ fetchDownArea.label }}
					</a>
				</div>

				<p
					v-if="decisionDown"
					class="utrecht-paragraph pq-intake-form__error"
					role="alert"
					data-testid="intake-form-decision-down">
					{{ text.decisionDown }}
					<button
						type="button"
						class="utrecht-button utrecht-button--subtle"
						:disabled="deciding"
						data-testid="intake-form-decision-retry"
						@click="nextStep">
						{{ text.retry }}
					</button>
				</p>

				<div
					v-if="sendFailed"
					class="pq-intake-form__error"
					data-testid="intake-form-error"
					role="alert">
					<p class="utrecht-paragraph">
						{{ errorLabel || text.sendFailed }}
					</p>
					<p
						v-if="failureCode"
						class="utrecht-paragraph"
						data-testid="intake-form-error-code">
						{{ text.errorCode.split('{code}').join(failureCode) }}
					</p>
					<button
						type="button"
						class="utrecht-button utrecht-button--secondary-action"
						:disabled="submitting"
						data-testid="intake-form-send-retry"
						@click="submit">
						{{ text.retry }}
					</button>
				</div>
				<p
					v-if="formError"
					class="utrecht-paragraph pq-intake-form__error"
					data-testid="intake-form-refused"
					role="alert">
					{{ formError }}
				</p>
			</div>
			<!-- Cards beside the form, at every step (binding setting `aside`, board rijkshuisstijl/PtForm). -->
			<FormAside
				v-if="cardsLayout"
				class="pq-intake-form__cards"
				:cards="asideCardList"
				:label="text.cardsLabel" />
		</form>
	</section>
</template>

<script>
import { evaluateVisibleWhenLocal } from '@conduction/nextcloud-vue/src/utils/visibleWhen.js'
import { defineAsyncComponent } from 'vue'
import AddressNL from './forms/AddressNL.vue'
import ChoiceCards from './forms/ChoiceCards.vue'
import DateInputGroup from './forms/DateInputGroup.vue'
import DeskApplicant from './forms/DeskApplicant.vue'
import DraftResume from './forms/DraftResume.vue'
import DraftSave from './forms/DraftSave.vue'
import EmailCodeField from './forms/EmailCodeField.vue'
import ErrorSummary from './forms/ErrorSummary.vue'
import FamilyMembers from './forms/FamilyMembers.vue'
import FieldShell from './forms/FieldShell.vue'
import FormAside from './forms/FormAside.vue'
import FormIntro from './forms/FormIntro.vue'
import FormProgress from './forms/FormProgress.vue'
import FormStepLine from './forms/FormStepLine.vue'
import FormTaskList from './forms/FormTaskList.vue'
import FormUnavailable from './forms/FormUnavailable.vue'
import IntakeFileField from './forms/IntakeFileField.vue'
import IntakeLocationField from './forms/IntakeLocationField.vue'
import PlateHelp from './forms/PlateHelp.vue'
import RepeatingGroup from './forms/RepeatingGroup.vue'
import ReviewList from './forms/ReviewList.vue'
import SignatureField from './forms/SignatureField.vue'
import StatementsBlock from './forms/StatementsBlock.vue'
import { newSubmissionKey } from '../../shared/submissionKey.js'
import { adoptSessionToken, authBaseFrom } from '../lib/authApi.js'
import { resolveApiBase, runtimeConfig } from '../lib/contentApi.js'
import { restoredValues } from '../lib/formDrafts.js'
import { hasHelp, mergeHelp } from '../lib/help.js'
import {
	bindingRouteFrom,
	challengeProof,
	decideStep as decideStepOnServer,
	deskSignInUrl,
	fetchStep as fetchStepOnServer,
	initialValues,
	loadForm,
	lookUpApplicant as lookUpApplicantOnServer,
	lookUpStatus,
	payIntake,
	submitIntake,
} from '../lib/intakeApi.js'
import {
	caseAddress,
	myCasesAddress,
	overviewAddress,
} from '../lib/myCasesAddress.js'
import { addressOfRoute, routeOfLocation } from '../lib/siteAddress.js'
import { addressLine, addressProblem } from './forms/address.js'
import { calculatedValues } from './forms/calculate.js'
import {
	confirmationView,
	introView,
	missingStatements,
	momentLines,
	phoneHelpLine,
	readableDay,
} from './forms/confirmation.js'
import { inputOf, isAmount, isPlate, requiredFlags } from './forms/fieldKinds.js'
import {
	choiceCardOptions,
	explainsOptional,
	optionLabel as fieldOptionLabel,
	formWords,
	isTick,
	plainFieldErrors,
	showsChoiceCards,
	showsRadios,
	summaryEntries,
	summaryHeadingOf,
} from './forms/fields.js'
import { fileAnswer } from './forms/fileAnswer.js'
import { inLanguage } from './forms/formLanguage.js'
import { groupCountErrors, itemLines } from './forms/group.js'
import { ICON_PATHS, statusTone } from './forms/icons.js'
import { identityWords, yiviAttributeName } from './forms/identityWords.js'
import { asideCards, linkAddress, statementsHere } from './forms/linkedText.js'
import { locationAnswer } from './forms/locationAnswer.js'
import { feeAmount, paymentView, returnedReference } from './forms/payment.js'
import stepFlow from './forms/stepFlow.js'
import { landingStep, stepHeading } from './forms/steps.js'
import { numbersLine, taskList } from './forms/taskList.js'

// The start link of an external form is a button link.
import '@utrecht/button-link-css/dist/index.css'

/**
 * The form a catalogue entry starts, rendered on a portal page
 * (portal-intake-form-as-an-object, REQ-PIFO-003, -005, -006).
 *
 * The binding route comes from the catalogue link (the trailing segment the
 * host hands the page as `routeParam`) or from the author, who may pin one
 * form to its own page with `route`. The form is fetched with the visitor's
 * bearer when they are signed in, so their own details arrive prefilled; an
 * anonymous visitor gets no prefill. A valid submission answers with a
 * reference at once, before the case exists.
 *
 * The fields follow the NL Design System form guidance (site-multi-step-forms
 * REQ-SMF-001 to 003): "(niet verplicht)" on optional fields and
 * `aria-required` on required ones, a date as day, month and year, and an
 * error summary above the fields whose heading takes focus. The client
 * checks only empty required fields and impossible dates; the server's
 * refusal per field lands in the same summary.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
 */
/**
 * The connection the intake calls use: the api base, the portal and the
 * visitor's bearer as it stands now.
 *
 * @param {string} portal The portal slug, or ''.
 * @return {{base: string, portal: string, token: string}} The connection.
 */
function intakeConnection(portal) {
	return {
		base: authBaseFrom(resolveApiBase()),
		portal,
		token: adoptSessionToken(),
	}
}

/**
 * A calculated field's value as the answer holds it: the value as text, or
 * '' when the calculation gave none.
 *
 * @param {Record<string, number|string>} now The calculated values.
 * @param {string} name The field's name.
 * @return {string} The answer.
 */
function calculatedAnswer(now, name) {
	if (!Object.hasOwn(now, name)) {
		return ''
	}
	return String(now[name])
}

/**
 * An e-mail address as the verified-address map keys it: trimmed and in
 * lower case.
 *
 * @param {string|null|undefined} address The address as typed, or nothing.
 * @return {string} The key, or ''.
 */
function addressKey(address) {
	return String(address ?? '')
		.trim()
		.toLowerCase()
}

/**
 * The verified addresses without one that changed after it was verified.
 *
 * @param {Record<string, string>} verified The proof per address key.
 * @param {string} address The address key to drop.
 * @return {Record<string, string>} A new map without it.
 */
function withoutAddress(verified, address) {
	const rest = { ...verified }
	delete rest[address]
	return rest
}

/**
 * One server message as text: a list of messages joined, anything that is
 * not text left out.
 *
 * @param {string|Array<string|object>|object} message The server's message for one field.
 * @return {string} The text, or ''.
 */
function messageText(message) {
	if (Array.isArray(message)) {
		return message.filter((m) => typeof m === 'string').join(' ')
	}
	return typeof message === 'string' ? message : ''
}

/** A date as the date field stores it: `YYYY-MM-DD`. */
const ISO_DAY = /^\d{4}-\d{2}-\d{2}$/

/**
 * The review's answer for the field types that do not hold plain text, by
 * type: each takes the field and its answer.
 */
/**
 * The block's own labels in Dutch and English; a label prop's default is the
 * one for the page's language, and a host that passes the prop keeps its own
 * words (a published form reads in the page's language).
 */
const BLOCK_LABELS = {
	nl: {
		submitLabel: 'Versturen',
		loadingLabel: 'Formulier laden…',
		notFoundLabel:
			'Dit formulier bestaat niet (meer). Kies een aanvraag uit de lijst.',
		noFormLabel:
			'Dit formulier is nu niet beschikbaar. Probeer het later opnieuw.',
		signInLabel:
			'Voor dit formulier moet u eerst inloggen. Log in en open het formulier opnieuw.',
		externalLabel: 'U vult dit formulier in op de website van',
		startLabel: 'Naar het formulier',
		doneLabel: 'Bedankt, wij hebben uw aanvraag ontvangen.',
		referenceLabel: 'Uw kenmerk:',
		keepReferenceLabel:
			'Bewaar dit kenmerk. Hiermee kunt u later zien hoe het met uw aanvraag staat.',
		selectPlaceholder: 'Maak een keuze',
	},
	en: {
		submitLabel: 'Send',
		loadingLabel: 'Loading the form…',
		notFoundLabel:
			'This form does not exist (any more). Choose a request from the list.',
		noFormLabel: 'This form is not available right now. Please try again later.',
		signInLabel:
			'You need to log in for this form. Log in and open the form again.',
		externalLabel: 'You fill in this form on the website of',
		startLabel: 'To the form',
		doneLabel: 'Thank you, we have received your request.',
		referenceLabel: 'Your reference:',
		keepReferenceLabel:
			'Keep this reference. With it you can see later how your request is doing.',
		selectPlaceholder: 'Choose one',
	},
}

/**
 * One of the block's own labels in the page's language.
 *
 * @param {string} name The label's prop name.
 * @return {string} The words.
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-published-form-reads-in-the-pages-language
 */
function blockLabel(name) {
	const lang = String(globalThis.document?.documentElement?.lang || '')
	return (/^en(?:-|$)/i.test(lang) ? BLOCK_LABELS.en : BLOCK_LABELS.nl)[name]
}

const TYPED_ANSWERS = {
	signature: (field, value) => signatureAnswer(value),
	file: (field, value) => fileAnswer(value),
	location: (field, value) => locationAnswer(value),
	addressNL: (field, value) => addressLine(value),
	familyMembers: (field, value) => (value || []).length + '',
	group: groupAnswer,
	checkbox: (field, value) => tickAnswer(value),
}

/**
 * A tick as the review shows it: "Ja" when ticked, else ''.
 *
 * @param {boolean} value Whether the box is ticked.
 * @return {string} The text.
 */
function tickAnswer(value) {
	return value === true
		? identityWords(globalThis.document?.documentElement?.lang).ticked
		: ''
}

/**
 * A signature as the review shows it: that one was set, or ''.
 *
 * @param {string} value The signature, or ''.
 * @return {string} The text.
 */
function signatureAnswer(value) {
	if (!value) {
		return ''
	}
	return identityWords(document.documentElement?.lang).signatureSet
}

/**
 * A repeating group as the review shows it: each item's lines on one line,
 * the items separated by semicolons.
 *
 * @param {object} field The group field.
 * @param {Array<object>} items The group's items, or nothing.
 * @return {string} The text.
 */
function groupAnswer(field, items) {
	return (items || [])
		.map((item) => {
			const lines = itemLines(field, item)
			return [lines.first, lines.rest].filter(Boolean).join(', ')
		})
		.join('; ')
}

/**
 * The option of a choice field the answer picks, if any.
 *
 * @param {object} field The field.
 * @param {string} value The answer as text.
 * @return {object|string|undefined} The option, or undefined.
 */
function chosenOption(field, value) {
	return (Array.isArray(field.options) ? field.options : []).find(
		(entry) => String(entry?.value ?? entry) === value,
	)
}

/**
 * What the review shows for a chosen option: an option object's label, a
 * plain option's words from the field's `optionLabels`, else the option.
 *
 * @param {object} field The field.
 * @param {object|string} option The option.
 * @return {string} The text.
 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-select-field-shows-words-for-its-stored-values
 */
function chosenOptionLabel(field, option) {
	if (option !== null && typeof option === 'object') {
		return String(option.label ?? option.value ?? '')
	}
	return fieldOptionLabel(field, String(option))
}

/**
 * A `YYYY-MM-DD` date written in Dutch: `4 maart 2026`.
 *
 * @param {string} value The date.
 * @return {string} The written date.
 */
function dutchDay(value) {
	const [year, month, day] = value.split('-').map(Number)
	return new Intl.DateTimeFormat('nl', {
		day: 'numeric',
		month: 'long',
		year: 'numeric',
	}).format(new Date(year, month - 1, day))
}

/**
 * The plain check of one field: what `plainFieldErrors` reads of it.
 *
 * @param {object} field The field.
 * @return {{name: string, label: string, required: boolean, date: boolean, format: string}} The check.
 */
function plainCheck(field) {
	return {
		name: field.name,
		label: field.label || field.name,
		required: field.required === true,
		date: field.type === 'date',
		format: typeof field.format === 'string' ? field.format : '',
	}
}

export default {
	name: 'IntakeFormBlock',

	components: {
		AddressNL,
		ChoiceCards,
		DateInputGroup,
		FamilyMembers,
		FormAside,
		FormIntro,
		FormStepLine,
		StatementsBlock,
		ErrorSummary,
		FieldShell,
		FormProgress,
		FormTaskList,
		FormUnavailable,
		PlateHelp,
		RepeatingGroup,
		ReviewList,
		SignatureField,
		IntakeFileField,
		IntakeLocationField,
		EmailCodeField,
		DeskApplicant,
		DraftResume,
		DraftSave,
		FormHelp: defineAsyncComponent(() => import('./FormHelp.vue')),
	},

	mixins: [stepFlow],

	inject: {
		siteAccountLabel: { default: () => () => '' },
		siteHref: { default: () => (route) => route },
	},

	props: {
		/** The portal's help details; "Hulp nodig?" shows when there are any. Supplied by the host. */
		portalHelp: {
			type: Object,
			default: null,
		},

		/** This form's own help details; each key overrides the portal's. */
		formHelp: {
			type: Object,
			default: null,
		},

		/** The serving portal's slug. Supplied by the host, never authored. */
		portal: {
			type: String,
			default: '',
		},

		/** The trailing route segment the host hands the page. Host supplied. */
		routeParam: {
			type: String,
			default: '',
		},

		/** A binding route to pin this block to, instead of the catalogue link. */
		route: {
			type: String,
			default: '',
		},

		/** Leave out the form's own name as the heading. */
		hideFormName: {
			type: Boolean,
			default: false,
		},

		/** The submit button's label. */
		submitLabel: {
			type: String,
			default: () => blockLabel('submitLabel'),
		},

		/** Shown while the form loads. */
		loadingLabel: {
			type: String,
			default: () => blockLabel('loadingLabel'),
		},

		/** Shown when no form is bound to the route. */
		notFoundLabel: {
			type: String,
			default: () => blockLabel('notFoundLabel'),
		},

		/** Shown when the binding resolves to no published form. */
		noFormLabel: {
			type: String,
			default: () => blockLabel('noFormLabel'),
		},

		/** Shown when the form asks for a sign-in the visitor does not have. */
		signInLabel: {
			type: String,
			default: () => blockLabel('signInLabel'),
		},

		/** Shown before the destination of an externally hosted form. */
		externalLabel: {
			type: String,
			default: () => blockLabel('externalLabel'),
		},

		/** The button to an externally hosted form. */
		startLabel: {
			type: String,
			default: () => blockLabel('startLabel'),
		},

		/** Shown after sending when the form carries no confirmation of its own. */
		doneLabel: {
			type: String,
			default: () => blockLabel('doneLabel'),
		},

		/** Shown before the reference. */
		referenceLabel: {
			type: String,
			default: () => blockLabel('referenceLabel'),
		},

		/** Shown after the reference. */
		keepReferenceLabel: {
			type: String,
			default: () => blockLabel('keepReferenceLabel'),
		},

		/** Shown when sending failed; empty uses the form's own words (REQ-FGV-003). */
		errorLabel: {
			type: String,
			default: '',
		},

		/** The first, empty choice of a list. */
		selectPlaceholder: {
			type: String,
			default: () => blockLabel('selectPlaceholder'),
		},

		/**
		 * A form to draw in place of loading one, shaped as the intake form
		 * endpoint's `render` (`{formName, fields}`). A gallery miniature hands
		 * one in: nothing is read, saved or sent.
		 */
		sampleRender: {
			type: Object,
			default: null,
		},
	},

	data() {
		return {
			state: 'loading',
			render: {},
			values: {},
			// The code of a run this visit saved or resumed; never stored (REQ-ICQ-005).
			draftCode: '',
			errors: {},
			submitting: false,
			/** The check line each fetch of a step answered, by fetch id (data-lookups-and-checks-in-forms T05). */
			fetchedChecks: {},
			sendFailed: false,
			failureCode: '',
			submissionKey: '',
			/** The destination's refusal that names no field of this form (decision 179). */
			formError: '',
			/** When the request arrived, its term starts and a decision is due, as the destination answered. */
			moments: {},
			reference: '',
			confirmationText: '',
			accepted: [],
			verifiedEmails: {},
			/** The applicant a desk employee fills the form in for, `{kind, value}`; null otherwise. */
			onBehalf: null,
			statementErrors: {},
			confirmation: null,
			/** The case the submission became, `{app, collection, id}`, as the server named it; else null. */
			caseLink: null,
			mailedTo: '',
			/** "Wacht op mede-ondertekening door …" for a request that waits for its co-signer, else ''. */
			waiting: '',
			payment: null,
			paying: false,
			payFailed: false,
		}
	},

	computed: {
		/**
		 * Whether the form offers "Save and continue later": its binding names
		 * a journey, and no employee fills it in for someone else.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		savesDrafts() {
			return this.render?.settings?.savesDrafts === true && !this.render?.staff
		},

		/**
		 * Whether the resident's own session keeps the draft (no code).
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		signedInForDrafts() {
			return Boolean(adoptSessionToken())
		},

		/**
		 * The connection the draft routes use.
		 *
		 * @return {object}
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 */
		draftConnection() {
			return intakeConnection(this.portal)
		},

		/**
		 * The id the traffic client reports this form under (portal-traffic-outcomes:
		 * form starts, submits, abandons and the field people leave on). Without it
		 * the form has no id, name or action, so its use is never counted.
		 *
		 * @return {string} The served form's id, else the binding's route, else `intake`.
		 */
		trafficFormId() {
			return String(this.render?.formId || this.bindingRoute || 'intake')
		},

		/**
		 * @return {Record<string, string>} The signature, e-mail, desk and Yivi words in the page language.
		 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
		 */
		identity() {
			return identityWords(
				typeof document !== 'undefined'
					? document.documentElement?.lang
					: '',
			)
		},

		/**
		 * @return {string[]} The Yivi attributes the form asks for (REQ-RIF-004).
		 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T05
		 */
		yiviAttributes() {
			const asked = this.render?.yiviAttributes
			return Array.isArray(asked)
				? asked.filter((id) => typeof id === 'string' && id !== '')
				: []
		},

		/**
		 * @return {string} Where "Inloggen met werkaccount" starts, back to this page.
		 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
		 */
		deskSignInHref() {
			const here =
				typeof window !== 'undefined' && window.location
					? window.location.pathname + window.location.search
					: ''
			return deskSignInUrl(authBaseFrom(resolveApiBase()), {
				portal: this.portal,
				route: this.bindingRoute,
				returnTo: here,
			})
		},

		/**
		 * @return {boolean} Whether the portal or the form has help details to offer.
		 * @spec openspec/changes/archive/2026-11-25-help-texts-and-form-help/specs/site-help-texts/spec.md#requirement-a-form-offers-help-without-losing-the-answers-req-htf-001
		 */
		offersHelp() {
			return hasHelp(mergeHelp(this.portalHelp, this.formHelp))
		},

		/**
		 * The help phone: the form's own, else the portal's.
		 *
		 * @return {string} The phone number, or ''.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		helpPhone() {
			return mergeHelp(this.portalHelp, this.formHelp).phone || ''
		},

		/**
		 * "Een vraag over uw verzoek? ..." under the actions, as board
		 * WooRequestSent draws it; "of stuur een bericht via Mijn zaken" only
		 * for a resident who has Mijn zaken. Left out without a help phone.
		 *
		 * @return {string} The sentence, or ''.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		doneHelpLine() {
			const words = this.myCasesHref
				? this.text.doneHelp
				: this.text.doneHelpCall
			return phoneHelpLine(words, this.helpPhone)
		},

		/**
		 * The values of the calculated fields, worked out from the answers so far.
		 * For display only: the server works them out again on submit.
		 *
		 * @return {Record<string, number|string>} The value per calculated field.
		 *
		 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t04
		 */
		calculated() {
			return calculatedValues(this.fields, this.values)
		},

		/**
		 * The fee in words, from the form's render or the sign-in refusal.
		 *
		 * @return {string} "€ 45,00", or '' for a free request.
		 *
		 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t06
		 */
		feeAmountText() {
			return feeAmount(
				this.render.fee,
				typeof document === 'undefined'
					? 'nl'
					: document.documentElement?.lang,
			)
		},

		/**
		 * What the page says about the payment.
		 *
		 * @return {object|null} `{key, again}`.
		 *
		 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t06
		 */
		paymentWords() {
			return paymentView(this.payment)
		},

		/**
		 * Whether "Pay now" shows: a fee, and no payment that went through.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t06
		 */
		/**
		 * The board's icon paths, for the template.
		 *
		 * @return {object} The paths by name.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		icons() {
			return ICON_PATHS
		},

		/**
		 * Whether the confirmation has a status line to show (co-signing, a
		 * fee, a payment), so "Status van uw aanvraag" shows only then, as
		 * board WooRequestSent says ("Deze regels ziet u alleen als ze
		 * voor uw aanvraag gelden.").
		 *
		 * @return {boolean}
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		hasStatusLines() {
			return Boolean(
				this.waiting
				|| this.feeAmountText
				|| this.paymentWords
				|| this.payFailed
				|| this.canPay,
			)
		},

		/**
		 * The icon and colour of the payment's status line.
		 *
		 * @return {'done'|'waiting'|'alert'}
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		paymentTone() {
			return statusTone(this.paymentWords?.key || '')
		},

		/**
		 * The mail sentence around the address, so the address is drawn bold.
		 *
		 * @return {string[]} The words before and after the address.
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t08
		 */
		mailedWords() {
			const [before = '', ...after] = String(this.text.mailedTo || '').split(
				'{email}',
			)
			return [before, after.join(this.mailedTo)]
		},

		canPay() {
			return (
				this.feeAmountText !== ''
				&& this.reference !== ''
				&& (this.paymentWords === null || this.paymentWords.again === true)
			)
		},

		/**
		 * The statements show on the review step, or at the end of a one-page form.
		 *
		 * @return {boolean}
		 *
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t03
		 */
		statementsShown() {
			return this.shownStatements.length > 0
		},

		/**
		 * The statements on this screen: those the binding puts on the current
		 * step, else (on the review or a one-page form) the rest.
		 *
		 * @return {Array<object>} The statements.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		shownStatements() {
			const onAStep = this.hasSteps && !this.onReview
			return statementsHere(
				this.render.statements,
				onAStep ? String(this.currentStep?.id ?? '') : null,
				this.hasSteps ? this.flow.map((step) => String(step.id ?? '')) : [],
			)
		},

		/**
		 * The signed-in applicant's name, for "Ik dien het verzoek in als {name}".
		 *
		 * @return {string} The name, or ''.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		applicantName() {
			return String(this.render.applicantName || '').trim()
		},

		/**
		 * The cards beside the form (binding setting `aside`).
		 *
		 * @return {Array<object>} The cleaned cards.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		asideCardList() {
			return asideCards(this.render?.settings?.aside)
		},

		/**
		 * The form stands in a card with cards beside it; the task list keeps its own layout.
		 *
		 * @return {boolean} Whether it does.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		cardsLayout() {
			return !this.tasksLayout && this.asideCardList.length > 0
		},

		/**
		 * The parts on one numbered line (binding setting `progress: line`).
		 *
		 * @return {boolean} Whether they are.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		lineProgress() {
			return this.hasSteps && this.render?.settings?.progress === 'line'
		},

		/**
		 * The first part's number on the line: 0 when the binding says so, else 1.
		 *
		 * @return {number} 0 or 1.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		progressFrom() {
			return this.render?.settings?.progressFrom === 0 ? 0 : 1
		},

		/**
		 * The current step's own button words: `next` for "Volgende stap" and a
		 * `back` link out of the form (binding setting `stepButtons`).
		 *
		 * @return {{next?: string, back?: {label: string, href: string}}} The words.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		stepButtons() {
			if (!this.hasSteps || this.onReview) {
				return {}
			}
			const own =
				this.render?.settings?.stepButtons?.[
					String(this.currentStep?.id ?? '')
				]
			if (!own || typeof own !== 'object') {
				return {}
			}
			const out = {}
			if (typeof own.next === 'string' && own.next.trim() !== '') {
				out.next = own.next.trim()
			}
			const back = own.back
			if (
				back
				&& typeof back === 'object'
				&& String(back.label || '').trim() !== ''
				&& /^(\/|https?:\/\/|\?|#)/u.test(String(back.href || ''))
			) {
				out.back = {
					label: String(back.label).trim(),
					href: linkAddress(String(back.href), (route) =>
						addressOfRoute(
							route,
							globalThis.location?.href ?? '',
							runtimeConfig(),
						).toString(),
					),
				}
			}
			return out
		},

		/**
		 * "Hulp nodig?" at the form's title, unless the binding turns it off
		 * because a card beside the form already offers help.
		 *
		 * @return {boolean} Whether it shows.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		showsHelpLink() {
			return this.offersHelp && this.render?.settings?.helpLink !== false
		},

		/**
		 * What the confirmation page says.
		 *
		 * @return {object} `{title, body, next}`.
		 *
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t04
		 */
		confirmationPage() {
			return confirmationView(
				this.confirmation,
				this.confirmationText,
				{
					reference: this.reference,
					deadline: readableDay(this.moments.deadline),
				},
				this.doneLabel,
			)
		},

		/** The portal api base the address lookup asks. */
		/**
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t01
		 */
		apiBase() {
			return authBaseFrom(resolveApiBase())
		},

		/**
		 * The binding route this block renders: the author's, else the link's.
		 *
		 * @return {string} The binding route, or ''.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
		 */
		bindingRoute() {
			return bindingRouteFrom(this.routeParam, this.route)
		},

		/**
		 * The rendered fields that carry a name.
		 *
		 * @return {Array<object>} The fields.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
		 */
		fields() {
			return (
				Array.isArray(this.render.fields) ? this.render.fields : []
			).filter((field) => field && field.name)
		},

		/**
		 * The fields on screen: the step's, or every field of a one-page form.
		 *
		 * @return {Array<object>} The fields.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
		 */
		shownFields() {
			const shown = this.fields.filter((field) =>
				this.isShownField(field.name),
			)
			if (!this.hasSteps) {
				return shown
			}
			if (this.onReview) {
				return []
			}
			return shown.filter((field) =>
				this.currentStep.fields.includes(field.name),
			)
		},

		/**
		 * The steps the form render carries.
		 *
		 * @return {Array<object>|undefined} The steps.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
		 */
		rawSteps() {
			return this.render.steps
		},

		/**
		 * The fields a step's fetch fills: shown read-only, filled by the server.
		 *
		 * @return {Array<string>} The field names.
		 *
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t05
		 */
		fetchedFields() {
			return this.flow.flatMap((step) =>
				(step.fetch || []).flatMap((fetch) => fetch.fields),
			)
		},

		/**
		 * The check lines of the step on screen that a fetch answered.
		 *
		 * @return {Array<{id: string, label: string, line: string}>} The lines.
		 *
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t05
		 */
		stepChecks() {
			const fetches = (this.currentStep && this.currentStep.fetch) || []
			return fetches
				.filter((fetch) => (this.fetchedChecks[fetch.id] || '') !== '')
				.map((fetch) => ({
					id: fetch.id,
					label: fetch.checkLabel,
					line: this.fetchedChecks[fetch.id],
				}))
		},

		/**
		 * The titles of the loose step and of an undeclared review.
		 *
		 * @return {{other: string, review: string}} The titles.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-form-with-steps-must-end-with-a-review-and-a-confirmation-req-smf-011
		 */
		stepTitles() {
			return {
				other: this.text.otherQuestions,
				review: this.text.checkAndSend,
			}
		},

		/**
		 * "Stap 2 van 4: periode en documenten".
		 *
		 * @return {string} The heading.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
		 */
		stepHeadingText() {
			if (this.tasksLayout || this.lineProgress) {
				return this.currentStep.title
			}
			return stepHeading(
				this.text.stepHeading,
				this.stepIndex + 1,
				this.flow.length,
				this.currentStep.title,
			)
		},

		/**
		 * The form shows its parts as a task list beside it (binding
		 * setting `progress: tasks`, board frankendesk/PtForm).
		 *
		 * @return {boolean} Whether it does.
		 *
		 * @spec openspec/changes/archive/2026-12-05-form-task-list/specs/portal-intake-form/spec.md#requirement-a-form-in-parts-may-show-its-parts-as-a-task-list-beside-the-form
		 */
		tasksLayout() {
			return this.hasSteps && this.render?.settings?.progress === 'tasks'
		},

		/**
		 * "Onderdeel 3 van 4" above a part in the task-list layout; none on the review.
		 *
		 * @return {string} The line, or ''.
		 *
		 * @spec openspec/changes/archive/2026-12-05-form-task-list/specs/portal-intake-form/spec.md#requirement-a-form-in-parts-may-show-its-parts-as-a-task-list-beside-the-form
		 */
		partLine() {
			const list = taskList(this.flow, this.stepIndex, this.furthestStep)
			const task = list.tasks[this.stepIndex]
			if (!task || task.number === null) {
				return ''
			}
			return numbersLine(this.text.partOf, task.number, list.total)
		},

		/**
		 * The review: each answer under its question, per step.
		 *
		 * @return {Array<object>} The sections.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-form-with-steps-must-end-with-a-review-and-a-confirmation-req-smf-011
		 */
		reviewSections() {
			const byName = Object.fromEntries(
				this.fields.map((field) => [field.name, field]),
			)
			return this.flow
				.map((step, index) => ({
					index,
					title: step.title,
					rows: step.fields
						.filter((name) => byName[name] && this.isShownField(name))
						.map((name) => ({
							field: name,
							label: byName[name].label || name,
							value: this.answerText(byName[name]),
						})),
				}))
				.filter((section) => section.rows.length > 0)
		},

		/**
		 * The layer's Dutch words.
		 *
		 * @return {object} The words.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-site-form-must-mark-the-fields-that-are-not-required-req-smf-001
		 */
		text() {
			return formWords(globalThis.document?.documentElement?.lang)
		},

		/**
		 * "Naar Mijn Zuiddrecht" under a fetch that is down (FormNotAvailable,
		 * situation 4): the own area's name and address, or null when the
		 * portal has no own area.
		 *
		 * @return {{label: string, href: string}|null} The link, or null.
		 *
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
		 */
		fetchDownArea() {
			const area = String(this.siteAccountLabel() || '').trim()
			return area === ''
				? null
				: {
						label: this.text.toArea.replace('{area}', area),
						href: this.siteHref('/mijn'),
					}
		},

		/**
		 * "Naar mijn zaken" for a signed-in resident: the address of the own
		 * area's cases, or '' without a session (a guest has no cases page).
		 *
		 * @return {string} The address, or ''.
		 *
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-and-mail-follow-the-forms-settings-req-fci-003
		 */
		myCasesHref() {
			return adoptSessionToken() ? myCasesAddress() : ''
		},

		/**
		 * "Naar uw zaak": Mijn zaken opening the case the submission became,
		 * for a signed-in resident whose own collections hold it; else ''.
		 *
		 * @return {string} The address.
		 *
		 * @spec openspec/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-opens-the-case-the-submission-became-req-fci-004
		 */
		caseHref() {
			return this.myCasesHref
				? caseAddress(this.myCasesHref, this.caseLink)
				: ''
		},

		/**
		 * "Naar het overzicht": the resident's own area.
		 *
		 * @return {string} The address.
		 *
		 * @spec openspec/specs/portal-form-statements/spec.md#requirement-the-confirmation-page-opens-the-case-the-submission-became-req-fci-004
		 */
		overviewHref() {
			return overviewAddress()
		},

		/**
		 * The lines under the case number: received, term start, deadline.
		 *
		 * @return {string[]} The lines.
		 *
		 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#2.4
		 */
		confirmationMoments() {
			return momentLines(this.moments, this.text)
		},

		/**
		 * Whether the form explains "(niet verplicht)": only when it mixes
		 * required and optional fields.
		 *
		 * @return {boolean} True to show the sentence.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-site-form-must-mark-the-fields-that-are-not-required-req-smf-001
		 */
		explainOptional() {
			return (
				!this.onReview && explainsOptional(requiredFlags(this.shownFields))
			)
		},

		/**
		 * @return {string} The error summary's heading: errors counted on a step, "Er ontbreekt nog iets" on sending.
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
		 */
		summaryHeading() {
			return summaryHeadingOf(
				{
					count: this.summary.length,
					step: this.hasSteps && !this.onReview,
				},
				this.text,
			)
		},

		/**
		 * The error summary's lines: client and server errors, in field order.
		 *
		 * @return {Array<{field: string, target: string, message: string}>} The lines.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
		 */
		summary() {
			return summaryEntries(
				this.fields.map((field) => field.name),
				this.errors,
				(name) => this.elementId({ name }),
			)
		},
	},

	watch: {
		/**
		 * Keep the calculated fields' values in step with the answers, so the
		 * review shows them.
		 *
		 * @param {Record<string, number|string>} now The calculated values.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t04
		 */
		calculated(now) {
			for (const field of this.fields) {
				if (field.calculate) {
					this.values[field.name] = calculatedAnswer(now, field.name)
				}
			}
		},

		/**
		 * Load the other form when the catalogue link changes under the page.
		 *
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
		 */
		bindingRoute() {
			this.load()
		},
	},

	mounted() {
		this.load()
	},

	methods: {
		/**
		 * Put saved answers back into the form, and keep the code they came with.
		 * A form with steps opens on the first step with a missing required
		 * answer, or on the review when none is missing.
		 *
		 * @param {{answers: object, code: string}} restored The saved answers and the code.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-save-and-resume-must-sit-in-the-step-navigation-req-smf-012
		 */
		onDraftRestore({ answers, code }) {
			this.values = restoredValues(this.values, answers)
			if (code) {
				this.draftCode = code
			}
			if (!this.hasSteps) {
				return
			}
			this.errors = {}
			this.backToReview = false
			this.openStep(
				landingStep(
					this.flow,
					(names) => this.checkFields(names),
					(name) => this.isShownField(name),
				),
			)
		},

		/**
		 * The resident's bearer as it stands now, for the calls a field makes
		 * itself (the address lookup); '' without a session.
		 *
		 * @return {string} The bearer, or ''.
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t01
		 */
		sessionToken() {
			return adoptSessionToken() || ''
		},

		yiviAttributeName,

		/**
		 * Look up the applicant the employee named.
		 *
		 * @param {string} kind `bsn`, `kvk` or `named`.
		 * @param {string} value The number or the name.
		 * @return {Promise<object>} The lookup's outcome.
		 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
		 */
		lookUpApplicant(kind, value) {
			return lookUpApplicantOnServer(intakeConnection(this.portal), {
				route: this.bindingRoute,
				kind,
				value,
			})
		},

		/**
		 * The employee chose an applicant: remember them for the submit and
		 * fill the fields the registers answered, never over what was typed.
		 *
		 * @param {{applicant: object|null, prefill: object}} chosen The applicant and the prefill.
		 * @return {void}
		 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T06
		 */
		onApplicant({ applicant, prefill }) {
			this.onBehalf = applicant
			for (const [name, value] of Object.entries(prefill || {})) {
				if (
					Object.hasOwn(this.values, name)
					&& (this.values[name] === '' || this.values[name] === undefined)
				) {
					this.values[name] = String(value)
				}
			}
		},

		/**
		 * Load the form the binding route resolves to right now.
		 *
		 * @return {Promise<void>} Resolves when loaded.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-applicant-block-is-prefilled-from-the-signed-in-identity-only-req-pifo-003
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-picker-miniature-draws-sample-content-never-an-error-or-an-empty-state
		 */
		async load() {
			this.state = 'loading'
			this.reference = ''
			this.errors = {}
			this.sendFailed = false
			if (this.sampleRender) {
				this.render = this.sampleRender
				this.values = initialValues(this.render.fields, this.render.prefill)
				this.state = 'form'
				return
			}
			if (this.bindingRoute === '') {
				this.state = 'notFound'
				return
			}

			try {
				const view = await loadForm(
					intakeConnection(this.portal),
					this.bindingRoute,
				)
				// The form's own words in the page's language, where it carries them.
				this.render = inLanguage(
					view.render,
					globalThis.document?.documentElement?.lang,
				)
				this.values = initialValues(this.render.fields, this.render.prefill)
				this.state =
					view.state === 'form' && introView(view.render.settings?.intro)
						? 'intro'
						: view.state
				await this.showReturnedPayment()
			} catch {
				this.state = 'notFound'
			}
		},

		/**
		 * Send the answers and show the reference.
		 *
		 * @return {Promise<void>} Resolves when answered.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
		 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
		 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-picker-miniature-draws-sample-content-never-an-error-or-an-empty-state
		 */
		async submit() {
			if (this.sampleRender) {
				return
			}
			this.sendFailed = false
			this.failureCode = ''
			this.formError = ''
			if (this.blockedBeforeSend()) {
				return
			}

			this.submitting = true
			try {
				const outcome = await submitIntake(intakeConnection(this.portal), {
					route: this.bindingRoute,
					answers: this.values,
					statements: this.accepted,
					onBehalf: this.onBehalf,
					proof: await challengeProof(this.render.challenge),
					idempotencyKey: this.keyOfThisSubmission(),
					verifiedEmails: this.verifiedEmails,
				})
				this.takeOutcome(outcome)
			} catch (failure) {
				this.sendFailed = true
				this.failureCode =
					typeof failure?.code === 'string' ? failure.code : ''
			} finally {
				this.submitting = false
			}
		},

		/**
		 * Check the answers, the desk choice and the statements before sending.
		 *
		 * @return {boolean} True when something is wrong and nothing may be sent.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
		 */
		blockedBeforeSend() {
			const wrong = this.checkFields(
				this.fields
					.filter((field) => this.isShownField(field.name))
					.map((field) => field.name),
			)
			if (Object.keys(wrong).length > 0) {
				this.showErrors(wrong)
				return true
			}
			this.errors = {}
			if (this.render.staff && !this.onBehalf) {
				this.formError = this.identity.deskChooseFirst
				return true
			}
			const missing = missingStatements(this.render.statements, this.accepted)
			this.statementErrors = Object.fromEntries(
				missing.map((key) => [key, this.text.statementRequired]),
			)
			return missing.length > 0
		},

		/**
		 * Show what the server answered: unavailable, refused with errors, or done.
		 *
		 * @param {object} outcome The answer of the intake endpoint.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
		 */
		takeOutcome(outcome) {
			if (outcome.unavailable) {
				this.render = {
					...this.render,
					unavailable: outcome.unavailable,
				}
				this.state = 'unavailable'
				return
			}
			if (outcome.reference === '') {
				this.showRefusal(outcome.errors || {})
				return
			}
			this.showDone(outcome)
		},

		/**
		 * Show the errors of a refused send, form-level, per statement and per field.
		 *
		 * @param {object} errors The errors by field name, `_form` for the form.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
		 */
		showRefusal(errors) {
			const { _form: formLevel, ...fieldErrors } = errors
			this.formError = String(formLevel || '')
			const messages = this.messagesOf(fieldErrors)
			this.statementErrors = {}
			for (const key of Object.keys(messages)) {
				if (key.startsWith('statement-')) {
					this.statementErrors[key.slice(10)] = messages[key]
					delete messages[key]
				}
			}
			this.showErrors(messages)
		},

		/**
		 * Show the reference and the confirmation of a created case.
		 *
		 * @param {object} outcome The answer of the intake endpoint.
		 * @return {void}
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
		 */
		showDone(outcome) {
			this.reference = outcome.reference
			this.submissionKey = ''
			// The form's confirmation in the page's language wins over the server's (Dutch) one.
			const settings = this.render.translations ? this.render.settings : null
			this.confirmationText = settings?.confirmationText
				? settings.confirmationText
				: outcome.confirmationText
			this.confirmation = settings?.confirmation
				? settings.confirmation
				: outcome.confirmation
			this.mailedTo = outcome.mailedTo
			this.caseLink = outcome.caseLink || null
			this.waiting = outcome.waiting || ''
			this.moments = outcome.moments || {}
			this.state = 'done'
			this.$nextTick(() => {
				if (this.$refs.doneHeading) {
					this.$refs.doneHeading.focus()
				}
			})
		},

		/**
		 * The key of this filled-in form: made on the first send and kept for
		 * every retry, so a retry after an answer that got lost creates no
		 * second case. A sent form starts a new key.
		 *
		 * @return {string} The key.
		 *
		 * @spec openspec/changes/archive/2026-11-29-form-governance-availability-retention-and-routing/specs/portal-form-governance/spec.md#requirement-a-failed-submit-is-reported-and-can-be-sent-again-req-fgv-003
		 */
		keyOfThisSubmission() {
			if (this.submissionKey === '') {
				this.submissionKey = newSubmissionKey()
			}
			return this.submissionKey
		},

		/**
		 * When the resident comes back from the payment page, show their
		 * reference and what the payment record says, not what the address says.
		 *
		 * @return {Promise<void>} Resolves when shown or when there is nothing to show.
		 *
		 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t05
		 */
		async showReturnedPayment() {
			const reference = this.returnedPaymentReference()
			if (reference === '') {
				return
			}
			// With the resident's bearer: the status route reads only their own request.
			const status = await lookUpStatus(
				intakeConnection(this.portal),
				reference,
			)
			if (!status || !status.reference) {
				return
			}
			this.showPaidStatus(status)
		},

		/**
		 * Show the reference, the confirmation and the payment of a request
		 * the resident came back to from the payment page.
		 *
		 * @param {object} status The request's status.
		 * @return {void}
		 */
		showPaidStatus(status) {
			this.reference = status.reference
			this.moments = status.confirmation || {}
			this.payment = status.payment || null
			this.state = 'done'
		},

		/**
		 * The reference the payment page sent the resident back with, when the
		 * form asks a fee and is still showing; else ''.
		 *
		 * @return {string} The reference, or ''.
		 */
		returnedPaymentReference() {
			const reference = returnedReference(
				typeof window === 'undefined' ? '' : window.location.search,
			)
			if (this.state !== 'form' || reference === '' || !this.render.fee) {
				return ''
			}
			return reference
		},

		/**
		 * Take the resident to the payment page. The browser sends no amount.
		 * The top window navigates, because a payment page in an iframe is
		 * refused by most providers.
		 *
		 * @return {Promise<void>} Resolves when navigating or when it failed.
		 *
		 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t06
		 * @spec openspec/changes/archive/2026-11-29-pay-returns-to-the-form-page/tasks.md#t02
		 */
		async pay() {
			this.payFailed = false
			this.paying = true
			const result = await payIntake(
				intakeConnection(this.portal),
				this.reference,
				routeOfLocation(window.location, runtimeConfig()),
			)
			this.paying = false
			if (!result.ok) {
				this.payFailed = true
				return
			}
			window.top.location.assign(result.checkoutUrl)
		},

		/**
		 * Print the confirmation page.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t04
		 */
		print() {
			window.print()
		},

		/**
		 * The server's refusal per field as one message each: a list of
		 * messages is joined, anything that is not text is left out.
		 *
		 * @param {object} errors The server's `errors`.
		 * @return {Record<string, string>} The message per field.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
		 */
		messagesOf(errors) {
			const out = {}
			for (const [name, message] of Object.entries(errors || {})) {
				const text = messageText(message)
				if (text !== '') {
					out[name] = text
				}
			}
			return out
		},

		/**
		 * Whether a field shows: its `visibleWhen`, a local condition over the
		 * answers so far, decides. The server repeats the same check on submit.
		 *
		 * @param {string} name The field's name.
		 * @return {boolean} True to show it.
		 *
		 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-fields-condition-decides-whether-the-resident-sees-it-req-icq-001
		 */
		isShownField(name) {
			const field = this.fields.find((entry) => entry.name === name)
			if (!field || !field.visibleWhen) {
				return true
			}
			return evaluateVisibleWhenLocal(field.visibleWhen, this.values)
		},

		/**
		 * The client errors of some fields: empty required ones and
		 * impossible dates.
		 *
		 * @param {string[]} names The field names.
		 * @return {Record<string, string>} The errors.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
		 */
		checkFields(names) {
			const asked = this.fields.filter((field) => names.includes(field.name))
			const errors = this.checkPlainFields(names)
			Object.assign(errors, groupCountErrors(asked, this.values))
			for (const field of asked.filter(
				(entry) => entry.type === 'addressNL',
			)) {
				this.checkAddress(field, errors)
			}
			this.checkVerifications(asked, errors)
			return errors
		},

		/**
		 * Ask for the code of every e-mail address that must be verified first.
		 *
		 * @param {Array<object>} asked The fields being checked.
		 * @param {Record<string, string>} errors The errors so far, added to.
		 * @return {void}
		 */
		checkVerifications(asked, errors) {
			for (const field of asked) {
				if (this.waitsForVerification(field, errors)) {
					errors[field.name] = identityWords(
						document.documentElement?.lang,
					).emailVerifyFirst
				}
			}
		},

		/**
		 * Add an address field's problem to the errors when it is required or
		 * partly filled in.
		 *
		 * @param {object} field The address field.
		 * @param {Record<string, string>} errors The errors so far, added to.
		 * @return {void}
		 */
		checkAddress(field, errors) {
			const block = this.values[field.name]
			const problem = addressProblem(block)
			if (problem === '') {
				return
			}
			if (field.required === true || addressLine(block) !== '') {
				errors[field.name] = problem
			}
		},

		/**
		 * Whether an e-mail field that asks for verification holds an address
		 * that is otherwise fine but not verified yet.
		 *
		 * @param {object} field The field.
		 * @param {Record<string, string>} errors The errors so far.
		 * @return {boolean} True when the resident must verify it first.
		 */
		waitsForVerification(field, errors) {
			if (field.type !== 'email' || field.verify !== true) {
				return false
			}
			const address = addressKey(this.values[field.name])
			return (
				address !== ''
				&& !errors[field.name]
				&& !this.verifiedEmails[address]
			)
		},

		/**
		 * An address was verified, or its proof was dropped because it changed.
		 *
		 * @param {{address: string, proof: string}} verified The address and its proof, '' to drop.
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#t03
		 */
		onVerified(verified) {
			const address = addressKey(verified?.address)
			if (address === '') {
				return
			}
			if (verified.proof) {
				this.verifiedEmails = {
					...this.verifiedEmails,
					[address]: verified.proof,
				}
				return
			}
			this.verifiedEmails = withoutAddress(this.verifiedEmails, address)
		},

		/**
		 * The plain checks (required, date, format) over the names given.
		 *
		 * @param {string[]} names The field names.
		 * @return {Record<string, string>} The errors.
		 *
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t02
		 */
		checkPlainFields(names) {
			return plainFieldErrors(
				this.fields
					.filter((field) => names.includes(field.name))
					.filter(
						(field) =>
							field.type !== 'group' && !this.isComputedField(field),
					)
					.map(plainCheck),
				this.plainValues(),
				this.text,
			)
		},

		/**
		 * The answers as the plain checks read them: an address as its line,
		 * family members as one comma-separated text, a place as its address.
		 *
		 * @return {Record<string, string|object>} The answers.
		 */
		plainValues() {
			const values = { ...this.values }
			for (const field of this.fields) {
				if (field.type === 'addressNL') {
					values[field.name] = addressLine(values[field.name])
				}
				if (field.type === 'familyMembers') {
					values[field.name] = (values[field.name] || []).join(',')
				}
				if (field.type === 'location') {
					values[field.name] = locationAnswer(values[field.name])
				}
			}
			return values
		},

		/**
		 * An answer as the review shows it: the option's label, a date as
		 * written in Dutch, or the text.
		 *
		 * @param {object} field The field.
		 * @return {string} The answer.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-form-with-steps-must-end-with-a-review-and-a-confirmation-req-smf-011
		 */
		answerText(field) {
			if (Object.hasOwn(TYPED_ANSWERS, field.type)) {
				return TYPED_ANSWERS[field.type](field, this.values[field.name])
			}
			return this.plainAnswerText(field)
		},

		/**
		 * An answer without a type of its own as the review shows it: the
		 * option's label, a date as written in Dutch, or the text.
		 *
		 * @param {object} field The field.
		 * @return {string} The answer.
		 */
		plainAnswerText(field) {
			const value = String(this.values[field.name] ?? '')
			const option = chosenOption(field, value)
			if (option !== undefined) {
				return chosenOptionLabel(field, option)
			}
			return this.isDate(field) && ISO_DAY.test(value)
				? dutchDay(value)
				: value
		},

		/**
		 * Whether the server fills a field: a calculation or a decision's output.
		 *
		 * @param {object} field The field.
		 * @return {boolean} True for a read-only, computed line.
		 *
		 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t04
		 */
		isComputedField(field) {
			return (
				Boolean(field.calculate)
				|| field.computed === true
				|| (this.fetchedFields || []).includes(field.name)
			)
		},

		/**
		 * What a computed line says: its value, or that it cannot be worked out yet.
		 *
		 * @param {object} field The field.
		 * @return {string} The text.
		 *
		 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t04
		 */
		computedText(field) {
			const text = this.answerText(field)
			return text === '' ? this.text.notCalculated : text
		},

		/**
		 * Ask the server to decide a step that decides, and keep the outcome in
		 * the field the decision fills. A throw means the rule engine is down.
		 *
		 * @param {object} step The step.
		 * @return {Promise<{nextStep: string}>} The decision.
		 *
		 * @spec openspec/changes/archive/2026-11-25-form-flow-repeating-groups-calculations-and-decisions/tasks.md#t06
		 */
		async decideStep(step) {
			const decided = await decideStepOnServer(intakeConnection(this.portal), {
				route: this.bindingRoute,
				step: step.id,
				answers: this.values,
			})
			if (decided.output !== '' && decided.outcome !== '') {
				this.values[decided.output] = decided.outcome
			}
			return decided
		},

		/**
		 * Run one fetch of a step on the server and keep what it answered: the
		 * fields it fills, and its check line. A throw means the connection is
		 * down.
		 *
		 * @param {object} step The step.
		 * @param {object} fetch The step's fetch.
		 * @return {Promise<void>}
		 *
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t05
		 */
		async fetchStep(step, fetch) {
			const fetched = await fetchStepOnServer(intakeConnection(this.portal), {
				route: this.bindingRoute,
				step: step.id,
				fetch: fetch.id,
				answers: this.values,
			})
			for (const field of fetch.fields) {
				if (Object.hasOwn(fetched.values, field)) {
					this.values[field] = fetched.values[field]
				}
			}
			this.fetchedChecks = { ...this.fetchedChecks, [fetch.id]: fetched.check }
		},

		/**
		 * The form's submit: "Volgende stap" on a step, sending on the review
		 * or on a one-page form.
		 *
		 * @return {Promise<void>|void}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
		 */
		/**
		 * On a step that asks statements: whether the required ones are
		 * ticked; else each gets its error and the step stays.
		 *
		 * @return {boolean} Whether the step may be left.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
		 */
		stepStatementsAccepted() {
			const missing = missingStatements(this.shownStatements, this.accepted)
			this.statementErrors = Object.fromEntries(
				missing.map((key) => [key, this.text.stepStatementRequired]),
			)
			return missing.length === 0
		},

		onSubmit() {
			if (this.hasSteps && !this.onReview) {
				return this.nextStep()
			}
			return this.submit()
		},

		/**
		 * Move focus to the error summary's heading.
		 *
		 * @return {void}
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-failed-submit-must-show-an-error-summary-that-takes-focus-req-smf-002
		 */
		focusSummary() {
			if (this.$refs.summary) {
				this.$refs.summary.focus()
			}
		},

		/**
		 * Whether a choice field draws its options as radio cards.
		 *
		 * @param {object} field The field.
		 * @return {boolean} True for `display: cards` with options.
		 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-choice-field-may-show-its-options-as-cards
		 */
		showsChoiceCards(field) {
			return showsChoiceCards(field)
		},

		/**
		 * Whether a choice field draws its options as a plain radio list.
		 *
		 * @param {object} field The field.
		 * @return {boolean} True for `display: radios` with options.
		 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-choice-field-may-show-its-options-as-a-radio-list
		 */
		showsRadios(field) {
			return showsRadios(field)
		},

		/**
		 * Whether a field is one tick.
		 *
		 * @param {object} field The field.
		 * @return {boolean} True for `type: checkbox`.
		 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-field-may-be-one-tick
		 */
		isTick(field) {
			return isTick(field)
		},

		/**
		 * The options of a choice field as cards: value, label, explanation.
		 *
		 * @param {object} field The field.
		 * @return {Array<{value: string, label: string, description: string}>} The cards.
		 * @spec openspec/specs/landing-page-provisioning/spec.md#requirement-a-choice-field-may-show-its-options-as-cards
		 */
		choiceCardOptions(field) {
			return choiceCardOptions(field)
		},

		/**
		 * Whether a field is a date, asked as day, month and year.
		 *
		 * @param {object} field The field.
		 * @return {boolean} True for `type: date`.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-date-field-must-be-asked-as-day-month-and-year-req-smf-003
		 */
		isDate(field) {
			return field.type === 'date'
		},

		/**
		 * The description under a field's label: its own, else a date's or a
		 * time's example, or what an address block with the lookup does.
		 *
		 * @param {object} field The field.
		 * @return {string} The description, or ''.
		 *
		 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-a-date-field-must-be-asked-as-day-month-and-year-req-smf-003
		 */
		helpOf(field) {
			if (typeof field.description === 'string' && field.description !== '') {
				return field.description
			}
			if (this.isDate(field)) {
				return this.text.dateHint
			}
			if (
				field.type === 'addressNL'
				&& this.render.settings?.addressLookup === true
			) {
				return this.text.addressHint
			}
			return field.type === 'time' ? this.text.timeHint : ''
		},

		/**
		 * The element id of a field's control.
		 *
		 * @param {object} field The field.
		 * @return {string} The id.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
		 */
		elementId(field) {
			return `pq-intake-field-${field.name}`
		},

		/**
		 * The input type for a field, text when the declared type is not a known one.
		 *
		 * @param {object} field The field.
		 * @return {string} The input type.
		 *
		 * @spec openspec/specs/portal-intake-form/spec.md#requirement-the-citizens-entry-point-is-composed-content-listing-the-published-catalogue-req-pifo-006
		 */
		inputType(field) {
			return inputOf(field).type
		},

		/**
		 * The input's type, keyboard and width class for a plain field.
		 *
		 * @param {object} field The field.
		 * @return {{type: string, inputmode: string|undefined, width: string}} The attributes.
		 *
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
		 */
		inputOf(field) {
			return inputOf(field)
		},

		/**
		 * Whether a field asks for an amount in euro, drawn with the euro sign.
		 *
		 * @param {object} field The field.
		 * @return {boolean}
		 *
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
		 */
		isAmount(field) {
			return isAmount(field)
		},

		/**
		 * Whether a field asks for a licence plate, drawn with "Waar vind ik mijn kenteken?".
		 *
		 * @param {object} field The field.
		 * @return {boolean}
		 *
		 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
		 */
		isPlate(field) {
			return isPlate(field)
		},
	},
}
</script>

<style scoped>
/* A choice as a plain radio list, each button with its words beside it (board zuidwaard/PtQuote). */
.pq-radio-list {
	display: flex;
	flex-direction: column;
	gap: 10px;
}

.pq-radio-list__item {
	display: flex;
	align-items: center;
	gap: 12px;
	margin: 0;
}

.pq-radio-list__item .utrecht-form-label--radio {
	font-weight: normal;
}

/* A step's note, "Goed om te weten", under the step's questions. */
.pq-intake-form__step-note .utrecht-heading-4 {
	margin-block-end: 8px;
}

/* Board WooRequestSent: a green panel, the status lines, the numbered steps. */
.pq-intake-done {
	--pq-done-success: var(
		--nldesign-color-success,
		var(--utrecht-color-green-30, CanvasText)
	);
	--pq-done-success-light: color-mix(
		in srgb,
		var(--pq-done-success) 12%,
		var(--nldesign-color-background, Canvas)
	);
	--pq-done-success-border: color-mix(
		in srgb,
		var(--pq-done-success) 40%,
		var(--nldesign-color-background, Canvas)
	);
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-xl, 2rem);
}

.pq-intake-done p,
.pq-intake-done h2,
.pq-intake-done h3 {
	margin: 0;
}

.pq-intake-done__panel {
	display: flex;
	flex-direction: column;
	gap: var(--utrecht-space-block-lg, 1.25rem);
	padding: 2rem;
	border: 1px solid var(--pq-done-success-border);
	border-radius: 6px;
	background: var(--pq-done-success-light);
}

.pq-intake-done__title {
	display: flex;
	gap: 1rem;
	align-items: center;
}

.pq-intake-done__success {
	flex: none;
	color: var(--pq-done-success);
}

.pq-intake-done__reference {
	display: flex;
	flex-wrap: wrap;
	gap: 0.75rem 2rem;
	align-items: center;
	padding: 1.125rem 1.375rem;
	border: 1px solid var(--pq-done-success-border);
	border-radius: 6px;
	background: var(--nldesign-color-background, Canvas);
}

.pq-intake-done__reference-name {
	display: flex;
	flex-direction: column;
	gap: 2px;
}

.pq-intake-done__reference-label,
.pq-intake-done__step-more,
.pq-intake-done__note {
	color: var(--nldesign-color-text-muted, inherit);
}

.pq-intake-done__reference-name strong {
	font-size: 2.25rem;
	letter-spacing: 0.03em;
	overflow-wrap: anywhere;
}

.pq-intake-done__reference-keep {
	flex: 1 1 280px;
}

.pq-intake-done__mailed {
	display: flex;
	gap: 0.625rem;
	align-items: flex-start;
}

.pq-intake-done__mailed svg {
	flex: none;
	margin-block-start: 1px;
	color: var(--pq-done-success);
}

.pq-intake-done__section {
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
}

.pq-intake-done__status,
.pq-intake-done__steps {
	margin: 0;
	padding: 0;
	list-style: none;
}

.pq-intake-done__status {
	border-block-start: 1px solid var(--nldesign-color-border, currentcolor);
}

.pq-intake-done__line {
	display: flex;
	gap: 0.875rem;
	align-items: flex-start;
	padding: 0.875rem 0;
	border-block-end: 1px solid var(--nldesign-color-border, currentcolor);
}

.pq-intake-done__line-text {
	padding-block-start: 6px;
}

.pq-intake-done__badge,
.pq-intake-done__number {
	display: flex;
	flex: none;
	align-items: center;
	justify-content: center;
	width: 36px;
	height: 36px;
	border-radius: 50%;
	background: var(--nldesign-color-primary-light, transparent);
	color: var(--nldesign-color-primary, currentcolor);
}

.pq-intake-done__badge--done {
	background: var(--pq-done-success-light);
	color: var(--pq-done-success);
}

.pq-intake-done__badge--waiting {
	background: var(--nldesign-color-warning-light, Canvas);
	color: var(--nldesign-color-warning, Mark);
}

.pq-intake-done__badge--alert {
	color: var(--nldesign-color-error, currentcolor);
}

.pq-intake-done__number {
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}

.pq-intake-done__steps {
	display: flex;
	flex-direction: column;
	gap: 1.125rem;
}

.pq-intake-done__step {
	display: grid;
	grid-template-columns: 36px 1fr;
	gap: 1rem;
	align-items: start;
}

.pq-intake-done__step-text {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
	padding-block-start: 5px;
}

.pq-intake-done__note {
	font-size: 0.9375rem;
}

.pq-intake-form__done-actions {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-md, 0.75rem);
}

.pq-intake-done__help {
	margin: 0;
	color: var(--nldesign-color-text-muted, inherit);
}

.pq-intake-form__done-actions svg {
	flex: none;
	margin-inline-end: 0.5rem;
	vertical-align: -4px;
}

.pq-intake-form__header {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	justify-content: space-between;
	gap: 0.75rem 1.5rem;
}

.pq-intake-form__title {
	flex: 1 1 20rem;
}

.pq-intake-form__help {
	flex: none;
	margin-inline-start: auto;
}

/* Board FormFields: the form is one column the fields fill, 880px at most. */
.pq-intake-form__form {
	max-inline-size: 55rem;
}

/* The form in a card with cards beside it (binding setting `aside`, board rijkshuisstijl/PtForm). */
.pq-intake-form__form--cards {
	display: grid;
	gap: 24px;
	max-inline-size: none;
}

.pq-intake-form__form--cards .pq-intake-form__main {
	background: var(--utrecht-document-background-color, #fff);
	border: 1px solid var(--nldesign-color-border, #d7dbe0);
	border-radius: var(--nldesign-website-border-radius, 0);
	box-sizing: border-box;
	min-inline-size: 0;
	padding: 28px;
}

.pq-intake-form__form--cards .pq-intake-form__step-heading {
	margin-block-start: 0;
}

.pq-intake-form__form--cards .pq-intake-form__step-note {
	background: var(--nldesign-website-tint-background-color, #eef2f7);
	margin-block: 20px;
	padding: 20px;
}

.pq-intake-form__form--cards .pq-intake-form__buttons {
	align-items: center;
	border-block-start: 1px solid var(--nldesign-color-border, #d7dbe0);
	column-gap: 32px;
	margin-block-start: 24px;
	padding-block-start: 24px;
}

/* The organisation as radio cards across the card, the name bold over its line, the chosen one on the tint. */
.pq-intake-form__form--cards :deep(.pq-choice-card) {
	max-inline-size: none;
}

.pq-intake-form__form--cards :deep(.pq-choice-card__label) {
	font-weight: var(--utrecht-typography-weight-scale-bold, 700);
}

.pq-intake-form__form--cards :deep(.pq-choice-card__description) {
	font-size: 0.875rem;
}

.pq-intake-form__form--cards :deep(.pq-choice-card--checked) {
	background: var(--nldesign-website-tint-background-color, #eef2f7);
}

.pq-intake-form__way-back {
	font-weight: var(--utrecht-typography-weight-scale-bold, 600);
}

@media (min-width: 64rem) {
	.pq-intake-form__form--cards {
		align-items: start;
		grid-template-columns: minmax(0, 1fr) 360px;
	}
}

/* The task-list layout (board frankendesk/PtForm): the parts beside the form. */
.pq-intake-form__form--tasks {
	display: grid;
	gap: 24px;
	max-inline-size: none;
}

.pq-intake-form__aside {
	display: flex;
	flex-direction: column;
	gap: 16px;
}

.pq-intake-form__form--tasks .pq-intake-form__main {
	background: var(--utrecht-document-background-color, #fff);
	border: 1px solid var(--nldesign-color-border, #e2e2ea);
	border-radius: var(--nldesign-website-border-radius, 4px);
	box-sizing: border-box;
	min-inline-size: 0;
	padding: 24px;
}

.pq-intake-form__part {
	color: var(
		--thematiq-website-text-muted,
		var(--nldesign-color-text-muted, inherit)
	);
	font-size: 0.8125rem;
	margin-block: 0 4px;
}

@media (min-width: 64rem) {
	.pq-intake-form__form--tasks {
		align-items: start;
		grid-template-columns: 340px minmax(0, 1fr);
	}

	.pq-intake-form__form--tasks .pq-intake-form__aside {
		position: sticky;
		inset-block-start: 24px;
	}
}

.pq-intake-form__note {
	color: var(--nldesign-color-text-muted, inherit);
	margin-block-end: var(--utrecht-space-block-md, 1rem);
}

.pq-intake-form__field + .pq-intake-form__field {
	margin-block-start: 1.75rem;
}

.pq-intake-form__buttons,
.pq-intake-form__error {
	margin-block-start: var(--utrecht-space-block-md, 1rem);
}

/* "Vorige stap" and "Volgende stap" side by side with room between them,
   as board FormMap draws them; they wrap on a narrow screen. */
.pq-intake-form__buttons {
	display: flex;
	flex-wrap: wrap;
	gap: var(--utrecht-space-inline-sm, 0.75rem);
}

/* Each kind of answer gets the board's width: a box as long as the answer. */
.pq-intake-form__input--default,
.pq-intake-form__input--s,
.pq-intake-form__input--m,
.pq-intake-form__input--l,
.pq-intake-form__input--xl {
	box-sizing: border-box;
	inline-size: 100%;
}

.pq-intake-form__input--default {
	max-inline-size: 20rem;
}

.pq-intake-form__input--s {
	max-inline-size: 10rem;
}

.pq-intake-form__input--m {
	max-inline-size: 15rem;
}

.pq-intake-form__input--l {
	max-inline-size: 26.25rem;
}

.pq-intake-form__input--xl {
	max-inline-size: 30rem;
}

/* An amount: the euro sign in a grey cell joined to the box, the figures right-aligned. */
.pq-intake-form__amount {
	align-items: stretch;
	display: flex;
	max-inline-size: 15rem;
}

.pq-intake-form__currency {
	align-items: center;
	background: var(
		--nldesign-color-background-subtle,
		var(--utrecht-color-grey-90, Canvas)
	);
	border: var(--utrecht-textbox-border-width, 2px) solid
		var(--utrecht-textbox-border-color, currentcolor);
	border-inline-end: 0;
	border-end-start-radius: var(--utrecht-textbox-border-radius, 4px);
	border-start-start-radius: var(--utrecht-textbox-border-radius, 4px);
	display: flex;
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, 600);
	padding-inline: 0.875rem;
}

.pq-intake-form__amount-input {
	border-end-start-radius: 0;
	border-start-start-radius: 0;
	box-sizing: border-box;
	flex: 1 1 auto;
	inline-size: 100%;
	min-inline-size: 0;
	text-align: end;
}

.pq-intake-form__check {
	margin-block: var(--utrecht-space-block-md, 1rem);
	padding-inline-start: var(--utrecht-space-inline-md, 1rem);
	border-inline-start: 3px solid var(--utrecht-color-blue-500, currentColor);
}

.pq-intake-form__check-label {
	font-weight: var(--utrecht-typography-weight-scale-bold-font-weight, bold);
}
</style>
