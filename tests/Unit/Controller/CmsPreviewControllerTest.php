<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\CmsPreviewController;
use OCA\Portaliq\Service\Cms\PreviewAccounts;
use OCA\Portaliq\Service\Cms\PreviewPage;
use OCA\Portaliq\Service\PageEditorService;
use OCA\Portaliq\Service\PortalResolver;
use OCP\IRequest;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

/**
 * The preview account list is for page editors only (mijn-pages-on-grid REQ-MPG-009).
 *
 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
 */
class CmsPreviewControllerTest extends TestCase {

	/**
	 * @param bool            $mayEdit  Whether the caller may edit.
	 * @param PreviewAccounts $accounts The offer.
	 *
	 * @return CmsPreviewController The controller.
	 */
	private function controller(bool $mayEdit, PreviewAccounts $accounts): CmsPreviewController {
		$editor = $this->createMock(PageEditorService::class);
		$editor->method('mayEdit')->willReturn($mayEdit);
		$resolver = $this->createMock(PortalResolver::class);
		$resolver->method('resolve')->willReturn(['slug' => 'open-tilburg']);

		return new CmsPreviewController('portaliq', $this->createMock(IRequest::class), $resolver, $editor, $accounts, $this->createMock(PreviewPage::class), $this->createMock(IUserSession::class));
	}//end controller()

	/**
	 * A page editor gets name, role and kind, never the account the server reads with.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function testAPageEditorGetsTheOfferedAccounts(): void {
		$accounts = $this->createMock(PreviewAccounts::class);
		$accounts->expects($this->once())->method('offered')->with(['slug' => 'open-tilburg'])->willReturn([
			['id' => 'account:acc-fenna', 'name' => 'Fenna Roelofs', 'role' => 'eigenaar', 'kind' => 'listed', 'account' => 'acc-fenna'],
		]);

		$response = $this->controller(true, $accounts)->previewAccounts();

		$this->assertSame(['accounts' => [['id' => 'account:acc-fenna', 'name' => 'Fenna Roelofs', 'role' => 'eigenaar', 'kind' => 'listed']]], $response->getData());
		$this->assertSame('private, no-store', $response->getHeaders()['Cache-Control']);
	}//end testAPageEditorGetsTheOfferedAccounts()

	/**
	 * Anybody else gets a 403 and nothing is read.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function testAnybodyElseIsRefused(): void {
		$accounts = $this->createMock(PreviewAccounts::class);
		$accounts->expects($this->never())->method('offered');

		$this->assertSame(403, $this->controller(false, $accounts)->previewAccounts()->getStatus());
	}//end testAnybodyElseIsRefused()
}//end class
