<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Category;
use App\Models\Event;
use App\Models\EventModerationLog;
use App\Models\EventReport;
use App\Models\ForbiddenWord;
use App\Models\OrganizerVerification;
use App\Models\Place;
use App\Models\User;

/**
 * Data ringkasan dashboard admin: pengguna, event, registrasi, check-in.
 */
final class AdminStatsService
{
    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $users = User::stats();
        $eventCounts = Event::statusCounts();
        $totalEvents = array_sum($eventCounts);

        $upcoming = Database::selectOne(
            "SELECT COUNT(*) AS total
             FROM events
             WHERE deleted_at IS NULL
               AND event_status = 'approved'
               AND start_at >= UTC_TIMESTAMP()",
        );

        $moderation = [
            'forbidden_words' => ForbiddenWord::countAll(),
            'rejected_total' => EventModerationLog::countRejected(),
        ];

        $monthStart = gmdate('Y-m-01 00:00:00');
        $todayStart = gmdate('Y-m-d 00:00:00');

        $registrations = Database::selectOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status IN ('registered', 'checked_in')), 0) AS active,
                    COALESCE(SUM(status = 'cancelled'), 0) AS cancelled,
                    COALESCE(SUM(registered_at >= ?), 0) AS this_month
             FROM registrations",
            [$monthStart],
        );

        $checkins = Database::selectOne(
            "SELECT COALESCE(SUM(status = 'checked_in'), 0) AS checked_in,
                    COALESCE(SUM(checked_in_at IS NOT NULL), 0) AS ever_checked_in,
                    COALESCE(SUM(checked_in_at >= ?), 0) AS today
             FROM registrations",
            [$todayStart],
        );

        $registrationsTotal = (int) ($registrations['total'] ?? 0);
        $registrationsActive = (int) ($registrations['active'] ?? 0);
        $checkedIn = (int) ($checkins['checked_in'] ?? 0);
        $checkinRate = $registrationsActive > 0 ? round(($checkedIn / $registrationsActive) * 100, 1) : 0.0;

        $categories = Category::allWithCounts();
        $activeCategories = count(array_filter($categories, static fn (array $c): bool => ($c['status'] ?? '') === 'active'));
        $places = Place::listWithDistrict(null, null, 500);
        $activePlaces = count(array_filter($places, static fn (array $p): bool => ($p['status'] ?? '') === 'active'));

        return [
            'users' => $users,
            'events' => [
                'total' => $totalEvents,
                'draft' => (int) ($eventCounts['draft'] ?? 0),
                'pending' => (int) ($eventCounts['pending'] ?? 0),
                'approved' => (int) ($eventCounts['approved'] ?? 0),
                'rejected' => (int) ($eventCounts['rejected'] ?? 0),
                'cancelled' => (int) ($eventCounts['cancelled'] ?? 0),
                'completed' => (int) ($eventCounts['completed'] ?? 0),
                'upcoming' => (int) ($upcoming['total'] ?? 0),
            ],
            'moderation' => $moderation,
            'registrations' => [
                'total' => $registrationsTotal,
                'active' => $registrationsActive,
                'cancelled' => (int) ($registrations['cancelled'] ?? 0),
                'this_month' => (int) ($registrations['this_month'] ?? 0),
            ],
            'checkins' => [
                'total' => $checkedIn,
                'ever_total' => (int) ($checkins['ever_checked_in'] ?? 0),
                'today' => (int) ($checkins['today'] ?? 0),
                'rate' => $checkinRate,
            ],
            'platform' => [
                'categories_total' => count($categories),
                'categories_active' => $activeCategories,
                'places_total' => count($places),
                'places_active' => $activePlaces,
            ],
            'governance' => [
                'verifications_pending' => (int) (OrganizerVerification::statusCounts()['pending'] ?? 0),
                'reports_open' => EventReport::openCount(),
                'reports_pending' => (int) (EventReport::statusCounts()['pending'] ?? 0),
            ],
            'recent_rejected' => Event::listByStatus('rejected', 6),
        ];
    }
}
