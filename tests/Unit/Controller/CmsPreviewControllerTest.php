<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\CmsPreviewController;
use OCA\Portaliq\Service\Cms\PreviewAccounts;
use OCA\Portaliq\Service\Cms\PreviewPage;
use OCA\Portaliq\Service\PageEditorService;
use OCA\Portaliq\Service\PortalResolver;
use OCP\IRequest;
use OCP\IUser;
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
	private function controller(bool $mayEdit, PreviewAccounts $accounts, ?PreviewPage $preview=null, ?array $site=['slug' => 'open-tilburg']): CmsPreviewController {
		$editor = $this->createMock(PageEditorService::class);
		$editor->method('mayEdit')->willReturn($mayEdit);
		$resolver = $this->createMock(PortalResolver::class);
		$resolver->method('resolve')->willReturn($site);

		return new CmsPreviewController('portaliq', $this->createMock(IRequest::class), $resolver, $editor, $accounts, ($preview ?? $this->createMock(PreviewPage::class)), $this->userSession());
	}//end controller()

	/**
	 * @return IUserSession The signed-in editor `redacteur`.
	 */
	private function userSession(): IUserSession {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('redacteur');
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);

		return $session;
	}//end userSession()

	/**
	 * A page editor reads the page as an offered account, with name and role, never the account id read with.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function testAPageEditorPreviewsAsAnOfferedAccount(): void {
		$offered  = ['id' => 'account:acc-fenna', 'name' => 'Fenna Roelofs', 'role' => 'eigenaar', 'kind' => 'listed', 'account' => 'acc-fenna'];
		$accounts = $this->createMock(PreviewAccounts::class);
		$accounts->method('find')->with(['slug' => 'open-tilburg'], 'account:acc-fenna')->willReturn($offered);
		$preview = $this->createMock(PreviewPage::class);
		$preview->expects($this->once())->method('read')->with(
			$this->anything(),
			['slug' => 'open-tilburg'],
			$offered,
			['app' => 'dossiq', 'page' => 'cases', 'editor' => 'redacteur']
		)->willReturn(['page' => ['id' => 'cases'], 'collections' => [], 'rows' => []]);

		$response = $this->controller(true, $accounts, $preview)->preview('account:acc-fenna', 'dossiq', 'cases');

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['id' => 'account:acc-fenna', 'name' => 'Fenna Roelofs', 'role' => 'eigenaar', 'kind' => 'listed'], $response->getData()['account']);
		$this->assertSame('private, no-store', $response->getHeaders()['Cache-Control']);
	}//end testAPageEditorPreviewsAsAnOfferedAccount()

	/**
	 * An account the portal does not offer is refused like an unknown one, and nothing is read.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function testAnAccountNotOfferedIsRefusedLikeAnUnknownOne(): void {
		$accounts = $this->createMock(PreviewAccounts::class);
		$accounts->method('find')->willReturn(null);
		$preview = $this->createMock(PreviewPage::class);
		$preview->expects($this->never())->method('read');

		$notOffered = $this->controller(true, $accounts, $preview)->preview('account:acc-somebody-else', 'dossiq', 'cases');
		$unknown    = $this->controller(true, $accounts, $preview)->preview('account:does-not-exist', 'dossiq', 'cases');

		$this->assertSame(404, $notOffered->getStatus());
		$this->assertSame([$unknown->getStatus(), $unknown->getData()], [$notOffered->getStatus(), $notOffered->getData()]);
	}//end testAnAccountNotOfferedIsRefusedLikeAnUnknownOne()

	/**
	 * A non-editor is refused before any account is looked up.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-preview-account-must-be-one-the-portal-offers-for-preview-read-only-and-logged-req-mpg-009
	 */
	public function testANonEditorCannotPreview(): void {
		$accounts = $this->createMock(PreviewAccounts::class);
		$accounts->expects($this->never())->method('find');
		$preview = $this->createMock(PreviewPage::class);
		$preview->expects($this->never())->method('read');

		$this->assertSame(403, $this->controller(false, $accounts, $preview)->preview('account:acc-fenna', 'dossiq', 'cases')->getStatus());
	}//end testANonEditorCannotPreview()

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

	public function testOnAnUnknownPortalNothingIsOfferedAndNothingPreviewed(): void {
		$accounts = $this->createMock(PreviewAccounts::class);
		$accounts->expects($this->never())->method('offered');
		$accounts->expects($this->never())->method('find');
		$preview = $this->createMock(PreviewPage::class);
		$preview->expects($this->never())->method('read');
		$controller = $this->controller(true, $accounts, $preview, null);

		$listed = $controller->previewAccounts(portal: 'bestaat-niet');
		$shown  = $controller->preview('account:acc-fenna', 'dossiq', 'cases', 'bestaat-niet');

		$this->assertSame([200, ['accounts' => []]], [$listed->getStatus(), $listed->getData()]);
		$this->assertSame([404, ['error' => 'not_found']], [$shown->getStatus(), $shown->getData()]);
	}//end testOnAnUnknownPortalNothingIsOfferedAndNothingPreviewed()

	public function testAPageTheAccountDoesNotGetIsNotFound(): void {
		$accounts = $this->createMock(PreviewAccounts::class);
		$accounts->method('find')->willReturn(['id' => 'account:acc-fenna', 'name' => 'Fenna Roelofs', 'role' => 'eigenaar', 'kind' => 'listed', 'account' => 'acc-fenna']);
		$preview = $this->createMock(PreviewPage::class);
		$preview->expects($this->once())->method('read')->willReturn(null);

		$response = $this->controller(true, $accounts, $preview)->preview('account:acc-fenna', 'dossiq', 'elders');

		$this->assertSame([404, ['error' => 'not_found']], [$response->getStatus(), $response->getData()]);
		$this->assertSame('private, no-store', $response->getHeaders()['Cache-Control']);
	}//end testAPageTheAccountDoesNotGetIsNotFound()
}//end class
