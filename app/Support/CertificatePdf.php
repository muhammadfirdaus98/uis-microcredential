<?php

namespace App\Support;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Dompdf\FontMetrics;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Prints the name, course, date, number and QR code on the template. Text that
 * is too long gets smaller, so it never runs off the page.
 */
class CertificatePdf
{
    // A4 landscape, in points.
    private const float WIDTH = 841.89;

    private const float HEIGHT = 595.28;

    private const float MAX_NAME_WIDTH = 620;

    private const float MAX_TITLE_WIDTH = 560;

    public static function forCertificate(Certificate $certificate, CertificateTemplate $template): string
    {
        return self::render($template, $certificate->student_name, $certificate->course_title, $certificate->issued_at, $certificate->serial_no, $certificate->verify_code);
    }

    /**
     * Always says SAMPLE across the page, so a preview can never pass for a real one.
     */
    public static function sample(CertificateTemplate $template, string $courseTitle): string
    {
        return self::render($template, 'Nur Aisyah binti Ahmad', $courseTitle, now(), 'UIS-MC-0000-00000', 'SAMPLESAMPLE', isSample: true);
    }

    /**
     * Shows the PDF in the browser.
     */
    public static function response(string $pdf, string $fileName): Response
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$fileName}\"",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private static function render(CertificateTemplate $template, string $name, string $title, CarbonInterface $date, string $serialNo, string $code, bool $isSample = false): string
    {
        $name = mb_strtoupper(trim($name));
        $title = mb_strtoupper(trim($title));

        $pdf = Pdf::setPaper('a4', 'landscape')->setOption(['fontCache' => storage_path('framework/cache')]);
        $metrics = $pdf->getDomPDF()->getFontMetrics();
        $font = self::fontFor($name.$title);

        [$titleLines, $titleSize] = self::fitTitle($metrics, $title, $font);

        return $pdf->loadView('certificates.pdf', [
            'background' => 'data:image/jpeg;base64,'.base64_encode((string) Storage::disk('local')->get($template->image_path)),
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'font' => $font,
            'name' => $name,
            'nameSize' => self::fitLine($metrics, $name, $font, 26.5, self::MAX_NAME_WIDTH),
            'nameTop' => self::HEIGHT * (float) $template->name_top / 100,
            'titleLines' => $titleLines,
            'titleSize' => $titleSize,
            'titleTop' => self::HEIGHT * (float) $template->title_top / 100,
            'titleColor' => $template->title_color,
            'date' => $date->timezone('Asia/Kuala_Lumpur')->format('j F Y'),
            'serialNo' => $serialNo,
            'code' => Certificate::formatCode($code),
            'qr' => $template->show_qr ? self::qr(Certificate::verifyUrlFor($code)) : null,
            'qrLeft' => self::WIDTH * (float) $template->qr_left / 100,
            'qrTop' => self::HEIGHT * (float) $template->qr_top / 100,
            'isSample' => $isSample,
        ])->output();
    }

    /**
     * Times is the font of the UIS design, but it only knows western letters.
     */
    private static function fontFor(string $text): string
    {
        return mb_convert_encoding(mb_convert_encoding($text, 'Windows-1252', 'UTF-8'), 'UTF-8', 'Windows-1252') === $text
            ? 'times'
            : 'dejavu serif';
    }

    private static function fitLine(FontMetrics $metrics, string $text, string $font, float $size, float $maxWidth): float
    {
        $width = self::width($metrics, $text, $font, $size);

        return $width <= $maxWidth ? $size : max(8.0, $size * $maxWidth / $width);
    }

    /**
     * One line if it fits, otherwise two, smaller when needed.
     *
     * @return array{0: list<string>, 1: float}
     */
    private static function fitTitle(FontMetrics $metrics, string $title, string $font): array
    {
        for ($size = 23.0; $size > 9.0; $size -= 1.0) {
            $lines = [''];

            foreach (preg_split('/\s+/', $title) ?: [] as $word) {
                $longer = trim(end($lines).' '.$word);

                if (end($lines) === '' || self::width($metrics, $longer, $font, $size) <= self::MAX_TITLE_WIDTH) {
                    $lines[array_key_last($lines)] = $longer;
                } else {
                    $lines[] = $word;
                }
            }

            $widest = max(array_map(fn (string $line): float => self::width($metrics, $line, $font, $size), $lines));

            if (count($lines) <= 2 && $widest <= self::MAX_TITLE_WIDTH) {
                return [$lines, $size];
            }
        }

        return [$lines, $size];
    }

    private static function width(FontMetrics $metrics, string $text, string $font, float $size): float
    {
        return $metrics->getTextWidth($text, $metrics->getFont($font, 'bold'), $size);
    }

    private static function qr(string $url): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(300, 0), new SvgImageBackEnd)))->writeString($url);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
