<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode as Generator;
use chillerlan\QRCode\QROptions;

final class QrCode
{
    public static function png(string $content): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => false,
            // A sticker on a scooter gets scratched: tolerate 25% damage.
            'eccLevel' => EccLevel::Q,
            'scale' => 10,
        ]);

        return (new Generator($options))->render($content);
    }

    public static function dataUri(string $content): string
    {
        return 'data:image/png;base64,'.base64_encode(self::png($content));
    }
}
