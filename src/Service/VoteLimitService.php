<?php

namespace HuseyinFiliz\Awards\Service;

use Flarum\Settings\SettingsRepositoryInterface;
use Flarum\User\User;
use HuseyinFiliz\Awards\Models\Category;
use HuseyinFiliz\Awards\Models\OtherSuggestion;
use HuseyinFiliz\Awards\Models\Vote;

class VoteLimitService
{
    public function __construct(protected SettingsRepositoryInterface $settings)
    {
    }

    /**
     * Get the votes per category limit: the category's own limit if set, else the global setting.
     * 0 = unlimited, 1+ = limit.
     */
    public function getVotesPerCategory(?Category $category = null): int
    {
        if ($category !== null && $category->votes_limit !== null) {
            return (int) $category->votes_limit;
        }

        return (int) $this->settings->get('huseyinfiliz-awards.votes_per_category', 1);
    }

    /**
     * Check if votes are unlimited.
     */
    public function isUnlimited(?Category $category = null): bool
    {
        return $this->getVotesPerCategory($category) === 0;
    }

    /**
     * Count user's existing votes in a category.
     */
    public function getUserVoteCount(int $categoryId, int $userId): int
    {
        return Vote::where('category_id', $categoryId)
            ->where('user_id', $userId)
            ->count();
    }

    /**
     * Count user's pending suggestions in a category.
     */
    public function getUserPendingSuggestionCount(int $categoryId, int $userId): int
    {
        return OtherSuggestion::where('category_id', $categoryId)
            ->where('user_id', $userId)
            ->where('status', 'pending')
            ->count();
    }

    /**
     * Get total slots used by user in a category (votes + pending suggestions).
     */
    public function getTotalUsedSlots(int $categoryId, int $userId): int
    {
        return $this->getUserVoteCount($categoryId, $userId)
            + $this->getUserPendingSuggestionCount($categoryId, $userId);
    }

    /**
     * Get available vote slots for user in a category.
     * Returns PHP_INT_MAX if unlimited.
     */
    public function getAvailableSlots(Category $category, int $userId): int
    {
        $limit = $this->getVotesPerCategory($category);

        if ($limit === 0) {
            return PHP_INT_MAX;
        }

        return max(0, $limit - $this->getTotalUsedSlots($category->id, $userId));
    }

    /**
     * Check if user can vote/suggest in a category.
     */
    public function canVote(Category $category, int $userId): bool
    {
        return $this->getAvailableSlots($category, $userId) > 0;
    }

    /**
     * Check if this is single-vote mode (replace existing vote).
     */
    public function isSingleVoteMode(?Category $category = null): bool
    {
        return $this->getVotesPerCategory($category) === 1;
    }
}
