<?php

/**
 * The curated tool descriptors of the portaliq MCP provider.
 *
 * One method per curated tool: id, input schema, scope, reach and hints.
 *
 * @category Mcp
 * @package  OCA\Portaliq\Mcp
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portaliq-mcp-surface/spec.md#requirement-every-staff-write-action-is-a-curated-tool-governed-by-scope-and-reach
 */

declare(strict_types=1);

namespace OCA\Portaliq\Mcp;

use OCA\Portaliq\Controller\TrafficReportController;

/**
 * The curated tool descriptors of the portaliq MCP provider, one method per tool.
 *
 * @spec openspec/specs/portaliq-mcp-surface/spec.md#requirement-every-staff-write-action-is-a-curated-tool-governed-by-scope-and-reach
 */
class PortaliqToolCatalogue {

	/**
	 * The input schema of a plain text argument.
	 */
	private const TEXT = ['type' => 'string'];

	/**
	 * The tool catalogue, without the approval flag getTools() adds.
	 *
	 * @return list<array<string, mixed>> Descriptors.
	 *
	 * @spec openspec/specs/portaliq-mcp-surface/spec.md#requirement-every-staff-write-action-is-a-curated-tool-governed-by-scope-and-reach
	 */
	public function catalogue(): array {
		return [
			$this->trafficSummary(),
			$this->updatePortalContent(),
			$this->updatePageRegions(),
			$this->applyTheme(),
			$this->publishPortalPage(),
			$this->sendPortalMessage(),
			$this->revokeOrganisationSessions(),
		];
	}//end catalogue()

	/**
	 * The `portaliq.trafficSummary` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function trafficSummary(): array {
		return [
			'id' => 'portaliq.trafficSummary',
			'name' => 'Traffic summary',
			'description' => 'Page views, sessions, visitors and engaged sessions of one portal over the last 7, 30, 90 or 365 days. Administrators only.',
			'inputSchema' => $this->trafficSummaryInput(),
			'scope' => 'read',
			'reach' => 'instance',
			'readOnlyHint' => true,
			'codePath' => 'TrafficReportController::summary',
		];
	}//end trafficSummary()

	/**
	 * The `portaliq.updatePortalContent` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function updatePortalContent(): array {
		return [
			'id' => 'portaliq.updatePortalContent',
			'name' => 'Update portal content',
			'description' => "Change a page's unpublished draft, a menu or a glossary term. A page draft is not visible on the "
				. "portal until it is published. Content editors only.",
			'inputSchema' => $this->updatePortalContentInput(),
			'scope' => 'update',
			'reach' => 'instance',
			'idempotentHint' => true,
			'codePath' => 'OpenRegister objects API as used by the page editor',
		];
	}//end updatePortalContent()

	/**
	 * The `portaliq.updatePageRegions` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function updatePageRegions(): array {
		return [
			'id' => 'portaliq.updatePageRegions',
			'name' => 'Update page regions',
			'description' => "Set which widgets a portal shows in each region (header, footer and the others). Unknown regions are"
				. " dropped. Content editors only.",
			'inputSchema' => $this->updatePageRegionsInput(),
			'scope' => 'update',
			'reach' => 'instance',
			'idempotentHint' => true,
			'codePath' => 'PortalRegionResolver::ordered over the portal object',
		];
	}//end updatePageRegions()

	/**
	 * The `portaliq.applyTheme` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function applyTheme(): array {
		return [
			'id' => 'portaliq.applyTheme',
			'name' => 'Apply theme',
			'description' => 'Choose the theme of a portal. A theme with contrast findings is refused unless acceptFindings is true. Administrators only.',
			'inputSchema' => $this->applyThemeInput(),
			'scope' => 'update',
			'reach' => 'instance',
			'idempotentHint' => true,
			'codePath' => 'PortalThemeController::update',
		];
	}//end applyTheme()

	/**
	 * The `portaliq.publishPortalPage` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function publishPortalPage(): array {
		return [
			'id' => 'portaliq.publishPortalPage',
			'name' => 'Publish portal page',
			'description' => 'Publish a page: its draft becomes the live content and the page is served on the portal. Content '
				. 'editors only, after a person approves.',
			'inputSchema' => ['type' => 'object', 'properties' => ['id' => self::TEXT], 'required' => ['id']],
			'scope' => 'update',
			'reach' => 'instance',
			'codePath' => 'page editor publish (draftBody to body, status published)',
		];
	}//end publishPortalPage()

	/**
	 * The `portaliq.sendPortalMessage` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function sendPortalMessage(): array {
		return [
			'id' => 'portaliq.sendPortalMessage',
			'name' => 'Send portal message',
			'description' => "Put a message in one resident's or supplier's portal inbox. Administrators only, after a person approves.",
			'inputSchema' => $this->sendPortalMessageInput(),
			'scope' => 'create',
			'reach' => 'external',
			'codePath' => 'portalMessage create through the OpenRegister objects API',
		];
	}//end sendPortalMessage()

	/**
	 * The `portaliq.revokeOrganisationSessions` tool descriptor.
	 *
	 * @return array<string, mixed> The descriptor.
	 */
	private function revokeOrganisationSessions(): array {
		return [
			'id' => 'portaliq.revokeOrganisationSessions',
			'name' => 'Revoke organisation sessions',
			'description' => "Sign out every portal user of one organisation, for example after a stolen device. Answers how many "
				. "sessions were revoked. Administrators only, after a person approves.",
			'inputSchema' => ['type' => 'object', 'properties' => ['organisation' => self::TEXT], 'required' => ['organisation']],
			'scope' => 'delete',
			'reach' => 'instance',
			'destructiveHint' => true,
			'codePath' => 'SessionAdminController::revokeOrganisation',
		];
	}//end revokeOrganisationSessions()

