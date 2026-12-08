<?php

/**
 * Unit test for ContributedPages.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Contribution;

use OCA\Portaliq\Contribution\ContributedPages;
use OCA\Portaliq\Kernel\Contracts\PortalContributionRegistryInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The pages the installed apps contribute, per served audience.
 */
#[CoversClass(ContributedPages::class)]
class ContributedPagesTest extends TestCase {

	/**
	 * Every named audience gets its pages; a blank or non-text audience is
	 * skipped, and so is a page without an id or of an app without a name.
	 *
	 * @return void
	 */
	public function testPagesArePerAudienceAndNamelessOnesAreSkipped(): void {
		$asked = [];
		$registry = $this->createMock(PortalContributionRegistryInterface::class);
		$registry->method('servedAudiences')->willReturn(['client', '', 7, 'supplier']);
		$registry->method('aggregateFor')->willReturnCallback(
			static function (array $subject) use (&$asked): array {
				$asked[] = $subject['audience'];
				if ($subject['audience'] === 'supplier') {
					return ['contributions' => ['junk']];
				}

				return ['contributions' => [
					['app' => 'dossiq', 'label' => ' Zaken ', 'pages' => [
						['id' => 'cases', 'label' => 'Mijn zaken'],
						['id' => 'hidden', 'title' => 'Verborgen', 'menu' => false],
						['label' => 'No id'],
						'not-a-page',
					]],
					['app' => '', 'pages' => [['id' => 'orphan']]],
				]];
			}
		);

		$out = (new ContributedPages($registry))->byAudience();

		$this->assertSame(['client', 'supplier'], $asked);
		$this->assertSame([], $out['supplier']);
		$this->assertSame(
			[
				['page' => 'dossiq:cases', 'app' => 'dossiq', 'pageId' => 'cases', 'label' => 'Mijn zaken', 'appLabel' => 'Zaken', 'menu' => true],
				['page' => 'dossiq:hidden', 'app' => 'dossiq', 'pageId' => 'hidden', 'label' => 'Verborgen', 'appLabel' => 'Zaken', 'menu' => false],
			],
			$out['client']
		);
		$this->assertSame([], (new ContributedPages($registry))->forAudience(audience: ''));
	}//end testPagesArePerAudienceAndNamelessOnesAreSkipped()
}//end class
