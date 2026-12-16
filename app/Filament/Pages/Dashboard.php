<?php

namespace App\Filament\Pages;

use App\Filament\Resources\CmsMenuResource;
use App\Filament\Resources\CmsPageResource;
use App\Filament\Resources\TourResource;
use App\Filament\Resources\TrekResource;
use App\Filament\Resources\VehicleResource;
use App\Modules\Booking\Services\DashboardAnalyticsService;
use App\Modules\Identity\Contracts\MfaProvider;
use App\Shared\Support\DisplayTimezone;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected string $view = 'filament.pages.dashboard';

    public string $period = '30d';

    public ?string $refreshedAt = null;

    public function mount(): void
    {
        $this->refreshedAt = CarbonImmutable::now(DisplayTimezone::timezone())->format('H:i');
    }

    public function setPeriod(string $period): void
    {
        if (array_key_exists($period, DashboardAnalyticsService::PERIODS)) {
            $this->period = $period;
        }
    }

    public function refreshDashboard(): void
    {
        $this->refreshedAt = CarbonImmutable::now(DisplayTimezone::timezone())->format('H:i');

        Notification::make()
            ->title('Dashboard refreshed')
            ->success()
            ->send();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $tz = DisplayTimezone::timezone();
        $nowLocal = CarbonImmutable::now($tz);
        $hour = (int) $nowLocal->hour;
        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 17 => 'Good afternoon',
            default => 'Good evening',
        };

        $quickActions = [];
        if ($user?->can('tours.create')) {
            $quickActions[] = [
                'label' => '+ New Tour',
                'url' => TourResource::getUrl('create'),
                'tone' => 'primary',
                'external' => false,
            ];
            $quickActions[] = [
                'label' => '+ New Trek',
                'url' => TrekResource::getUrl('create'),
                'tone' => 'warning',
                'external' => false,
            ];
        }
        if ($user?->can('cms.view')) {
            $quickActions[] = [
                'label' => 'Edit Pages',
                'url' => CmsPageResource::getUrl('index'),
                'tone' => 'neutral',
                'external' => false,
            ];
            $quickActions[] = [
                'label' => 'Navigation Menus',
                'url' => CmsMenuResource::getUrl('index'),
                'tone' => 'neutral',
                'external' => false,
            ];
        }
        if ($user?->can('vehicles.view')) {
            $quickActions[] = [
                'label' => 'Vehicles & Rates',
                'url' => VehicleResource::getUrl('index'),
                'tone' => 'neutral',
                'external' => false,
            ];
        }
        $quickActions[] = [
            'label' => 'View Live Site',
            'url' => url('/'),
            'tone' => 'outline',
            'external' => true,
        ];

        $analytics = $user
            ? app(DashboardAnalyticsService::class)->forStaff($user, $this->period)
            : [
                'period' => '30d',
                'period_label' => '30 Days',
                'granularity' => 'day',
                'bucket_count' => 30,
                'includes_sample_data' => false,
                'kpis' => [],
                'charts' => [],
                'action_queue' => [],
                'today_summary' => 'All operational queues are clear right now.',
                'upcoming' => [],
                'recent' => [
                    'bookings' => collect(),
                    'vehicle_bookings' => collect(),
                    'inquiries' => collect(),
                ],
            ];

        return [
            'staffUser' => $user,
            'roles' => $user ? $user->getRoleNames()->all() : [],
            'greeting' => $greeting,
            'displayNow' => DisplayTimezone::format($nowLocal),
            'displayTimezone' => $tz,
            'mfaConfigured' => app(MfaProvider::class)->isConfigured(),
            'periods' => DashboardAnalyticsService::PERIODS,
            'analytics' => $analytics,
            'quickActions' => $quickActions,
            'refreshedAt' => $this->refreshedAt ?? $nowLocal->format('H:i'),
        ];
    }
}
