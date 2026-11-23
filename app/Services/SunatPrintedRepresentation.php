<?php

namespace App\Services;

use App\Models\Transaction;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class SunatPrintedRepresentation
{
    private const ACCEPTED_STATES = ['aceptado', 'aceptado_observado'];

    /**
     * Enrich a regular POS receipt only when the sale has an accepted CPE.
     * Any unavailable module/table/file leaves the original receipt untouched.
     */
    public function decorate(array $receipt, Transaction $transaction, mixed $businessDetails): array
    {
        try {
            $comprobante = $this->findAcceptedComprobante($transaction);
            if ($comprobante === null) {
                return $receipt;
            }

            $xml = $this->readSignedXml($comprobante);
            if ($xml === null) {
                return $this->markPrintUnavailable($receipt, $comprobante);
            }

            $xmlData = $this->extractFromXml($xml);
            if (! $this->hasRequiredSignedXmlData($xmlData)) {
                return $this->markPrintUnavailable($receipt, $comprobante);
            }

            $cpeData = $this->buildCpeData($comprobante, $xmlData);

            return $this->applyCpeData($receipt, $cpeData);
        } catch (Throwable $exception) {
            report($exception);

            return isset($comprobante) && $comprobante !== null
                ? $this->markPrintUnavailable($receipt, $comprobante)
                : $receipt;
        }
    }

    private function markPrintUnavailable(array $receipt, object $comprobante): array
    {
        $documentType = (string) ($this->property($comprobante, 'tipo_doc') ?? '');
        $series = (string) ($this->property($comprobante, 'serie') ?? '');
        $correlative = (string) ($this->property($comprobante, 'correlativo') ?? '');

        $receipt['sunat_is_cpe'] = true;
        $receipt['sunat_print_error'] = 'El CPE fue aceptado, pero su XML firmado no está disponible o es inválido. '
            .'No entregue esta impresión como representación fiscal; recupere el archivo y vuelva a imprimir.';
        $receipt['invoice_heading'] = $this->documentHeading($documentType);
        $receipt['invoice_no_prefix'] = 'N.º';
        $receipt['invoice_no'] = trim($series.'-'.$correlative, '-');

        return $receipt;
    }

    /**
     * Build the ten SUNAT QR fields in the order defined by Annex VI, section 6.4.
     */
    public function buildQrPayload(array $data): string
    {
        $customerDocumentType = trim((string) ($data['customer_document_type'] ?? ''));
        $customerDocumentNumber = trim((string) ($data['customer_document_number'] ?? ''));

        if ($customerDocumentType === '0' && in_array($customerDocumentNumber, ['', '-', '00000000'], true)) {
            $customerDocumentType = '';
            $customerDocumentNumber = '';
        }

        $fields = [
            $data['issuer_ruc'] ?? '',
            $data['document_type'] ?? '',
            $data['series'] ?? '',
            $data['correlative'] ?? '',
            $data['igv'] ?? '',
            $data['total'] ?? '',
            $data['issue_date'] ?? '',
            $customerDocumentType,
            $customerDocumentNumber,
            $data['digest_value'] ?? '',
        ];

        return implode('|', array_map($this->sanitizeQrField(...), $fields));
    }

    /**
     * Extract only the fields required by the printed representation.
     * Namespace-agnostic XPath keeps this compatible with Greenter UBL output.
     */
    public function extractFromXml(string $xml): array
    {
        if (trim($xml) === '') {
            return [];
        }

        $previousErrors = libxml_use_internal_errors(true);

        try {
            $document = new DOMDocument;
            if (! $document->loadXML($xml, LIBXML_NONET | LIBXML_NOBLANKS)) {
                return [];
            }

            $xpath = new DOMXPath($document);
            $customerDocumentNode = $this->firstNode($xpath, [
                '/*[local-name()="Invoice"]/*[local-name()="AccountingCustomerParty"]/*[local-name()="Party"]/*[local-name()="PartyIdentification"]/*[local-name()="ID"]',
                '/*[local-name()="Invoice"]/*[local-name()="AccountingCustomerParty"]/*[local-name()="CustomerAssignedAccountID"]',
                '/*[local-name()="Invoice"]/*[local-name()="AccountingCustomerParty"]/*[local-name()="AdditionalAccountID"]',
            ]);

            return [
                'document_id' => $this->firstValue($xpath, '/*[local-name()="Invoice"]/*[local-name()="ID"]'),
                'document_type' => $this->firstValue($xpath, '/*[local-name()="Invoice"]/*[local-name()="InvoiceTypeCode"]'),
                'issue_date' => $this->firstValue($xpath, '/*[local-name()="Invoice"]/*[local-name()="IssueDate"]'),
                'currency_code' => $this->firstValue($xpath, '/*[local-name()="Invoice"]/*[local-name()="DocumentCurrencyCode"]'),
                'issuer_ruc' => $this->firstValue($xpath, [
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingSupplierParty"]/*[local-name()="Party"]/*[local-name()="PartyIdentification"]/*[local-name()="ID"]',
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingSupplierParty"]/*[local-name()="CustomerAssignedAccountID"]',
                ]),
                'issuer_legal_name' => $this->firstValue($xpath, [
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingSupplierParty"]/*[local-name()="Party"]/*[local-name()="PartyLegalEntity"]/*[local-name()="RegistrationName"]',
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingSupplierParty"]/*[local-name()="Party"]/*[local-name()="PartyName"]/*[local-name()="Name"]',
                ]),
                'issuer_address' => $this->firstValue($xpath, [
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingSupplierParty"]/*[local-name()="Party"]/*[local-name()="PartyLegalEntity"]/*[local-name()="RegistrationAddress"]/*[local-name()="AddressLine"]/*[local-name()="Line"]',
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingSupplierParty"]/*[local-name()="Party"]/*[local-name()="PostalAddress"]/*[local-name()="AddressLine"]/*[local-name()="Line"]',
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingSupplierParty"]/*[local-name()="Party"]/*[local-name()="PartyLegalEntity"]/*[local-name()="RegistrationAddress"]/*[local-name()="StreetName"]',
                ]),
                'customer_document_type' => $customerDocumentNode instanceof DOMElement
                    ? trim($customerDocumentNode->getAttribute('schemeID'))
                    : '',
                'customer_document_number' => $customerDocumentNode === null
                    ? ''
                    : trim($customerDocumentNode->textContent),
                'customer_name' => $this->firstValue($xpath, [
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingCustomerParty"]/*[local-name()="Party"]/*[local-name()="PartyLegalEntity"]/*[local-name()="RegistrationName"]',
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingCustomerParty"]/*[local-name()="Party"]/*[local-name()="PartyName"]/*[local-name()="Name"]',
                ]),
                'customer_address' => $this->firstValue($xpath, [
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingCustomerParty"]/*[local-name()="Party"]/*[local-name()="PartyLegalEntity"]/*[local-name()="RegistrationAddress"]/*[local-name()="AddressLine"]/*[local-name()="Line"]',
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingCustomerParty"]/*[local-name()="Party"]/*[local-name()="PostalAddress"]/*[local-name()="AddressLine"]/*[local-name()="Line"]',
                    '/*[local-name()="Invoice"]/*[local-name()="AccountingCustomerParty"]/*[local-name()="Party"]/*[local-name()="PartyLegalEntity"]/*[local-name()="RegistrationAddress"]/*[local-name()="StreetName"]',
                ]),
                'igv' => $this->extractIgv($xpath),
                'total' => $this->firstValue($xpath, [
                    '/*[local-name()="Invoice"]/*[local-name()="LegalMonetaryTotal"]/*[local-name()="PayableAmount"]',
                    '/*[local-name()="Invoice"]/*[local-name()="LegalMonetaryTotal"]/*[local-name()="TaxInclusiveAmount"]',
                ]),
                'digest_value' => $this->firstValue($xpath, [
                    '//*[local-name()="Signature"]//*[local-name()="Reference"]/*[local-name()="DigestValue"]',
                    '//*[local-name()="DigestValue"]',
                ]),
                'vehicle_plate' => $this->extractVehiclePlate($xpath),
                'invoice_lines' => $this->extractInvoiceLines($xpath),
                'print_details' => $this->extractPrintDetails($xpath),
            ];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }
    }

    private function hasRequiredSignedXmlData(array $data): bool
    {
        foreach ([
            'document_id',
            'document_type',
            'issue_date',
            'currency_code',
            'issuer_ruc',
            'issuer_legal_name',
            'issuer_address',
            'igv',
            'total',
            'digest_value',
        ] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                return false;
            }
        }

        return ! empty($data['invoice_lines']) && is_array($data['invoice_lines']);
    }

    /**
     * Apply already-normalized CPE data. Kept public so the compatibility
     * contract can be unit-tested without a database or filesystem.
     */
    public function applyCpeData(array $receipt, array $cpeData): array
    {
        if (empty($cpeData['document_id'])) {
            return $receipt;
        }

        $documentType = (string) ($cpeData['document_type'] ?? '');
        $receipt['sunat_is_cpe'] = true;
        $receipt['sunat_document_type'] = $documentType;
        $receipt['sunat_print_details'] = $cpeData['print_details'] ?? [];
        $receipt['total_in_words'] = $receipt['sunat_print_details']['amount_in_words'] ?? '';
        $receipt['sunat_qr_payload'] = $this->buildQrPayload($cpeData);
        $receipt['sunat_qr_error_correction'] = 'Q';
        $receipt['sunat_digest_value'] = $cpeData['digest_value'] ?? '';
        $receipt['sunat_currency_code'] = $cpeData['currency_code'] ?? '';
        $receipt['sunat_igv'] = $cpeData['igv'] ?? '';
        $receipt['sunat_total'] = $cpeData['total'] ?? '';
        $receipt['sunat_subtotal'] = number_format(array_sum(array_map(
            static fn (array $line): float => (float) ($line['line_total_exc_tax_uf'] ?? 0),
            $cpeData['invoice_lines'] ?? []
        )), 2, '.', '');
        $receipt['sunat_vehicle_plate'] = $cpeData['vehicle_plate'] ?? '';
        $receipt['sunat_printed_legend'] = $this->printedLegend($documentType);
        $receipt['lines'] = $cpeData['invoice_lines'];
        $receipt['design'] = 'sunat';

        $receipt['invoice_heading'] = $this->documentHeading($documentType);
        $receipt['invoice_no_prefix'] = 'N.º';
        $receipt['invoice_no'] = $cpeData['document_id'];
        $receipt['date_label'] = 'Fecha de emisión:';
        $receipt['invoice_date'] = $cpeData['issue_date'] ?? $receipt['invoice_date'] ?? '';
        $receipt['customer_label'] = 'Cliente:';
        $receipt['table_product_label'] = 'Descripción';
        $receipt['table_qty_label'] = 'Cant.';
        $receipt['table_unit_price_label'] = 'Precio unit.';
        $receipt['table_subtotal_label'] = 'Importe';
        $receipt['sub_total_label'] = 'Subtotal:';
        $receipt['discount_label'] = 'Descuento:';
        $receipt['tax_label'] = 'IGV:';
        $receipt['total_label'] = 'Total:';
        $receipt['total_paid_label'] = 'Pagado:';
        $receipt['total_due_label'] = 'Saldo:';

        // Una representación fiscal muestra sólo los datos sustentados por el
        // XML firmado. Las opciones genéricas del ticket interno no se borran
        // de la configuración; simplemente no se mezclan con el CPE.
        foreach ([
            'client_id_label', 'client_id', 'customer_custom_fields',
            'location_custom_fields', 'sales_person_label', 'sales_person',
            'commission_agent_label', 'commission_agent', 'customer_rp_label',
            'types_of_service_label', 'types_of_service', 'table_label', 'table',
            'waiter_label', 'waiter', 'shipping_custom_field_1_label',
            'shipping_custom_field_1_value', 'shipping_custom_field_2_label',
            'shipping_custom_field_2_value', 'shipping_custom_field_3_label',
            'shipping_custom_field_3_value', 'shipping_custom_field_4_label',
            'shipping_custom_field_4_value', 'shipping_custom_field_5_label',
            'shipping_custom_field_5_value',
        ] as $field) {
            $receipt[$field] = '';
        }

        foreach ([
            'show_barcode', 'barcode', 'show_brand', 'show_sku', 'show_cat_code',
            'show_sale_description', 'show_image', 'show_reward_point',
            'show_previous_bal',
        ] as $field) {
            $receipt[$field] = false;
        }

        if (! empty($cpeData['issuer_legal_name'])) {
            $receipt['business_name'] = $this->sanitizeDisplayText($cpeData['issuer_legal_name']);
            $receipt['display_name'] = $receipt['business_name'];
        }

        if (! empty($cpeData['issuer_address'])) {
            $receipt['address'] = $this->sanitizeDisplayText($cpeData['issuer_address']);
        }

        if (! empty($cpeData['issuer_ruc'])) {
            $receipt['tax_label1'] = 'RUC:';
            $receipt['tax_info1'] = $this->sanitizeDisplayText($cpeData['issuer_ruc']);
        }

        if (! empty($cpeData['customer_name'])) {
            $receipt['customer_name'] = $this->sanitizeDisplayText($cpeData['customer_name']);
        }
        $receipt['sunat_customer_address'] = ! empty($cpeData['customer_address'])
            ? $this->sanitizeDisplayText($cpeData['customer_address'])
            : '';

        $customerDocumentType = (string) ($cpeData['customer_document_type'] ?? '');
        $customerDocumentNumber = (string) ($cpeData['customer_document_number'] ?? '');
        if ($customerDocumentType !== '0' && $customerDocumentNumber !== '') {
            $receipt['customer_tax_label'] = $this->customerDocumentLabel($customerDocumentType).':';
            $receipt['customer_tax_number'] = $this->sanitizeDisplayText($customerDocumentNumber);
        } elseif ($customerDocumentType === '0') {
            $receipt['customer_tax_label'] = '';
            $receipt['customer_tax_number'] = '';
        }

        // Keep the legacy array shape for direct/network printers. With a single
        // element, clients that implode it still receive the exact pipe payload.
        $receipt['show_qr_code'] = true;
        $receipt['qr_code_text'] = $receipt['sunat_qr_payload'];
        $receipt['qr_code_details'] = [$receipt['sunat_qr_payload']];

        return $receipt;
    }

    private function findAcceptedComprobante(Transaction $transaction): ?object
    {
        if (empty($transaction->id) || empty($transaction->business_id) || ! Schema::hasTable('facturacion_comprobantes')) {
            return null;
        }

        return DB::table('facturacion_comprobantes')
            ->where('transaction_id', $transaction->id)
            ->where('business_id', $transaction->business_id)
            ->whereIn('estado', self::ACCEPTED_STATES)
            ->orderByDesc('enviado_at')
            ->orderByDesc('id')
            ->first();
    }

    private function readSignedXml(object $comprobante): ?string
    {
        $inlineXml = $this->property($comprobante, 'xml_content') ?? $this->property($comprobante, 'xml');
        if (is_string($inlineXml) && str_starts_with(ltrim($inlineXml), '<')) {
            return $inlineXml;
        }

        $path = (string) ($this->property($comprobante, 'xml_path') ?? '');
        if ($path === '') {
            return null;
        }

        try {
            $facturacionDisk = Storage::disk('facturacion');
            if ($facturacionDisk->exists($path)) {
                return $facturacionDisk->get($path);
            }
        } catch (Throwable) {
            // Older installations may not have the private disk configured yet.
        }

        // Compatibility with CPEs written before the dedicated private disk.
        return Storage::exists($path) ? Storage::get($path) : null;
    }

    private function buildCpeData(object $comprobante, array $xmlData): array
    {
        $documentId = (string) $xmlData['document_id'];
        [$series, $correlative] = $this->splitDocumentId($documentId, $comprobante);

        return [
            'document_id' => $documentId,
            'document_type' => (string) $xmlData['document_type'],
            'series' => $series,
            'correlative' => $correlative,
            'issue_date' => (string) $xmlData['issue_date'],
            'currency_code' => (string) $xmlData['currency_code'],
            'issuer_ruc' => (string) $xmlData['issuer_ruc'],
            'issuer_legal_name' => (string) $xmlData['issuer_legal_name'],
            'issuer_address' => (string) $xmlData['issuer_address'],
            'customer_document_type' => (string) ($xmlData['customer_document_type'] ?? ''),
            'customer_document_number' => (string) ($xmlData['customer_document_number'] ?? ''),
            'customer_name' => (string) ($xmlData['customer_name'] ?? ''),
            'customer_address' => (string) ($xmlData['customer_address'] ?? ''),
            'igv' => (string) $xmlData['igv'],
            'total' => (string) $xmlData['total'],
            'digest_value' => (string) $xmlData['digest_value'],
            'vehicle_plate' => (string) ($xmlData['vehicle_plate'] ?? ''),
            'invoice_lines' => $xmlData['invoice_lines'],
            'print_details' => $xmlData['print_details'] ?? [],
        ];
    }

    private function extractInvoiceLines(DOMXPath $xpath): array
    {
        $nodes = $xpath->query('/*[local-name()="Invoice"]/*[local-name()="InvoiceLine"]');
        if ($nodes === false || $nodes->length === 0) {
            return [];
        }

        $lines = [];
        foreach ($nodes as $node) {
            if (! $node instanceof DOMElement) {
                return [];
            }

            $quantityNode = $this->firstRelativeNode($xpath, $node, './*[local-name()="InvoicedQuantity"]');
            $quantity = trim((string) $quantityNode?->textContent);
            $unitCode = $quantityNode instanceof DOMElement
                ? strtoupper(trim($quantityNode->getAttribute('unitCode')))
                : '';
            $description = $this->relativeValue(
                $xpath,
                $node,
                './*[local-name()="Item"]/*[local-name()="Description"]'
            );
            $sku = $this->relativeValue(
                $xpath,
                $node,
                './*[local-name()="Item"]/*[local-name()="SellersItemIdentification"]/*[local-name()="ID"]'
            );
            $lineBase = $this->relativeValue($xpath, $node, './*[local-name()="LineExtensionAmount"]');
            $unitBase = $this->relativeValue(
                $xpath,
                $node,
                './*[local-name()="Price"]/*[local-name()="PriceAmount"]'
            );
            $unitPrice = $this->relativeValue(
                $xpath,
                $node,
                './*[local-name()="PricingReference"]/*[local-name()="AlternativeConditionPrice"]/*[local-name()="PriceAmount"]'
            );
            $taxAmount = $this->relativeValue(
                $xpath,
                $node,
                './*[local-name()="TaxTotal"]/*[local-name()="TaxAmount"]'
            );
            $taxPercent = $this->relativeValue(
                $xpath,
                $node,
                './*[local-name()="TaxTotal"]/*[local-name()="TaxSubtotal"]/*[local-name()="TaxCategory"]/*[local-name()="Percent"]'
            );
            $discountAmount = $this->relativeValue(
                $xpath,
                $node,
                './*[local-name()="AllowanceCharge"]/*[local-name()="Amount"]'
            );

            if ($description === '' || $unitCode === '' || ! $this->isUnsignedDecimal($quantity)
                || ! $this->isUnsignedDecimal($lineBase) || ! $this->isUnsignedDecimal($unitBase)
                || ! $this->isUnsignedDecimal($unitPrice) || ! $this->isUnsignedDecimal($taxAmount)
                || (float) $quantity <= 0) {
                return [];
            }

            $quantityNumber = (float) $quantity;
            $lineBaseNumber = (float) $lineBase;
            $taxAmountNumber = (float) $taxAmount;
            $lineTotal = $lineBaseNumber + $taxAmountNumber;
            $unitBeforeDiscount = (float) $unitPrice;
            $unitDiscount = 0.0;

            if ($discountAmount !== '' && $this->isUnsignedDecimal($discountAmount)) {
                $percent = $this->isUnsignedDecimal($taxPercent) ? (float) $taxPercent : 0.0;
                $grossBaseUnit = ($lineBaseNumber + (float) $discountAmount) / $quantityNumber;
                $unitBeforeDiscount = $grossBaseUnit * (1 + ($percent / 100));
                $unitDiscount = max(0.0, $unitBeforeDiscount - (float) $unitPrice);
            }

            $lines[] = [
                'name' => $this->sanitizeDisplayText($description),
                'product_variation' => '',
                'variation' => '',
                'sub_sku' => $this->sanitizeDisplayText($sku),
                'brand' => '',
                'cat_code' => '',
                'product_custom_fields' => '',
                'sell_line_note' => '',
                'lot_number' => '',
                'product_expiry' => '',
                'warranty_name' => '',
                'warranty_exp_date' => '',
                'warranty_description' => '',
                'image' => '',
                'quantity' => $this->formatXmlQuantity($quantityNumber),
                'quantity_uf' => $quantityNumber,
                'units' => $unitCode,
                'unit_price_before_discount' => $this->formatFallbackAmount($unitBeforeDiscount),
                'unit_price_before_discount_uf' => $unitBeforeDiscount,
                'line_discount' => $this->formatFallbackAmount($unitDiscount),
                'line_discount_uf' => $unitDiscount,
                'unit_price' => $this->formatFallbackAmount((float) $unitBase),
                'unit_price_uf' => (float) $unitBase,
                'unit_price_exc_tax' => $this->formatFallbackAmount($lineBaseNumber / $quantityNumber),
                'unit_price_inc_tax' => $this->formatFallbackAmount((float) $unitPrice),
                'unit_price_inc_tax_uf' => (float) $unitPrice,
                'line_total' => $this->formatFallbackAmount($lineTotal),
                'line_total_uf' => $lineTotal,
                'line_total_exc_tax' => $this->formatFallbackAmount($lineBaseNumber),
                'line_total_exc_tax_uf' => $lineBaseNumber,
                'tax' => $this->formatFallbackAmount($taxAmountNumber / $quantityNumber),
                'tax_unformatted' => $taxAmountNumber / $quantityNumber,
                'tax_name' => 'IGV',
                'tax_percent' => $this->isUnsignedDecimal($taxPercent) ? (float) $taxPercent : 0.0,
                'tax_id' => $taxAmountNumber > 0 ? 1 : null,
                'group_tax_details' => [],
                'modifiers' => [],
            ];
        }

        return $lines;
    }

    private function extractPrintDetails(DOMXPath $xpath): array
    {
        $root = '/*[local-name()="Invoice"]';
        $terms = $root.'/*[local-name()="PaymentTerms"]'
            .'[*[local-name()="ID" and normalize-space(.)="FormaPago"]]';
        $details = [
            'amount_in_words' => $this->firstValue($xpath, $root.'/*[local-name()="Note" and @languageLocaleID="1000"]') ?? '',
            'payment_condition' => $this->firstValue($xpath, $terms.'/*[local-name()="PaymentMeansID" and (normalize-space(.)="Contado" or normalize-space(.)="Credito")]') ?? '',
            'due_date' => $this->firstValue($xpath, $root.'/*[local-name()="DueDate"]') ?? '',
            'installments' => [],
            'tax_bases' => [],
        ];
        $details['trade_name'] = $this->firstValue($xpath, $root.'/*[local-name()="AccountingSupplierParty"]/*[local-name()="Party"]/*[local-name()="PartyName"]/*[local-name()="Name"]') ?? '';
        $details['observations'] = [];
        foreach ($xpath->query($root.'/*[local-name()="Note" and not(@languageLocaleID="1000")]') ?: [] as $note) {
            $details['observations'][] = trim($note->textContent);
        }
        foreach (['prepaid' => 'PrepaidAmount', 'discount' => 'AllowanceTotalAmount', 'charges' => 'ChargeTotalAmount', 'sale_value' => 'LineExtensionAmount'] as $key => $element) {
            $value = $this->firstValue($xpath, $root.'/*[local-name()="LegalMonetaryTotal"]/*[local-name()="'.$element.'"]');
            $details[$key] = $value !== null ? number_format((float) $value, 2, '.', '') : ($key === 'sale_value' ? null : '0.00');
        }
        foreach (['isc' => '2000', 'free_value' => '9996'] as $key => $code) {
            $element = $key === 'free_value' ? 'TaxableAmount' : 'TaxAmount';
            $amount = 0.0;
            foreach ($xpath->query($root.'/*[local-name()="TaxTotal"]/*[local-name()="TaxSubtotal"]'
                .'[.//*[local-name()="TaxScheme"]/*[local-name()="ID" and normalize-space(.)="'.$code.'"]]/*[local-name()="'.$element.'"]') ?: [] as $node) {
                $amount += (float) $node->textContent;
            }
            $details[$key] = number_format($amount, 2, '.', '');
        }
        $otherTaxes = 0.0;
        foreach ($xpath->query($root.'/*[local-name()="TaxTotal"]/*[local-name()="TaxSubtotal"]'
            .'[not(.//*[local-name()="TaxScheme"]/*[local-name()="ID" and (normalize-space(.)="1000" or normalize-space(.)="2000" or normalize-space(.)="9996")])]/*[local-name()="TaxAmount"]') ?: [] as $node) {
            $otherTaxes += (float) $node->textContent;
        }
        $details['other_taxes'] = number_format($otherTaxes, 2, '.', '');
        foreach (['1000' => 'Operaciones gravadas', '9997' => 'Operaciones exoneradas', '9998' => 'Operaciones inafectas'] as $code => $label) {
            $nodes = $xpath->query($root.'/*[local-name()="TaxTotal"]/*[local-name()="TaxSubtotal"]'
                .'[.//*[local-name()="TaxScheme"]/*[local-name()="ID" and normalize-space(.)="'.$code.'"]]'
                .'/*[local-name()="TaxableAmount"]');
            if ($nodes !== false && $nodes->length > 0) {
                $amount = 0.0;
                foreach ($nodes as $node) {
                    $amount += (float) $node->textContent;
                }
                $details['tax_bases'][] = ['label' => $label, 'amount' => number_format($amount, 2, '.', '')];
            }
        }
        $installments = $xpath->query($terms.'[*[local-name()="PaymentMeansID" and starts-with(normalize-space(.), "Cuota")]]');
        if ($installments !== false) {
            foreach ($installments as $node) {
                $details['installments'][] = [
                    'name' => $this->relativeValue($xpath, $node, './*[local-name()="PaymentMeansID"]'),
                    'amount' => $this->relativeValue($xpath, $node, './*[local-name()="Amount"]'),
                    'due_date' => $this->relativeValue($xpath, $node, './*[local-name()="PaymentDueDate"]'),
                ];
            }
        }

        return $details;
    }

    private function extractIgv(DOMXPath $xpath): string
    {
        $nodes = $xpath->query(
            '/*[local-name()="Invoice"]/*[local-name()="TaxTotal"]/*[local-name()="TaxSubtotal"]'
            .'[.//*[local-name()="TaxScheme"]/*[local-name()="ID" and normalize-space(.)="1000"]]'
            .'/*[local-name()="TaxAmount"]'
        );

        if ($nodes !== false && $nodes->length === 1) {
            return trim($nodes->item(0)->textContent);
        }

        if ($nodes !== false && $nodes->length > 1) {
            $total = 0.0;
            foreach ($nodes as $node) {
                $total += (float) trim($node->textContent);
            }

            return $this->formatFallbackAmount($total);
        }

        return (string) ($this->firstValue($xpath, '/*[local-name()="Invoice"]/*[local-name()="TaxTotal"]/*[local-name()="TaxAmount"]') ?? '');
    }

    private function extractVehiclePlate(DOMXPath $xpath): string
    {
        $properties = $xpath->query('//*[local-name()="AdditionalItemProperty"]');
        if ($properties === false) {
            return '';
        }

        foreach ($properties as $property) {
            if (! $property instanceof DOMElement) {
                continue;
            }

            $code = '';
            $value = '';
            foreach ($property->childNodes as $child) {
                if (! $child instanceof DOMElement) {
                    continue;
                }

                if ($child->localName === 'NameCode') {
                    $code = trim($child->textContent);
                } elseif ($child->localName === 'Value') {
                    $value = trim($child->textContent);
                }
            }

            if ($code === '7000' && $value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function splitDocumentId(string $documentId, object $comprobante): array
    {
        $parts = explode('-', trim($documentId), 2);
        $series = trim((string) ($parts[0] ?? $this->property($comprobante, 'serie') ?? ''));
        $correlative = trim((string) ($parts[1] ?? $this->property($comprobante, 'correlativo') ?? ''));

        if ($correlative === '' && $this->property($comprobante, 'correlativo') !== null) {
            $correlative = trim((string) $this->property($comprobante, 'correlativo'));
        }

        return [$series, $correlative];
    }

    private function formatFallbackAmount(mixed $amount): string
    {
        return number_format(round((float) $amount, 2), 2, '.', '');
    }

    private function formatXmlQuantity(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 10, '.', ''), '0'), '.');
    }

    private function isUnsignedDecimal(string $value): bool
    {
        return preg_match('/^\d+(?:\.\d+)?$/', trim($value)) === 1;
    }

    private function documentHeading(string $documentType): string
    {
        return match ($documentType) {
            '01' => 'FACTURA ELECTRÓNICA',
            '03' => 'BOLETA DE VENTA ELECTRÓNICA',
            default => 'COMPROBANTE DE PAGO ELECTRÓNICO',
        };
    }

    private function printedLegend(string $documentType): string
    {
        return match ($documentType) {
            '01' => 'Representación impresa de la factura electrónica',
            '03' => 'Representación impresa de la boleta de venta electrónica',
            default => 'Representación impresa del comprobante de pago electrónico',
        };
    }

    private function customerDocumentLabel(string $documentType): string
    {
        return match ($documentType) {
            '1' => 'DNI',
            '4' => 'Carné de extranjería',
            '6' => 'RUC',
            '7' => 'Pasaporte',
            'A' => 'Cédula diplomática de identidad',
            'B' => 'Documento de identidad del país de residencia',
            'C' => 'TIN',
            'D' => 'IN',
            default => 'Documento',
        };
    }

    private function firstValue(DOMXPath $xpath, string|array $queries): ?string
    {
        $node = $this->firstNode($xpath, (array) $queries);

        return $node === null ? null : trim($node->textContent);
    }

    private function firstNode(DOMXPath $xpath, array $queries): ?DOMNode
    {
        foreach ($queries as $query) {
            $nodes = $xpath->query($query);
            if ($nodes !== false && $nodes->length > 0) {
                return $nodes->item(0);
            }
        }

        return null;
    }

    private function relativeValue(DOMXPath $xpath, DOMNode $context, string $query): string
    {
        return trim((string) $this->firstRelativeNode($xpath, $context, $query)?->textContent);
    }

    private function firstRelativeNode(DOMXPath $xpath, DOMNode $context, string $query): ?DOMNode
    {
        $nodes = $xpath->query($query, $context);

        return $nodes === false || $nodes->length === 0 ? null : $nodes->item(0);
    }

    private function property(mixed $source, string $key): mixed
    {
        if (is_array($source)) {
            return $source[$key] ?? null;
        }

        if (is_object($source)) {
            return $source->{$key} ?? null;
        }

        return null;
    }

    private function sanitizeQrField(mixed $value): string
    {
        return str_replace(['|', "\r", "\n"], '', trim((string) $value));
    }

    private function sanitizeDisplayText(mixed $value): string
    {
        return trim(strip_tags((string) $value));
    }
}
