@extends('layouts.app')

@section('title', 'Announcements')
@section('main_container_class', 'container-fluid px-3 px-xl-4')

@push('styles')
<style>
    .level-option-card {
        border: 1.5px solid #e5e7eb;
        border-radius: 0.45rem;
        padding: 0.4rem 0.55rem;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .level-option-card:has(input:checked) {
        box-shadow: 0 0 0 2px currentColor;
        font-weight: 600;
    }
    .module-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.45rem;
        padding: 0.5rem 0.7rem;
    }
    .ann-group-header {
        background: #f1f5f9;
        border-top: 1px solid #e2e8f0;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.4rem 0.75rem;
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .ann-list-item {
        padding: 0.55rem 0.75rem;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.12s ease;
    }
    .ann-list-item:hover {
        background-color: #f8fafc;
    }
    .ann-list-item:last-child {
        border-bottom: none;
    }
</style>
@endpush

@section('content')

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0">
                <i class="bi bi-megaphone-fill text-primary me-2"></i>Announcements
            </h4>
            <div class="text-muted small">
                Buat dan kelola pengumuman teks untuk tampil di Costing, Vendor Comparison, dan Car Comparison.
            </div>
        </div>
        <div>
            <span class="badge bg-secondary rounded-pill px-3 py-2">
                <i class="bi bi-broadcast me-1"></i>{{ $announcements->where('is_active', true)->count() }} aktif / {{ $announcements->count() }} total
            </span>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-3 align-items-start">
        {{-- Left Column (Larger, Side-by-Side Form): Buat Announcement Baru --}}
        <div class="col-xl-8 col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 px-3 border-bottom">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-plus-circle-fill text-primary me-2"></i>Buat Announcement Baru
                    </h6>
                </div>
                <div class="card-body p-3">
                    <form method="POST" action="{{ route('admin.announcements.store') }}" id="createAnnouncementForm">
                        @csrf
                        <div class="row g-3">
                            {{-- Left Sub-column: Title + Big Content Textbox --}}
                            <div class="col-md-6 d-flex flex-column">
                                <div class="mb-2">
                                    <label class="form-label fw-semibold small mb-1">Judul Singkat <span class="text-danger">*</span></label>
                                    <input type="text" name="title" class="form-control form-control-sm" required maxlength="255"
                                        value="{{ old('title') }}" placeholder="Contoh: Update SOP Harga & Pengisian NIK">
                                </div>

                                <div class="d-flex flex-column flex-grow-1">
                                    <label class="form-label fw-semibold small mb-1">Isi Pengumuman (Teks) <span class="text-danger">*</span></label>
                                    <textarea name="content" class="form-control form-control-sm flex-grow-1" rows="13" required maxlength="10000"
                                        style="min-height: 290px;"
                                        placeholder="Tulis pesan lengkap pengumuman di sini. Baris baru/paragraf akan tetap terjaga di popup modal...">{{ old('content') }}</textarea>
                                </div>
                            </div>

                            {{-- Right Sub-column: Warna (Top) + Tampil di Menu (Bottom) + Submit --}}
                            <div class="col-md-6 d-flex flex-column">
                                <div class="mb-2">
                                    <label class="form-label fw-semibold small d-block mb-1">Warna / Urgensi (Legend)</label>
                                    <div class="row g-2">
                                        @php $oldLevel = old('level', 'info'); @endphp
                                        @foreach ($levels as $key => $meta)
                                            <div class="col-6">
                                                <label class="level-option-card d-block h-100"
                                                    style="background: {{ $meta['bg'] }}; border-color: {{ $meta['border'] }}; color: {{ $meta['text'] }};">
                                                    <div class="d-flex align-items-center gap-1">
                                                        <input type="radio" name="level" value="{{ $key }}"
                                                            class="form-check-input mt-0 flex-shrink-0"
                                                            {{ $oldLevel === $key ? 'checked' : '' }}>
                                                        <span class="badge" style="background: {{ $meta['badge_bg'] }}; color: {{ $meta['badge_fg'] }}; font-size: 0.62rem;">
                                                            <i class="bi {{ $meta['icon'] }} me-1"></i>{{ $meta['badge_text'] }}
                                                        </span>
                                                    </div>
                                                    <div class="mt-1" style="font-size: 0.68rem; line-height: 1.2;">
                                                        {{ $meta['legend'] }}
                                                    </div>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mb-1">
                                    <label class="form-label fw-semibold small mb-0">Tampil di Menu <span class="text-danger">*</span></label>
                                    <div class="d-flex gap-1">
                                        <button type="button" class="btn btn-outline-primary btn-xs py-0 px-2" style="font-size: 0.7rem;"
                                            onclick="setAllModules('#createAnnouncementForm', true)">
                                            <i class="bi bi-check-all me-1"></i>All Menus
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" style="font-size: 0.7rem;"
                                            onclick="setAllModules('#createAnnouncementForm', false)">
                                            Clear
                                        </button>
                                    </div>
                                </div>

                                @php $oldPages = old('target_pages', []); @endphp
                                <div class="d-flex flex-column gap-2 flex-grow-1">
                                    @foreach ($targetModules as $modKey => $module)
                                        @php
                                            $modRouteKeys = array_keys($module['pages']);
                                            $modHasSelected = !empty(array_intersect($oldPages, $modRouteKeys));
                                        @endphp
                                        <div class="module-box" data-module-box="{{ $modKey }}">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <label class="form-check d-flex align-items-center gap-2 mb-0" style="cursor: pointer;">
                                                    <input type="checkbox"
                                                        class="form-check-input mt-0 module-toggle-cb"
                                                        data-module="{{ $modKey }}"
                                                        data-default="{{ $module['default'] }}"
                                                        onchange="onModuleToggle(this, '#createAnnouncementForm')"
                                                        {{ $modHasSelected ? 'checked' : '' }}>
                                                    <span class="fw-semibold" style="font-size: 0.8rem;">
                                                        <i class="bi {{ $module['icon'] }} me-1"></i>{{ $module['label'] }}
                                                    </span>
                                                </label>
                                                <button type="button"
                                                    class="btn btn-link p-0 text-decoration-none module-sub-toggle {{ $modHasSelected ? '' : 'd-none' }}"
                                                    style="font-size: 0.7rem;"
                                                    onclick="toggleModuleSubPages('#createAnnouncementForm', '{{ $modKey }}')">
                                                    Select All
                                                </button>
                                            </div>
                                            <div class="module-pages mt-2 pt-1 border-top {{ $modHasSelected ? '' : 'd-none' }}">
                                                <div class="d-flex flex-wrap gap-x-2 gap-y-1">
                                                    @foreach ($module['pages'] as $routeKey => $pageLabel)
                                                        <div class="form-check form-check-inline me-2 mb-0">
                                                            <input class="form-check-input target-cb target-mod-{{ $modKey }}"
                                                                type="checkbox" name="target_pages[]"
                                                                id="create_target_{{ str_replace('.', '_', $routeKey) }}"
                                                                value="{{ $routeKey }}"
                                                                onchange="onSubPageChange('#createAnnouncementForm', '{{ $modKey }}')"
                                                                {{ in_array($routeKey, $oldPages, true) ? 'checked' : '' }}>
                                                            <label class="form-check-label" style="font-size: 0.76rem;" for="create_target_{{ str_replace('.', '_', $routeKey) }}">
                                                                {{ $pageLabel }}
                                                            </label>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="mt-2 pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="create_is_active" name="is_active" value="1" checked>
                                        <label class="form-check-label small fw-semibold" for="create_is_active">Langsung Aktif</label>
                                    </div>
                                    <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">
                                        <i class="bi bi-megaphone me-1"></i>Publikasikan
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Right Column (Even Smaller, Grouped by Menu): Daftar Announcements --}}
        <div class="col-xl-4 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-2 px-3 border-bottom d-flex align-items-center justify-content-between gap-2">
                    <h6 class="mb-0 fw-bold text-dark">
                        <i class="bi bi-list-ul text-primary me-2"></i>Daftar Announcements
                    </h6>
                    <span class="text-muted" style="font-size: 0.72rem;">Auto-rotate 30 detik jika &gt; 1 aktif</span>
                </div>
                <div class="card-body p-0" style="max-height: 75vh; overflow-y: auto;">
                    @if ($announcements->isEmpty())
                        <div class="text-center text-muted py-5">
                            <i class="bi bi-megaphone fs-2 d-block mb-2 opacity-50"></i>
                            <div class="small">Belum ada announcement yang dibuat.</div>
                        </div>
                    @else
                        @foreach ($groupedAnnouncements as $modKey => $group)
                            @if ($group['items']->isNotEmpty())
                                <div class="ann-group-header d-flex align-items-center justify-content-between">
                                    <span>
                                        <i class="bi {{ $group['icon'] }} me-1"></i>{{ $group['label'] }}
                                    </span>
                                    <span class="badge bg-white text-secondary border" style="font-size: 0.68rem;">
                                        {{ $group['items']->where('is_active', true)->count() }} aktif / {{ $group['items']->count() }}
                                    </span>
                                </div>

                                @foreach ($group['items'] as $ann)
                                    @php
                                        $meta = $ann->levelMeta();
                                        $moduleRoutes = array_keys($group['routes']);
                                        $matchedInModule = array_values(array_intersect($ann->target_pages ?? [], $moduleRoutes));
                                        $editPayload = $ann->only(['id', 'title', 'content', 'level', 'target_pages', 'is_active']);
                                    @endphp
                                    <div class="ann-list-item {{ $ann->is_active ? '' : 'opacity-50' }}">
                                        <div class="d-flex align-items-start justify-content-between gap-2">
                                            <div class="min-width-0 flex-grow-1" style="min-width: 0;">
                                                <div class="d-flex align-items-center gap-1 flex-wrap mb-1">
                                                    <span class="badge" style="background: {{ $meta['badge_bg'] }}; color: {{ $meta['badge_fg'] }}; font-size: 0.62rem;">
                                                        <i class="bi {{ $meta['icon'] }} me-1"></i>{{ $meta['badge_text'] }}
                                                    </span>
                                                    <span class="fw-semibold small text-truncate" style="max-width: 240px;" title="{{ $ann->title }}">
                                                        {{ $ann->title }}
                                                    </span>
                                                </div>
                                                <div class="text-muted text-truncate" style="font-size: 0.74rem;" title="{{ $ann->content }}">
                                                    {{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $ann->content), 65) }}
                                                </div>
                                                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                                    @foreach ($matchedInModule as $rk)
                                                        <span class="badge bg-light text-dark border" style="font-size: 0.64rem;">
                                                            {{ $group['routes'][$rk] ?? $rk }}
                                                        </span>
                                                    @endforeach
                                                    <span class="text-muted ms-1" style="font-size: 0.66rem;">
                                                        &bull; {{ $ann->creator->name ?? '—' }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                <form method="POST" action="{{ route('admin.announcements.toggle', $ann) }}" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-xs border-0 p-0 bg-transparent" title="Klik untuk aktif/nonaktifkan">
                                                        @if ($ann->is_active)
                                                            <span class="badge bg-success" style="font-size: 0.64rem;">Aktif</span>
                                                        @else
                                                            <span class="badge bg-secondary" style="font-size: 0.64rem;">Off</span>
                                                        @endif
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-outline-primary btn-xs py-0 px-1" style="font-size: 0.72rem;" title="Edit"
                                                    data-ann="{{ json_encode($editPayload) }}"
                                                    onclick="openEditAnnouncement(JSON.parse(this.dataset.ann))">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <form method="POST" action="{{ route('admin.announcements.destroy', $ann) }}" class="d-inline"
                                                    data-title="{{ $ann->title }}"
                                                    onsubmit="return confirm('Hapus announcement ' + JSON.stringify(this.dataset.title) + '?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-outline-danger btn-xs py-0 px-1" style="font-size: 0.72rem;" title="Hapus">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Edit Announcement Modal --}}
    <div class="modal fade" id="editAnnouncementModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" id="editAnnouncementForm">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h6 class="modal-title fw-bold">
                            <i class="bi bi-pencil-square text-primary me-2"></i>Edit Announcement
                        </h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Judul Singkat <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="edit_ann_title" class="form-control form-control-sm" required maxlength="255">
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Isi Pengumuman (Teks) <span class="text-danger">*</span></label>
                            <textarea name="content" id="edit_ann_content" class="form-control form-control-sm" rows="4" required maxlength="10000"></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small d-block mb-1">Warna / Tingkat Urgensi (Legend)</label>
                            <div class="row g-2">
                                @foreach ($levels as $key => $meta)
                                    <div class="col-6 col-md-3">
                                        <label class="level-option-card d-block h-100"
                                            style="background: {{ $meta['bg'] }}; border-color: {{ $meta['border'] }}; color: {{ $meta['text'] }};">
                                            <div class="d-flex align-items-center gap-2">
                                                <input type="radio" name="level" value="{{ $key }}" class="form-check-input mt-0 edit-level-radio">
                                                <span class="badge" style="background: {{ $meta['badge_bg'] }}; color: {{ $meta['badge_fg'] }}; font-size: 0.65rem;">
                                                    <i class="bi {{ $meta['icon'] }} me-1"></i>{{ $meta['badge_text'] }}
                                                </span>
                                            </div>
                                            <div class="mt-1" style="font-size: 0.7rem; line-height: 1.2;">
                                                {{ $meta['label'] }}
                                            </div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label class="form-label fw-semibold small mb-0">Tampil di Menu <span class="text-danger">*</span></label>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-outline-primary btn-xs py-0 px-2" style="font-size: 0.72rem;"
                                        onclick="setAllModules('#editAnnouncementForm', true)">
                                        <i class="bi bi-check-all me-1"></i>All Menus
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2" style="font-size: 0.72rem;"
                                        onclick="setAllModules('#editAnnouncementForm', false)">
                                        Clear
                                    </button>
                                </div>
                            </div>
                            <div class="row g-2">
                                @foreach ($targetModules as $modKey => $module)
                                    <div class="col-md-4">
                                        <div class="module-box h-100" data-module-box="{{ $modKey }}">
                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                <label class="form-check d-flex align-items-center gap-2 mb-0" style="cursor: pointer;">
                                                    <input type="checkbox"
                                                        class="form-check-input mt-0 module-toggle-cb"
                                                        data-module="{{ $modKey }}"
                                                        data-default="{{ $module['default'] }}"
                                                        onchange="onModuleToggle(this, '#editAnnouncementForm')">
                                                    <span class="fw-semibold small">
                                                        <i class="bi {{ $module['icon'] }} me-1"></i>{{ $module['label'] }}
                                                    </span>
                                                </label>
                                                <button type="button" class="btn btn-link p-0 text-decoration-none module-sub-toggle d-none" style="font-size: 0.7rem;"
                                                    onclick="toggleModuleSubPages('#editAnnouncementForm', '{{ $modKey }}')">
                                                    All
                                                </button>
                                            </div>
                                            <div class="module-pages mt-1 pt-1 border-top d-none">
                                                @foreach ($module['pages'] as $routeKey => $pageLabel)
                                                    <div class="form-check mb-1">
                                                        <input class="form-check-input target-cb target-mod-{{ $modKey }}"
                                                            type="checkbox" name="target_pages[]"
                                                            id="edit_target_{{ str_replace('.', '_', $routeKey) }}"
                                                            value="{{ $routeKey }}"
                                                            onchange="onSubPageChange('#editAnnouncementForm', '{{ $modKey }}')">
                                                        <label class="form-check-label small" for="edit_target_{{ str_replace('.', '_', $routeKey) }}">
                                                            {{ $pageLabel }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="edit_ann_active" name="is_active" value="1">
                            <label class="form-check-label small fw-semibold" for="edit_ann_active">Aktif</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-semibold">
                            <i class="bi bi-save me-1"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    const UPDATE_URL_TEMPLATE = @json(route('admin.announcements.update', ['announcement' => '__ID__']));

    function setModuleVisible(formSelector, modKey, visible) {
        const box = document.querySelector(`${formSelector} [data-module-box="${modKey}"]`);
        if (!box) return;
        const pagesEl = box.querySelector('.module-pages');
        const subToggleBtn = box.querySelector('.module-sub-toggle');
        if (pagesEl) pagesEl.classList.toggle('d-none', !visible);
        if (subToggleBtn) subToggleBtn.classList.toggle('d-none', !visible);
    }

    function onModuleToggle(modCb, formSelector) {
        const modKey = modCb.dataset.module;
        const defaultRoute = modCb.dataset.default;
        const subBoxes = Array.from(document.querySelectorAll(`${formSelector} .target-mod-${modKey}`));

        if (modCb.checked) {
            setModuleVisible(formSelector, modKey, true);
            // Activate module default sub-menu if none currently checked
            const anyChecked = subBoxes.some(cb => cb.checked);
            if (!anyChecked && defaultRoute) {
                const defCb = subBoxes.find(cb => cb.value === defaultRoute);
                if (defCb) defCb.checked = true;
            }
        } else {
            subBoxes.forEach(cb => cb.checked = false);
            setModuleVisible(formSelector, modKey, false);
        }
    }

    function onSubPageChange(formSelector, modKey) {
        const subBoxes = Array.from(document.querySelectorAll(`${formSelector} .target-mod-${modKey}`));
        const anyChecked = subBoxes.some(cb => cb.checked);
        const modCb = document.querySelector(`${formSelector} .module-toggle-cb[data-module="${modKey}"]`);
        if (modCb) {
            modCb.checked = anyChecked;
            setModuleVisible(formSelector, modKey, anyChecked);
        }
    }

    function toggleModuleSubPages(formSelector, modKey) {
        const subBoxes = Array.from(document.querySelectorAll(`${formSelector} .target-mod-${modKey}`));
        const allChecked = subBoxes.length > 0 && subBoxes.every(cb => cb.checked);
        subBoxes.forEach(cb => cb.checked = !allChecked);
        onSubPageChange(formSelector, modKey);
    }

    function setAllModules(formSelector, checked) {
        document.querySelectorAll(`${formSelector} .module-toggle-cb`).forEach(modCb => {
            const modKey = modCb.dataset.module;
            modCb.checked = checked;
            setModuleVisible(formSelector, modKey, checked);
            document.querySelectorAll(`${formSelector} .target-mod-${modKey}`).forEach(cb => cb.checked = checked);
        });
    }

    function openEditAnnouncement(data) {
        const form = document.getElementById('editAnnouncementForm');
        form.action = UPDATE_URL_TEMPLATE.replace('__ID__', data.id);
        document.getElementById('edit_ann_title').value = data.title || '';
        document.getElementById('edit_ann_content').value = data.content || '';
        document.getElementById('edit_ann_active').checked = !!data.is_active;

        document.querySelectorAll('#editAnnouncementForm .edit-level-radio').forEach(r => {
            r.checked = (r.value === (data.level || 'info'));
        });

        const selected = Array.isArray(data.target_pages) ? data.target_pages : [];
        document.querySelectorAll('#editAnnouncementForm .target-cb').forEach(cb => {
            cb.checked = selected.includes(cb.value);
        });

        document.querySelectorAll('#editAnnouncementForm .module-toggle-cb').forEach(modCb => {
            const modKey = modCb.dataset.module;
            const anyChecked = Array.from(document.querySelectorAll(`#editAnnouncementForm .target-mod-${modKey}`)).some(cb => cb.checked);
            modCb.checked = anyChecked;
            setModuleVisible('#editAnnouncementForm', modKey, anyChecked);
        });

        new bootstrap.Modal(document.getElementById('editAnnouncementModal')).show();
    }
</script>
@endpush
