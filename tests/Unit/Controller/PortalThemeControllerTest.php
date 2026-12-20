<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PortalThemeController;
use OCA\Portaliq\Service\Tenancy\PortalAdminScope;
use OCA\Portaliq\Service\Theme\PortalThemeChoice;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * nldesign-theme-integration: the theme picker's routes answer 404 for an
 * unknown portal, 422 for a refused set with the reason, 502 for a failed
 * write, and carry no opt-out attribute, so Nextcloud keeps them admin-only.
 *
 * @spec openspec/changes/archive/2026-12-02-nldesign-theme-integration/specs/nldesign-theme-integration/spec.md
 */
class PortalThemeControllerTest extends TestCase {

	/**
	 * The choice double.
	 *
	 * @var PortalThemeChoice&MockObject
	 */
	private $choice;

	/**
	 * The admin scope double.
	 *
	 * @var PortalAdminScope&MockObject
	 */
	private $scope;

	public function testAnUnknownPortalIs404(): void {
		$controller = $this->controller(portal: null);

		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->index(slug: 'nope')->getStatus());
		$this->assertSame(Http::STATUS_NOT_FOUND, $controller->update(slug: 'nope', theme: 'vng')->getStatus());
	}//end testAnUnknownPortalIs404()

	public function testTheListIsServedForAKnownPortal(): void {
		$controller = $this->controller(portal: ['slug' => 'gemeente']);
		$this->choice->method('listFor')->willReturn(['current' => 'vng', 'currentResolves' => true, 'sets' => []]);

		$response = $controller->index(slug: 'gemeente');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('vng', $response->getData()['current']);
	}//end testTheListIsServedForAKnownPortal()

	public function testARefusedSetIs422WithTheReason(): void {
		$controller = $this->controller(portal: ['slug' => 'gemeente']);
		$this->choice->method('choose')->willReturn(['error' => 'contrast', 'verdict' => ['findings' => [['token' => '--x']]]]);

		$response = $controller->update(slug: 'gemeente', theme: 'faint');

		$this->assertSame(Http::STATUS_UNPROCESSABLE_ENTITY, $response->getStatus());
		$this->assertSame('contrast', $response->getData()['error']);
		// The failing tokens come back with the refusal, so the widget can
		// name them before "Use it anyway".
		$this->assertSame([['token' => '--x']], $response->getData()['verdict']['findings']);
	}//end testARefusedSetIs422WithTheReason()

	public function testTheConfirmationIsPassedOn(): void {
		$controller = $this->controller(portal: ['slug' => 'gemeente'], acceptFindings: true);
		$this->choice->method('choose')->willReturn(['error' => 'contrast', 'verdict' => ['findings' => [['token' => '--x']]]]);
		$this->choice->expects($this->once())
			->method('chooseConfirmingFindings')
			->with($this->anything(), $this->equalTo('faint'))
			->willReturn(['portal' => ['slug' => 'gemeente', 'theme' => 'faint']]);
		$this->choice->method('listFor')->willReturn(['current' => 'faint', 'currentResolves' => true, 'sets' => []]);

		$this->assertSame(Http::STATUS_OK, $controller->update(slug: 'gemeente', theme: 'faint')->getStatus());
	}//end testTheConfirmationIsPassedOn()

	public function testAFailedWriteIs502(): void {
		$controller = $this->controller(portal: ['slug' => 'gemeente']);
		$this->choice->method('choose')->willReturn(['error' => 'save_failed']);

		$this->assertSame(Http::STATUS_BAD_GATEWAY, $controller->update(slug: 'gemeente', theme: 'vng')->getStatus());
	}//end testAFailedWriteIs502()

	public function testBothRoutesAreOpenToThePortalsOwnAdministratorsOnly(): void {
		foreach (['index', 'update'] as $method) {
			$attributes = array_map(
				static fn ($attribute): string => $attribute->getName(),
				(new ReflectionMethod(PortalThemeController::class, $method))->getAttributes()
			);
			$this->assertContains('OCP\\AppFramework\\Http\\Attribute\\NoAdminRequired', $attributes);
			$this->assertSame([], array_values(array_filter($attributes, static fn (string $name): bool => str_contains($name, 'PublicPage'))));
		}
	}//end testBothRoutesAreOpenToThePortalsOwnAdministratorsOnly()

	public function testAPortalTheCallerMayNotAdministerIs404AndNothingIsSaved(): void {
		$controller = $this->controller(portal: ['slug' => 'utrecht', 'adminGroups' => ['utrecht-beheer']], mayAdminister: false);
		$this->choice->expects($this->never())->method('listFor');
		$this->choice->expects($this->never())->method('choose');
		$this->choice->expects($this->never())->method('chooseConfirmingFindings');

		$index = $controller->index(slug: 'utrecht');
		$update = $controller->update(slug: 'utrecht', theme: 'vng');

		$this->assertSame(Http::STATUS_NOT_FOUND, $index->getStatus());
		$this->assertSame(['error' => 'portal_not_found'], $index->getData(), 'the same answer as an unknown portal');
		$this->assertSame(Http::STATUS_NOT_FOUND, $update->getStatus());
		$this->assertSame(['error' => 'portal_not_found'], $update->getData());
	}//end testAPortalTheCallerMayNotAdministerIs404AndNothingIsSaved()

	public function testTheScopeIsAskedAboutThePortalTheSlugFound(): void {
		$portal = ['slug' => 'zeist', 'adminGroups' => ['zeist-beheer']];
		$controller = $this->controller(portal: $portal, mayAdminister: null);
		$this->scope->expects($this->once())->method('mayAdminister')->with($portal)->willReturn(true);
		$this->choice->method('listFor')->willReturn(['current' => 'vng', 'currentResolves' => true, 'sets' => []]);

		$this->assertSame(Http::STATUS_OK, $controller->index(slug: 'zeist')->getStatus());
	}//end testTheScopeIsAskedAboutThePortalTheSlugFound()

	/**
	 * The controller over a choice double.
	 *
	 * @param array<string, mixed>|null $portal         The portal the slug finds.
	 * @param bool                      $acceptFindings What the request says about confirming.
	 * @param bool|null                 $mayAdminister  What the scope answers; null leaves it to the test.
	 *
	 * @return PortalThemeController
	 */
	private function controller(?array $portal, bool $acceptFindings = false, ?bool $mayAdminister = true): PortalThemeController {
		$this->choice = $this->getMockBuilder(PortalThemeChoice::class)
			->disableOriginalConstructor()
			->onlyMethods(['portalBySlug', 'listFor', 'choose', 'chooseConfirmingFindings'])
			->getMock();
		$this->choice->method('portalBySlug')->willReturn($portal);

		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(
			static fn (string $key, mixed $default = null): mixed => ($key === 'acceptFindings' ? $acceptFindings : $default)
		);

		$this->scope = $this->createMock(PortalAdminScope::class);
		if ($mayAdminister !== null) {
			$this->scope->method('mayAdminister')->willReturn($mayAdminister);
		}

		return new PortalThemeController($request, $this->choice, $this->scope);
	}//end controller()

}//end class
