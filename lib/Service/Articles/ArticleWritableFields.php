<?php

/**
 * Portaliq Article Writable Fields
 *
 * The part of an article request a client may write: the text fields
 * trimmed, the list fields only when they are lists. Everything else
 * (`author`, `status`, `publishedAt`, the agent mark) is dropped, so
 * only ArticleService sets it.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Articles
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
 * @spec openspec/changes/archive/2026-11-24-marketing-articles-from-pipelinq/specs/marketing-articles/spec.md#requirement-an-article-holds-its-body-as-markdown-and-its-own-identity
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Articles;

/**
 * Keeps the writable fields of an article request.
 *
 * @spec openspec/changes/archive/2026-11-24-marketing-articles-from-pipelinq/specs/marketing-articles/spec.md#requirement-an-article-holds-its-body-as-markdown-and-its-own-identity
 */
final class ArticleWritableFields {
	/**
	 * The text fields a client may set.
	 *
	 * @var array<int, string>
	 */
	private const TEXT = ['title', 'slug', 'summary', 'body', 'heroImage', 'language', 'organisation', 'portalPageRef'];

	/**
	 * The list fields a client may set.
	 *
	 * @var array<int, string>
	 */
	private const LISTS = ['links', 'tags'];

	/**
	 * The writable part of a request: text fields trimmed, list fields only
	 * when they are lists.
	 *
	 * @param array<string, mixed> $payload What the client sent.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-24-marketing-articles-from-pipelinq/specs/marketing-articles/spec.md#requirement-an-article-holds-its-body-as-markdown-and-its-own-identity
	 */
	public function writableOf(array $payload): array {
		$clean = [];
		foreach (self::TEXT as $key) {
			if (array_key_exists($key, $payload) === true && is_scalar($payload[$key]) === true) {
				$clean[$key] = trim((string)$payload[$key]);
			}
		}

		foreach (self::LISTS as $key) {
			if (isset($payload[$key]) === true && is_array($payload[$key]) === true) {
				$clean[$key] = array_values($payload[$key]);
			}
		}

		return $clean;
	}//end writableOf()
}//end class
