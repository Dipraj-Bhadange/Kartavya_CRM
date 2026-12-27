<?php

namespace App\Services;

use App\Models\Invoice;

/**
 * Generates clean, valid, dependency-free PDF invoices using raw PDF 1.4 primitives.
 */
class InvoicePdfService
{
    public function generate(Invoice $invoice): string
    {
        $invoice->loadMissing(['bureau', 'client', 'payments']);
        $bureau = $invoice->bureau;

        $lines = [
            $bureau?->name ?: 'Kartavya Matrimony CRM',
            trim(($bureau?->address ? $bureau->address.', ' : '').($bureau?->city ?: '').' '.($bureau?->state ?: '')),
            '----------------------------------------------------------------',
            'TAX INVOICE: '.$invoice->invoice_number,
            'Status: '.strtoupper($invoice->status),
            'Issue Date: '.($invoice->issue_date?->format('Y-m-d') ?? ''),
            'Due Date: '.($invoice->due_date?->format('Y-m-d') ?? 'N/A'),
            '----------------------------------------------------------------',
            'Bill To: '.($invoice->client?->full_name ?? 'Client'),
            'Client Code: '.($invoice->client?->client_code ?? ''),
            'Phone: '.($invoice->client?->mobile ?? ''),
            '----------------------------------------------------------------',
            'LINE ITEMS:',
        ];

        foreach ($invoice->line_items ?? [] as $item) {
            $desc = (string) ($item['description'] ?? 'Service');
            $qty = (int) ($item['quantity'] ?? 1);
            $unit = number_format((float) ($item['unit_price'] ?? 0), 2);
            $lineTotal = number_format((float) ($item['total'] ?? ($qty * (float) ($item['unit_price'] ?? 0))), 2);
            $lines[] = sprintf('  - %s (x%d @ %s) = %s %s', $desc, $qty, $unit, $invoice->currency, $lineTotal);
        }

        $lines[] = '----------------------------------------------------------------';
        $lines[] = sprintf('Subtotal:        %s %s', $invoice->currency, number_format((float) $invoice->subtotal, 2));
        $lines[] = sprintf('Discount:        %s %s', $invoice->currency, number_format((float) $invoice->discount_amount, 2));
        $lines[] = sprintf('Tax (%s%%):     %s %s', number_format((float) $invoice->tax_rate, 2), $invoice->currency, number_format((float) $invoice->tax_amount, 2));
        $lines[] = sprintf('TOTAL:           %s %s', $invoice->currency, number_format((float) $invoice->total_amount, 2));
        $lines[] = sprintf('Paid:            %s %s', $invoice->currency, number_format((float) $invoice->amount_paid, 2));
        $lines[] = sprintf('Refunded:        %s %s', $invoice->currency, number_format((float) $invoice->amount_refunded, 2));
        $lines[] = sprintf('BALANCE DUE:     %s %s', $invoice->currency, number_format((float) $invoice->balance_due, 2));

        if ($invoice->notes) {
            $lines[] = '----------------------------------------------------------------';
            $lines[] = 'Notes: '.$invoice->notes;
        }

        return $this->renderSimplePdf($lines);
    }

    /**
     * @param  list<string>  $lines
     */
    private function renderSimplePdf(array $lines): string
    {
        $content = "BT\n/F1 11 Tf\n50 780 Td\n16 TL\n";
        foreach ($lines as $i => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->asciiSafe($line));
            if ($i === 0) {
                $content .= "({$escaped}) Tj\n";
            } else {
                $content .= "T* ({$escaped}) Tj\n";
            }
        }
        $content .= "ET\n";

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';
        $objects[3] = '<< /Type /Page /Parent 2 0 R /Resources << /Font << /F1 4 0 R >> >> /MediaBox [0 0 612 842] /Contents 5 0 R >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';
        $objects[5] = '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= "{$num} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function asciiSafe(string $text): string
    {
        return (string) preg_replace('/[^\x20-\x7E]/', ' ', $text);
    }
}
