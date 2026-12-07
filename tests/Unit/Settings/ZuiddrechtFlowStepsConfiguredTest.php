<?php

/**
 * The three flows of portaliq's Zuiddrecht fragment carry the step config
 * OpenRegister's publish preflight asks for, so `example-set:install
 * zuiddrecht` publishes them instead of reporting the set 'not complete':
 * the link step names the register and schema it creates in, and each
 * message step names a mail template the fragment itself declares (an
 * `{{object:...}}` placeholder only reads objects of its own fragment).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Settings
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Settings;

use PHPUnit\Framework\TestCase;

/**
 * Every configurable step of the fragment's flows is configured.
 */
class ZuiddrechtFlowStepsConfiguredTest extends TestCase {

	/**
	 * The link step names a register and schema (create mode), not a handoff dossiq does not declare.
	 *
	 * @return void
	 */
	public function testTheLinkStepNamesWhereItCreates(): void {
		$config = $this->step(flow: 'flow-documenten-uit-dossier')['config'] ?? [];

		$this->assertSame(expected: 'dossiq', actual: ($config['register'] ?? null));
		$this->assertSame(expected: 'caseDocument', actual: ($config['schema'] ?? null));
		$this->assertArrayNotHasKey(key: 'handoff', array: $config);
		$this->assertSame(expected: '{{runtime:uuid}}', actual: ($config['data']['case'] ?? null));
	}//end testTheLinkStepNamesWhereItCreates()

	/**
	 * Each message step names a mail template that this fragment declares in dossiq's emailTemplate schema.
	 *
	 * @return void
	 */
	public function testEachMessageStepNamesATemplateOfThisFragment(): void {
		$templates = [];
		foreach ($this->set()['objects'] as $object) {
			if ($object['register'] === 'dossiq' && $object['schema'] === 'emailTemplate') {
				$templates[] = $object['key'];
			}
		}

		foreach (['flow-ontvangstbevestiging', 'flow-statusbericht'] as $flow) {
			$template = (string)($this->step(flow: $flow)['config']['emailTemplate'] ?? '');

			$this->assertMatchesRegularExpression(pattern: '/^\{\{object:([a-z0-9-]+)\.id\}\}$/', string: $template, message: $flow);
			preg_match('/^\{\{object:([a-z0-9-]+)\.id\}\}$/', $template, $match);
			$this->assertContains(needle: $match[1], haystack: $templates, message: $flow);
		}
	}//end testEachMessageStepNamesATemplateOfThisFragment()

	/**
	 * No step of a set flow is left without config, so the publish preflight has nothing to refuse.
	 *
	 * @return void
	 */
	public function testNoStepBetweenStartAndEndIsBare(): void {
		foreach ($this->set()['flows'] as $flow) {
			foreach ($flow['data']['nodes'] as $node) {
				if ($node['type'] === 'openregister.end') {
					continue;
				}

				$this->assertNotEmpty(actual: ($node['config'] ?? []), message: $flow['key'].' / '.$node['id']);
			}
		}
	}//end testNoStepBetweenStartAndEndIsBare()

	/**
	 * The middle step of one flow of the fragment.
	 *
	 * @param string $flow The flow's key.
	 *
	 * @return array<string, mixed>
	 */
	private function step(string $flow): array {
		foreach ($this->set()['flows'] as $entry) {
			if ($entry['key'] !== $flow) {
				continue;
			}

			foreach ($entry['data']['nodes'] as $node) {
				if ($node['id'] === 'stap') {
					return $node;
				}
			}
		}

		$this->fail(message: 'No step in '.$flow);
	}//end step()

	/**
	 * The fragment.
	 *
	 * @return array<string, mixed>
	 */
	private function set(): array {
		return json_decode((string)file_get_contents(__DIR__.'/../../../lib/Settings/example-sets/zuiddrecht.json'), true);
	}//end set()
}//end class
