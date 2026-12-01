<?php

namespace App\Services\Payments;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Common\Version;
use BaconQrCode\Encoder\Encoder;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use RuntimeException;

/**
 * UPN QR po tehničnem standardu ZBS: QR verzija 15, popravljanje napak M,
 * kodiranje ISO-8859-2 z ECI, 19 polj ločenih z LF in kontrolna vsota (dolžina).
 *
 * Napisano lastno (namesto knjižnice), ker mora sprejeti tudi tuji IBAN prejemnika (DE…, 22 znakov).
 */
final class UpnQr
{
    public function __construct(
        public readonly string $recipientIban,
        public readonly string $recipientName,
        public readonly string $recipientStreet,
        public readonly string $recipientCity,
        public readonly int $amountCents,
        public readonly string $reference,
        public readonly string $purpose,
        public readonly string $purposeCode = 'SCVE',
        public readonly ?CarbonInterface $dueDate = null,
    ) {
        $iban = $this->compactIban();
        if (! preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) {
            throw new InvalidArgumentException('Neveljaven IBAN prejemnika.');
        }
        if ($amountCents <= 0 || $amountCents > 99999999999) {
            throw new InvalidArgumentException('Znesek za UPN QR mora biti večji od 0.');
        }
        if (! preg_match('/^(SI|RF)\d{2}[A-Z0-9-]{0,22}$/', $reference)) {
            throw new InvalidArgumentException('Referenca mora biti v obliki SIxx ali RFxx.');
        }
        if (! preg_match('/^[A-Z]{4}$/', $purposeCode)) {
            throw new InvalidArgumentException('Koda namena mora imeti 4 velike črke.');
        }
    }

    public function compactIban(): string
    {
        return strtoupper(str_replace(' ', '', $this->recipientIban));
    }

    /** Vsebina QR kode (UTF-8). */
    public function payload(): string
    {
        $fields = [
            'UPNQR',
            '',                                        // 2 IBAN plačnika
            '',                                        // 3 polog
            '',                                        // 4 dvig
            '',                                        // 5 referenca plačnika
            '',                                        // 6 ime plačnika
            '',                                        // 7 ulica plačnika
            '',                                        // 8 kraj plačnika
            sprintf('%011d', $this->amountCents),      // 9 znesek
            '',                                        // 10 datum plačila
            '',                                        // 11 nujno
            $this->purposeCode,                        // 12 koda namena
            self::clip($this->purpose, 42),            // 13 namen plačila
            $this->dueDate?->format('d.m.Y') ?? '',    // 14 rok plačila
            $this->compactIban(),                      // 15 IBAN prejemnika
            $this->reference,                          // 16 referenca prejemnika
            self::clip($this->recipientName, 33),      // 17 ime prejemnika
            self::clip($this->recipientStreet, 33),    // 18 ulica prejemnika
            self::clip($this->recipientCity, 33),      // 19 kraj prejemnika
        ];

        $body = implode("\n", $fields)."\n";

        return $body.sprintf('%03d', mb_strlen($body));
    }

    /** @return bool[][] matrika modulov (true = črn) */
    public function matrix(): array
    {
        // Bacon sam pretvori UTF-8 v ISO-8859-2 in doda ECI.
        $qr = Encoder::encode($this->payload(), ErrorCorrectionLevel::M(), 'ISO-8859-2', Version::getVersionForNumber(15), true);
        $m = $qr->getMatrix();

        $rows = [];
        for ($y = 0; $y < $m->getHeight(); $y++) {
            for ($x = 0; $x < $m->getWidth(); $x++) {
                $rows[$y][$x] = $m->get($x, $y) === 1;
            }
        }

        return $rows;
    }

    /** PNG (GD), z mirnim robom 4 modulov. */
    public function png(int $moduleSize = 6): string
    {
        if (! function_exists('imagecreate')) {
            throw new RuntimeException('Za UPN QR je potrebna razširitev GD.');
        }

        $matrix = $this->matrix();
        $count = count($matrix);
        $quiet = 4;
        $size = ($count + 2 * $quiet) * $moduleSize;

        $img = imagecreate($size, $size);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);

        foreach ($matrix as $y => $row) {
            foreach ($row as $x => $on) {
                if ($on) {
                    $px = ($x + $quiet) * $moduleSize;
                    $py = ($y + $quiet) * $moduleSize;
                    imagefilledrectangle($img, $px, $py, $px + $moduleSize - 1, $py + $moduleSize - 1, $black);
                }
            }
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }

    public function pngDataUri(int $moduleSize = 6): string
    {
        return 'data:image/png;base64,'.base64_encode($this->png($moduleSize));
    }

    /** Odstrani znake, ki jih ISO-8859-2 ne pozna, in skrajša. */
    private static function clip(string $value, int $max): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', $value));
        $value = mb_convert_encoding(mb_convert_encoding($value, 'ISO-8859-2', 'UTF-8'), 'UTF-8', 'ISO-8859-2');

        return mb_substr($value, 0, $max);
    }
}
