<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A message to the BAKR team: from the public Contact page, the About feedback form or a portal Help page.
 * The admin reads, answers and marks them handled; shared feedback appears publicly only after approval.
 */
class ContactMessage extends Model
{
    public const TOPICS = [
        'question' => 'Question about BAKR',
        'feedback' => 'Feedback or suggestion',
        'problem' => 'Something is not working',
        'info' => 'Scholarship info needs updating',
    ];

    /** Star rating words (feedback only). */
    public const RATINGS = [
        1 => 'Poor',
        2 => 'Needs improvement',
        3 => 'Good',
        4 => 'Very good',
        5 => 'Excellent',
    ];

    /** Parts of BAKR a feedback sender can say they used (About page feedback, `aspects`). */
    public const ASPECTS = [
        'matching' => 'Scholarship matching',
        'form' => 'The matching form',
        'catalogue' => 'Scholarship information',
        'monitoring' => 'Scholar monitoring',
        'ease' => 'Easy to use',
        'mobile' => 'Works well on my phone',
    ];

    protected $fillable = ['topic', 'name', 'email', 'rating', 'aspects', 'message', 'reply', 'replied_at', 'share_publicly', 'approved_at', 'emailed_at', 'handled_at'];

    protected $casts = [
        'aspects' => 'array',
        'share_publicly' => 'boolean',
        'approved_at' => 'datetime',
        'emailed_at' => 'datetime',
        'replied_at' => 'datetime',
        'handled_at' => 'datetime',
    ];

    /** The topic in words, e.g. "Question about BAKR". */
    public function topicLabel(): string
    {
        return self::TOPICS[$this->topic] ?? ucfirst($this->topic);
    }

    /** @return list<string> labels of the parts of BAKR the sender used */
    public function aspectLabels(): array
    {
        return array_values(array_intersect_key(self::ASPECTS, array_flip((array) $this->aspects)));
    }

    /**
     * The name for About-page feedback sent without one: "Anonymous001", "Anonymous002", … (owner, 2026-12-05).
     * The next number after the highest one already used, so names are never reused.
     */
    public static function nextAnonymousName(): string
    {
        $highest = self::query()
            ->where('topic', 'feedback')
            ->where('name', 'like', 'Anonymous%')
            ->pluck('name')
            ->map(fn (string $name) => preg_match('/^Anonymous(\d+)$/', $name, $m) ? (int) $m[1] : 0)
            ->max() ?? 0;

        return 'Anonymous'.str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }

    /** Feedback the sender agreed to share AND staff approved. Nothing else is ever shown publicly. */
    public function scopePublicFeedback(Builder $query): Builder
    {
        return $query->where('topic', 'feedback')->where('share_publicly', true)->whereNotNull('approved_at');
    }
}
