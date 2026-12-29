<?php

/**
 * Portaliq Portal Form Lookup Test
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

use OCA\Portaliq\Service\Intake\PortalFormLookup;
use OCA\Portaliq\Service\Intake\ProductVariants;
use OCA\Portaliq\Service\PortalObjectReader;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The published form a binding resolves to: only the form of the binding's
 * case type, audience, status and name, so a citizen is never handed a
 * supplier's questions.
 *
 * @covers \OCA\Portaliq\Service\Intake\PortalFormLookup
 * @uses   \OCA\Portaliq\Service\Intake\ProductVariants
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */
class PortalFormLookupTest extends TestCase {

	private PortalObjectReader&MockObject $reader;

	private PortalFormLookup $lookup;

	protected function setUp(): void {
		$this->reader = $this->createMock(PortalObjectReader::class);
		$this->lookup = new PortalFormLookup($this->reader);
	}//end setUp()

	public function testABindingWithoutATypeOrAudienceResolvesNoForm(): void {
		$this->reader->expects($this->never())->method('readCollection');

		$this->assertNull($this->lookup->publishedForm(['audience' => 'resident']));
		$this->assertNull($this->lookup->publishedForm(['typeId' => 't1']));
		$this->assertNull($this->lookup->publishedForm([]));
	}//end testABindingWithoutATypeOrAudienceResolvesNoForm()

	public function testTheDefaultFormStoreIsReadScopedToTheCaseTypeAndAudience(): void {
		$this->reader->expects($this->once())->method('readCollection')->with(
			'buildiq',
			'registrationForm',
			'typeValue',
			't1',
			'',
			20,
			'',
			'',
			null,
			'',
			null,
			['audience' => 'resident']
		)->willReturn([]);

		$this->assertNull($this->lookup->publishedForm(['typeId' => 't1', 'audience' => 'resident']));
	}//end testTheDefaultFormStoreIsReadScopedToTheCaseTypeAndAudience()

	public function testTheBindingMayNameAnotherFormStore(): void {
		$this->reader->expects($this->once())->method('readCollection')
			->with('myreg', 'myform', 'typeValue', 't1', '')
			->willReturn([['typeValue' => 't1', 'audience' => 'resident', 'name' => 'A']]);

		$form = $this->lookup->publishedForm(['typeId' => 't1', 'audience' => 'resident', 'formRegister' => 'myreg', 'formSchema' => 'myform']);

		$this->assertSame('A', $form['name']);
	}//end testTheBindingMayNameAnotherFormStore()

	public function testTheFirstRowThatAnswersTheBindingWins(): void {
		$this->reader->method('readCollection')->willReturn([
			'not-a-row',
			['typeValue' => 't1', 'audience' => 'supplier', 'name' => 'wrong audience'],
			['typeValue' => 't2', 'audience' => 'resident', 'name' => 'wrong type'],
			['typeValue' => 't1', 'audience' => 'resident', 'status' => 'draft', 'name' => 'draft'],
			['typeValue' => 't1', 'audience' => 'resident', 'name' => 'right'],
			['typeValue' => 't1', 'audience' => 'resident', 'name' => 'later'],
		]);

		$form = $this->lookup->publishedForm(['typeId' => 't1', 'audience' => 'resident']);

		$this->assertSame('right', $form['name']);
	}//end testTheFirstRowThatAnswersTheBindingWins()

	public function testARowWrittenBeforeTypeValueMatchesOnCaseType(): void {
		$this->reader->method('readCollection')->willReturn([
			['caseType' => 't1', 'audience' => 'resident', 'name' => 'old', 'status' => 'published'],
		]);

		$this->assertSame('old', $this->lookup->publishedForm(['typeId' => 't1', 'audience' => 'resident'])['name']);
	}//end testARowWrittenBeforeTypeValueMatchesOnCaseType()

	public function testANamedFormMustMatchByName(): void {
		$this->reader->method('readCollection')->willReturn([
			['typeValue' => 't1', 'audience' => 'resident', 'name' => 'first'],
			['typeValue' => 't1', 'audience' => 'resident', 'name' => 'second'],
		]);

		$form = $this->lookup->publishedForm(['typeId' => 't1', 'audience' => 'resident', 'formName' => 'second']);
		$none = $this->lookup->publishedForm(['typeId' => 't1', 'audience' => 'resident', 'formName' => 'third']);

		$this->assertSame('second', $form['name']);
		$this->assertNull($none);
	}//end testANamedFormMustMatchByName()

	public function testVariantsAreReadThroughTheSameReader(): void {
		$this->assertInstanceOf(ProductVariants::class, $this->lookup->variants());
		$this->assertSame($this->lookup->variants(), $this->lookup->variants());
	}//end testVariantsAreReadThroughTheSameReader()

	public function testVariantFeeDoesNotApplyWhenTheFormHasNoVariantField(): void {
		$this->reader->method('readCollection')->willReturn([]);

		$fee = $this->lookup->variantFee(['typeId' => 't1', 'audience' => 'resident'], ['a' => 1]);

		$this->assertSame(['applies' => false, 'fee' => null], $fee);
	}//end testVariantFeeDoesNotApplyWhenTheFormHasNoVariantField()
}//end class
