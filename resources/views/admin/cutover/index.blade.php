@extends('layouts.app')

@section('title', 'Migration & Cutover Control')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">
                <i class="bi bi-arrow-left-right text-primary me-2"></i>Migration &amp; Cutover Control
            </h4>
            <div class="text-muted small">
                Kontrol cutover aman untuk SDP Purchasing / Vendor Comparison &mdash; kunci akses non-Admin, bekukan sinkronisasi Odoo sebelum backup, dan alihkan user ke HARENT Portal.
            </div>
        </div>
        <a href="{{ route('admin.backups.index') }}" class="btn btn-outline-primary btn-sm fw-semibold">
            <i class="bi bi-database-down me-1"></i>Buka Database Backups
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger mb-4">
            <ul class="mb-0 small">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Live Backup Readiness Status Banner (Auto-Polls Every 5s) --}}
    <div id="cutover-status-banner"
         class="alert {{ $jobInfo['running'] ? 'alert-danger' : ($jobInfo['safe_to_backup'] ? 'alert-success' : 'alert-warning') }} d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4 shadow-sm">
        <div class="d-flex align-items-start gap-3">
            <i id="cutover-status-icon"
               class="bi {{ $jobInfo['running'] ? 'bi-exclamation-octagon-fill text-danger' : ($jobInfo['safe_to_backup'] ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-warning') }} fs-4 mt-1"></i>
            <div>
                <div id="cutover-status-title" class="fw-bold">
                    @if ($jobInfo['running'])
                        PROSES SEDANG BERJALAN &mdash; JANGAN BACKUP DULU
                    @elseif ($jobInfo['safe_to_backup'])
                        AMAN UNTUK BACKUP &mdash; 0 PROSES AKTIF &amp; FREEZE AKTIF
                    @else
                        BELUM DIBEKUKAN &mdash; NYALAKAN TOGGLE 1 &amp; 2 SEBELUM BACKUP
                    @endif
                </div>
                <div id="cutover-status-detail" class="small mt-1">
                    @if ($jobInfo['running'])
                        Aktif: {{ $jobInfo['owner'] }} (sisa estimasi {{ $jobInfo['remaining_seconds'] }} dtk). Tunggu selesai sebelum mengambil backup database.
                    @elseif ($jobInfo['safe_to_backup'])
                        Sinkronisasi Odoo, Odoo-Post, dan scheduled auto-backup dibekukan serta 0 queue worker aktif.
                        {{ $maintenanceMode ? 'Maintenance Mode juga AKTIF — siap backup di menu Backups.' : 'Disarankan nyalakan Toggle 1 (Maintenance Mode) juga agar user tidak mengubah data saat backup.' }}
                    @else
                        Untuk backup migrasi yang 100% konsisten, aktifkan Toggle 1 (Maintenance Mode) + Toggle 2 (Freeze Sync &amp; Jobs), lalu jalankan Database Backup.
                    @endif
                </div>
            </div>
        </div>
        <span class="badge bg-white text-secondary border rounded-pill px-3 py-2">
            <i class="bi bi-arrow-repeat me-1"></i>Live Check (5s)
        </span>
    </div>

    {{-- TOGGLE 1: Maintenance Mode --}}
    <div class="card mb-3 {{ $maintenanceMode ? 'border-warning' : '' }}">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <span class="badge bg-light text-dark border">TOGGLE 1</span>
                        <h6 class="fw-bold mb-0">Maintenance Mode (Admin Only)</h6>
                        <span class="badge {{ $maintenanceMode ? 'bg-warning text-dark' : 'bg-secondary' }}">
                            {{ $maintenanceMode ? 'ON' : 'OFF' }}
                        </span>
                    </div>
                    <p class="text-muted small mb-2">
                        Saat <strong>ON</strong>: seluruh user non-Admin otomatis di-logout, sesi DB mereka dihapus, dan seluruh halaman publik (<code>/</code> &amp; <code>/login</code>) menampilkan layar penuh <strong>App Under Maintenance (HTTP 503)</strong> tanpa form login.
                    </p>
                    <div class="d-flex align-items-center gap-2 flex-wrap small text-muted">
                        <span>Admin Bypass Login:</span>
                        <code id="bypass-url-1" class="px-2 py-1 rounded bg-success-subtle text-success-emphasis border border-success-subtle fw-semibold">{{ $adminBypassUrl }}</code>
                        <button type="button" onclick="copyBypassUrl()" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.75rem;">
                            <i class="bi bi-clipboard me-1"></i>Copy
                        </button>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.cutover.toggle') }}" class="flex-shrink-0"
                      onsubmit="return confirm('{{ $maintenanceMode ? 'Matikan Maintenance Mode? Semua user akan bisa login kembali.' : 'Aktifkan Maintenance Mode? Semua user non-Admin akan langsung di-logout!' }}');">
                    @csrf
                    <input type="hidden" name="feature" value="maintenance_mode">
                    <input type="hidden" name="enabled" value="{{ $maintenanceMode ? '0' : '1' }}">
                    <button type="submit" class="btn {{ $maintenanceMode ? 'btn-secondary' : 'btn-warning text-dark' }} fw-semibold px-4">
                        <i class="bi {{ $maintenanceMode ? 'bi-unlock' : 'bi-tools' }} me-1"></i>
                        {{ $maintenanceMode ? 'Matikan Maintenance' : 'Aktifkan Maintenance' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- TOGGLE 2: Freeze Sync & Background Jobs --}}
    <div class="card mb-3 {{ $syncFrozen ? 'border-danger' : '' }}">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <span class="badge bg-light text-dark border">TOGGLE 2</span>
                        <h6 class="fw-bold mb-0">Freeze Odoo Sync &amp; Background Jobs (Safe Backup Mode)</h6>
                        <span class="badge {{ $syncFrozen ? 'bg-danger' : 'bg-secondary' }}">
                            {{ $syncFrozen ? 'ON' : 'OFF' }}
                        </span>
                    </div>
                    <p class="text-muted small mb-0">
                        Saat <strong>ON</strong>: membekukan seluruh sinkronisasi manual Odoo (<code>RFQ Refresh</code>, <code>Car RFQ Refresh</code>, <code>Costing Master Sync</code>, <code>Catalog Refresh</code>, <code>Odoo Post</code>) serta scheduled <code>app:backup-db</code> agar database 100% tenang sebelum Anda mengambil backup manual di menu <strong>Backups</strong>.
                    </p>
                </div>
                <form method="POST" action="{{ route('admin.cutover.toggle') }}" class="flex-shrink-0"
                      onsubmit="return confirm('{{ $syncFrozen ? 'Matikan Sync Freeze? Sinkronisasi Odoo & auto-backup kembali aktif.' : 'Aktifkan Sync & Job Freeze untuk persiapan backup?' }}');">
                    @csrf
                    <input type="hidden" name="feature" value="sync_frozen">
                    <input type="hidden" name="enabled" value="{{ $syncFrozen ? '0' : '1' }}">
                    <button type="submit" class="btn {{ $syncFrozen ? 'btn-secondary' : 'btn-danger' }} fw-semibold px-4">
                        <i class="bi {{ $syncFrozen ? 'bi-play-fill' : 'bi-snow' }} me-1"></i>
                        {{ $syncFrozen ? 'Matikan Freeze' : 'Bekukan Sync & Jobs' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- TOGGLE 3: Auto-Redirect to HARENT Portal --}}
    <div class="card mb-4 {{ $redirectEnabled ? 'border-primary' : '' }}">
        <div class="card-body p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <span class="badge bg-light text-dark border">TOGGLE 3</span>
                        <h6 class="fw-bold mb-0">Auto-Redirect ke HARENT Portal</h6>
                        <span class="badge {{ $redirectEnabled ? 'bg-primary' : 'bg-secondary' }}">
                            {{ $redirectEnabled ? 'ON' : 'OFF' }}
                        </span>
                    </div>
                    <p class="text-muted small mb-2">
                        Saat <strong>ON</strong>: setiap user non-Admin yang membuka aplikasi lama (termasuk <code>/</code> dan <code>/login</code>) otomatis di-logout dan langsung dialihkan (<code>HTTP 302</code>) ke URL HARENT Portal baru.
                    </p>
                    <div class="d-flex align-items-center gap-3 flex-wrap small text-muted">
                        <span>Target URL:
                            <code class="px-2 py-1 rounded bg-primary-subtle text-primary-emphasis border border-primary-subtle fw-semibold">
                                {{ $redirectUrl !== '' ? $redirectUrl : '(Belum diisi — isi di bawah terlebih dahulu)' }}
                            </code>
                        </span>
                        <span>Bypass Login:
                            <code class="px-2 py-1 rounded bg-success-subtle text-success-emphasis border border-success-subtle fw-semibold">{{ $adminBypassUrl }}</code>
                        </span>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.cutover.toggle') }}" class="flex-shrink-0"
                      onsubmit="return confirm('{{ $redirectEnabled ? 'Matikan Auto-Redirect?' : 'Aktifkan Auto-Redirect? Semua user non-Admin akan langsung diarahkan ke HARENT Portal!' }}');">
                    @csrf
                    <input type="hidden" name="feature" value="redirect_enabled">
                    <input type="hidden" name="enabled" value="{{ $redirectEnabled ? '0' : '1' }}">
                    <button type="submit" class="btn {{ $redirectEnabled ? 'btn-secondary' : 'btn-primary' }} fw-semibold px-4">
                        <i class="bi {{ $redirectEnabled ? 'bi-stop-circle' : 'bi-box-arrow-up-right' }} me-1"></i>
                        {{ $redirectEnabled ? 'Matikan Redirect' : 'Aktifkan Redirect' }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Settings Card --}}
    <div class="card">
        <div class="card-header py-3">
            <h6 class="mb-0 fw-bold" style="color: var(--brand);">
                <i class="bi bi-sliders me-2"></i>Pengaturan Pesan Maintenance &amp; URL HARENT Portal
            </h6>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.cutover.settings') }}">
                @csrf
                <div class="mb-3">
                    <label for="redirect_url" class="form-label fw-semibold">Target URL HARENT Portal (untuk Toggle 3 Auto-Redirect)</label>
                    <input type="url" id="redirect_url" name="redirect_url" class="form-control"
                           value="{{ old('redirect_url', $redirectUrl) }}"
                           placeholder="https://harent-portal.hartonomotor-group.com">
                    <div class="form-text">
                        Wajib diawali <code>https://</code> atau <code>http://</code>. Disimpan di <code>storage/app/cutover_control.json</code> (persisten &amp; dishare ke container scheduler).
                    </div>
                </div>

                <div class="mb-3">
                    <label for="maintenance_message" class="form-label fw-semibold">Pesan Layar App Under Maintenance (untuk Toggle 1)</label>
                    <textarea id="maintenance_message" name="maintenance_message" rows="3" class="form-control">{{ old('maintenance_message', $maintenanceMessage) }}</textarea>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary fw-semibold px-4" style="background: var(--brand); border-color: var(--brand);">
                        <i class="bi bi-save me-1"></i>Simpan Pengaturan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function copyBypassUrl() {
        const text = document.getElementById('bypass-url-1')?.innerText?.trim();
        if (!text) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(() => alert('Admin Bypass URL disalin: ' + text));
        } else {
            prompt('Salin Admin Bypass URL:', text);
        }
    }

    (function pollCutoverStatus() {
        const statusUrl = @json(route('admin.cutover.status'));
        const banner = document.getElementById('cutover-status-banner');
        const icon = document.getElementById('cutover-status-icon');
        const title = document.getElementById('cutover-status-title');
        const detail = document.getElementById('cutover-status-detail');

        async function refresh() {
            try {
                const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                if (!res.ok) return;
                const data = await res.json();
                const job = data.job || {};

                banner.classList.remove('alert-danger', 'alert-success', 'alert-warning');
                icon.className = 'bi fs-4 mt-1 ';

                if (job.running) {
                    banner.classList.add('alert-danger');
                    icon.className += 'bi-exclamation-octagon-fill text-danger';
                    title.textContent = 'PROSES SEDANG BERJALAN — JANGAN BACKUP DULU';
                    detail.textContent = `Aktif: ${job.owner || 'job'} (sisa estimasi ${job.remaining_seconds || 0} dtk). Tunggu selesai sebelum mengambil backup database.`;
                } else if (job.safe_to_backup) {
                    banner.classList.add('alert-success');
                    icon.className += 'bi-check-circle-fill text-success';
                    title.textContent = 'AMAN UNTUK BACKUP — 0 PROSES AKTIF & FREEZE AKTIF';
                    detail.textContent = data.maintenance_mode
                        ? 'Sinkronisasi Odoo, Odoo-Post, dan scheduled auto-backup dibekukan serta Maintenance Mode AKTIF — siap backup di menu Backups.'
                        : 'Sinkronisasi Odoo, Odoo-Post, dan scheduled auto-backup dibekukan serta 0 queue worker aktif. Disarankan nyalakan Toggle 1 (Maintenance Mode) juga agar user tidak mengubah data saat backup.';
                } else {
                    banner.classList.add('alert-warning');
                    icon.className += 'bi-exclamation-triangle-fill text-warning';
                    title.textContent = 'BELUM DIBEKUKAN — NYALAKAN TOGGLE 1 & 2 SEBELUM BACKUP';
                    detail.textContent = 'Untuk backup migrasi yang 100% konsisten, aktifkan Toggle 1 (Maintenance Mode) + Toggle 2 (Freeze Sync & Jobs), lalu jalankan Database Backup.';
                }
            } catch (e) {
                // Ignore transient errors
            }
        }

        setInterval(refresh, 5000);
    })();
</script>
@endpush
