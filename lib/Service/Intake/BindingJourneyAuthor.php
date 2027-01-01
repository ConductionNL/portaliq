<?php

/**
 * Portaliq Binding Journey Author
 *
 * A hosted form binding names the journey buildiq authored for its form as
 * `journeyRef` (decided 29 Nov 2026; buildiq form-journey-for-a-bound-form
 * T04). When a binding is saved without one, this asks buildiq to author the
 * journey of the binding's published form, written to the binding's own
 * destination, and fills the reference. With the reference the form offers
 * "Save and continue later". A reference the administrator set stays. When
 * buildiq is not installed, the form is not found, or buildiq reports
 * findings or refuses, the binding saves without one: the form then keeps no
 * drafts, which is the state it had before.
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
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\BindingJourneyAuthorInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Fills a binding's `journeyRef` from buildiq's form journey author.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
 */
class BindingJourneyAuthor implements BindingJourneyAuthorInterface {

	/**
	 * Buildiq's form journey author (its POST /api/registration-forms/{id}/journey, in-process).
	 */
	public const AUTHOR_CONTRACT = 'OCA\\Buildiq\\Kernel\\Contracts\\FormJourneyAuthorInterface';

	/**
	 * The register buildiq's registration forms live in.
	 */
	private const BUILDIQ_REGISTER = 'buildiq';

	/**
	 * The destination keys buildiq's author reads.
	 */
	private const DESTINATION_KEYS = ['register', 'schema', 'fields', 'fixed'];

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface                 $container     Resolves buildiq's author when buildiq is there.
	 * @param PortalFormBindingResolverInterface $bindings      Finds the binding's published form.
	 * @param LoggerInterface                    $logger        Records why no journey was authored.
	 * @param string                             $authorContract The author's contract name; a test names a fake.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly PortalFormBindingResolverInterface $bindings,
		private readonly LoggerInterface $logger,
		private readonly string $authorContract = self::AUTHOR_CONTRACT,
	) {
	}//end __construct()

	/**
	 * The binding with the journey buildiq authored for its form, or as it was.
	 *
	 * @param array<string, mixed> $binding The binding being saved.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md#requirement-a-resident-can-save-and-continue-later-req-icq-005
	 */
	public function withJourney(array $binding): array {
		if ($this->wantsJourney(binding: $binding) === false) {
			return $binding;
		}

		$formId = $this->formIdOf(binding: $binding);
		$author = $this->author();
		if ($formId === '' || $author === null) {
			return $binding;
		}

		$ref = $this->authored(author: $author, formId: $formId, binding: $binding);
		if ($ref !== '') {
			$binding['journeyRef'] = $ref;
		}

		return $binding;
	}//end withJourney()

	/**
	 * Whether the binding needs a journey: hosted, a buildiq form, and none named yet.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return bool
	 */
	private function wantsJourney(array $binding): bool {
		return trim((string)($binding['journeyRef'] ?? '')) === ''
			&& (string)($binding['intakeKind'] ?? 'hosted') !== 'external'
			&& (string)($binding['formRegister'] ?? self::BUILDIQ_REGISTER) === self::BUILDIQ_REGISTER;
	}//end wantsJourney()

	/**
	 * The id of the binding's published form, or ''.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return string
	 */
	private function formIdOf(array $binding): string {
		try {
			$form = $this->bindings->publishedForm(binding: $binding);
		} catch (Throwable $e) {
			$this->logger->info('Portaliq: no form to author a journey for', ['reason' => $e->getMessage()]);
			return '';
		}

		if (is_array($form) === false) {
			return '';
		}

		return trim((string)($form['uuid'] ?? $form['id'] ?? ''));
	}//end formIdOf()

	/**
	 * The journey reference buildiq answered, or '' on findings or a refusal.
	 *
	 * @param object               $author  Buildiq's form journey author.
	 * @param string               $formId  The form's id.
	 * @param array<string, mixed> $binding The binding, for its destination.
	 *
	 * @return string
	 */
	private function authored(object $author, string $formId, array $binding): string {
		try {
			$answer = $author->author($formId, $this->destinationOf(binding: $binding));
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: buildiq could not author the journey of a bound form', ['form' => $formId, 'reason' => $e->getMessage()]);
			return '';
		}

		if (is_array($answer) === false || ($answer['findings'] ?? []) !== []) {
			$this->logger->info('Portaliq: the journey of a bound form has findings; the form keeps no drafts', ['form' => $formId]);
			return '';
		}

		return trim((string)($answer['journeyRef'] ?? ''));
	}//end authored()

	/**
	 * The binding's destination as buildiq's author reads it: register, schema, fields, fixed.
	 *
	 * @param array<string, mixed> $binding The binding.
	 *
	 * @return array<string, mixed>
	 */
	private function destinationOf(array $binding): array {
		$destination = ($binding['destination'] ?? null);
		if (is_array($destination) === false) {
			return [];
		}

		return array_intersect_key($destination, array_flip(self::DESTINATION_KEYS));
	}//end destinationOf()

	/**
	 * Buildiq's author, or null when buildiq is not enabled or it cannot be built.
	 *
	 * @return object|null
	 */
	private function author(): ?object {
		if ($this->contractExists() === false) {
			return null;
		}

		try {
			$author = $this->container->get($this->authorContract);
		} catch (Throwable $e) {
			$this->logger->info('Portaliq: buildiq\'s journey author cannot be built', ['reason' => $e->getMessage()]);
			return null;
		}

		return $this->usableAuthor(candidate: $author);
	}//end author()

	/**
	 * Whether buildiq's author contract is loaded, as an interface or a class.
	 *
	 * @return bool
	 */
	private function contractExists(): bool {
		return interface_exists($this->authorContract) === true || class_exists($this->authorContract) === true;
	}//end contractExists()

	/**
	 * The resolved service when it can author a journey, else null.
	 *
	 * @param mixed $candidate What the container answered.
	 *
	 * @return object|null
	 */
	private function usableAuthor(mixed $candidate): ?object {
		if (is_object($candidate) === true && method_exists($candidate, 'author') === true) {
			return $candidate;
		}

		return null;
	}//end usableAuthor()
}//end class
