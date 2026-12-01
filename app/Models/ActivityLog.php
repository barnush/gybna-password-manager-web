<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'event',
    'ip_address',
    'user_agent',
])]
class ActivityLog extends Model
{
    const UPDATED_AT = null;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(Request $request, string $event, ?User $user = null): self
    {
        return self::create([
            'user_id' => $user?->id ?? $request->user()?->id,
            'event' => $event,
            'ip_address' => $request->ip() ?? '',
            'user_agent' => Str::limit($request->userAgent() ?? '', 255, ''),
        ]);
    }
}
