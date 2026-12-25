<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\DashboardRepositoryInterface;

/**
 * Numbers shown on the admin dashboard
 */
class AdminDashboardService
{
    public function __construct(private DashboardRepositoryInterface $dashboard) {}

    public function stats(): array
    {
        return [
            'posts'  => $this->dashboard->postCounts(),
            'albums' => $this->dashboard->albumCounts(),
            'photos' => $this->dashboard->photoCounts(),
        ];
    }
}
