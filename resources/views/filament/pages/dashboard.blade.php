<x-filament-panels::page>
    <div class="space-y-6">
        @include('filament.pages.dashboard.hero')

        @include('filament.pages.dashboard.kpi-cards')

        @include('filament.pages.dashboard.charts')

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            @include('filament.pages.dashboard.action-queue')
            @include('filament.pages.dashboard.upcoming')
            @include('filament.pages.dashboard.recent-activity')
        </div>
    </div>
</x-filament-panels::page>
