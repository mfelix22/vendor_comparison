<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(static function ($request, $next) {
                $user = auth()->user();
                if (!$user || (!$user->isAdmin() && !$user->isManager())) {
                    abort(403, 'Administrator or Purchasing Manager access required.');
                }
                return $next($request);
            }),
        ];
    }

    public function index()
    {
        $announcements = Announcement::sortByPriority(
            Announcement::with(['creator:id,name'])->get()
        );

        // Group announcements by module so Admin / Manager can see what is active per module
        $groupedAnnouncements = [];
        foreach (Announcement::TARGET_MODULES as $modKey => $module) {
            $modRoutes = array_keys($module['pages']);
            $items = $announcements->filter(function (Announcement $ann) use ($modRoutes) {
                return !empty(array_intersect($ann->target_pages ?? [], $modRoutes));
            })->values();

            $groupedAnnouncements[$modKey] = [
                'label'  => $module['label'],
                'icon'   => $module['icon'],
                'routes' => $module['pages'],
                'items'  => $items,
            ];
        }

        return view('admin.announcements.index', [
            'announcements'        => $announcements,
            'groupedAnnouncements' => $groupedAnnouncements,
            'levels'               => Announcement::LEVELS,
            'targetModules'        => Announcement::TARGET_MODULES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validatePayload($request);

        Announcement::create([
            'title'        => $validated['title'],
            'content'      => $validated['content'],
            'level'        => $validated['level'],
            'target_pages' => array_values(array_unique($validated['target_pages'])),
            'is_active'    => $request->boolean('is_active', true),
            'created_by'   => Auth::id(),
            'updated_by'   => Auth::id(),
        ]);

        return redirect()->route('admin.announcements.index')
            ->with('success', 'Announcement berhasil dibuat dan dipublikasikan.');
    }

    public function update(Request $request, Announcement $announcement)
    {
        $validated = $this->validatePayload($request);

        $announcement->update([
            'title'        => $validated['title'],
            'content'      => $validated['content'],
            'level'        => $validated['level'],
            'target_pages' => array_values(array_unique($validated['target_pages'])),
            'is_active'    => $request->boolean('is_active'),
            'updated_by'   => Auth::id(),
        ]);

        return redirect()->route('admin.announcements.index')
            ->with('success', 'Announcement berhasil diperbarui.');
    }

    public function toggle(Announcement $announcement)
    {
        $announcement->update([
            'is_active'  => !$announcement->is_active,
            'updated_by' => Auth::id(),
        ]);

        $stateLabel = $announcement->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.announcements.index')
            ->with('success', "Announcement \"{$announcement->title}\" berhasil {$stateLabel}.");
    }

    public function destroy(Announcement $announcement)
    {
        $title = $announcement->title;
        $announcement->delete();

        return redirect()->route('admin.announcements.index')
            ->with('success', "Announcement \"{$title}\" berhasil dihapus.");
    }

    private function validatePayload(Request $request): array
    {
        $validLevels = array_keys(Announcement::LEVELS);
        $validPages  = array_keys(Announcement::allTargetPageLabels());

        return $request->validate([
            'title'          => ['required', 'string', 'max:255'],
            'content'        => ['required', 'string', 'max:10000'],
            'level'          => ['required', 'string', Rule::in($validLevels)],
            'target_pages'   => ['required', 'array', 'min:1'],
            'target_pages.*' => ['string', Rule::in($validPages)],
        ], [
            'target_pages.required' => 'Pilih minimal 1 menu tujuan agar announcement tampil.',
            'target_pages.min'      => 'Pilih minimal 1 menu tujuan agar announcement tampil.',
        ]);
    }
}
