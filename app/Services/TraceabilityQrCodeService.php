<?php

namespace App\Services;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\SvgWriter;

class TraceabilityQrCodeService
{
    public function svg(string $code, string $route = 'traceability.show'): string
    {
        $parameter = $route === 'traceability.show' ? 'code' : 'traceCode';
        $publicUrl = rtrim((string) config('traceability.public_url'), '/')
            .route($route, [$parameter => $code], false);
        $qrCode = new QrCode(
            data: $publicUrl,
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: 320,
            margin: 14,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
            foregroundColor: new Color(24, 52, 43),
            backgroundColor: new Color(255, 255, 255),
        );

        return (new SvgWriter)->write($qrCode)->getString();
    }
}
