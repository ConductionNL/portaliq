<?php

/**
 * Portaliq Receipt Pdf Status
 *
 * The statuses of rendering a submission receipt as a PDF.
 *
 * @category Kernel
 * @package  OCA\Portaliq\Kernel\Contracts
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
 * @spec exclude Structural contract, no functional requirement.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Kernel\Contracts;

/**
 * The status codes receiptPdf() answers with.
 *
 * @spec exclude Structural contract, no functional requirement.
 */
final class ReceiptPdfStatus {
	/**
	 * The PDF was rendered; the answer carries `bytes` and `name`.
	 */
	public const PDF = 'ok';

	/**
	 * No receipt of this subject has that id.
	 */
	public const NOT_FOUND = 'not_found';

	/**
	 * OpenRegister cannot render a PDF here.
	 */
	public const PDF_UNAVAILABLE = 'pdf_unavailable';

	/**
	 * OpenRegister failed to render it.
	 */
	public const PDF_FAILED = 'pdf_failed';
}//end class
