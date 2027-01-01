<?php

declare(strict_types=1);

namespace Modules\QrCode\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\SvgWriter;
use Endroid\QrCode\Writer\WriterInterface;
use Modules\QrCode\Contracts\QrRenderer;
use Modules\QrCode\Data\QrStyleData;

final class EndroidQrRenderer implements QrRenderer
{
    public function renderSvg(string $data, QrStyleData $style, ?string $logoAbsolutePath = null): string
    {
        return $this->render(new SvgWriter, $data, $style, $logoAbsolutePath);
    }

    public function renderPng(string $data, QrStyleData $style, ?string $logoAbsolutePath = null): string
    {
        return $this->render(new PngWriter, $data, $style, $logoAbsolutePath);
    }

    private function render(
        WriterInterface $writer,
        string $data,
        QrStyleData $style,
        ?string $logoAbsolutePath,
    ): string {
        [$fgR, $fgG, $fgB] = QrStyleData::hexToRgb($style->foregroundColor, '#0F172A');
        [$bgR, $bgG, $bgB] = QrStyleData::hexToRgb($style->backgroundColor, '#FFFFFF');

        $hasLogo = $logoAbsolutePath !== null && $logoAbsolutePath !== '' && is_file($logoAbsolutePath);
        $errorCorrection = $hasLogo ? ErrorCorrectionLevel::High : $style->errorCorrection->toEndroid();
        $logoWidth = $hasLogo ? (int) round($style->size * 0.22) : null;

        $builder = new Builder(
            writer: $writer,
            data: $data !== '' ? $data : ' ',
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: $errorCorrection,
            size: $style->size,
            margin: $style->margin,
            roundBlockSizeMode: $style->blockShape->toEndroid(),
            foregroundColor: new Color($fgR, $fgG, $fgB),
            backgroundColor: new Color($bgR, $bgG, $bgB),
            labelText: $style->labelText ?? '',
            labelTextColor: new Color($fgR, $fgG, $fgB),
            logoPath: $hasLogo ? $logoAbsolutePath : '',
            logoResizeToWidth: $logoWidth,
            logoPunchoutBackground: $hasLogo,
        );

        return $builder->build()->getString();
    }
}
