<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * The design that ID uploads: one picture with the logo, the fixed text and the
 * signature. The system prints the name, course, date, number and QR code on it.
 *
 * @property int $id
 * @property string $name
 * @property string $image_path
 * @property bool $is_current
 * @property string $name_top
 * @property string $title_top
 * @property string $title_color
 * @property bool $show_qr
 * @property string $qr_left
 * @property string $qr_top
 */
#[Fillable(['name', 'image_path', 'name_top', 'title_top', 'title_color', 'show_qr', 'qr_left', 'qr_top'])]
class CertificateTemplate extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'show_qr' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Certificate, $this>
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    /**
     * The design for new certificates.
     */
    public static function current(): ?self
    {
        return self::query()->where('is_current', true)->first();
    }

    public function makeCurrent(): void
    {
        DB::transaction(function (): void {
            self::query()->whereKeyNot($this->id)->update(['is_current' => false]);

            $this->is_current = true;
            $this->save();
        });
    }

    /**
     * The picture must then stay the same, because it is on issued certificates.
     */
    public function isUsed(): bool
    {
        return $this->certificates()->exists();
    }
}
