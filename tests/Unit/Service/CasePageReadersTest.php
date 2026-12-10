<?php

/**
 * Unit test for CasePageReaders.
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

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CaseActionsResolver;
use OCA\Portaliq\Service\CasePageLayout;
use OCA\Portaliq\Service\CasePageReaders;
use OCA\Portaliq\Service\CaseQuestions;
use OCA\Portaliq\Service\CaseResultLink;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The bundle hands back exactly the readers it was given, and none by default.
 */
#[CoversClass(CasePageReaders::class)]
class CasePageReadersTest extends TestCase {

	/**
	 * Without arguments every reader is absent.
	 *
	 * @return void
	 */
	public function testEveryReaderIsOptional(): void {
		$readers = new CasePageReaders();

		$this->assertNull($readers->resultLinks);
		$this->assertNull($readers->questions);
		$this->assertNull($readers->caseActions);
		$this->assertNull($readers->pageLayout);
	}//end testEveryReaderIsOptional()

	/**
	 * Each reader given is held under its own name.
	 *
	 * @return void
	 */
	public function testEachReaderIsHeldUnderItsName(): void {
		$links     = $this->createStub(CaseResultLink::class);
		$questions = $this->createStub(CaseQuestions::class);
		$actions   = $this->createStub(CaseActionsResolver::class);
		$layout    = $this->createStub(CasePageLayout::class);

		$readers = new CasePageReaders(resultLinks: $links, questions: $questions, caseActions: $actions, pageLayout: $layout);

		$this->assertSame($links, $readers->resultLinks);
		$this->assertSame($questions, $readers->questions);
		$this->assertSame($actions, $readers->caseActions);
		$this->assertSame($layout, $readers->pageLayout);
	}//end testEachReaderIsHeldUnderItsName()
}//end class
