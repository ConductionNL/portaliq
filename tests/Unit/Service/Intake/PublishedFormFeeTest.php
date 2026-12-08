<?php

/**
 * Tests for the published-form fee decorator.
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

use Closure;
use OCA\Portaliq\Kernel\Contracts\PortalFeeInterface;
use OCA\Portaliq\Kernel\Contracts\PortalFormBindingResolverInterface;
use OCA\Portaliq\Service\Intake\PublishedFormFee;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Intake\PublishedFormFee
 */
class PublishedFormFeeTest extends TestCase {

	/** @var PortalFeeInterface&MockObject */
	private PortalFeeInterface $fees;

	/** @var PortalFormBindingResolverInterface&MockObject */
	private PortalFormBindingResolverInterface $forms;

	private PublishedFormFee $fee;

	/**
	 * Build the decorator over mocks.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->fees  = $this->createMock(PortalFeeInterface::class);
		$this->forms = $this->createMock(PortalFormBindingResolverInterface::class);
		$this->fee   = new PublishedFormFee($this->fees, $this->forms);
	}//end setUp()

	/**
	 * Without a form, a lazy closure reading the published form is passed on.
	 *
	 * @return void
	 */
	public function testForBindingDefaultsToLazyPublishedForm(): void {
		$binding = ['id' => 'b1'];
		$this->forms->expects($this->once())->method('publishedForm')->with($binding)->willReturn(['form' => 1]);
		$this->fees->expects($this->once())->method('forBinding')->willReturnCallback(
			function (array $b, $form): ?array {
				$this->assertSame(['id' => 'b1'], $b);
				$this->assertInstanceOf(Closure::class, $form);
				return ['amount' => 5, 'form' => $form()];
			}
		);

		$this->assertSame(['amount' => 5, 'form' => ['form' => 1]], $this->fee->forBinding($binding));
	}//end testForBindingDefaultsToLazyPublishedForm()

	/**
	 * A given form is passed through untouched.
	 *
	 * @return void
	 */
	public function testForBindingPassesGivenForm(): void {
		$this->forms->expects($this->never())->method('publishedForm');
		$this->fees->expects($this->once())->method('forBinding')->with(['id' => 'b'], ['x' => 1])->willReturn(null);

		$this->assertNull($this->fee->forBinding(['id' => 'b'], ['x' => 1]));
	}//end testForBindingPassesGivenForm()

	/**
	 * A variant fee that does not apply leaves the base fee.
	 *
	 * @return void
	 */
	public function testPricedKeepsFeeWhenVariantDoesNotApply(): void {
		$this->forms->expects($this->once())->method('getVariantFee')->with(['b' => 1], [])->willReturn(['applies' => false]);

		$this->assertSame(['amount' => 10], $this->fee->priced(['amount' => 10], ['binding' => ['b' => 1]]));
	}//end testPricedKeepsFeeWhenVariantDoesNotApply()

	/**
	 * An applying variant without a fee array prices to nothing.
	 *
	 * @return void
	 */
	public function testPricedReturnsNullWhenVariantHasNoFee(): void {
		$this->forms->method('getVariantFee')->willReturn(['applies' => true, 'fee' => 'nope']);

		$this->assertNull($this->fee->priced(['amount' => 10], ['binding' => [], 'object' => ['k' => 'v']]));
	}//end testPricedReturnsNullWhenVariantHasNoFee()

	/**
	 * An applying variant fee is merged over the base fee.
	 *
	 * @return void
	 */
	public function testPricedMergesVariantFee(): void {
		$this->forms->expects($this->once())->method('getVariantFee')->with([], ['k' => 'v'])
			->willReturn(['applies' => true, 'fee' => ['amount' => 25, 'label' => 'Spoed']]);

		$this->assertSame(
			['amount' => 25, 'currency' => 'EUR', 'label' => 'Spoed'],
			$this->fee->priced(['amount' => 10, 'currency' => 'EUR'], ['binding' => [], 'object' => ['k' => 'v']])
		);
	}//end testPricedMergesVariantFee()

	/**
	 * State and checkout checks delegate to the inner fee service.
	 *
	 * @return void
	 */
	public function testDelegates(): void {
		$this->fees->expects($this->once())->method('stateOf')->with('paid')->willReturn('settled');
		$this->fees->expects($this->once())->method('checkoutAllowed')->with('https://pay.example', ['pay.example'])->willReturn(true);

		$this->assertSame('settled', $this->fee->stateOf('paid'));
		$this->assertTrue($this->fee->checkoutAllowed('https://pay.example', ['pay.example']));
	}//end testDelegates()
}//end class
