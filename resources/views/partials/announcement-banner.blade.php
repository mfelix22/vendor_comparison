@php
    $activeAnnouncements = auth()->user()?->isViewer()
        ? collect()
        : \App\Models\Announcement::activeForRoute();
@endphp

@if ($activeAnnouncements->isNotEmpty())
    @php
        $bannerPayload = $activeAnnouncements->map(function ($ann) {
            $meta = $ann->levelMeta();
            return [
                'id'         => $ann->id,
                'title'      => $ann->title,
                'content'    => $ann->content,
                'preview'    => trim((string) preg_replace('/\s+/', ' ', $ann->content)),
                'level'      => $ann->level,
                'meta'       => $meta,
                'author'     => $ann->creator->name ?? 'Purchasing Manager',
                'updated_at' => $ann->updated_at ? $ann->updated_at->format('d M Y H:i') : '',
            ];
        })->values();
        $first = $bannerPayload[0];
        $firstMeta = $first['meta'];
    @endphp

    <div class="announcement-wrapper mb-3 w-100">
        <div id="announcementBannerBar"
            role="button"
            tabindex="0"
            class="d-flex align-items-center justify-content-between gap-2 px-3 py-2 rounded-3 shadow-sm"
            style="background: {{ $firstMeta['bg'] }}; border: 1.5px solid {{ $firstMeta['border'] }}; color: {{ $firstMeta['text'] }}; cursor: pointer; min-height: 42px; transition: background-color 0.25s ease, border-color 0.25s ease;"
            title="Klik untuk melihat pengumuman lengkap">

            <div class="d-flex align-items-center gap-2 min-width-0 flex-grow-1" style="min-width: 0;">
                <span id="annBadge" class="badge flex-shrink-0 d-inline-flex align-items-center gap-1"
                    style="background: {{ $firstMeta['badge_bg'] }}; color: {{ $firstMeta['badge_fg'] }}; font-size: 0.68rem; letter-spacing: 0.03em;">
                    <i id="annBadgeIcon" class="bi {{ $firstMeta['icon'] }}"></i>
                    <span id="annBadgeText">{{ $firstMeta['badge_text'] }}</span>
                </span>

                <span id="annTitle" class="fw-bold small flex-shrink-0 text-truncate" style="max-width: 260px;">{{ $first['title'] }}</span>
                <span class="opacity-50 flex-shrink-0">&mdash;</span>
                <span id="annPreview" class="small text-truncate flex-grow-1" style="min-width: 0;">{{ $first['preview'] }}</span>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <span class="small fw-semibold d-none d-md-inline" style="font-size: 0.74rem; opacity: 0.85;">
                    Baca Selengkapnya <i class="bi bi-box-arrow-up-right ms-1"></i>
                </span>
                @if ($bannerPayload->count() > 1)
                    <div class="d-flex align-items-center gap-1 border-start ps-2" style="border-color: rgba(0,0,0,0.15) !important;">
                        <button type="button" id="annPrevBtn" class="btn btn-sm py-0 px-1 border-0"
                            style="color: inherit; line-height: 1.2;" title="Pengumuman sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        <span id="annCounter" class="small fw-semibold" style="font-size: 0.72rem; min-width: 32px; text-align: center;">
                            1 / {{ $bannerPayload->count() }}
                        </span>
                        <button type="button" id="annNextBtn" class="btn btn-sm py-0 px-1 border-0"
                            style="color: inherit; line-height: 1.2;" title="Pengumuman berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Full Announcement Popup Modal --}}
    <div class="modal fade" id="announcementBannerModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header" id="annModalHeader" style="background: {{ $firstMeta['bg'] }}; border-bottom: 1.5px solid {{ $firstMeta['border'] }};">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span id="annModalBadge" class="badge d-inline-flex align-items-center gap-1"
                            style="background: {{ $firstMeta['badge_bg'] }}; color: {{ $firstMeta['badge_fg'] }};">
                            <i id="annModalBadgeIcon" class="bi {{ $firstMeta['icon'] }}"></i>
                            <span id="annModalBadgeText">{{ $firstMeta['badge_text'] }}</span>
                        </span>
                        <h5 class="modal-title fw-bold mb-0" id="annModalTitle" style="color: {{ $firstMeta['text'] }};">{{ $first['title'] }}</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="annModalContent" style="white-space: pre-wrap; word-break: break-word; font-size: 0.94rem; line-height: 1.65; color: #1f2937;">{{ $first['content'] }}</div>
                </div>
                <div class="modal-footer bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="text-muted small">
                        <i class="bi bi-person-circle me-1"></i>
                        Oleh <strong id="annModalAuthor">{{ $first['author'] }}</strong>
                        &bull; <span id="annModalDate">{{ $first['updated_at'] }}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        @if ($bannerPayload->count() > 1)
                            <div class="d-inline-flex align-items-center bg-white border rounded-pill p-1 gap-1 shadow-sm">
                                <button type="button" id="annModalPrevBtn"
                                    class="btn btn-sm btn-light rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1 fw-semibold text-dark border-0"
                                    style="font-size: 0.78rem; line-height: 1.15;">
                                    <i class="bi bi-chevron-left"></i><span>Prev</span>
                                </button>
                                <span id="annModalCounter" class="px-2 fw-bold text-secondary"
                                    style="font-size: 0.78rem; min-width: 38px; text-align: center;">
                                    1 / {{ $bannerPayload->count() }}
                                </span>
                                <button type="button" id="annModalNextBtn"
                                    class="btn btn-sm btn-light rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1 fw-semibold text-dark border-0"
                                    style="font-size: 0.78rem; line-height: 1.15;">
                                    <span>Next</span><i class="bi bi-chevron-right"></i>
                                </button>
                            </div>
                        @endif
                        <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3 fw-semibold" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @once
        @push('scripts')
        <script>
            (function () {
                const items = @json($bannerPayload);
                if (!items || items.length === 0) return;

                let currentIdx = 0;
                let rotateTimer = null;
                let isPaused = false;

                const barEl = document.getElementById('announcementBannerBar');
                const badgeEl = document.getElementById('annBadge');
                const badgeIconEl = document.getElementById('annBadgeIcon');
                const badgeTextEl = document.getElementById('annBadgeText');
                const titleEl = document.getElementById('annTitle');
                const previewEl = document.getElementById('annPreview');
                const counterEl = document.getElementById('annCounter');

                const modalEl = document.getElementById('announcementBannerModal');
                const modalHeaderEl = document.getElementById('annModalHeader');
                const modalBadgeEl = document.getElementById('annModalBadge');
                const modalBadgeIconEl = document.getElementById('annModalBadgeIcon');
                const modalBadgeTextEl = document.getElementById('annModalBadgeText');
                const modalTitleEl = document.getElementById('annModalTitle');
                const modalContentEl = document.getElementById('annModalContent');
                const modalAuthorEl = document.getElementById('annModalAuthor');
                const modalDateEl = document.getElementById('annModalDate');
                const modalCounterEl = document.getElementById('annModalCounter');

                function renderCurrent() {
                    const item = items[currentIdx];
                    const m = item.meta;

                    // Update banner bar
                    barEl.style.background = m.bg;
                    barEl.style.borderColor = m.border;
                    barEl.style.color = m.text;
                    badgeEl.style.background = m.badge_bg;
                    badgeEl.style.color = m.badge_fg;
                    badgeIconEl.className = 'bi ' + m.icon;
                    badgeTextEl.textContent = m.badge_text;
                    titleEl.textContent = item.title;
                    previewEl.textContent = item.preview;
                    if (counterEl) counterEl.textContent = (currentIdx + 1) + ' / ' + items.length;

                    // Update modal
                    modalHeaderEl.style.background = m.bg;
                    modalHeaderEl.style.borderBottom = '1.5px solid ' + m.border;
                    modalBadgeEl.style.background = m.badge_bg;
                    modalBadgeEl.style.color = m.badge_fg;
                    modalBadgeIconEl.className = 'bi ' + m.icon;
                    modalBadgeTextEl.textContent = m.badge_text;
                    modalTitleEl.style.color = m.text;
                    modalTitleEl.textContent = item.title;
                    modalContentEl.textContent = item.content;
                    modalAuthorEl.textContent = item.author;
                    modalDateEl.textContent = item.updated_at;
                    if (modalCounterEl) modalCounterEl.textContent = (currentIdx + 1) + ' / ' + items.length;
                }

                function step(delta) {
                    currentIdx = (currentIdx + delta + items.length) % items.length;
                    renderCurrent();
                    restartRotation();
                }

                function restartRotation() {
                    if (rotateTimer) clearInterval(rotateTimer);
                    if (items.length <= 1) return;
                    // Auto-rotate every 30 seconds (30,000 ms)
                    rotateTimer = setInterval(function () {
                        if (!isPaused) {
                            currentIdx = (currentIdx + 1) % items.length;
                            renderCurrent();
                        }
                    }, 30000);
                }

                // Open modal on banner click (or Enter/Space)
                barEl.addEventListener('click', function () {
                    renderCurrent();
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                });
                barEl.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        renderCurrent();
                        bootstrap.Modal.getOrCreateInstance(modalEl).show();
                    }
                });

                // Prev / Next buttons on banner
                const prevBtn = document.getElementById('annPrevBtn');
                const nextBtn = document.getElementById('annNextBtn');
                if (prevBtn) {
                    prevBtn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        step(-1);
                    });
                }
                if (nextBtn) {
                    nextBtn.addEventListener('click', function (e) {
                        e.stopPropagation();
                        step(1);
                    });
                }

                // Prev / Next buttons inside modal
                const mPrevBtn = document.getElementById('annModalPrevBtn');
                const mNextBtn = document.getElementById('annModalNextBtn');
                if (mPrevBtn) mPrevBtn.addEventListener('click', function () { step(-1); });
                if (mNextBtn) mNextBtn.addEventListener('click', function () { step(1); });

                // Pause rotation while hovered or modal open
                barEl.addEventListener('mouseenter', function () { isPaused = true; });
                barEl.addEventListener('mouseleave', function () { isPaused = false; });
                modalEl.addEventListener('show.bs.modal', function () { isPaused = true; });
                modalEl.addEventListener('hidden.bs.modal', function () { isPaused = false; });

                restartRotation();
            })();
        </script>
        @endpush
    @endonce
@endif
