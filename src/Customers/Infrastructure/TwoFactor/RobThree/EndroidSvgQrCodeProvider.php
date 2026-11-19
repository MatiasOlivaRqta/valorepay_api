<?php

declare(strict_types=1);

namespace ValorePay\Customers\Infrastructure\TwoFactor\RobThree;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use RobThree\Auth\Providers\Qr\IQRCodeProvider;

final class EndroidSvgQrCodeProvider implements IQRCodeProvider
{
    public function getQRCodeImage(string $qrText, int $size): string
    {
        $qrCode = new QrCode(data: $qrText, size: $size);

        return (new SvgWriter)->write($qrCode)->getString();
    }

    public function getMimeType(): string
    {
        return 'image/svg+xml';
    }
}
