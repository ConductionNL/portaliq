<?php

/**
 * What a form binding resolves to today, said out loud on the admin surface.
 *
 * 🔴 A BINDING THAT RESOLVES TO NOTHING LOOKS EXACTLY LIKE ONE THAT IS FINE.
 * The admin page shows the binding an editor configured: a type tuple, an
 * audience, maybe a form name. All of that can be perfectly well-formed while
 * the form it points at is unpublished, published to a different audience, or
 * gone. The page renders the same either way, and the first person to find out
 * is a citizen meeting an empty form on a Saturday.
 *
 * So the preview names the form the binding resolves to RIGHT NOW, and when it
 * resolves to none it says so in words, with the reason. "No form" is a state
 * that has to be visible; an empty field where a form name should be reads as
 * "nobody has filled this in yet", which is a different problem with a
 * different fix.
 *
 * 🔴 AND IT NEVER GUESSES A NAME. When the resolution fails there is no
 * "(unknown form)" and no last-known value: a stale name is worse than no name,
 * because it tells an administrator the binding is working.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Intake
 *
 * @author    Conduction Development Team <dev@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://Portaliq.app
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-portal-page-binds-to-a-published-form-not-to-a-field-list-req-pifo-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalBindingPreviewInterface;

/**
 * Describes one binding's current resolution for an administrator.
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-portal-page-binds-to-a-published-form-not-to-a-field-list-req-pifo-001
 */
class PortalBindingPreview implements PortalBindingPreviewInterface {

	/**
	 * The binding resolves to a published form an audience can reach.
	 *
	 * @var string
	 */
	public const RESOLVED = 'resolved';

	/**
	 * The binding resolves to nothing a citizen could open.
	 *
	 * @var string
	 */
	public const RESOLVES_TO_NONE = 'resolves_to_none';

	/**
	 * The binding sends the citizen somewhere else entirely.
	 *
	 * @var string
	 */
	public const EXTERNAL = 'external';

	/**
	 * Why nothing resolves: an external entry with no address filled in.
	 *
	 * @var string
	 */
	public const REASON_EXTERNAL_WITHOUT_ADDRESS = 'external_without_address';

	/**
	 * Why nothing resolves: the binding asks for a form by name, and no form of
	 * that name is published to its audience.
	 *
	 * @var string
	 */
	public const REASON_NAMED_FORM_NOT_PUBLISHED = 'named_form_not_published';

	/**
	 * Why nothing resolves: no published form matches the type and audience.
	 *
	 * @var string
	 */
	public const REASON_NO_FORM = 'no_form_for_type_and_audience';

	/**
	 * The portal does not show the binding's case type
	 * (operate-show-per-case-type), so its form does not open.
	 *
	 * @var string
	 */
	public const REASON_HIDDEN_CASE_TYPE = 'hidden_case_type';

	/**
	 * A field of the form carries a condition the portal cannot check on
	 * submit (intake-conditional-questions-and-drafts REQ-ICQ-003).
	 *
	 * @var string
	 */
	public const REASON_UNSUPPORTED_CONDITION = 'unsupported_condition';

	/**
	 * The sentence for each reason that names no form.
	 *
	 * @var array<string, string>
	 */
	private const MESSAGES = [
		self::REASON_HIDDEN_CASE_TYPE => 'This entry opens no form: this portal does not show its case type. '
			."Show it again under Case types on the portal's page.",
		self::REASON_UNSUPPORTED_CONDITION => 'This form uses a condition the portal cannot check. Change it to a condition on another answer.',
		self::REASON_EXTERNAL_WITHOUT_ADDRESS => 'This entry is set to send people to another website, but no address is filled in, '
			.'so nobody can start it.',
		self::REASON_NO_FORM => 'This entry opens no form today. No published form matches its type and audience, so a '
			.'citizen who reaches it sees nothing to fill in.',
	];

	/**
	 * Wire the preview.
	 *
	 * @param PortalFormBindingResolver $resolver The resolution the render uses.
	 * @param DestinationIntake|null    $intake   Checks the binding against its destination.
	 */
	public function __construct(
		private readonly PortalFormBindingResolver $resolver,
		private readonly ?DestinationIntake $intake = null,
	) {
	}//end __construct()

	/**
	 * What this binding resolves to today.
	 *
	 * Calls the SAME resolution the render calls. A preview that reimplements
	 * it drifts, and the drift shows up as an administrator being told a
	 * binding is healthy while the citizen-facing render disagrees, which is
	 * worse than having no preview at all.
	 *
	 * @param array<string, mixed> $binding The binding as configured.
	 *
	 * @return array<string, mixed> The preview.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-portal-page-binds-to-a-published-form-not-to-a-field-list-req-pifo-001
	 */
	public function describe(array $binding): array {
		$render = $this->resolver->render(binding: $binding);
		if (($render['resolvesToNoForm'] ?? false) === true) {
			return $this->resolvesToNone(binding: $binding, render: $render);
		}

		if ((string)($render['kind'] ?? '') === PortalFormBindingResolver::KIND_EXTERNAL) {
			return $this->external(render: $render);
		}

		return $this->resolved(binding: $binding, render: $render);
	}//end describe()

