<?php

/**
 * FormFailureRecipients: the portal a failure belongs to and who hears of it.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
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

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Service\Intake\FormFailureRecipients;
use OCP\IGroupManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Tests for FormFailureRecipients.
 */
#[CoversClass(FormFailureRecipients::class)]
class FormFailureRecipientsTest extends TestCase {

	/**
	 * When the published portals cannot be read, a portal is answered as a
	 * row with only its slug, and the portals are asked only once.
	 *
	 * @return void
	 */
	public function testUnreadablePortalsAnswerTheSlugOnly(): void {
		$portals = $this->createMock(PortalResolverInterface::class);
		$portals->expects($this->once())->method('allPublishedPortals')->willThrowException(new RuntimeException('down'));
		$recipients = new FormFailureRecipients(portals: $portals, groups: $this->createMock(IGroupManager::class));

		$this->assertSame(['slug' => 'gemeente'], $recipients->portal(slug: 'gemeente'));
		$this->assertSame(['slug' => 'other'], $recipients->portal(slug: 'other'));
	}//end testUnreadablePortalsAnswerTheSlugOnly()
}//end class
