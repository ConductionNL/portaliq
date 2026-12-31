<?php

/**
 * PlainTextBlocks: the text widgets of the plain site page.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @covers \OCA\Portaliq\Service\Cms\PlainTextBlocks
 * @uses   \OCA\Portaliq\Service\Cms\PlainAddress
 *
 * phpcs:disable CustomSniffs.Functions.NamedParameters
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Cms;

use OCA\Portaliq\Service\Cms\PlainAddress;
use OCA\Portaliq\Service\Cms\PlainMarkdown;
use OCA\Portaliq\Service\Cms\PlainTextBlocks;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\Cms\PlainTextBlocks
 * @uses   \OCA\Portaliq\Service\Cms\PlainAddress
 */
class PlainTextBlocksTest extends TestCase {

	private PlainMarkdown&MockObject $markdown;

	private PlainTextBlocks $blocks;

	protected function setUp(): void {
		$this->markdown = $this->createMock(PlainMarkdown::class);
		$this->blocks = new PlainTextBlocks($this->markdown);
	}

	public function testMarkdownBlockRendersTrimmedText(): void {
		$this->markdown->expects($this->once())->method('render')->with('# Hi')->willReturn('<h1>Hi</h1>');

		$this->assertSame(['kind' => 'html', 'html' => '<h1>Hi</h1>'], $this->blocks->markdownBlock(['markdown' => '  # Hi  ']));
	}

	public function testMarkdownBlockIsNullWhenEmpty(): void {
		$this->markdown->expects($this->once())->method('render')->with('')->willReturn('');

		$this->assertNull($this->blocks->markdownBlock(['markdown' => ['not', 'text']]));
	}

	public function testHeadingBlockDefaultsToLevelTwo(): void {
		$this->assertSame(['kind' => 'heading', 'level' => 2, 'text' => 'Title'], $this->blocks->headingBlock(['text' => ' Title ']));
	}

	public function testHeadingBlockClampsLevel(): void {
		$this->assertSame(6, $this->blocks->headingBlock(['text' => 'T', 'level' => '9'])['level']);
		$this->assertSame(1, $this->blocks->headingBlock(['text' => 'T', 'level' => 0])['level']);
		$this->assertSame(3, $this->blocks->headingBlock(['text' => 'T', 'level' => 3.7])['level']);
		$this->assertSame(2, $this->blocks->headingBlock(['text' => 'T', 'level' => 'big'])['level']);
	}

	public function testHeadingBlockNullWithoutText(): void {
		$this->assertNull($this->blocks->headingBlock([]));
		$this->assertNull($this->blocks->headingBlock(['text' => '   ']));
	}

	public function testHeadingBlockAcceptsNumericText(): void {
		$this->assertSame('42', $this->blocks->headingBlock(['text' => 42])['text']);
	}

	public function testParagraphBlock(): void {
		$this->assertSame(['kind' => 'paragraph', 'text' => 'Body', 'lead' => false], $this->blocks->paragraphBlock(['text' => 'Body']));
		$this->assertTrue($this->blocks->paragraphBlock(['text' => 'Body', 'lead' => true])['lead']);
		$this->assertFalse($this->blocks->paragraphBlock(['text' => 'Body', 'lead' => 'yes'])['lead']);
		$this->assertNull($this->blocks->paragraphBlock(['text' => null]));
	}

	public function testListBlockReadsStringsAndTitledLines(): void {
		$result = $this->blocks->listBlock([
			'ordered' => true,
			'items' => [
				' One ',
				['title' => 'Two', 'text' => ' second '],
				['text' => 'no title'],
				'',
				true,
			],
		]);

		$this->assertSame([
			'kind' => 'list',
			'ordered' => true,
			'items' => [
				['title' => 'One', 'text' => ''],
				['title' => 'Two', 'text' => 'second'],
			],
		], $result);
	}

	public function testListBlockNullWithoutLines(): void {
		$this->assertNull($this->blocks->listBlock(['items' => 'not a list']));
		$this->assertNull($this->blocks->listBlock(['items' => ['', ['text' => 'x']]]));
	}

