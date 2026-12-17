<?php

/**
 * Portaliq Cms Row Shapes
 *
 * The small shapers a CMS reader applies to a stored row: a menu, a page's
 * layout keys, a page's help text and the portal shell.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Service\Cms\PortalHelp;
use OCA\Portaliq\Service\Cms\PortalShell;

/**
 * Bundles the stateless row shapers CmsReader uses, so the reader depends on
 * one collaborator instead of four.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
 */
class CmsRowShapes {

	/**
	 * Constructor.
	 *
	 * @param PortalShell $shell The portal shell projection.
	 */
	public function __construct(
		private readonly PortalShell $shell=new PortalShell(),
	) {
	}//end __construct()

	/**
	 * A stored menu row in the API shape.
	 *
	 * @param array<string, mixed> $row The stored menu row.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
	 */
	public function menu(array $row): array {
		return (new CmsMenuShape())->shape(row: $row);
	}//end menu()

	/**
	 * The layout keys of a page body.
	 *
	 * @param array<string, mixed> $body The page body.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
	 */
	public function layoutKeys(array $body): array {
		return (new CmsPageLayout())->keys(body: $body);
	}//end layoutKeys()

	/**
	 * A page's help text as the API shows it.
	 *
	 * @param mixed $value The stored help text.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
	 */
	public function helpText(mixed $value): string {
		return (new PortalHelp())->pageText(value: $value);
	}//end helpText()

	/**
	 * The portal shell: authentication, header variant, footer and regions.
	 *
	 * @param array<string, mixed> $portal The portal record.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
	 */
	public function shell(array $portal): array {
		return $this->shell->project(portal: $portal);
	}//end shell()
}//end class
