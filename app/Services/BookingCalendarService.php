<?php

namespace App\Services;

use App\Enums\BorrowStatus;
use App\Models\BorrowRequest;
use App\Models\User;
use Illuminate\Support\Carbon;

// builds the dashboard booking calendar grid
class BookingCalendarService
{
    // parse YYYY-MM or default to current month
    public function resolveMonth(?string $month): Carbon
    {
        if ($month && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        }

        return now()->startOfMonth();
    }

    // build calendar weeks and booking list for one month
    public function build(Carbon $month, User $user): array
    {
        // grid runs monday to sunday
        $gridStart = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        // orgs this user admins
        $adminOrgIds = $user->adminOrganizationIds();

        // fetch approved/borrowed bookings in grid range
        $requests = BorrowRequest::with(['item.organization', 'borrower', 'borrowerOrganization'])
            ->whereIn('status', [BorrowStatus::Approved, BorrowStatus::Borrowed])
            ->whereDate('start_date', '<=', $gridEnd)
            ->whereDate('end_date', '>=', $gridStart)
            ->orderBy('start_date')
            ->get();

        // map to plain arrays for blade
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
                // hide borrower name and purpose from other users
                'borrower' => $canSeePrivate ? $request->borrower->name : null,
                'purpose' => $canSeePrivate ? $request->purpose : null,
            ];
        });

        // group bookings by day into weeks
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
            // bookings touching this month for the mobile list
            'bookings' => $bookings
                ->filter(fn (array $b) => $b['start'] <= $month->copy()->endOfMonth()->toDateString()
                    && $b['end'] >= $month->copy()->startOfMonth()->toDateString())
                ->values()
                ->all(),
        ];
    }
}
