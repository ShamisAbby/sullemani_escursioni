<?php

namespace App\Models;

use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends Model
{
    protected $fillable = [
        'title', 'slug', 'template', 'excerpt', 'body', 'status', 'show_in_footer',
        'seo_title', 'seo_description', 'og_image_id', 'hero_image_id', 'team_image_id', 'team_caption', 'review_notes', 'sort_order',
    ];

    public const TEMPLATES = [
        'default' => 'Standard page',
        'legal' => 'Legal page',
        'about' => 'About page',
        'system' => 'System page texts',
    ];

    protected function casts(): array
    {
        return ['status' => ContentStatus::class, 'show_in_footer' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_id');
    }

    public function heroImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'hero_image_id');
    }

    public function teamImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'team_image_id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', ContentStatus::Published->value);
    }

    /**
     * Body with placeholders replaced by the current company settings:
     * [titolare], [nome_azienda], [contatto], [email], [telefono], [indirizzo], [sito].
     */
    public function renderedBody(): string
    {
        $s = \App\Support\Settings::all();
        $email = $s['company_email'] ?? '';
        $contactLink = $email
            ? '<a href="mailto:'.e($email).'">'.e($email).'</a>'
            : 'il modulo della pagina <a href="'.e(route('contact')).'">Contatti</a>';

        return strtr((string) $this->body, [
            '[titolare]' => e(($s['company_legal_name'] ?? '') ?: $s['company_name']),
            '[nome_azienda]' => e($s['company_name']),
            '[contatto]' => $contactLink,
            '[email]' => e($email),
            '[telefono]' => e($s['company_phone'] ?? ''),
            '[indirizzo]' => e($s['company_address'] ?? ''),
            '[sito]' => e(url('/')),
        ]);
    }

    public function isPublished(): bool
    {
        return $this->status === ContentStatus::Published;
    }
}
