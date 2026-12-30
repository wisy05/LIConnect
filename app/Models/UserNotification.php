<?php

namespace App\Models;

use Database\Factories\UserNotificationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * In-app notification (ERD: NOTIFICATION). Named UserNotification to avoid clashing with Laravel notifications.
 */
#[Fillable(['user_id', 'title', 'message', 'notif_type', 'reference_id', 'is_read', 'details', 'action_url'])]
class UserNotification extends Model
{
    /** @use HasFactory<UserNotificationFactory> */
    use HasFactory;

    protected $connection = 'sqlsrv';
    protected $table = 'NOTIFICATION';

    protected $primaryKey = 'notification_id';

    public const CREATED_AT = 'created_at';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'created_at' => 'datetime',
            'details' => 'array',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    /**
     * Create an in-app notification for a user.
     *
     * @param  array<string, string|null>  $details  label => value rows shown on the notification page (empty values are dropped)
     * @param  string|null  $actionUrl  page the "Open" button leads to (stored as a relative path)
     */
    public static function send(int $userId, string $title, ?string $message = null, ?string $type = null, ?int $referenceId = null, array $details = [], ?string $actionUrl = null): self
    {
        $details = array_filter($details, fn (?string $value): bool => $value !== null && trim($value) !== '');

        return self::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'notif_type' => $type,
            'reference_id' => $referenceId,
            'is_read' => false,
            'details' => $details === [] ? null : $details,
            'action_url' => $actionUrl ? self::relative($actionUrl) : null,
        ]);
    }

    /**
     * Keep only the path + query + fragment so links work on any host.
     */
    private static function relative(string $url): string
    {
        $parts = parse_url($url);

        return ($parts['path'] ?? '/').(isset($parts['query']) ? '?'.$parts['query'] : '').(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }
}
