<?php

namespace App\Settings;

use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Nastavitve aplikacije (podatki podjetja, besedila na dokumentih ...).
 * Privzete vrednosti so tukaj; kar je shranjeno v bazi, jih prepiše.
 */
class Settings
{
    public const SIGNATURE_PATH = 'settings/signature.png';

    private ?array $cache = null;

    public static function defaults(): array
    {
        return [
            'company_name' => 'Foto in video storitve, Luka Kotnik s.p.',
            'company_address' => 'Kantetova ulica 50',
            'company_postal_code' => '1000',
            'company_city' => 'Ljubljana',
            'company_tax_number' => '37296906',
            'company_registration_number' => '8757763000',
            'company_phone' => '00386 31 537 686',
            'company_email' => 'info@lukakotnik.com',
            'iban' => 'DE13 1001 1001 2627 3932 81',
            'bic' => 'NTSBDEB1XXX',
            'bank_name' => 'N26 Bank GmbH',
            'qr_recipient_name' => 'Luka Kotnik',
            'qr_purpose_code' => 'SCVE',
            'invoice_place' => 'Ljubljana',
            'payment_days' => 30,
            'payment_text' => 'Prosim vas, da navedeni znesek poravnate na TRR št. {iban} (odprt pri {bank}, BIC: {bic}) v roku, v nasprotnem primeru si pridržujem pravico zaračunati zamudne obresti.',
            'vat_note' => 'DDV ni obračunan na podlagi 1. odstavka 94. člena ZDDV-1.',
            'vat_statement' => 'Izjavljam, da nisem zavezanec za DDV.',
            'no_stamp_text' => 'Poslujem brez žiga',
            'invoice_start_year' => 2026,
            'invoice_start_seq' => 34,
            'pdf_filename_pattern' => 'LKPhoto_{leto}_Račun_{st}-{zadeva}',
            'quote_valid_days' => 30,
            'vat_threshold' => 60000,
            'vat_threshold_year' => 66000,
            'flat_rate_limit' => 120000,
            'event_code_prefix' => 'LK_FE',
            'quote_filename_pattern' => 'LKPhoto_{leto}_Ponudba_{st}-{zadeva}',
            'quote_terms' => "Ponudba velja do navedenega datuma. Cene so končne, DDV ni obračunan (izdajatelj ni zavezanec za DDV).\nPlačilo po opravljeni storitvi na podlagi računa, v roku 30 dni.\nV primeru odpovedi manj kot 7 dni pred dogovorjenim terminom si pridržujem pravico zaračunati 50 % dogovorjene cene.\nFotografije oziroma posnetki so izročeni v digitalni obliki v roku 14 dni, če ni dogovorjeno drugače.\nNaročnik pridobi neizključno, časovno neomejeno pravico uporabe za namen, naveden v ponudbi. Avtorstvo ostane avtorju; za druge namene je potreben dogovor.",
        ];
    }

    /** Polja, ki jih ureja obrazec nastavitev (ključ => oznaka). */
    public static function labels(): array
    {
        return [
            'company_name' => 'Firma',
            'company_address' => 'Naslov',
            'company_postal_code' => 'Poštna številka',
            'company_city' => 'Kraj',
            'company_tax_number' => 'Davčna številka',
            'company_registration_number' => 'Matična številka',
            'company_phone' => 'Telefon',
            'company_email' => 'E-pošta',
            'iban' => 'IBAN',
            'bic' => 'BIC',
            'bank_name' => 'Banka',
            'qr_recipient_name' => 'Ime imetnika računa (za UPN QR)',
            'qr_purpose_code' => 'Koda namena (UPN QR)',
            'invoice_place' => 'Kraj izdaje računa',
            'payment_days' => 'Privzeti rok plačila (dni)',
            'payment_text' => 'Besedilo o plačilu',
            'vat_note' => 'Opomba o DDV',
            'vat_statement' => 'Izjava o DDV',
            'no_stamp_text' => 'Besedilo pod podpisom',
            'invoice_start_year' => 'Leto začetne številke računa',
            'invoice_start_seq' => 'Začetna zaporedna številka računa',
            'vat_threshold' => 'Prag za DDV – zadnjih 12 mesecev (€)',
            'vat_threshold_year' => 'Prag za DDV – tekoče leto (€)',
            'flat_rate_limit' => 'Meja prihodkov za normirance (€)',
            'pdf_filename_pattern' => 'Ime izvožene datoteke PDF',
            'quote_valid_days' => 'Privzeta veljavnost ponudbe (dni)',
            'quote_filename_pattern' => 'Ime izvožene datoteke ponudbe',
            'quote_terms' => 'Privzeti pogoji na ponudbi',
        ];
    }

    public function all(): array
    {
        if ($this->cache === null) {
            $stored = Setting::query()->pluck('value', 'key')->all();
            $this->cache = array_merge(static::defaults(), $stored);
        }

        return $this->cache;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    /** Shrani spremembe in jih zapiše v dnevnik (stara → nova vrednost). */
    public function update(array $values): array
    {
        $current = $this->all();
        $changes = [];

        foreach ($values as $key => $value) {
            if (! array_key_exists($key, static::defaults())) {
                continue;
            }
            if (($current[$key] ?? null) == $value) {
                continue;
            }
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            $changes[$key] = ['old' => $current[$key] ?? null, 'new' => $value];
        }

        $this->cache = null;

        if ($changes) {
            AuditLog::record('settings.updated', null, 'Spremenjeno: '.implode(', ', array_keys($changes)), $changes);
        }

        return $changes;
    }

    public function ibanCompact(): string
    {
        return strtoupper(str_replace(' ', '', (string) $this->get('iban')));
    }

    public function companyPost(): string
    {
        return trim($this->get('company_postal_code').' '.$this->get('company_city'));
    }

    public function paymentText(): string
    {
        return strtr((string) $this->get('payment_text'), [
            '{iban}' => $this->get('iban'),
            '{bank}' => $this->get('bank_name'),
            '{bic}' => $this->get('bic'),
        ]);
    }

    public function hasSignature(): bool
    {
        return Storage::disk('local')->exists(self::SIGNATURE_PATH);
    }

    public function signatureDataUri(): ?string
    {
        if (! $this->hasSignature()) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode(Storage::disk('local')->get(self::SIGNATURE_PATH));
    }

    /** Posnetek podatkov izdajatelja, ki se shrani na račun ob izdaji. */
    public function issuerSnapshot(): array
    {
        $keys = ['company_name', 'company_address', 'company_postal_code', 'company_city', 'company_tax_number',
            'company_registration_number', 'company_phone', 'company_email', 'iban', 'bic', 'bank_name',
            'qr_recipient_name', 'invoice_place', 'vat_note', 'vat_statement', 'no_stamp_text'];
        $snapshot = array_intersect_key($this->all(), array_flip($keys));
        $snapshot['payment_text'] = $this->paymentText();

        return $snapshot;
    }

    public function flush(): void
    {
        $this->cache = null;
    }
}
