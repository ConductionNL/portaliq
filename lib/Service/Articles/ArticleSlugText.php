<?php

/**
 * Portaliq Article Slug Text
 *
 * A string reduced to the article schema's slug pattern: ASCII, lower case,
 * runs of anything else turned into one dash, at most 255 characters.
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
 * Turns a title or a client's slug into a slug.
 *
 * @spec openspec/changes/archive/2026-11-24-marketing-articles-from-pipelinq/specs/marketing-articles/spec.md#requirement-an-article-holds-its-body-as-markdown-and-its-own-identity
 */
final class ArticleSlugText {
	/**
	 * A string reduced to the schema's slug pattern, at most 255 characters.
	 *
	 * @param string $value The raw value.
	 *
	 * @return string The slug, or '' when nothing survives.
	 *
	 * @spec openspec/changes/archive/2026-11-24-marketing-articles-from-pipelinq/specs/marketing-articles/spec.md#requirement-an-article-holds-its-body-as-markdown-and-its-own-identity
	 */
	public function slugOf(string $value): string {
		$ascii = iconv('UTF-8', 'ASCII//TRANSLIT', $value);
		if ($ascii === false) {
			$ascii = $value;
		}

		$dashed = preg_replace('/[^a-z0-9]+/', '-', strtolower($ascii));
		if (is_string($dashed) === false) {
			return '';
		}

		return trim(substr(trim($dashed, '-'), 0, 255), '-');
	}//end slugOf()
}//end class
