<?php

/**
 * Portaliq availability report document from the report engine
 *
 * Loads the `availability` report template from OpenRegister, binds the portal
 * and the period into it and has the engine render it as JSON, read with the
 * caller's own rights.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Availability
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Availability;

use OCA\Portaliq\Service\ObjectServiceLookup;
use Psr\Container\ContainerInterface;
use RuntimeException;
use Throwable;

/**
 * Renders the template `availability` for one portal and period.
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
 */
class EngineAvailabilityDocument {
	use ObjectServiceLookup;

	/**
	 * The slug of the template, in OpenRegister's report-templates register.
	 *
	 * @var string
	 */
	public const TEMPLATE_SLUG = 'availability';

	/**
	 * OpenRegister's report engine, resolved lazily so the app loads without it.
	 */
	private const GENERATOR = 'OCA\\OpenRegister\\Search\\Service\\Reporting\\ReportTemplateGenerator';

	/**
	 * The engine's period value.
	 */
	private const PERIOD = 'OCA\\OpenRegister\\Search\\Service\\Reporting\\ReportPeriod';

	/**
	 * The engine's parameter binder.
	 */
	private const PARAMETERS = 'OCA\\OpenRegister\\Search\\Service\\Reporting\\ReportParameters';

	/**
	 * The slug pair of the register and schema holding the templates.
	 */
	private const TEMPLATES = 'report-templates';

	/**
	 * The slug-pair value object of OpenRegister's object service.
	 */
	private const SLUGS = 'OCA\\OpenRegister\\Contract\\RegisterSchemaSlugs';

	/**
	 * The template, read once per request.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $loaded = null;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For the lazy OpenRegister lookup.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
	) {
	}//end __construct()

	/**
	 * The engine's JSON document for one portal between two days.
	 *
	 * @param string $portal The portal slug.
	 * @param array{from: string, until: string} $days The first and last day, YYYY-MM-DD.
	 *
	 * @return array<string, mixed> The document, with its `sections`.
	 *
	 * @throws RuntimeException When OpenRegister, the template or the render is not available.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function document(string $portal, array $days): array {
		$template = $this->template();
		try {
			$document = $this->render(template: $template, portal: $portal, days: $days);
		} catch (Throwable $e) {
			throw new RuntimeException('The availability report could not be rendered: ' . $e->getMessage(), 0, $e);
		}

		if (is_array($document) === false) {
			throw new RuntimeException('The availability report came back without a document');
		}

		return $document;
	}//end document()

	/**
	 * Bind the template to the portal and period, and render it as JSON.
	 *
	 * @param array<string, mixed>                $template The template.
	 * @param string                              $portal   The portal slug.
	 * @param array{from: string, until: string}  $days     The first and last day.
	 *
	 * @return mixed The decoded document.
	 */
	private function render(array $template, string $portal, array $days): mixed {
		$generator  = $this->container->get(self::GENERATOR);
		$parameters = new (self::PARAMETERS)();
		$bound      = $parameters->bind($template, ['portal' => $portal, 'from' => $days['from'], 'until' => $days['until']]);
		$period     = new (self::PERIOD)($days['from'], $days['until']);
		$rendered   = $generator->generate($bound, $period, 'json');

		return json_decode((string)$rendered['bytes'], true, 512, JSON_THROW_ON_ERROR);
	}//end render()

	/**
	 * The template object's data, read with the caller's rights.
	 *
	 * @return array<string, mixed> The template.
	 *
	 * @throws RuntimeException When the template is not installed.
	 */
	private function template(): array {
		if ($this->loaded !== null) {
			return $this->loaded;
		}

		$template = $this->findTemplate();
		$this->loaded = $template;

		return $template;
	}//end template()

	/**
	 * Look the template up by its slug.
	 *
	 * @return array<string, mixed> The template.
	 *
	 * @throws RuntimeException When the template is not installed.
	 */
	private function findTemplate(): array {
		$objectService = $this->objectService();
		if ($objectService === null) {
			throw new RuntimeException('OpenRegister is not available');
		}

		$found = $objectService->searchObjectsBySlug(
			target: new (self::SLUGS)(register: self::TEMPLATES, schema: self::TEMPLATES),
			filters: ['slug' => self::TEMPLATE_SLUG]
		);
		foreach ((array)$found as $object) {
			$template = $this->toArray(value: $object);
			if (($template['slug'] ?? null) === self::TEMPLATE_SLUG) {
				return $template;
			}
		}

		throw new RuntimeException('The report template ' . self::TEMPLATE_SLUG . ' is not installed');
	}//end findTemplate()

	/**
	 * An entity or array as a plain array.
	 *
	 * @param mixed $value What the ObjectService answered.
	 *
	 * @return array<string, mixed>
	 */
	private function toArray(mixed $value): array {
		if (is_array($value) === true) {
			return $value;
		}

		if (is_object($value) === true && method_exists($value, 'jsonSerialize') === true) {
			$serialised = $value->jsonSerialize();
			if (is_array($serialised) === true) {
				return $serialised;
			}
		}

		return [];
	}//end toArray()
}//end class
