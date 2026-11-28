<?php

namespace App\Modules\Cms\Services;

use App\Models\User;
use App\Modules\Cms\Models\CmsMenu;
use App\Modules\Cms\Models\CmsMenuItem;
use App\Modules\Cms\Support\HtmlSanitizerService;
use App\Modules\Rbac\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MenuService
{
    public const CACHE_PREFIX = 'precious.cms.menu.v2.';

    public function __construct(
        private readonly HtmlSanitizerService $sanitizer,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @return list<array{label: string, url: string, target: string, device_visibility: string, children: list<array<string, mixed>>}>
     */
    public function getItemsForLocation(string $location): array
    {
        return Cache::remember(self::CACHE_PREFIX.$location, now()->addMinutes(15), function () use ($location): array {
            if (! Schema::hasTable('cms_menus') || ! Schema::hasTable('cms_menu_items')) {
                return [];
            }

            $menu = CmsMenu::query()
                ->where('location', $location)
                ->where('is_active', true)
                ->with(['items' => fn ($q) => $q->where('is_visible', true)->orderBy('sort_order')->orderBy('id')])
                ->first();

            if ($menu === null) {
                return [];
            }

            return $this->buildTree($menu->items);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $items
     *
     * @throws AuthorizationException
     */
    public function saveMenu(User $actor, ?CmsMenu $existing, string $name, string $location, bool $isActive, array $items): CmsMenu
    {
        if (! $actor->can('cms.update')) {
            throw new AuthorizationException('You do not have permission to manage navigation menus.');
        }

        $cleanName = $this->sanitizer->sanitizePlainText($name, 'menu.name', 120);
        $cleanLocation = trim($location);
        $sanitizedTree = $this->sanitizeItemsRecursive($items);

        $menu = DB::transaction(function () use ($actor, $existing, $cleanName, $cleanLocation, $isActive, $sanitizedTree): CmsMenu {
            $menu = $existing ?? new CmsMenu;
            $oldLocation = $menu->exists ? $menu->location : null;

            $menu->fill([
                'name' => $cleanName,
                'location' => $cleanLocation,
                'is_active' => $isActive,
            ])->save();

            $menu->items()->delete();
            $totalSaved = $this->persistItemsRecursive($menu, $sanitizedTree, null);

            $this->audit->record(
                actor: $actor,
                event: 'cms.menu_saved',
                summary: "Saved CMS menu [{$menu->location}] ({$menu->name})",
                auditable: $menu,
                targetUser: null,
                beforeState: $oldLocation ? ['location' => $oldLocation] : null,
                afterState: ['location' => $menu->location, 'items_count' => $totalSaved],
            );

            if ($oldLocation !== null && $oldLocation !== $menu->location) {
                $this->flushLocation($oldLocation);
            }

            return $menu->fresh('items');
        });

        $this->flushLocation($menu->location);

        return $menu;
    }

    public function flushLocation(string $location): void
    {
        Cache::forget(self::CACHE_PREFIX.$location);
    }

    public function flushAll(): void
    {
        foreach ([
            CmsMenu::LOCATION_HEADER,
            CmsMenu::LOCATION_MOBILE,
            CmsMenu::LOCATION_FOOTER_PRIMARY,
            CmsMenu::LOCATION_FOOTER_LEGAL,
        ] as $location) {
            $this->flushLocation($location);
        }
    }

    /**
     * @param  Collection<int, CmsMenuItem>  $items
     * @return list<array<string, mixed>>
     */
    private function buildTree(Collection $items, ?int $parentId = null, int $depth = 0): array
    {
        if ($depth > 4) {
            return [];
        }

        return $items
            ->filter(fn (CmsMenuItem $item): bool => $item->parent_id === $parentId)
            ->values()
            ->map(fn (CmsMenuItem $item): array => [
                'id' => $item->id,
                'label' => $item->label,
                'url' => $item->url,
                'target' => in_array($item->target, ['_self', '_blank'], true) ? $item->target : '_self',
                'device_visibility' => $item->device_visibility,
                'children' => $this->buildTree($items, $item->id, $depth + 1),
            ])
            ->all();
    }

    /**
     * @param  array<int|string, mixed>  $items
     * @return list<array<string, mixed>>
     */
    private function sanitizeItemsRecursive(array $items, int $depth = 0): array
    {
        if ($depth > 3) {
            return [];
        }

        $sanitized = [];
        foreach (array_values($items) as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = $this->sanitizer->sanitizePlainText($item['label'] ?? null, 'menu_item.label', 120);
            $url = $this->sanitizer->sanitizeUrl($item['url'] ?? '#', 'menu_item.url');
            if ($label === '') {
                continue;
            }
            if ($url === '') {
                $url = '#';
            }

            $sanitized[] = [
                'label' => $label,
                'url' => $url,
                'target' => in_array($item['target'] ?? '_self', ['_self', '_blank'], true) ? ($item['target'] ?? '_self') : '_self',
                'sort_order' => $index,
                'is_visible' => (bool) ($item['is_visible'] ?? true),
                'device_visibility' => in_array($item['device_visibility'] ?? 'all', ['all', 'desktop_only', 'mobile_only'], true)
                    ? ($item['device_visibility'] ?? 'all')
                    : 'all',
                'children' => $this->sanitizeItemsRecursive((array) ($item['children'] ?? []), $depth + 1),
            ];
        }

        return $sanitized;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function persistItemsRecursive(CmsMenu $menu, array $items, ?int $parentId): int
    {
        $count = 0;

        foreach ($items as $itemData) {
            $children = $itemData['children'] ?? [];
            unset($itemData['children']);
            $itemData['parent_id'] = $parentId;

            /** @var CmsMenuItem $created */
            $created = $menu->items()->create($itemData);
            $count++;

            if ($children !== []) {
                $count += $this->persistItemsRecursive($menu, $children, $created->id);
            }
        }

        return $count;
    }
}
