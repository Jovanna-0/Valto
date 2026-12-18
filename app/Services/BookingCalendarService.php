<?php

namespace App\Services;

use App\Enums\BorrowStatus;
use App\Models\BorrowRequest;
use App\Models\User;
use Illuminate\Support\Carbon;

// Builds the month grid shown on the dashboard: which approved or borrowed items are booked on which day.
class BookingCalendarService
{
    // Turn "2026-12" into the first day of that month; fall back to the current month for missing or invalid input.
    public function resolveMonth(?string $month): Carbon
    {
        if ($month && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        }

        return now()->startOfMonth();
    }

    // Return everything the view needs to draw one month: label, prev/next links, and weeks of days with bookings.
    public function build(Carbon $month, User $user): array
    {
        // The grid runs Monday to Sunday and includes days from the neighbouring months.
        $gridStart = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        // Organizations this user administers: admins see the borrower and purpose of bookings for their items.
        $adminOrgIds = $user->adminOrganizationIds();

        // Load every approved or borrowed request that overlaps the visible grid.
        $requests = BorrowRequest::with(['item.organization', 'borrower', 'borrowerOrganization'])
            ->whereIn('status', [BorrowStatus::Approved, BorrowStatus::Borrowed])
            ->whereDate('start_date', '<=', $gridEnd)
            ->whereDate('end_date', '>=', $gridStart)
            ->orderBy('start_date')
            ->get();

        // Convert each request to a plain array so the view only has to display it.
        $bookings = $requests->map(function (BorrowRequest $request) use ($user, $adminOrgIds) {
            $canSeePrivate = $request->borrower_id === $user->id
                || $adminOrgIds->contains($request->item->organization_id);

            return [
                'id' => $request->id,
                'item' => $request->item->name,
                'item_url' => route('items.show', $request->item),
                'owner' => $request->item->organization->name,
                'borrower_org' => $request->borrowerOrganization->name,
                'status' => $request->status->value,
                'status_label' => $request->status->label(),
                'overdue' => $request->isOverdue(),
                'start' => $request->start_date->toDateString(),
                'end' => $request->end_date->toDateString(),
                'dates' => $request->start_date->format('d M Y').' - '.$request->end_date->format('d M Y'),
                // Only the borrower and the owning organization's admins see who borrowed and why.
                'borrower' => $canSeePrivate ? $request->borrower->name : null,
                'purpose' => $canSeePrivate ? $request->purpose : null,
            ];
        });

        // Build the weeks: each day lists the bookings that cover it.
        $weeks = [];
        $day = $gridStart->copy();

        while ($day->lte($gridEnd)) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $date = $day->toDateString();

                $week[] = [
                    'number' => $day->day,
                    'date_label' => $day->format('l, d M Y'),
                    'in_month' => $day->month === $month->month,
                    'is_today' => $day->isToday(),
                    'bookings' => $bookings
                        ->filter(fn (array $b) => $b['start'] <= $date && $b['end'] >= $date)
                        ->values()
                        ->all(),
                ];

                $day->addDay();
            }

            $weeks[] = $week;
        }

        return [
            'label' => $month->format('F Y'),
            'prev' => $month->copy()->subMonth()->format('Y-m'),
            'next' => $month->copy()->addMonth()->format('Y-m'),
            'is_current' => $month->isSameMonth(now()),
            'weeks' => $weeks,
            // Bookings that touch this month (not just the grid edges), for the list below the calendar.
            'bookings' => $bookings
                ->filter(fn (array $b) => $b['start'] <= $month->copy()->endOfMonth()->toDateString()
                    && $b['end'] >= $month->copy()->startOfMonth()->toDateString())
                ->values()
                ->all(),
        ];
    }
}