	/**
	 * The input schema of the `portaliq.trafficSummary` tool.
	 *
	 * @return array<string, mixed> The schema.
	 */
	private function trafficSummaryInput(): array {
		return [
			'type' => 'object',
			'properties' => [
				'portal' => self::TEXT,
				'days' => ['type' => 'string', 'enum' => TrafficReportController::SUMMARY_DAYS],
			],
			'required' => ['portal'],
		];
	}//end trafficSummaryInput()

	/**
	 * The input schema of the `portaliq.updatePortalContent` tool.
	 *
	 * @return array<string, mixed> The schema.
	 */
	private function updatePortalContentInput(): array {
		return [
			'type' => 'object',
			'properties' => [
				'schema' => ['type' => 'string', 'enum' => array_keys(PortaliqToolProvider::CONTENT_FIELDS)],
				'id' => self::TEXT,
				'fields' => ['type' => 'object'],
			],
			'required' => ['schema', 'id', 'fields'],
		];
	}//end updatePortalContentInput()

	/**
	 * The input schema of the `portaliq.updatePageRegions` tool.
	 *
	 * @return array<string, mixed> The schema.
	 */
	private function updatePageRegionsInput(): array {
		return [
			'type' => 'object',
			'properties' => [
				'portal' => self::TEXT,
				'regions' => ['type' => 'object'],
			],
			'required' => ['portal', 'regions'],
		];
	}//end updatePageRegionsInput()

	/**
	 * The input schema of the `portaliq.applyTheme` tool.
	 *
	 * @return array<string, mixed> The schema.
	 */
	private function applyThemeInput(): array {
		return [
			'type' => 'object',
			'properties' => [
				'portal' => self::TEXT,
				'theme' => self::TEXT,
				'acceptFindings' => ['type' => 'boolean'],
			],
			'required' => ['portal', 'theme'],
		];
	}//end applyThemeInput()

	/**
	 * The input schema of the `portaliq.sendPortalMessage` tool.
	 *
	 * @return array<string, mixed> The schema.
	 */
	private function sendPortalMessageInput(): array {
		return [
			'type' => 'object',
			'properties' => [
				'subjectRef' => self::TEXT,
				'organisation' => self::TEXT,
				'subject' => self::TEXT,
				'body' => self::TEXT,
			],
			'required' => ['subjectRef', 'organisation', 'subject', 'body'],
		];
	}//end sendPortalMessageInput()

}//end class
