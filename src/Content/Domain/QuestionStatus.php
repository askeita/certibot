<?php

declare(strict_types=1);

namespace App\Content\Domain;

/**
 * Quality-gate lifecycle. Paying users only ever see PUBLISHED questions.
 *
 * DRAFT -> AI_VERIFIED -> HUMAN_APPROVED -> PUBLISHED, and any state -> STALE when the cited docs change.
 * AI_VERIFIED may fall back to DRAFT (reviewer rejects); STALE returns to DRAFT through a new revision.
 */
enum QuestionStatus: string
{
    case Draft = 'DRAFT';
    case AiVerified = 'AI_VERIFIED';
    case HumanApproved = 'HUMAN_APPROVED';
    case Published = 'PUBLISHED';
    case Stale = 'STALE';

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, match ($this) {
            self::Draft => [self::AiVerified, self::Stale],
            self::AiVerified => [self::HumanApproved, self::Draft, self::Stale],
            self::HumanApproved => [self::Published, self::Stale],
            self::Published => [self::Stale],
            self::Stale => [self::Draft],
        }, true);
    }
}
