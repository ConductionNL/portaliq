<?php

/**
 * Portaliq Portal Form Binding Resolver
 *
 * What a portal form page renders. The page stores a binding, not a field
 * list: a case type tuple, an audience, an optional form name. The fields,
 * their order and their presets come from the published form at render time,
 * which is what lets an editor add a field in buildiq and see it on the portal
 * without a portal change.
 *
 * A binding that resolves to no form says so rather than rendering an empty
 * form: an administrator can then see why the page is blank, and the visitor
 * gets a sentence instead of a form that submits nothing.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\CaseTypeVisibility;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Kernel\Contracts\FormStepsNormaliserInterface;

/**
 * Resolves a form binding against the published form, at render time.
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class PortalFormBindingResolver implements PortalFormBindingResolverInterface {
	/**
	 * The register the binding lives in.
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The schema recording a binding.
	 */
	private const SCHEMA = 'portalFormBinding';

	/**
	 * The register the published form leaf lives in, unless the binding names
	 * another one.
	 */
	private const DEFAULT_FORM_REGISTER = 'buildiq';

	/**
	 * The schema the published form leaf lives in, unless the binding names
	 * another one.
	 */
	private const DEFAULT_FORM_SCHEMA = 'registrationForm';

	/**
	 * The property of a published form that names the case type it serves:
	 * buildiq's `registrationForm` calls it `typeValue` (beside `typeProperty`).
	 * Asking for `caseType`, a property that schema does not declare, found no
	 * form at all (found live, 25 Nov 2026).
	 */
	private const FORM_TYPE_FIELD = 'typeValue';

	/**
	 * Reads the fields of a published form.
	 *
	 * @var PortalFormFields
	 */
	private readonly PortalFormFields $fields;

	/**
	 * Reads and prices a product's variants from the portal's catalogue.
	 *
	 * @var ProductVariants|null
	 */
	private ?ProductVariants $variants = null;

	/**
	 * Constructor.
	 *
	 * @param PortalObjectReader $reader Reads the binding and the form.
	 * @param FormStepsNormaliserInterface $formStepsNormaliser The FormStepsNormaliser helper.
	 * @param CaseTypeVisibility|null $caseTypes The case types a portal hides
	 *                                           (operate-show-per-case-type).
	 *                                           Absent hides nothing.
	 * @param VisibleWhenLocal $visibleWhen Which field conditions the portal
	 *                                      can check on submit.
	 * @param PortalReferenceLists|null $lists Fills a field's `options.referenceList`. Absent
	 *                                         leaves such a field with no options, which
	 *                                         closes it.
	 * @param PortalFormCalculator $calculator Knows which `calculate` operations the server can repeat.
	 * @param PortalFee|null $fees Reads the fee a case type declares. Absent means no form carries one.
	 */
	public function __construct(
		private readonly PortalObjectReader $reader,
		private readonly FormStepsNormaliserInterface $formStepsNormaliser,
		private readonly ?CaseTypeVisibility $caseTypes = null,
		private readonly VisibleWhenLocal $visibleWhen = new VisibleWhenLocal(),
		?PortalReferenceLists $lists = null,
		private readonly PortalFormCalculator $calculator = new PortalFormCalculator(),
		private readonly ?PortalFee $fees = null,
	) {
		// A productVariant field reads its product's variants from the
		// portal's catalogue through the same reader (REQ-DIF-006).
		$this->variants = new ProductVariants(reader: $reader);
		$this->fields   = new PortalFormFields(lists: $lists, variants: $this->variants);
	}//end __construct()

	/**
	 * The binding a portal route carries, or null.
	 *
	 * @param string $portal The portal slug.
	 * @param string $route The in-portal route.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function bindingFor(string $portal, string $route): ?array {
		if ($portal === '' || $route === '') {
			return null;
		}

		$rows = $this->reader->readCollection(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: 'route',
			subjectRef: $route,
			organisation: '',
			limit: 20,
			filter: ['portal' => $portal]
		);

		return $this->publishedBindingIn(rows: $rows, portal: $portal, route: $route);
	}//end bindingFor()

	/**
	 * The first published binding of a portal route among the rows read.
	 *
	 * @param array<int, mixed> $rows   The rows the reader returned.
	 * @param string            $portal The portal slug.
	 * @param string            $route  The in-portal route.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function publishedBindingIn(array $rows, string $portal, string $route): array|null {
		foreach ($rows as $row) {
			if ($this->isOtherBinding(row: $row, portal: $portal, route: $route) === true) {
				continue;
			}

			if ((string)($row['status'] ?? 'draft') !== 'published') {
				// A draft binding is not a page anybody may fill in.
				continue;
			}

			return $row;
		}

		return null;
	}//end publishedBindingIn()

	/**
	 * Whether a row read is not a binding of this portal route.
	 *
	 * @param mixed  $row    One row the reader returned.
	 * @param string $portal The portal slug.
	 * @param string $route  The in-portal route.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function isOtherBinding(mixed $row, string $portal, string $route): bool {
		return is_array($row) === false || ($row['route'] ?? '') !== $route || ($row['portal'] ?? '') !== $portal;
	}//end isOtherBinding()

	/**
	 * The case types a portal has published a binding for.
	 *
	 * A binding is where a portal writes down which case type it serves, so
	 * the published bindings are the portal's own declaration of the case
	 * types it speaks for. Nothing else in the app records that, which is why
	 * this reads bindings rather than a list of its own.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}> One
	 *         `[register, schema, typeId]` triple per published binding.
	 *
	 * @spec openspec/specs/portal-identity-and-the-organisations-cases/spec.md
	 */
	public function declaredCaseTypes(string $portal): array {
		$declared = [];
		foreach ($this->publishedBindings(portal: $portal) as $row) {
			$triple = [
				(string)($row['typeRegister'] ?? ''),
				(string)($row['typeSchema'] ?? ''),
				(string)($row['typeId'] ?? ''),
			];
			if (in_array('', $triple, true) === true) {
				continue;
			}

			$declared[] = $triple;
		}

		return $declared;
	}//end declaredCaseTypes()

	/**
	 * A portal's published bindings.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function publishedBindings(string $portal): array {
		if ($portal === '') {
			return [];
		}

		$rows = $this->reader->readCollection(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: 'portal',
			subjectRef: $portal,
			organisation: '',
			limit: 200,
			filter: ['portal' => $portal]
		);

		return $this->publishedOf(rows: $rows, portal: $portal);
	}//end publishedBindings()

	/**
	 * The published bindings of a portal among the rows read.
	 *
	 * @param array<int, mixed> $rows   The rows the reader returned.
	 * @param string            $portal The portal slug.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function publishedOf(array $rows, string $portal): array {
		$published = [];
		foreach ($rows as $row) {
			if (is_array($row) === false || ($row['portal'] ?? '') !== $portal) {
				continue;
			}

			if ((string)($row['status'] ?? 'draft') !== 'published') {
				// A draft binding declares nothing yet.
				continue;
			}

			$published[] = $row;
		}

		return $published;
	}//end publishedOf()

	/**
	 * Every published binding, of every portal.
	 *
	 * For the one caller that asks about the whole instance: a destination
	 * schema is about to change and its forms must be found, whichever
	 * portal shows them. Never reached from a visitor's request.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-form-binding-names-its-destination-and-is-valid-against-it-req-pifo-007
	 */
	public function allPublishedBindings(): array {
		$rows = $this->reader->readCollection(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: 'status',
			subjectRef: 'published',
			organisation: '',
			limit: 500
		);

		return array_values(
			array_filter(
				$rows,
				static fn ($row): bool => is_array($row) === true && (string)($row['status'] ?? 'draft') === 'published'
			)
		);
	}//end allPublishedBindings()

	/**
	 * Whether a case type is inside the scope a portal declared.
	 *
	 * The reference-link route takes its register, schema and case type from
	 * an anonymous request. Without this, naming any three values would reach
	 * any object on the instance, because the read behind it runs with RBAC
	 * and multitenancy off. The answer is false unless a published binding of
	 * THIS portal names exactly that triple.
	 *
	 * @param string $portal The portal slug.
	 * @param string $register The register named in the request.
	 * @param string $schema The schema named in the request.
	 * @param string $typeId The case type named in the request.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-identity-and-the-organisations-cases/spec.md
	 */
	public function caseTypeIsInPortalScope(string $portal, string $register, string $schema, string $typeId): bool {
		if ($register === '' || $schema === '' || $typeId === '') {
			return false;
		}

		return in_array([$register, $schema, $typeId], $this->declaredCaseTypes(portal: $portal), true);
	}//end caseTypeIsInPortalScope()

	/**
	 * What the page should render for a binding.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return array<string, mixed> The render payload: `kind`, and either the
	 *         resolved form (`fields`, `order`, `confirmationText`, the intake
	 *         settings) or `resolvesToNoForm` true with the reason the admin
	 *         surface prints.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/specs/portal-case-type-visibility/spec.md#requirement-a-hidden-case-type-does-not-reach-residents-req-osc-002
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-condition-the-portal-cannot-check-refuses-the-form-req-icq-003
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
	 */
	public function render(array $binding): array {
		$settings = $this->renderSettings(binding: $binding);

		if ($this->caseTypes?->hidesBinding(binding: $binding) === true) {
			// The portal does not show this case type, so its form does not
			// open (operate-show-per-case-type REQ-OSC-002).
			return $this->noForm(kind: (string)($binding['intakeKind'] ?? self::KIND_HOSTED), reason: 'hiddenCaseType', settings: $settings);
		}

		if ((string)($binding['intakeKind'] ?? self::KIND_HOSTED) === self::KIND_EXTERNAL) {
			return $this->externalRender(binding: $binding, settings: $settings);
		}

		return $this->hostedRender(binding: $binding, settings: $settings);
	}//end render()

	/**
	 * The intake settings a binding declares, as render() carries them.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	private function renderSettings(array $binding): array {
		return [
			'addressLookup' => (($binding['addressLookup'] ?? false) === true),
			// A form in parts shows them as a task list beside it (board frankendesk/PtForm).
			'progress' => $this->progressOf(binding: $binding),
			// The first part's number on the numbered line: 0 when the form opens with "Voordat u begint" (board rijkshuisstijl/PtForm).
			'progressFrom' => $this->progressFromOf(binding: $binding),
			// Cards beside the form, each step's own button words, and whether "Hulp nodig?" shows at the title.
			'aside' => $this->listOrNull(value: ($binding['aside'] ?? null)),
			'stepButtons' => $this->arrayOrNull(value: ($binding['stepButtons'] ?? null)),
			'helpLink' => (($binding['helpLink'] ?? true) !== false),
			'prefillFromEarlierCases' => (($binding['prefillFromEarlierCases'] ?? false) === true),
			'challenge' => (($binding['challenge'] ?? false) === true),
			// The form shows "Voor medewerkers" (resident-identity-in-forms T06).
			'staffMayFill' => (($binding['staffMayFill'] ?? false) === true),
			'confirmationText' => (string)($binding['confirmationText'] ?? ''),
			// The introduction, the statements asked, the confirmation page and
			// mail (form-statements-intro-and-confirmation-mail). Carried as the
			// binding declares them; the controller adds the portal's wording.
			'intro' => $this->shownIntro(intro: ($binding['intro'] ?? null)),
			'statementsDeclared' => $this->arrayOrNull(value: ($binding['statements'] ?? null)),
			'confirmation' => $this->arrayOrNull(value: ($binding['confirmation'] ?? null)),
			'confirmationMail' => ((($binding['confirmationMail']['enabled'] ?? false)) === true),
			// "Save and continue later" when the binding names its journey
			// (intake-conditional-questions-and-drafts REQ-ICQ-005); never the reference itself.
			'savesDrafts' => (trim((string)($binding['journeyRef'] ?? '')) !== ''),
		];
	}//end renderSettings()

	/**
	 * How a form in parts shows its progress: `tasks` when the binding asks for it, else `steps`.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-12-05-form-task-list/specs/portal-intake-form/spec.md#requirement-a-form-in-parts-may-show-its-parts-as-a-task-list-beside-the-form
	 */
	private function progressOf(array $binding): string {
		$progress = ($binding['progress'] ?? '');
		if ($progress === 'tasks' || $progress === 'line') {
			return $progress;
		}

		return 'steps';
	}//end progressOf()

	/**
	 * The first part's number on the numbered line: 0 when the binding says so, else 1.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return int 0 or 1.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
	 */
	private function progressFromOf(array $binding): int {
		if (($binding['progressFrom'] ?? 1) === 0) {
			return 0;
		}

		return 1;
	}//end progressFromOf()

	/**
	 * A list as declared, or null when the value is no non-empty list.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return array<int, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-may-open-with-a-step-0-beside-cards-as-its-board-draws-it
	 */
	private function listOrNull(mixed $value): ?array {
		if (is_array($value) === false || $value === [] || array_is_list($value) === false) {
			return null;
		}

		return $value;
	}//end listOrNull()

	/**
	 * The render of a binding whose form lives elsewhere.
	 *
	 * @param array<string, mixed> $binding  The binding.
	 * @param array<string, mixed> $settings The intake settings.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function externalRender(array $binding, array $settings): array {
		$url = (string)($binding['externalUrl'] ?? '');

		// The destination is named before the visitor leaves, and nothing
		// is fetched from it: an external form is linked to, never proxied.
		return [
			'kind' => self::KIND_EXTERNAL,
			'resolvesToNoForm' => ($url === ''),
			'externalUrl' => $url,
			'destination' => $this->hostOf(url: $url),
			'settings' => $settings,
		];
	}//end externalRender()

	/**
	 * The render of a binding whose form the portal renders itself.
	 *
	 * @param array<string, mixed> $binding  The binding.
	 * @param array<string, mixed> $settings The intake settings.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	private function hostedRender(array $binding, array $settings): array {
		$form = $this->publishedForm(binding: $binding);
		if ($form === null) {
			return $this->noForm(kind: self::KIND_HOSTED, reason: 'no_published_form_for_audience', settings: $settings);
		}

		$fields  = $this->fields->fieldsOf(form: $form, portal: (string)($binding['portal'] ?? ''));
		$refusal = $this->refusalOf(fields: $fields);
		if ($refusal !== null) {
			return $this->noForm(kind: self::KIND_HOSTED, reason: $refusal, settings: $settings);
		}

		return $this->hostedPayload(binding: $binding, form: $form, fields: $fields, settings: $settings);
	}//end hostedRender()

	/**
	 * Why the server cannot stand behind a form's fields, or null when it can.
	 *
	 * @param array<int, array<string, mixed>> $fields The form's fields.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-condition-the-portal-cannot-check-refuses-the-form-req-icq-003
	 */
	private function refusalOf(array $fields): string|null {
		if ($this->visibleWhen->decidesEveryField(fields: $fields) === false) {
			// The server could not repeat on submit what the screen decided,
			// so the form is refused rather than half checked (REQ-ICQ-003).
			return 'unsupportedCondition';
		}

		if ($this->calculator->knowsEveryOperation(fields: $fields) === false) {
			// The server could not work the value out again on submit, so the
			// form does not open (form-flow-repeating-groups-calculations-and-decisions REQ-FFL-002).
			return 'unsupportedCalculation';
		}

		return null;
	}//end refusalOf()

	/**
	 * The render payload of a hosted form that opens.
	 *
	 * @param array<string, mixed>             $binding  The binding.
	 * @param array<string, mixed>             $form     The published form.
	 * @param array<int, array<string, mixed>> $fields   The form's fields.
	 * @param array<string, mixed>             $settings The intake settings.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
	 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md#17
	 * @spec openspec/changes/archive/2026-11-29-intake-pay-on-submit/tasks.md#t09
	 */
	private function hostedPayload(array $binding, array $form, array $fields, array $settings): array {
		$fee = $this->fees?->forBinding(binding: $binding, form: $form);

		$settings = $this->withFormConfirmation(settings: $settings, form: $form);

		return [
			'kind' => self::KIND_HOSTED,
			'resolvesToNoForm' => false,
			'formId' => (string)($form['uuid'] ?? $form['id'] ?? ''),
			'formName' => (string)($form['name'] ?? ''),
			'fields' => $fields,
			// The form's own steps (site-multi-step-forms REQ-SMF-010), kept
			// only where they name fields the form has; [] renders one page.
			'steps' => $this->stepsOf(form: $form, fields: $fields),
			'settings' => $settings,
			// What the request costs: the case type's fee, with this form's
			// own amount when it serves one (intake-pay-on-submit REQ-IPS-001).
			// Null for a free request.
			'fee' => $fee,
			// The sign-in level the maker chose for this form (buildiq#935).
			// Carried as declared; requiredTrust() decides what it means.
			'minTrust' => ($form['minTrust'] ?? null),
			// Whether the maker opened the form to visitors without a session
			// (buildiq-registration-form `isPublic`); null when the form does not say.
			'isPublic' => $this->publicFlag(form: $form),
			// The form's words in other languages; the site shows the page's (text only).
			'translations' => (new FormTranslations())->forForm(form: $form, binding: $binding),
		];
	}//end hostedPayload()

	/**
	 * Whether the form says it opens for visitors without a session: its
	 * `isPublic` when that is a boolean, else null (the form does not say).
	 *
	 * @param array<string, mixed> $form The published form.
	 *
	 * @return bool|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-competitor-parity-2026-09/tasks.md#17
	 */
	private function publicFlag(array $form): ?bool {
		$flag = ($form['isPublic'] ?? null);
		if (is_bool($flag) === false) {
			return null;
		}

		return $flag;
	}//end publicFlag()

	/**
	 * The settings with the form's own confirmation text, when it has one.
	 *
	 * @param array<string, mixed> $settings The intake settings.
	 * @param array<string, mixed> $form     The published form.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function withFormConfirmation(array $settings, array $form): array {
		$confirmation = (string)($form['confirmationText'] ?? '');
		if ($confirmation !== '') {
			// The confirmation the citizen reads is the form's own words when
			// the form carries them; the binding's text is the fallback.
			$settings['confirmationText'] = $confirmation;
		}

		return $settings;
	}//end withFormConfirmation()

	/**
	 * The form's steps, kept only where they name fields the form has.
	 *
	 * @param array<string, mixed>             $form   The published form.
	 * @param array<int, array<string, mixed>> $fields The form's fields.
	 *
	 * @return array<int, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
	 */
	private function stepsOf(array $form, array $fields): array {
		return $this->formStepsNormaliser->steps(
			steps: ($form['steps'] ?? null),
			known: array_map(static fn (array $field): string => (string)$field['name'], $fields)
		);
	}//end stepsOf()

	/**
	 * The render of a binding that resolves to no form.
	 *
	 * @param string               $kind     The binding's intake kind.
	 * @param string               $reason   Why, as the admin surface prints it.
	 * @param array<string, mixed> $settings The intake settings.
	 *
	 * @return array<string, mixed>
	 */
	private function noForm(string $kind, string $reason, array $settings): array {
		return [
			'kind' => $kind,
			'resolvesToNoForm' => true,
			'reason' => $reason,
			'fields' => [],
			'settings' => $settings,
		];
	}//end noForm()

	/**
	 * The sign-in level a submission of this form needs, or null for none.
	 *
	 * The strictest of the portal's, the binding's and the form's own level;
	 * see PortalFormTrustLevel for what each declared value means.
	 *
	 * @param array<string, mixed> $site The portal.
	 * @param array<string, mixed> $binding The binding.
	 * @param array<string, mixed> $render What render() returned for it.
	 *
	 * @return string|null `low`, `substantial`, `high`,
	 *                     PortalFormTrustLevel::UNRECOGNISED, or null when an
	 *                     anonymous visitor may fill the form in.
	 *
	 * @spec openspec/changes/embedded-intake-form/specs/embedded-intake-form/spec.md
	 */
	public function requiredTrust(array $site, array $binding, array $render): ?string {
		return (new PortalFormTrustLevel())->required(site: $site, binding: $binding, render: $render);
	}//end requiredTrust()

	/**
	 * The published form a binding resolves to today, or null.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	public function publishedForm(array $binding): ?array {
		$typeId = (string)($binding['typeId'] ?? '');
		$audience = (string)($binding['audience'] ?? '');
		if ($typeId === '' || $audience === '') {
			return null;
		}

		return $this->matchingForm(binding: $binding, typeId: $typeId, audience: $audience);
	}//end publishedForm()

	/**
	 * What a stored request pays when its binding's form offers a product's
	 * variants: see ProductVariants::feeFor().
	 *
	 * @param array<string, mixed> $binding The binding.
	 * @param array<string, mixed> $object  The stored destination object.
	 *
	 * @return array{applies: bool, fee: array{amount: string, currency: string, description: string}|null}
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t06
	 */
	public function getVariantFee(array $binding, array $object): array {
		if ($this->variants === null) {
			return ['applies' => false, 'fee' => null];
		}

		return $this->variants->feeFor(form: $this->publishedForm(binding: $binding), binding: $binding, object: $object);
	}//end getVariantFee()

	/**
	 * The published form of a case type and audience that answers the binding.
	 *
	 * @param array<string, mixed> $binding  The binding being resolved.
	 * @param string               $typeId   The case type the binding names.
	 * @param string               $audience The audience the binding names.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function matchingForm(array $binding, string $typeId, string $audience): array|null {
		$rows = $this->formRows(binding: $binding, typeId: $typeId, audience: $audience);

		foreach ($rows as $row) {
			if (is_array($row) === true && $this->formAnswersTheBinding(row: $row, binding: $binding, typeId: $typeId, audience: $audience) === true) {
				return $row;
			}
		}

		return null;
	}//end matchingForm()

	/**
	 * The form rows of a case type and audience, from the binding's form store.
	 *
	 * @param array<string, mixed> $binding  The binding being resolved.
	 * @param string               $typeId   The case type the binding names.
	 * @param string               $audience The audience the binding names.
	 *
	 * @return array<int, mixed>
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function formRows(array $binding, string $typeId, string $audience): array {
		return $this->reader->readCollection(
			register: (string)($binding['formRegister'] ?? self::DEFAULT_FORM_REGISTER),
			schema: (string)($binding['formSchema'] ?? self::DEFAULT_FORM_SCHEMA),
			scopeField: self::FORM_TYPE_FIELD,
			subjectRef: $typeId,
			organisation: '',
			limit: 20,
			filter: ['audience' => $audience]
		);
	}//end formRows()

	/**
	 * Whether one form row is the published form this binding asked for.
	 *
	 * The reader's filter narrows; this re-checks the answer, because
	 * rendering the WRONG audience's form would hand a citizen a supplier's
	 * questions.
	 *
	 * @param array<string, mixed> $row One row the reader returned.
	 * @param array<string, mixed> $binding The binding being resolved.
	 * @param string $typeId The case type the binding names.
	 * @param string $audience The audience the binding names.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md
	 */
	private function formAnswersTheBinding(array $row, array $binding, string $typeId, string $audience): bool {
		// Buildiq's typeValue, or caseType on a row written before it.
		$formType = (string)($row[self::FORM_TYPE_FIELD] ?? $row['caseType'] ?? '');
		if ($formType !== $typeId || ($row['audience'] ?? '') !== $audience) {
			return false;
		}

		if ((string)($row['status'] ?? 'published') !== 'published') {
			return false;
		}

		$name = (string)($binding['formName'] ?? '');

		return ($name === '' || (string)($row['name'] ?? '') === $name);
	}//end formAnswersTheBinding()

	/**
	 * The introduction the form opens with, or null when it opens at step 1:
	 * an `intro` an administrator switched off (`enabled` false) is kept on
	 * the binding but not shown. Absent `enabled` reads as on.
	 *
	 * @param mixed $intro The binding's `intro`.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-12-01-form-statements-intro-and-confirmation-mail/tasks.md#t06
	 */
	private function shownIntro(mixed $intro): ?array {
		$intro = $this->arrayOrNull(value: $intro);
		if ($intro === null || ($intro['enabled'] ?? true) === false) {
			return null;
		}

		return $intro;
	}//end shownIntro()

	/**
	 * A value when it is an array, otherwise null.
	 *
	 * @param mixed $value The value.
	 *
	 * @return array<string, mixed>|null
	 */
	private function arrayOrNull(mixed $value): ?array {
		if (is_array($value) === true) {
			return $value;
		}

		return null;
	}//end arrayOrNull()

	/**
	 * The host a URL names, for the card the visitor reads before leaving.
	 *
	 * @param string $url The external form's address.
	 *
	 * @return string
	 */
	private function hostOf(string $url): string {
		$host = parse_url($url, PHP_URL_HOST);
		if (is_string($host) === false) {
			return '';
		}

		return $host;
	}//end hostOf()
}//end class
