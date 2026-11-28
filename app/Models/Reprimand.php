<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teguran dari admin / kepala sekolah untuk seorang pegawai. Tampil di beranda
 * dan halaman absen pegawai itu sampai ia menekan "Saya mengerti".
 *
 * @property int $id
 * @property int $user_id
 * @property int $sender_id
 * @property string $message
 * @property ?\Illuminate\Support\Carbon $read_at
 * @property ?\Illuminate\Support\Carbon $created_at
 * @property-read ?User $user
 * @property-read ?User $sender
 */
class Reprimand extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'sender_id',
        'message',
        'read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    /**
     * The person being reprimanded.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
