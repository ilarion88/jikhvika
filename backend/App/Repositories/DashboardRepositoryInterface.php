<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Counts for the admin dashboard
 */
interface DashboardRepositoryInterface
{
    /** @return array{published: int, draft: int, scheduled: int} */
    public function postCounts(): array;

    /** @return array{total: int, visible: int} visible = published and has photos */
    public function albumCounts(): array;

    /** @return array{albums: int, ambebi: int} */
    public function photoCounts(): array;
}
