<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

// phpcs:disable CustomSniffs.Functions.NamedParameters -- PHPUnit helpers take positional arguments.
// phpcs:disable PEAR.Commenting.FunctionComment.Missing -- arrange/act/assert PHPUnit conventions.

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\SiteCatalogueController;
use OCA\Portaliq\Service\Cms\SiteCatalogueRead;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The two public routes hand the visitor's query to the read and answer its result.
 *
 * @spec openspec/changes/site-reads-catalog-same-origin/specs/portal-federated-search/spec.md
 */
class SiteCatalogueControllerTest extends TestCase {

	/**
	 * Build the controller over a read answer.
	 *
	 * @param array $answer The answer the read gives.
	 * @param array $params The visitor's query.
	 *
	 * @return array{0:SiteCatalogueController,1:\PHPUnit\Framework\MockObject\MockObject} The controller and the read.
	 */
	private function controller(array $answer, array $params): array {
		$request = $this->createMock(IRequest::class);
		$request->method('getParams')->willReturn($params);
		$read = $this->createMock(SiteCatalogueRead::class);
		$read->method('read')->willReturn($answer);

		return [new SiteCatalogueController(appName: 'portaliq', request: $request, read: $read), $read];
	}//end controller()

	/**
	 * The subjects route asks the themes route with the query and answers its body.
	 *
	 * @return void
	 */
	public function testSubjectsAnswersTheThemesBody(): void {
		[$controller, $read] = $this->controller(answer: ['status' => 200, 'body' => ['results' => []]], params: ['featured' => 'true']);
		$read->expects($this->once())->method('read')->with(SiteCatalogueRead::THEMES, ['featured' => 'true']);

		$response = $controller->subjects();

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['results' => []], $response->getData());
	}//end testSubjectsAnswersTheThemesBody()

	/**
	 * An unavailable catalogue answers 503 without its body.
	 *
	 * @return void
	 */
	public function testPublicationsAnswers503WhenTheCatalogueIsUnavailable(): void {
		[$controller] = $this->controller(answer: ['status' => 503, 'body' => null], params: []);

		$response = $controller->publications();

		$this->assertSame(Http::STATUS_SERVICE_UNAVAILABLE, $response->getStatus());
		$this->assertSame(['message' => 'unavailable'], $response->getData());
	}//end testPublicationsAnswers503WhenTheCatalogueIsUnavailable()

	/**
	 * An unknown subject answers 404, not 503, so the page reads "not found".
	 *
	 * @return void
	 */
	public function testAnUnknownSubjectAnswers404(): void {
		[$controller] = $this->controller(answer: ['status' => 404, 'body' => null], params: []);

		$response = $controller->subject(slug: 'nope');

		$this->assertSame(Http::STATUS_NOT_FOUND, $response->getStatus());
	}//end testAnUnknownSubjectAnswers404()

	/**
	 * One subject asks the themes route with its slug and answers the body.
	 *
	 * @return void
	 */
	public function testSubjectAsksTheThemesRouteWithItsSlug(): void {
		[$controller, $read] = $this->controller(answer: ['status' => 200, 'body' => ['slug' => 'parkeren']], params: []);
		$read->expects($this->once())->method('read')->with(SiteCatalogueRead::THEMES . '/parkeren', []);

		$response = $controller->subject(slug: 'parkeren');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['slug' => 'parkeren'], $response->getData());
	}//end testSubjectAsksTheThemesRouteWithItsSlug()

	/**
	 * The publication route asks for the publication under the aggregated endpoint and answers its body.
	 *
	 * @return void
	 */
	public function testPublicationAnswersOnePublication(): void {
		[$controller, $read] = $this->controller(answer: ['status' => 200, 'body' => ['title' => 'Besluit']], params: []);
		$read->expects($this->once())->method('read')->with(SiteCatalogueRead::PUBLICATIONS . '/abc', []);

		$response = $controller->publication(id: 'abc');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['title' => 'Besluit'], $response->getData());
	}//end testPublicationAnswersOnePublication()

	/**
	 * A withdrawn publication answers 410 with its notice, an unknown one 404.
	 *
	 * @return void
	 */
	public function testPublicationAnswersGoneWithItsNoticeAndNotFound(): void {
		[$gone] = $this->controller(answer: ['status' => 410, 'body' => ['withdrawn' => true]], params: []);
		[$missing] = $this->controller(answer: ['status' => 404, 'body' => null], params: []);

		$this->assertSame(Http::STATUS_GONE, $gone->publication(id: 'abc')->getStatus());
		$this->assertSame(['withdrawn' => true], $gone->publication(id: 'abc')->getData());
		$this->assertSame(Http::STATUS_NOT_FOUND, $missing->publication(id: 'abc')->getStatus());
	}//end testPublicationAnswersGoneWithItsNoticeAndNotFound()

	/**
	 * The attachments route asks for the publication's attachments and answers their body.
	 *
	 * @return void
	 */
	public function testAttachmentsAnswersThePublicationsDocuments(): void {
		[$controller, $read] = $this->controller(answer: ['status' => 200, 'body' => ['results' => [['title' => 'Bijlage']]]], params: []);
		$read->expects($this->once())->method('read')->with(SiteCatalogueRead::PUBLICATIONS . '/abc/attachments', []);

		$response = $controller->attachments(id: 'abc');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame('Bijlage', $response->getData()['results'][0]['title']);
	}//end testAttachmentsAnswersThePublicationsDocuments()

	/**
	 * The id or slug in the path is not passed on as a filter too; the rest of the query is.
	 *
	 * @return void
	 */
	public function testTheRouteParameterIsNotPassedOnAsAFilter(): void {
		[$attachments, $read] = $this->controller(answer: ['status' => 200, 'body' => ['results' => []]], params: ['id' => 'abc', '_limit' => '5']);
		$read->expects($this->once())->method('read')->with(SiteCatalogueRead::PUBLICATIONS . '/abc/attachments', ['_limit' => '5']);
		$attachments->attachments(id: 'abc');

		[$subject, $themes] = $this->controller(answer: ['status' => 200, 'body' => ['slug' => 'parkeren']], params: ['slug' => 'parkeren']);
		$themes->expects($this->once())->method('read')->with(SiteCatalogueRead::THEMES . '/parkeren', []);
		$subject->subject(slug: 'parkeren');
	}//end testTheRouteParameterIsNotPassedOnAsAFilter()
}//end class
