<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Profil brand untuk Instagram Studio: siapa audiensnya, bagaimana gaya
 * bahasanya, dan formula hook yang dipakai. Disertakan di setiap permintaan
 * ke Claude supaya semua konten konsisten dengan suara brand.
 */
class InstagramBrand extends Model
{
    public const LANGUAGES = [
        'id' => 'Bahasa Indonesia',
        'en' => 'English',
        'bilingual' => 'Bilingual (English + Indonesia)',
    ];

    protected $fillable = [
        'client_id', 'name', 'instagram_username', 'language', 'audience', 'voice',
        'services', 'content_pillars', 'hook_formulas', 'words_to_use', 'words_to_avoid',
    ];

    /** Token Instagram tidak pernah ikut ke JSON/array. */
    protected $hidden = ['ig_access_token'];

    protected $casts = [
        'ig_access_token' => 'encrypted',
        'ig_token_expires_at' => 'datetime',
        'ig_connected_at' => 'datetime',
        'competitor_analysis' => 'array',
        'competitor_analyzed_at' => 'datetime',
        'performance_analysis' => 'array',
        'performance_analyzed_at' => 'datetime',
    ];

    public function competitors()
    {
        return $this->hasMany(InstagramCompetitor::class)->orderBy('username');
    }

    public function isConnected(): bool
    {
        return filled($this->ig_user_id) && filled($this->ig_access_token);
    }

    /** Simpan hasil "Hubungkan Instagram". Tidak lewat fillable karena berisi token. */
    public function connectInstagram(string $igUserId, ?string $username, string $token, ?\DateTimeInterface $expiresAt, ?int $userId): void
    {
        $this->forceFill([
            'ig_user_id' => $igUserId,
            'ig_connected_username' => $username,
            'ig_access_token' => $token,
            'ig_token_expires_at' => $expiresAt,
            'ig_connected_at' => now(),
            'ig_connected_by' => $userId,
        ]);

        if (blank($this->instagram_username) && filled($username)) {
            $this->instagram_username = $username;
        }

        $this->save();
    }

    public function disconnectInstagram(): void
    {
        $this->forceFill([
            'ig_user_id' => null,
            'ig_connected_username' => null,
            'ig_access_token' => null,
            'ig_token_expires_at' => null,
            'ig_connected_at' => null,
            'ig_connected_by' => null,
        ])->save();
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function drafts()
    {
        return $this->hasMany(InstagramContentDraft::class)->latest();
    }

    public function weeklyPlans()
    {
        return $this->hasMany(InstagramWeeklyPlan::class)->latest('week_start')->latest('id');
    }

    /** Dipakai route binding bertingkat ({brand}/plans/{plan}). */
    public function plans()
    {
        return $this->hasMany(InstagramWeeklyPlan::class);
    }

    public function languageLabel(): string
    {
        return self::LANGUAGES[$this->language] ?? $this->language;
    }

    /** Ringkasan profil yang dikirim ke Claude. Field kosong dilewati. */
    public function promptProfile(): string
    {
        $lines = [
            'Nama brand' => $this->name,
            'Akun Instagram' => $this->instagram_username ? '@' . ltrim($this->instagram_username, '@') : null,
            'Bahasa konten' => $this->languageLabel(),
            'Target audiens' => $this->audience,
            'Gaya bahasa / tone' => $this->voice,
            'Produk & layanan' => $this->services,
            'Pilar konten' => $this->content_pillars,
            'Formula hook favorit' => $this->hook_formulas,
            'Kata/frasa yang dianjurkan' => $this->words_to_use,
            'Kata/frasa yang dihindari' => $this->words_to_avoid,
        ];

        return collect($lines)
            ->filter(fn ($value) => filled($value))
            ->map(fn ($value, $label) => "- {$label}: " . trim((string) $value))
            ->implode("\n");
    }

    public function socialAccounts()
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function socialAccount(string $platform): ?SocialAccount
    {
        return $this->socialAccounts->firstWhere('platform', $platform);
    }
}
