<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Route;

class Announcement extends Model
{
    public const LEVELS = [
        'danger' => [
            'label'       => 'Urgent',
            'priority'    => 1,
            'legend'      => 'Merah — Pengumuman mendesak / wajib diperhatikan',
            'badge_text'  => 'URGENT',
            'icon'        => 'bi-megaphone-fill',
            'bg'          => '#fef2f2',
            'border'      => '#fca5a5',
            'text'        => '#991b1b',
            'badge_bg'    => '#dc2626',
            'badge_fg'    => '#ffffff',
        ],
        'warning' => [
            'label'       => 'Reminder',
            'priority'    => 2,
            'legend'      => 'Kuning — Pengingat / perhatian khusus untuk tim',
            'badge_text'  => 'REMINDER',
            'icon'        => 'bi-exclamation-triangle-fill',
            'bg'          => '#fffbeb',
            'border'      => '#fcd34d',
            'text'        => '#92400e',
            'badge_bg'    => '#d97706',
            'badge_fg'    => '#ffffff',
        ],
        'primary' => [
            'label'       => 'Update / Policy',
            'priority'    => 3,
            'legend'      => 'Ungu — Perubahan SOP, kebijakan, atau update sistem',
            'badge_text'  => 'UPDATE',
            'icon'        => 'bi-stars',
            'bg'          => '#f5f3ff',
            'border'      => '#c4b5fd',
            'text'        => '#5b21b6',
            'badge_bg'    => '#6d28d9',
            'badge_fg'    => '#ffffff',
        ],
        'info' => [
            'label'       => 'Info',
            'priority'    => 4,
            'legend'      => 'Biru — Pemberitahuan umum / informasi rutin',
            'badge_text'  => 'INFO',
            'icon'        => 'bi-info-circle-fill',
            'bg'          => '#eff6ff',
            'border'      => '#93c5fd',
            'text'        => '#1e40af',
            'badge_bg'    => '#2563eb',
            'badge_fg'    => '#ffffff',
        ],
    ];

    public const TARGET_MODULES = [
        'vendor' => [
            'label'   => 'Vendor Comparison',
            'icon'    => 'bi-bar-chart-steps text-primary',
            'default' => 'rfq.index',
            'pages'   => [
                'rfq.index'              => 'Comparison List',
                'rfq.list'               => 'RFQ List (< Rp 250rb)',
                'comparisons.index'      => 'Approvals',
                'master-suppliers.index' => 'Master Supplier',
                'comparisons.karoseri'   => 'Karoseri Ack.',
            ],
        ],
        'car' => [
            'label'   => 'Car Comparison',
            'icon'    => 'bi-car-front-fill text-info',
            'default' => 'car_rfq.index',
            'pages'   => [
                'car_rfq.index'         => 'Car RFQ List',
                'car_comparisons.index' => 'Approvals (Car)',
            ],
        ],
        'costing' => [
            'label'   => 'Costing',
            'icon'    => 'bi-calculator text-success',
            'default' => 'costing.index',
            'pages'   => [
                'costing.index'        => 'Costing List',
                'costing.create'       => 'New Costing',
                'costing.approvals'    => 'Approvals (Costing)',
                'costing.master.index' => 'Master Data',
            ],
        ],
    ];

    protected $fillable = [
        'title',
        'content',
        'level',
        'target_pages',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'target_pages' => 'array',
            'is_active'    => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Flat map of [route_name => display_label] across all modules.
     */
    public static function allTargetPageLabels(): array
    {
        $map = [];
        foreach (self::TARGET_MODULES as $module) {
            foreach ($module['pages'] as $route => $label) {
                $map[$route] = $label;
            }
        }
        return $map;
    }

    public function levelMeta(): array
    {
        return self::LEVELS[$this->level] ?? self::LEVELS['info'];
    }

    public function levelPriority(): int
    {
        return $this->levelMeta()['priority'] ?? 99;
    }

    /**
     * Sort announcements by: active first -> urgency (Urgent, Reminder, Update, Info) -> newest update.
     */
    public static function sortByPriority(Collection $items): Collection
    {
        return $items->sort(function (self $a, self $b) {
            $activeCmp = ($b->is_active ? 1 : 0) <=> ($a->is_active ? 1 : 0);
            if ($activeCmp !== 0) {
                return $activeCmp;
            }

            $prioCmp = $a->levelPriority() <=> $b->levelPriority();
            if ($prioCmp !== 0) {
                return $prioCmp;
            }

            $dateCmp = ($b->updated_at?->timestamp ?? 0) <=> ($a->updated_at?->timestamp ?? 0);
            return $dateCmp !== 0 ? $dateCmp : ($b->id <=> $a->id);
        })->values();
    }

    /**
     * Fetch active announcements targeted at the given (or current) route,
     * sorted by urgency priority (Urgent -> Reminder -> Update -> Info), then newest.
     */
    public static function activeForRoute(?string $routeName = null): Collection
    {
        $routeName = $routeName ?? Route::currentRouteName();
        if (!$routeName) {
            return new Collection();
        }

        try {
            $matching = static::with(['creator:id,name'])
                ->where('is_active', true)
                ->get()
                ->filter(fn(self $a) => in_array($routeName, $a->target_pages ?? [], true));

            return self::sortByPriority(new Collection($matching->all()));
        } catch (\Throwable) {
            // Gracefully return empty if table hasn't been migrated yet during deployment
            return new Collection();
        }
    }
}