	/**
	 * The preview of an entry that sends people to another website.
	 *
	 * @param array<string, mixed> $render The resolution.
	 *
	 * @return array<string, mixed>
	 */
	private function external(array $render): array {
		return [
			'state' => self::EXTERNAL,
			'formName' => null,
			'reason' => null,
			'askedFor' => null,
			'destination' => (string)($render['destination'] ?? ''),
			'message' => sprintf(
				'This entry sends people to %s. Nothing is filled in here, so nothing arrives here either.',
				(string)($render['destination'] ?? 'another website')
			),
		];
	}//end external()

	/**
	 * The preview of an entry that opens a published form, with what stops it being published.
	 *
	 * @param array<string, mixed> $binding The binding as configured.
	 * @param array<string, mixed> $render  The resolution.
	 *
	 * @return array<string, mixed>
	 */
	private function resolved(array $binding, array $render): array {
		return [
			'findings' => $this->findings(binding: $binding, render: $render),
			'state' => self::RESOLVED,
			'formName' => (string)($render['formName'] ?? ''),
			'reason' => null,
			'askedFor' => null,
			'destination' => null,
			'message' => sprintf(
				'This entry opens "%s" today.',
				(string)($render['formName'] ?? '')
			),
		];
	}//end resolved()

	/**
	 * The preview of an entry that opens nothing, with the reason as a code and as a sentence.
	 *
	 * 🔴 NO NAME IS INVENTED HERE. Not the configured formName, not a last
	 * known value: a stale name tells an administrator the binding works.
	 * The reason travels as a code as well as a sentence, so the admin
	 * screen can say it in the administrator's own language.
	 *
	 * @param array<string, mixed> $binding The binding as configured.
	 * @param array<string, mixed> $render  The resolution.
	 *
	 * @return array<string, mixed>
	 */
	private function resolvesToNone(array $binding, array $render): array {
		$askedFor = trim((string)($binding['formName'] ?? ''));
		$reason   = $this->reasonCodeFor(render: $render, askedFor: $askedFor);
		if ($askedFor === '') {
			$askedFor = null;
		}

		return [
			'state' => self::RESOLVES_TO_NONE,
			'formName' => null,
			'reason' => $reason,
			'askedFor' => $askedFor,
			'destination' => null,
			'message' => $this->messageFor(reason: $reason, askedFor: ($askedFor ?? '')),
		];
	}//end resolvesToNone()

	/**
	 * What stops the binding from being published, from the same check the
	 * save runs (REQ-PIFO-007). Empty when it may be published.
	 *
	 * @param array<string, mixed> $binding The binding.
	 * @param array<string, mixed> $render  The resolution.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-a-form-binding-names-its-destination-and-is-valid-against-it-req-pifo-007
	 */
	private function findings(array $binding, array $render): array {
		if ($this->intake === null) {
			return [];
		}

		return $this->intake->check(binding: $binding, render: $render);
	}//end findings()

	/**
	 * Why the binding resolves to nothing, as a code the admin screen translates.
	 *
	 * @param array<string, mixed> $render   The resolution.
	 * @param string               $askedFor The form name the binding asks for, or ''.
	 *
	 * @return string One of the REASON_ constants.
	 */
	private function reasonCodeFor(array $render, string $askedFor): string {
		if ((string)($render['reason'] ?? '') === 'hiddenCaseType') {
			return self::REASON_HIDDEN_CASE_TYPE;
		}

		if ((string)($render['reason'] ?? '') === 'unsupportedCondition') {
			return self::REASON_UNSUPPORTED_CONDITION;
		}

		if ((string)($render['kind'] ?? '') === PortalFormBindingResolver::KIND_EXTERNAL) {
			return self::REASON_EXTERNAL_WITHOUT_ADDRESS;
		}

		if ($askedFor !== '') {
			return self::REASON_NAMED_FORM_NOT_PUBLISHED;
		}

		return self::REASON_NO_FORM;
	}//end reasonCodeFor()

	/**
	 * Why the binding resolves to nothing, in words an administrator can act on.
	 *
	 * Each sentence names the next step, because "no form found" sends somebody
	 * to a colleague and one of these sends them to the right screen.
	 *
	 * @param string $reason   One of the REASON_ constants.
	 * @param string $askedFor The form name the binding asks for, or ''.
	 *
	 * @return string The message.
	 */
	private function messageFor(string $reason, string $askedFor): string {
		if ($reason === self::REASON_NAMED_FORM_NOT_PUBLISHED) {
			return sprintf(
				'This entry opens no form today. It asks for "%s", and no form of that name is published '
				.'to this audience. Publish it, or point the entry at a form that is.',
				$askedFor
			);
		}

		return self::MESSAGES[$reason];
	}//end messageFor()

	/**
	 * Whether an administrator should be warned about this binding.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return bool True when it resolves to nothing.
	 *
	 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-portal-page-binds-to-a-published-form-not-to-a-field-list-req-pifo-001
	 */
	public function needsAttention(array $binding): bool {
		return ((string)$this->describe(binding: $binding)['state'] === self::RESOLVES_TO_NONE);
	}//end needsAttention()
}//end class
