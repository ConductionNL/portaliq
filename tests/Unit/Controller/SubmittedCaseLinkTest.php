<?php

/**
 * SubmittedCaseLink: the case a signed-in resident's submission became, named
 * only in that resident's own collections (REQ-FCI-004).
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\SubmittedCaseLink;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use PHPUnit\Framework\TestCase;

/**
 * The submitted case's link.
 */
class SubmittedCaseLinkTest extends TestCase {
	/**
	 * The form binding of a form filed as a dossiq case.
	 *
	 * @var array<string, mixed>
	 */
	private const BINDING = ['destination' => ['register' => 'dossiq', 'schema' => 'case']];

	/**
	 * A link over a registry that answers with the given contributions.
	 *
	 * @param array<int, array<string, mixed>> $contributions The subject's contributions.
	 *
	 * @return SubmittedCaseLink
	 */
	private function link(array $contributions): SubmittedCaseLink {
		$registry = $this->createMock(originalClassName: PortalContributionRegistryInterface::class);
		$registry->method('aggregateFor')->willReturn(['contributions' => $contributions]);
		return new SubmittedCaseLink(registry: $registry);
	}//end link()

	/**
	 * A case in the resident's own case collection is named by app, collection and id.
	 *
	 * @return void
	 */
	public function testTheCaseIsNamedInTheResidentsOwnCollection(): void {
		$link = $this->link(
			contributions: [
				['app' => 'pipelinq', 'collections' => [['id' => 'requests', 'register' => 'crm', 'schema' => 'request']]],
				['app' => 'dossiq', 'collections' => [['id' => 'mijnZaken', 'register' => 'dossiq', 'schema' => 'case']]],
			]
		);
		$this->assertSame(
			expected: ['app' => 'dossiq', 'collection' => 'mijnZaken', 'id' => 'case-1'],
			actual: $link->forSubmission(subject: ['subjectRef' => 'bsn-1'], binding: self::BINDING, answer: ['id' => 'case-1'])
		);
	}//end testTheCaseIsNamedInTheResidentsOwnCollection()

	/**
	 * Without a subject, a case id or a matching collection, nothing is named.
	 *
	 * @return void
	 */
	public function testNothingIsNamedWithoutSubjectIdOrCollection(): void {
		$own   = [['app' => 'dossiq', 'collections' => [['id' => 'mijnZaken', 'register' => 'dossiq', 'schema' => 'case']]]];
		$other = [['app' => 'pipelinq', 'collections' => [['id' => 'requests', 'register' => 'crm', 'schema' => 'request']]]];
		$noor  = ['subjectRef' => 'bsn-1'];
		$cases = [
			[$own, null, self::BINDING, ['id' => 'case-1']],
			[$own, $noor, self::BINDING, []],
			[$own, $noor, [], ['id' => 'case-1']],
			[$other, $noor, self::BINDING, ['id' => 'case-1']],
			// A destination without a schema, even when a collection on its register has none either.
			[
				[['app' => 'dossiq', 'collections' => [['id' => 'mijnZaken', 'register' => 'dossiq', 'schema' => '']]]],
				$noor,
				['destination' => ['register' => 'dossiq']],
				['id' => 'case-1'],
			],
			// A matching collection of a contribution that names no app.
			[[['app' => '', 'collections' => [['id' => 'mijnZaken', 'register' => 'dossiq', 'schema' => 'case']]]], $noor, self::BINDING, ['id' => 'case-1']],
		];
		foreach ($cases as [$contributions, $subject, $binding, $answer]) {
			$this->assertNull(
				actual: $this->link(contributions: $contributions)->forSubmission(subject: $subject, binding: $binding, answer: $answer)
			);
		}
	}//end testNothingIsNamedWithoutSubjectIdOrCollection()
}//end class
