<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
            'data' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Revizijskega dnevnika ni mogoče spreminjati.'));
        static::deleting(fn () => throw new LogicException('Revizijskega dnevnika ni mogoče brisati.'));
    }

    /**
     * Zapiše dogodek v dnevnik. Gesel, kod 2FA ipd. NIKOLI ne pošiljaj v $data.
     */
    public static function record(string $action, ?Model $subject = null, ?string $summary = null, array $data = []): self
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return static::create([
            'occurred_at' => now(),
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'summary' => $summary !== null ? mb_substr($summary, 0, 255) : null,
            'data' => $data ?: null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : 'cli',
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function actionLabels(): array
    {
        return [
            'auth.login' => 'Prijava',
            'auth.login_failed' => 'Neuspešna prijava',
            'auth.2fa_failed' => 'Napačna koda 2FA',
            'auth.2fa_enabled' => 'Vklop 2FA',
            'auth.recovery_code_used' => 'Uporaba obnovitvene kode',
            'auth.logout' => 'Odjava',
            'auth.password_changed' => 'Sprememba gesla',
            'invoice.issued' => 'Izdaja računa',
            'invoice.paid' => 'Račun plačan',
            'invoice.unpaid' => 'Preklic plačila',
            'invoice.cancelled' => 'Storno računa',
            'invoice.draft_deleted' => 'Izbris osnutka',
            'settings.updated' => 'Sprememba nastavitev',
            'statement.locked' => 'Zaklep obračuna',
            'statement.reopened' => 'Ponovno odprt obračun',
            'statement.invoice_created' => 'Račun iz obračuna',
            'billing_rule.updated' => 'Pravilo obračuna',
            'quote.status' => 'Stanje ponudbe',
            'events.settled' => 'Astera: obračun',
            'events.unsettled' => 'Astera: razveljavljen obračun',
            'events.settlement_updated' => 'Astera: znesek obračuna',
            'events.invoice_created' => 'Astera: osnutek računa',
            'import.events' => 'Uvoz dogodkov',
            'quote.converted' => 'Ponudba → račun',
            'quote.deleted' => 'Izbris ponudbe',
            'import.customers' => 'Uvoz naročnikov',
            'import.price_items' => 'Uvoz cenika',
            'import.past_invoices' => 'Uvoz preteklih računov',
            'archive.exported' => 'Izvoz letnega arhiva',
            'backup.created' => 'Varnostna kopija',
            'backup.failed' => 'Napaka varnostne kopije',
            'backup.downloaded' => 'Prenos varnostne kopije',
            'user.created' => 'Nov uporabnik',
            'user.2fa_reset' => 'Ponastavitev 2FA',
        ];
    }

    public function actionLabel(): string
    {
        return static::actionLabels()[$this->action] ?? $this->action;
    }
}
