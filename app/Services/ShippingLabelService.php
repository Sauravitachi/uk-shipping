<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Shipment;

class ShippingLabelService
{
    /**
     * Generate a minimal valid PDF 1.4 shipping label document for a shipment.
     */
    public function renderPdf(Shipment $shipment): string
    {
        $shipment->loadMissing(['fromAddress', 'toAddress']);

        $lines = [
            'FREIGHTLINE CARRIERS — DISPATCH LABEL',
            '----------------------------------------',
            'Order Ref: '.$shipment->order_ref,
            'Tracking:  '.($shipment->tracking_number ?? 'PENDING'),
            'Service:   '.($shipment->service_name ?? 'Freightline UK Express Road'),
            'Status:    '.$shipment->status->label(),
            'Weight:    '.$shipment->weight_grams.'g ('.$shipment->length_cm.'x'.$shipment->width_cm.'x'.$shipment->height_cm.' cm)',
            'Price:     '.CarrierQuoteService::formatPence((int) ($shipment->quoted_price_pence ?? 0)),
            '----------------------------------------',
            'FROM: '.($shipment->fromAddress?->full_name ?? ''),
            '      '.($shipment->fromAddress?->line_1 ?? ''),
            '      '.($shipment->fromAddress?->city ?? '').' '.($shipment->fromAddress?->postcode ?? ''),
            '----------------------------------------',
            'TO:   '.($shipment->toAddress?->full_name ?? ''),
            '      '.($shipment->toAddress?->line_1 ?? ''),
            '      '.($shipment->toAddress?->city ?? '').' '.($shipment->toAddress?->postcode ?? ''),
        ];

        $streamLines = ["BT\n/F1 11 Tf\n48 750 Td\n16 TL\n"];
        foreach ($lines as $index => $line) {
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $streamLines[] = ($index === 0 ? '' : 'T* ')."({$escaped}) Tj\n";
        }
        $streamLines[] = 'ET';
        $stream = implode('', $streamLines);

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 432 648] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            4 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $number => $body) {
            $offsets[$number] = strlen($pdf);
            $pdf .= "{$number} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        foreach ($objects as $number => $body) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$number]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