	public function testListBlockUnorderedByDefault(): void {
		$this->assertFalse($this->blocks->listBlock(['items' => ['a']])['ordered']);
	}

	public function testLinksBlockKeepsLinkableAddresses(): void {
		$address = new PlainAddress('/site', '');
		$result = $this->blocks->linksBlock([
			'heading' => ' Links ',
			'intro' => 'Read on',
			'links' => [
				'not an array',
				['href' => 'javascript:alert(1)', 'label' => 'Bad'],
				['href' => 'https://example.org', 'label' => 'Example', 'description' => ' Desc '],
				['href' => 'mailto:a@b.nl'],
				['href' => '/afval?x=1'],
			],
		], $address);

		$this->assertSame([
			'kind' => 'links',
			'heading' => 'Links',
			'intro' => 'Read on',
			'links' => [
				['label' => 'Example', 'href' => 'https://example.org', 'description' => 'Desc'],
				['label' => 'mailto:a@b.nl', 'href' => 'mailto:a@b.nl', 'description' => ''],
				['label' => '/afval?x=1', 'href' => '/site/plain?route=/afval&x=1', 'description' => ''],
			],
			'note' => '',
		], $result);
	}

	/**
	 * @spec openspec/changes/archive/2026-12-31-documents-head-band/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-its-heading-as-an-eyebrow-an-icon-before-each-link-and-a-note-under-its-links
	 */
	public function testLinksBlockKeepsTheNoteUnderTheLinks(): void {
		$address = new PlainAddress('/site', '');
		$result = $this->blocks->linksBlock([
			'heading' => 'Mappen',
			'headingLook' => 'eyebrow',
			'linkIcon' => 'folder',
			'note' => ' Mis je een document? Vraag het via een ticket. ',
			'links' => [['href' => '/documenten', 'label' => 'Alles']],
		], $address);

		$this->assertSame('Mis je een document? Vraag het via een ticket.', $result['note']);
		$this->assertSame('Mappen', $result['heading']);
		$this->assertSame(['Alles'], array_column($result['links'], 'label'));
		$this->assertSame('', $this->blocks->linksBlock(['links' => [['href' => '/documenten', 'label' => 'Alles']]], $address)['note']);
	}

	public function testLinksBlockListsTheLinksOfEveryGroup(): void {
		$address = new PlainAddress('/site', '');
		$result = $this->blocks->linksBlock([
			'display' => 'grid',
			'groups' => [
				['heading' => 'Wonen', 'links' => [['href' => '/verhuizing', 'label' => 'Verhuizing doorgeven', 'topics' => ['wonen']]]],
				'not a group',
				['heading' => 'Reizen', 'links' => [['href' => '/paspoort', 'label' => 'Paspoort aanvragen']]],
			],
		], $address);

		$this->assertSame(
			['Verhuizing doorgeven', 'Paspoort aanvragen'],
			array_column($result['links'], 'label')
		);
	}

	/**
	 * @spec openspec/changes/link-list-footer/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-a-footer-under-its-links
	 */
	public function testLinksBlockListsTheFooterLinkLast(): void {
		$address = new PlainAddress('/site', '');
		$result = $this->blocks->linksBlock([
			'display' => 'side',
			'links' => [['href' => '/documenten', 'label' => 'Documenten']],
			'footer' => ['caption' => 'Je organisatie', 'text' => '{organisationName}', 'link' => ['label' => 'Naar Team', 'href' => '/team']],
		], $address);

		$this->assertSame(['Documenten', 'Naar Team'], array_column($result['links'], 'label'));
		$this->assertNull($this->blocks->linksBlock(['footer' => ['caption' => 'Je organisatie']], $address));
	}

	public function testLinksBlockNullWithoutLinks(): void {
		$address = new PlainAddress('/site', '');
		$this->assertNull($this->blocks->linksBlock(['links' => null], $address));
		$this->assertNull($this->blocks->linksBlock(['links' => [['href' => 'ftp://x']]], $address));
	}
}
