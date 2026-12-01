@extends('layouts.app')

@section('title', 'CLVP CAR – ' . $comparison->po_name)

@section('content')

    {{-- Breadcrumb (Matching RFQ General Picture 2) --}}
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('car_comparisons.index') }}">Approvals</a></li>
            <li class="breadcrumb-item active">{{ $comparison->po_name }}</li>
        </ol>
    </nav>

    {{-- Revision Switcher (when multiple car comparisons exist for this PO) --}}
    @if (isset($allRevisions) && $allRevisions->count() > 1)
        <div class="card mb-3 shadow-sm border-0" style="background: linear-gradient(135deg, #f0fdfa 0%, #e6fffa 100%); border-left: 5px solid #0d9488 !important;">
            <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history fs-5" style="color: #0d9488;"></i>
                    <div>
                        <div class="fw-bold text-dark" style="font-size: 0.88rem;">Riwayat Versi Komparasi Mobil (PO: {{ $comparison->po_name }})</div>
                        <div class="text-muted small" style="font-size: 0.76rem;">Terdapat {{ $allRevisions->count() }} versi komparasi untuk pengadaan ini (bisa beralih versi di sebelah kanan):</div>
                    </div>
                </div>
                <div class="btn-group btn-group-sm shadow-sm" role="group">
                    @foreach ($allRevisions as $idx => $rev)
                        @php
                            $isCurrent = $rev->id === $comparison->id;
                            $label = $idx === 0 ? 'Comparison 1 (Original)' : ($allRevisions->count() === 2 ? 'Comparison Revisi' : 'Comparison Revisi ' . $idx);
                        @endphp
                        <a href="{{ route('car_comparisons.show', $rev) }}"
                           class="btn {{ $isCurrent ? 'text-white fw-bold' : 'btn-outline-secondary bg-white' }}"
                           style="{{ $isCurrent ? 'background-color: #0d9488; border-color: #0d9488;' : '' }}"
                           title="{{ $rev->comparison_code }} ({{ $rev->statusLabel() }})">
                            <i class="bi {{ $isCurrent ? 'bi-check-circle-fill' : 'bi-file-earmark-text' }} me-1"></i>
                            {{ $label }}
                            <span class="badge {{ $rev->statusBadgeClass() }} ms-1" style="font-size: 0.68rem;">
                                {{ $rev->statusLabel() }}
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    @php
        $hasActiveReplacement = ($comparison->isRejected() || $comparison->isCancelled())
            && \App\Models\CarVendorComparison::where('po_id', $comparison->po_id)
                ->whereNotIn('status', ['rejected', 'cancelled'])
                ->exists();
        $canResubmit = Auth::user()?->canCreateCar()
            && (Auth::id() === $comparison->created_by || Auth::user()?->isSupervisor() || Auth::user()?->isAdmin())
            && !$hasActiveReplacement;
    @endphp

    {{-- Prominent Rejection Notice (Matching RFQ General) --}}
    @if ($comparison->isRejected())
        <div class="alert alert-danger d-flex gap-3 align-items-start mb-4">
            <i class="bi bi-x-octagon-fill fs-4 flex-shrink-0 mt-1"></i>
            <div>
                <h6 class="mb-1 fw-bold">This Car Comparison was rejected</h6>
                <div class="mb-1">
                    Rejected by <strong>{{ $comparison->rejectedBy->name ?? 'Manager' }}</strong>
                    on <strong>{{ $comparison->rejected_at?->format('d M Y H:i') }}</strong>
                </div>
                <div class="fst-italic">"{{ $comparison->rejection_reason }}"</div>
                @if ($canResubmit)
                    <div class="mt-2">
                        <a href="{{ route('car_rfq.show', $comparison->po_id) }}" class="btn btn-sm btn-danger">
                            <i class="bi bi-pencil me-1"></i>Submit New Car Comparison for this RFQ
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Prominent Cancellation Notice --}}
    @if ($comparison->isCancelled())
        <div class="alert alert-warning d-flex gap-3 align-items-start mb-4">
            <i class="bi bi-slash-circle-fill fs-4 flex-shrink-0 mt-1"></i>
            <div>
                <h6 class="mb-1 fw-bold">This Car Comparison was cancelled</h6>
                <div class="mb-1">
                    Cancelled by <strong>{{ $comparison->cancelledBy->name ?? 'User' }}</strong>
                    on <strong>{{ $comparison->cancelled_at?->format('d M Y H:i') }}</strong>
                </div>
                @if ($comparison->cancel_reason)
                    <div class="fst-italic">"{{ $comparison->cancel_reason }}"</div>
                @endif
                @if ($canResubmit)
                    <div class="mt-2">
                        <a href="{{ route('car_rfq.show', $comparison->po_id) }}" class="btn btn-sm btn-warning">
                            <i class="bi bi-pencil me-1"></i>Submit New Car Comparison for this RFQ
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Alert Messages --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- Tabs & Clean Inline Action Bar (Matching RFQ General Picture 2) --}}
    <div class="d-flex justify-content-between align-items-end mb-4 border-bottom flex-wrap gap-2">
        <ul class="nav nav-tabs border-bottom-0 mb-0" id="carClvpTabs">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabApproval">
                    <i class="bi bi-diagram-3 me-1"></i>Approval Workflow
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabClvp">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Dokumen CLVP CAR
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabLog">
                    <i class="bi bi-journal-text me-1"></i>Audit Log
                    <span class="badge bg-secondary ms-1">{{ $comparison->logs->count() }}</span>
                </button>
            </li>
        </ul>

        <div class="btn-group mb-2">
            @if (!empty($prevId))
                <a href="{{ route('car_comparisons.show', ['comparison' => $prevId] + (!empty($statusFilter) ? ['status' => $statusFilter] : [])) }}"
                    class="btn btn-sm btn-outline-secondary fw-bold fs-5 px-3" style="line-height: 1;" title="Previous Comparison (← key)">
                    <i class="bi bi-chevron-left"></i>
                </a>
            @else
                <button class="btn btn-sm btn-outline-secondary fw-bold fs-5 px-3 disabled" style="line-height: 1;">
                    <i class="bi bi-chevron-left"></i>
                </button>
            @endif

            @if (!empty($nextId))
                <a href="{{ route('car_comparisons.show', ['comparison' => $nextId] + (!empty($statusFilter) ? ['status' => $statusFilter] : [])) }}"
                    class="btn btn-sm btn-outline-secondary fw-bold fs-5 px-3" style="line-height: 1;" title="Next Comparison (→ key)">
                    <i class="bi bi-chevron-right"></i>
                </a>
            @else
                <button class="btn btn-sm btn-outline-secondary fw-bold fs-5 px-3 disabled" style="line-height: 1;">
                    <i class="bi bi-chevron-right"></i>
                </button>
            @endif
        </div>
    </div>

    <div class="tab-content" id="carClvpTabContent">

        {{-- ════════════════════════════════════════════════════════ --}}
        {{-- TAB 1: APPROVAL WORKFLOW (EXACT MATCH RFQ GENERAL)        --}}
        {{-- ════════════════════════════════════════════════════════ --}}
        <div class="tab-pane fade show active" id="tabApproval">
            <div class="row g-4">

                {{-- ─── Left column: Approval Status Card (col-lg-4) ─────────────────── --}}
                <div class="col-lg-4">
                    <div class="card mb-3">
                        <div class="card-header py-2">
                            <h6 class="mb-0"><i class="bi bi-diagram-3 me-2"></i>Approval Status</h6>
                        </div>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    @if ($comparison->comparison_code)
                                        <div class="fw-bold text-primary">{{ $comparison->comparison_code }}</div>
                                    @endif
                                    <span class="fw-semibold small text-muted">{{ $comparison->po_name }}</span>
                                </div>
                                <span class="badge {{ $comparison->statusBadgeClass() }} fs-6">
                                    {{ $comparison->statusLabel() }}
                                </span>
                            </div>

                            {{-- Edit button for creator/supervisor while pending --}}
                            @if ($comparison->isEditableBy(Auth::user()))
                                <div class="mb-3">
                                    <a href="{{ route('car_comparisons.edit', $comparison) }}" class="btn btn-warning btn-sm w-100">
                                        <i class="bi bi-pencil-square me-1"></i>Edit Comparison
                                    </a>
                                </div>
                            @endif

                            {{-- Timeline Stepper: 3-Tier when submitted by Staff (with Car Access), 2-Tier when submitted directly by SPV --}}
                            <ul class="list-unstyled mb-0">
                                {{-- Step 1: Prepared & Submitted --}}
                                <li class="d-flex gap-3 mb-3">
                                    <div class="text-center" style="width:28px">
                                        <span class="badge bg-success rounded-circle p-2">
                                            <i class="bi bi-check-lg"></i>
                                        </span>
                                        <div style="width:2px;height:30px;background:#e5e7eb;margin:4px auto"></div>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small">Prepared &amp; Submitted</div>
                                        <div class="text-muted small">{{ $comparison->prepared_by_name }}</div>
                                        <div class="text-muted small">{{ ($comparison->supervisor_submitted_at ?? $comparison->created_at)?->format('d M Y H:i') ?? '—' }}</div>
                                        @if ($comparison->notes)
                                            <div class="mt-1 p-2 bg-light rounded small fst-italic">
                                                {{ $comparison->notes }}
                                            </div>
                                        @endif
                                    </div>
                                </li>

                                {{-- Optional Step 2: Supervisor Approval (when submitted by Staff) --}}
                                @if ($comparison->requiresSupervisorApproval())
                                    <li class="d-flex gap-3 mb-3">
                                        <div class="text-center" style="width:28px">
                                            @if ($comparison->supervisor_approved_at)
                                                <span class="badge bg-success rounded-circle p-2"><i class="bi bi-check-lg"></i></span>
                                            @elseif ($comparison->isRejected() && $comparison->rejectedBy?->isSupervisor())
                                                <span class="badge bg-danger rounded-circle p-2"><i class="bi bi-x-lg"></i></span>
                                            @elseif ($comparison->isPendingSupervisor())
                                                <span class="badge bg-warning rounded-circle p-2"><i class="bi bi-hourglass-split"></i></span>
                                            @else
                                                <span class="badge bg-secondary rounded-circle p-2"><i class="bi bi-dash"></i></span>
                                            @endif
                                            <div style="width:2px;height:30px;background:#e5e7eb;margin:4px auto"></div>
                                        </div>
                                        <div>
                                            <div class="fw-semibold small">Supervisor Approval</div>
                                            @if ($comparison->supervisor_approved_at)
                                                <div class="text-muted small">{{ $comparison->supervisor->name ?? 'Purchasing Supervisor' }}</div>
                                                <div class="text-muted small">{{ $comparison->supervisor_approved_at->format('d M Y H:i') }}</div>
                                                @if ($comparison->supervisor_notes)
                                                    <div class="mt-1 p-2 bg-light rounded small fst-italic">{{ $comparison->supervisor_notes }}</div>
                                                @endif
                                            @elseif ($comparison->isPendingSupervisor())
                                                <div class="text-warning small">
                                                    Waiting for {{ $comparison->supervisor->name ?? 'Supervisor' }} approval…
                                                </div>
                                            @elseif ($comparison->isRejected() && $comparison->rejectedBy?->isSupervisor())
                                                <div class="text-danger small fw-semibold">Rejected by {{ $comparison->rejectedBy->name }}</div>
                                                <div class="text-muted small">{{ $comparison->rejected_at?->format('d M Y H:i') }}</div>
                                                @if ($comparison->rejection_reason)
                                                    <div class="mt-1 p-2 bg-danger-subtle text-danger rounded small">
                                                        <strong>Reason:</strong> {{ $comparison->rejection_reason }}
                                                    </div>
                                                @endif
                                            @elseif ($comparison->isBypassed())
                                                <div class="text-muted small fst-italic">Skipped — Manager bypass</div>
                                            @else
                                                <div class="text-muted small">—</div>
                                            @endif
                                        </div>
                                    </li>
                                @endif

                                {{-- Step 3: Manager Approval --}}
                                <li class="d-flex gap-3 mb-3">
                                    <div class="text-center" style="width:28px">
                                        @if ($comparison->manager_approved_at)
                                            <span class="badge bg-success rounded-circle p-2"><i class="bi bi-check-lg"></i></span>
                                        @elseif ($comparison->isRejected() && $comparison->manager_approved_at === null && (!$comparison->requiresSupervisorApproval() || !$comparison->rejectedBy?->isSupervisor()))
                                            <span class="badge bg-danger rounded-circle p-2"><i class="bi bi-x-lg"></i></span>
                                        @elseif ($comparison->isCancelled() && $comparison->manager_approved_at === null)
                                            <span class="badge bg-secondary rounded-circle p-2"><i class="bi bi-dash"></i></span>
                                        @elseif ($comparison->isPendingManager())
                                            <span class="badge bg-warning rounded-circle p-2"><i class="bi bi-hourglass-split"></i></span>
                                        @else
                                            <span class="badge bg-secondary rounded-circle p-2"><i class="bi bi-dash"></i></span>
                                        @endif
                                        <div style="width:2px;height:30px;background:#e5e7eb;margin:4px auto"></div>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small">Manager Approval</div>
                                        @if ($comparison->manager_approved_at)
                                            <div class="text-muted small">{{ $comparison->manager->name ?? 'Purchasing Manager' }}</div>
                                            <div class="text-muted small">{{ $comparison->manager_approved_at->format('d M Y H:i') }}</div>
                                            @if ($comparison->isBypassed())
                                                <div class="mt-1">
                                                    <span class="badge bg-warning text-dark">Manager bypass</span>
                                                </div>
                                                <div class="mt-1 p-2 bg-light rounded small fst-italic">{{ $comparison->bypass_reason }}</div>
                                            @elseif ($comparison->manager_notes)
                                                <div class="mt-1 p-2 bg-light rounded small fst-italic">{{ $comparison->manager_notes }}</div>
                                            @endif
                                        @elseif ($comparison->isRejected() && $comparison->manager_approved_at === null && (!$comparison->requiresSupervisorApproval() || !$comparison->rejectedBy?->isSupervisor()))
                                            <div class="text-danger small fw-semibold">Rejected by {{ $comparison->rejectedBy->name ?? 'Manager' }}</div>
                                            <div class="text-muted small">{{ $comparison->rejected_at?->format('d M Y H:i') }}</div>
                                            @if ($comparison->rejection_reason)
                                                <div class="mt-1 p-2 bg-danger-subtle text-danger rounded small">
                                                    <strong>Reason:</strong> {{ $comparison->rejection_reason }}
                                                </div>
                                            @endif
                                        @elseif ($comparison->isCancelled() && $comparison->manager_approved_at === null)
                                            <div class="text-secondary small fw-semibold">Cancelled by {{ $comparison->cancelledBy->name ?? 'User' }}</div>
                                            <div class="text-muted small">{{ $comparison->cancelled_at?->format('d M Y H:i') }}</div>
                                            @if ($comparison->cancel_reason)
                                                <div class="mt-1 p-2 bg-light rounded small fst-italic">{{ $comparison->cancel_reason }}</div>
                                            @endif
                                        @elseif ($comparison->isPendingManager())
                                            <div class="text-warning small">Waiting for manager approval…</div>
                                        @else
                                            <div class="text-muted small">—</div>
                                        @endif
                                    </div>
                                </li>

                                {{-- Final Step: Controller Approval --}}
                                <li class="d-flex gap-3">
                                    <div class="text-center" style="width:28px">
                                        @if ($comparison->controller_approved_at)
                                            <span class="badge bg-success rounded-circle p-2"><i class="bi bi-check-lg"></i></span>
                                        @elseif ($comparison->isRejected() && $comparison->manager_approved_at !== null)
                                            <span class="badge bg-danger rounded-circle p-2"><i class="bi bi-x-lg"></i></span>
                                        @elseif ($comparison->isCancelled() && $comparison->manager_approved_at !== null)
                                            <span class="badge bg-secondary rounded-circle p-2"><i class="bi bi-dash"></i></span>
                                        @elseif ($comparison->isPendingController())
                                            <span class="badge bg-warning rounded-circle p-2"><i class="bi bi-hourglass-split"></i></span>
                                        @else
                                            <span class="badge bg-secondary rounded-circle p-2"><i class="bi bi-dash"></i></span>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="fw-semibold small">Controller Approval</div>
                                        @if ($comparison->controller_approved_at)
                                            <div class="text-muted small">{{ $comparison->controller->name ?? 'Controller' }}</div>
                                            <div class="text-muted small">{{ $comparison->controller_approved_at->format('d M Y H:i') }}</div>
                                            @if ($comparison->controller_notes)
                                                <div class="mt-1 p-2 bg-light rounded small fst-italic">{{ $comparison->controller_notes }}</div>
                                            @endif
                                            @if ($comparison->isCancelled())
                                                <div class="text-secondary small fw-semibold mt-2">Cancelled by {{ $comparison->cancelledBy->name ?? 'User' }}</div>
                                                <div class="text-muted small">{{ $comparison->cancelled_at?->format('d M Y H:i') }}</div>
                                                @if ($comparison->cancel_reason)
                                                    <div class="mt-1 p-2 bg-light rounded small fst-italic">{{ $comparison->cancel_reason }}</div>
                                                @endif
                                            @endif
                                        @elseif ($comparison->isRejected() && $comparison->manager_approved_at !== null)
                                            <div class="text-danger small fw-semibold">Rejected by {{ $comparison->rejectedBy->name ?? 'Controller' }}</div>
                                            <div class="text-muted small">{{ $comparison->rejected_at?->format('d M Y H:i') }}</div>
                                            @if ($comparison->rejection_reason)
                                                <div class="mt-1 p-2 bg-danger-subtle text-danger rounded small">
                                                    <strong>Reason:</strong> {{ $comparison->rejection_reason }}
                                                </div>
                                            @endif
                                        @elseif ($comparison->isCancelled() && $comparison->manager_approved_at !== null)
                                            <div class="text-secondary small fw-semibold">Cancelled by {{ $comparison->cancelledBy->name ?? 'User' }}</div>
                                            <div class="text-muted small">{{ $comparison->cancelled_at?->format('d M Y H:i') }}</div>
                                            @if ($comparison->cancel_reason)
                                                <div class="mt-1 p-2 bg-light rounded small fst-italic">{{ $comparison->cancel_reason }}</div>
                                            @endif
                                        @elseif ($comparison->isPendingController())
                                            <div class="text-primary small">Waiting for controller approval…</div>
                                        @else
                                            <div class="text-muted small">—</div>
                                        @endif
                                    </div>
                                </li>
                            </ul>

                            {{-- Supervisor Action Form (when submitted by Staff and pending SPV) --}}
                            @if (Auth::user()?->isSupervisor() && $comparison->isPendingSupervisor())
                                <div class="mt-4 pt-3 border-top">
                                    <label class="form-label fw-bold small text-info"><i class="bi bi-check2-circle me-1"></i>Supervisor Approval Action</label>
                                    <form method="POST" action="{{ route('car_comparisons.approve', $comparison) }}" class="mb-2">
                                        @csrf
                                        <input type="text" name="notes" class="form-control form-control-sm mb-2" placeholder="Optional supervisor review notes…">
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-info text-white btn-sm flex-grow-1 fw-bold">
                                                <i class="bi bi-check-circle me-1"></i>Approve (Send to Manager)
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                                <i class="bi bi-x-circle me-1"></i>Reject
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif

                            {{-- Manager Action Form (when pending Manager approval) --}}
                            @if ((Auth::user()?->isManager() || Auth::user()?->isAdmin()) && $comparison->isPendingManager())
                                <div class="mt-4 pt-3 border-top">
                                    <label class="form-label fw-bold small text-primary"><i class="bi bi-shield-check me-1"></i>Manager Approval Action</label>
                                    <form method="POST" action="{{ route('car_comparisons.approve', $comparison) }}" class="mb-2">
                                        @csrf
                                        <input type="text" name="notes" class="form-control form-control-sm mb-2" placeholder="Optional approval remarks…">
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold">
                                                <i class="bi bi-check-circle me-1"></i>Approve (Send to Controller)
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                                <i class="bi bi-x-circle me-1"></i>Reject
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif

                            {{-- Controller Action Form (when pending Controller approval) --}}
                            @if ((Auth::user()?->isController() || Auth::user()?->isAdmin()) && $comparison->isPendingController())
                                <div class="mt-4 pt-3 border-top">
                                    <label class="form-label fw-bold small text-success"><i class="bi bi-patch-check me-1"></i>Controller Approval Action</label>
                                    <form method="POST" action="{{ route('car_comparisons.approve', $comparison) }}" class="mb-2">
                                        @csrf
                                        <input type="text" name="notes" class="form-control form-control-sm mb-2" placeholder="Optional controller approval remarks…">
                                        <div class="d-flex gap-2">
                                            <button type="submit" class="btn btn-success btn-sm flex-grow-1 fw-bold">
                                                <i class="bi bi-check-circle me-1"></i>Approve Comparison
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                                <i class="bi bi-x-circle me-1"></i>Reject
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            @endif

                            {{-- Manager Bypass Card (skip Supervisor when pending_supervisor) --}}
                            @if ($comparison->canBypassApprove(Auth::user()))
                                <div class="card border-danger mt-4">
                                    <div class="card-header py-2" style="background:#fef2f2; border-color:#ef4444;">
                                        <h6 class="mb-0 text-danger small fw-bold"><i class="bi bi-skip-forward me-2"></i>Bypass Approval</h6>
                                    </div>
                                    <div class="card-body p-3">
                                        <p class="text-muted small mb-2">
                                            Supervisor review is still pending. As Manager, you may bypass Supervisor approval and forward directly to Controller.
                                        </p>
                                        <form method="POST" action="{{ route('car_comparisons.bypass-approve', $comparison) }}" class="mb-2">
                                            @csrf
                                            <label class="form-label fw-semibold small text-danger">Reason for Bypass <span class="text-danger">*</span></label>
                                            <textarea name="bypass_reason" class="form-control form-control-sm mb-2" rows="2" placeholder="e.g. Supervisor is on leave…" required></textarea>
                                            <div class="d-flex gap-2">
                                                <button type="submit" class="btn btn-success btn-sm flex-grow-1 fw-bold"
                                                    onclick="return confirm('Are you sure you want to bypass Supervisor approval and forward directly to Controller?')">
                                                    <i class="bi bi-check-circle me-1"></i>Bypass SPV &amp; Send to Controller
                                                </button>
                                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                                    <i class="bi bi-x-circle me-1"></i>Reject
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endif

                            {{-- Cancel / Resubmit Action --}}
                            @if ($comparison->isCancellableBy(Auth::user()))
                                <div class="mt-3 text-end d-flex gap-2 justify-content-end">
                                    <button type="button" class="btn btn-warning btn-sm text-dark fw-semibold" data-bs-toggle="modal" data-bs-target="#cancelModal" onclick="setCarCancelAction('resubmit')">
                                        <i class="bi bi-arrow-repeat me-1"></i>Minta Resubmit
                                    </button>
                                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#cancelModal" onclick="setCarCancelAction('cancel')">
                                        <i class="bi bi-slash-circle me-1"></i>Batal Total
                                    </button>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>

                {{-- ─── Right column: PO Summary & Quotation Comparison (col-lg-8) ────────── --}}
                <div class="col-lg-8">
                    @php
                        $vendors = $comparison->vendors ?? [];

                        // Formatter helper for millions
                        $fmtJuta = function($val, $prefix = '') {
                            if ($val <= 0) return '—';
                            if ($val >= 1000000) {
                                $juta = $val / 1000000;
                                $formatted = (floor($juta) == $juta) ? number_format($juta, 0) : rtrim(rtrim(number_format($juta, 2, '.', ''), '0'), '.');
                                return $prefix . ' ' . $formatted . ' Juta';
                            }
                            return $prefix . ' Rp ' . number_format($val, 0, ',', '.');
                        };

                        // Calculate system best vendor (cheapest net price: Harga OTR - (Discount + Cashback))
                        $systemBestName = null;
                        $lowestNet = PHP_FLOAT_MAX;
                        foreach ($vendors as $v) {
                            $offered = (float)($v['unit_price'] ?? $v['offered_price'] ?? $v['net_price'] ?? $comparison->pricelist_ori ?? 0);
                            $disc = (float)($v['discount'] ?? 0);
                            $cb = (float)($v['cashback'] ?? 0);
                            $totBen = (float)($v['total_benefit'] ?? ($disc + $cb));
                            $net = (float)($v['net_price'] ?? ($offered > 0 ? max(0, $offered - $totBen) : 0));
                            if ($net > 0 && $net < $lowestNet) {
                                $lowestNet = $net;
                                $systemBestName = $v['name'] ?? null;
                            }
                        }
                        $choiceMatchesBest = $systemBestName && $comparison->selected_vendor === $systemBestName;

                        // Calculate selected subtotal
                        $selectedSubtotal = 0;
                        foreach ($vendors as $v) {
                            if (($v['name'] ?? '') === $comparison->selected_vendor) {
                                $offered = (float)($v['unit_price'] ?? $v['offered_price'] ?? $v['net_price'] ?? $comparison->pricelist_ori ?? 0);
                                $disc = (float)($v['discount'] ?? 0);
                                $cb = (float)($v['cashback'] ?? 0);
                                $totBen = (float)($v['total_benefit'] ?? ($disc + $cb));
                                $net = (float)($v['net_price'] ?? ($offered > 0 ? max(0, $offered - $totBen) : 0));
                                $selectedSubtotal = (float)($v['subtotal'] ?? ($net * $comparison->qty));
                                break;
                            }
                        }
                        if ($selectedSubtotal <= 0) {
                            $selectedSubtotal = (float)($comparison->pricelist_ori * $comparison->qty);
                        }
                    @endphp

                    {{-- PO Summary Card (Matching RFQ General Picture 2) --}}
                    <div class="card mb-4">
                        <div class="card-header py-2">
                            <h6 class="mb-0"><i class="bi bi-file-earmark-text me-2"></i>{{ $comparison->po_name }}</h6>
                        </div>
                        <div class="card-body py-2">
                            <div class="row g-2 small">
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">Vendor (Current PO)</div>
                                    <div class="fw-semibold text-truncate" title="{{ $comparison->po_vendor }}">
                                        {{ $comparison->po_vendor ?: '—' }}
                                    </div>
                                </div>
                                <div class="col-6 col-md-3">
                                    <div class="text-muted">PO Reference</div>
                                    <div class="fw-semibold">{{ $comparison->po_name }}</div>
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="text-muted d-flex align-items-center gap-1">
                                        <i class="bi bi-person-check-fill text-primary"></i> Staff's Choice
                                    </div>
                                    <div class="fw-semibold text-primary text-truncate" title="{{ $comparison->selected_vendor }}">
                                        {{ $comparison->selected_vendor ?: '—' }}
                                    </div>
                                    @if ($systemBestName)
                                        @if ($choiceMatchesBest)
                                            <div class="text-success small mt-1">
                                                <i class="bi bi-patch-check-fill me-1"></i>Matches best price
                                            </div>
                                        @else
                                            <div class="text-warning small mt-1">
                                                <i class="bi bi-exclamation-triangle-fill me-1"></i>Not cheapest
                                            </div>
                                        @endif
                                    @endif
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="text-muted d-flex align-items-center gap-1">
                                        <i class="bi bi-cpu-fill text-success"></i> System Recommendation
                                    </div>
                                    @if ($systemBestName)
                                        <div class="fw-semibold text-truncate {{ $choiceMatchesBest ? 'text-success' : 'text-danger' }}" title="{{ $systemBestName }}">
                                            {{ $systemBestName }}
                                        </div>
                                        @if (!$choiceMatchesBest)
                                            <div class="text-danger small mt-1">
                                                <i class="bi bi-arrow-left-circle-fill me-1"></i>Cheaper option
                                            </div>
                                        @endif
                                    @else
                                        <div class="text-muted">—</div>
                                    @endif
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="text-muted">Total Subtotal</div>
                                    <div class="fw-semibold">
                                        IDR {{ number_format($selectedSubtotal, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>

                            @if ($comparison->notes)
                                <div class="mt-2 p-2 bg-light rounded small">
                                    <strong>Notes:</strong> {{ $comparison->notes }}
                                </div>
                            @endif

                            {{-- Vendors Selected for Comparison (Matching RFQ General Picture 2) --}}
                            @if (!empty($vendors))
                                <div class="mt-2">
                                    <div class="text-muted small fw-semibold mb-1">Vendors Selected for Comparison ({{ count($vendors) }}):</div>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach ($vendors as $v)
                                            @php
                                                $isStaffChoice = ($v['name'] ?? '') === $comparison->selected_vendor;
                                                $isSysBest = ($v['name'] ?? '') === $systemBestName;
                                            @endphp
                                            <span class="badge d-inline-flex align-items-center gap-1
                                                {{ $isStaffChoice && $isSysBest ? 'bg-success' : ($isStaffChoice ? 'bg-primary' : ($isSysBest ? 'bg-warning text-dark' : 'bg-light text-dark border')) }}">
                                                @if ($isStaffChoice)
                                                    <i class="bi bi-person-check-fill" title="Staff's choice"></i>
                                                @endif
                                                @if ($isSysBest && !$isStaffChoice)
                                                    <i class="bi bi-cpu-fill" title="System recommendation"></i>
                                                @endif
                                                {{ $v['name'] ?? '—' }}
                                            </span>
                                        @endforeach
                                    </div>
                                    <div class="text-muted small mt-1 d-flex gap-3 flex-wrap">
                                        <span><i class="bi bi-person-check-fill text-primary me-1"></i>Blue = Staff's choice</span>
                                        <span><i class="bi bi-cpu-fill text-warning me-1"></i>Yellow = System best price</span>
                                        <span><i class="bi bi-check-circle-fill text-success me-1"></i>Green = Both match</span>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Legend --}}
                    <div class="d-flex gap-3 mb-3 flex-wrap align-items-center">
                        <span class="fw-semibold small">Legend:</span>
                        <span class="badge price-best px-2 py-1">&#9733; Best Price</span>
                        <span class="badge price-current px-2 py-1">&#9830; Current PO Vendor</span>
                        <span class="badge price-worst px-2 py-1">&#9660; Highest Price</span>
                        <span class="badge bg-primary px-2 py-1">&#128197; Latest Purchase</span>
                        <span class="ms-auto text-muted small">
                            <i class="bi bi-info-circle me-1"></i>
                            Benchmarks (Latest, Best Price per tahun) menampilkan harga nett setelah diskon &amp; pricelist.
                        </span>
                    </div>

                    {{-- Odoo Purchase History Card (Benchmark from Previous POs) --}}
                    @if (!empty($history) && !empty($rfq))
                        @include('car_rfq._purchase_history_card')
                    @endif

                    {{-- Vehicle Unit & Quotations Comparison Table (Scoped for RFQ Car) --}}
                    <div class="card mb-4 border shadow-sm">
                        <div class="card-header bg-light py-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <span class="badge bg-dark me-2">UNIT BARU</span>
                                <strong>{{ $comparison->car_model }}</strong>
                                <span class="text-muted ms-2">{{ $comparison->qty }} {{ strtoupper($comparison->uom) }}</span>
                            </div>
                            <div class="small">
                                <span class="text-muted">Pricelist Original:</span>
                                <strong class="text-primary">IDR {{ number_format($comparison->pricelist_ori, 0, ',', '.') }}</strong>
                            </div>
                        </div>
                        <div class="card-body p-3 bg-white">
                            <div class="d-flex gap-2 mb-3 flex-wrap small">
                                <span class="badge bg-light text-dark border">Color: {{ $comparison->warna ?: '—' }}</span>
                                <span class="badge bg-light text-dark border">BBN: {{ $comparison->bbn ?: '—' }}</span>
                                <span class="badge bg-light text-dark border">VIN: {{ $comparison->vin_code ?: '—' }}</span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-sm mb-0 align-middle small">
                                    <thead class="table-light text-center">
                                        <tr>
                                            <th style="width:26%">Dealer / Vendor</th>
                                            <th style="width:14%">Harga OTR</th>
                                            <th style="width:10%">Discount</th>
                                            <th style="width:10%">Cashback</th>
                                            <th style="width:11%">Total Benefit</th>
                                            <th style="width:13%">Net Price/Unit</th>
                                            <th style="width:8%">Status</th>
                                            <th style="width:8%">Delivery</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($vendors as $v)
                                            @php
                                                $vName = $v['name'] ?? '—';
                                                $isStaff = ($vName === $comparison->selected_vendor);
                                                $isBest = ($vName === $systemBestName);
                                                $offered = (float)($v['unit_price'] ?? $v['offered_price'] ?? $v['net_price'] ?? $comparison->pricelist_ori ?? 0);
                                                $disc = (float)($v['discount'] ?? 0);
                                                $cb = (float)($v['cashback'] ?? 0);
                                                $totBen = (float)($v['total_benefit'] ?? ($disc + $cb));
                                                $net = (float)($v['net_price'] ?? ($offered > 0 ? max(0, $offered - $totBen) : 0));
                                                $subtotal = (float)($v['subtotal'] ?? ($net * $comparison->qty));
                                                $avail = strtolower($v['availability'] ?? $v['ready_indent'] ?? '');
                                                $isReady = ($avail === 'ready' || !empty($v['ready']));
                                                $vPic = $v['pic'] ?? $v['sales_person'] ?? $v['contact'] ?? null;
                                                $vPhone = $v['phone'] ?? null;
                                            @endphp
                                            <tr class="{{ $isStaff ? 'table-success fw-semibold' : '' }}">
                                                <td>
                                                    <div class="d-flex align-items-center gap-1">
                                                        @if ($isStaff)
                                                            <i class="bi bi-person-check-fill text-primary" title="Staff's choice"></i>
                                                        @endif
                                                        @if ($isBest)
                                                            <i class="bi bi-cpu-fill text-success" title="System recommendation"></i>
                                                        @endif
                                                        <span>{{ $vName }}</span>
                                                    </div>
                                                    @if ($vPic || $vPhone)
                                                        <div class="text-muted" style="font-size:9px;">
                                                            {{ $vPic ?: '' }} {{ $vPhone ? '('.$vPhone.')' : '' }}
                                                        </div>
                                                    @endif
                                                    @php
                                                        $vNote = trim($v['notes'] ?? $v['bonus'] ?? '');
                                                    @endphp
                                                    @if ($vNote !== '')
                                                        <div class="text-primary d-flex align-items-start gap-1" style="font-size:10px;">
                                                            <i class="bi bi-gift flex-shrink-0"></i>
                                                            <span>{!! nl2br(e($vNote)) !!}</span>
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="text-end">
                                                    IDR {{ number_format($offered, 0, ',', '.') }}
                                                </td>
                                                <td class="text-center text-danger">
                                                    {{ $fmtJuta($disc, 'Disc.') }}
                                                </td>
                                                <td class="text-center text-info">
                                                    {{ $fmtJuta($cb, 'CB') }}
                                                </td>
                                                <td class="text-center text-success fw-bold">
                                                    {{ $fmtJuta($totBen, '') }}
                                                </td>
                                                <td class="text-end fw-bold">
                                                    IDR {{ number_format($net, 0, ',', '.') }}
                                                </td>
                                                <td class="text-center">
                                                    @if ($isReady)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Ready</span>
                                                    @else
                                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Indent</span>
                                                    @endif
                                                </td>
                                                <td class="text-center text-muted">
                                                    {{ $v['delivery_days'] ?? $v['indent_duration'] ?? '—' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                </div>{{-- end right column --}}
            </div>{{-- end row --}}
        </div>{{-- end tabApproval --}}

        {{-- ════════════════════════════════════════════════════════ --}}
        {{-- TAB 2: DOKUMEN CLVP (EXACT MATCH OFFICIAL USER SCAN)      --}}
        {{-- ════════════════════════════════════════════════════════ --}}
        <div class="tab-pane fade" id="tabClvp" role="tabpanel">

            {{-- Top Actions inside Tab (Matching RFQ General line 881-889) --}}
            <div class="d-flex justify-content-end mb-3 gap-2" style="max-width:1080px; margin:0 auto;">
                <a href="{{ route('car_comparisons.pdf', $comparison) }}" target="_blank" class="btn btn-danger btn-sm">
                    <i class="bi bi-file-earmark-pdf me-1"></i>Download PDF
                </a>
                <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                    <i class="bi bi-printer me-1"></i>Print
                </button>
            </div>

            {{-- ── CLVP Document (Replicating Comparisson PO 270 - Jalan Baru Jalan.pdf) ── --}}
            <div id="clvpDocument" class="bg-white border p-4 shadow-sm mx-auto"
                style="font-family: Arial, sans-serif; font-size:11px; color:#000; max-width:1080px;">

                {{-- Document Header --}}
                <div class="text-center mb-2">
                    <div style="font-size:14px; font-weight:bold; letter-spacing:0.5px;">
                        COMPARISON LOCAL VENDOR PRICE CAR ( CLVP CAR )
                    </div>
                </div>

                <div class="d-flex align-items-center mb-3 gap-4">
                    {{-- Logo --}}
                    <div style="min-width:140px;">
                        <img src="{{ asset('logo.png') }}" style="width:140px; height:auto;" alt="HARENT">
                    </div>

                    {{-- Category checkboxes matching standard form --}}
                    <div class="d-flex gap-4 align-items-center flex-wrap" style="font-size:11px;">
                        <span style="display:inline-flex; align-items:center; gap:4px;">
                            <span style="display:inline-block; width:13px; height:13px; border:1.5px solid #000; text-align:center; line-height:11px; font-size:10px; font-weight:bold;">V</span>
                            Unit Baru
                        </span>
                        <span style="display:inline-flex; align-items:center; gap:4px;">
                            <span style="display:inline-block; width:13px; height:13px; border:1.5px solid #000; text-align:center; line-height:11px; font-size:10px; font-weight:bold;">&nbsp;</span>
                            Aksesoris Mobil
                        </span>
                        <span style="display:inline-flex; align-items:center; gap:4px;">
                            <span style="display:inline-block; width:13px; height:13px; border:1.5px solid #000; text-align:center; line-height:11px; font-size:10px; font-weight:bold;">&nbsp;</span>
                            Sparepart
                        </span>
                        <span style="display:inline-flex; align-items:center; gap:4px;">
                            <span style="display:inline-block; width:13px; height:13px; border:1.5px solid #000; text-align:center; line-height:11px; font-size:10px; font-weight:bold;">&nbsp;</span>
                            Umum
                        </span>
                    </div>
                </div>

                {{-- CLVP Table (Replicating exact columns & rows of CamScanner paper form) --}}
                @php
                    $vendorCount = count($vendors);
                    $hasFourthCol = ($vendorCount <= 3); // Pre-printed forms have 4 vendor columns ending with PIC:TELP
                    $totalCols = $vendorCount + ($hasFourthCol ? 1 : 0);
                    $hasAnyDealerNotes = collect($vendors)->contains(fn($v) => trim($v['notes'] ?? $v['bonus'] ?? '') !== '');
                    $clvpSpacerVendorTds = '';
                    foreach ($vendors as $v) {
                        $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                        $clvpSpacerVendorTds .= '<td style="border:1px solid #000; ' . ($isRec ? 'background:#f0fff4;' : '') . '"></td>';
                    }
                    if ($hasFourthCol) {
                        $clvpSpacerVendorTds .= '<td style="border:1px solid #000;"></td>';
                    }
                @endphp

                <table style="width:100%; table-layout:fixed; border-collapse:collapse; font-size:11px; border:1px solid #000;">
                    <colgroup>
                        <col style="width:32px;">
                        <col style="width:260px;">
                        <col style="width:48px;">
                        <col style="width:38px;">
                        <col style="width:38px;">
                        @foreach ($vendors as $v)
                            <col style="width: calc((100% - 416px) / {{ max(1, $totalCols) }});">
                        @endforeach
                        @if ($hasFourthCol)
                            <col style="width: calc((100% - 416px) / {{ max(1, $totalCols) }});">
                        @endif
                    </colgroup>
                    <thead>
                        {{-- Row 1: fixed headers + "Supplier / Vendor" spanning vendor cols --}}
                        <tr style="height:28px;">
                            <th rowspan="2" style="border:1px solid #000; padding:6px 4px; text-align:center; vertical-align:middle;">No</th>
                            <th rowspan="2" style="border:1px solid #000; padding:6px 10px; text-align:center; vertical-align:middle;">Nama Barang</th>
                            <th rowspan="2" style="border:1px solid #000; padding:6px 4px; text-align:center; vertical-align:middle;">Kode Barang</th>
                            <th rowspan="2" style="border:1px solid #000; padding:6px 4px; text-align:center; vertical-align:middle;">QTY</th>
                            <th rowspan="2" style="border:1px solid #000; padding:6px 4px; text-align:center; vertical-align:middle;">UoM</th>
                            @if ($totalCols > 0)
                                <th colspan="{{ $totalCols }}" style="border:1px solid #000; padding:6px 4px; text-align:center; vertical-align:middle; background:#f0f0f0;">
                                    Supplier / Vendor
                                </th>
                            @endif
                        </tr>
                        {{-- Row 2: individual dealer names + PIC + TELP --}}
                        <tr style="height:62px;">
                            @foreach ($vendors as $v)
                                @php
                                    $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                                    $vPic = $v['pic'] ?? $v['sales_person'] ?? $v['contact'] ?? null;
                                    $vPhone = $v['phone'] ?? null;
                                @endphp
                                <th style="border:1px solid #000; padding:6px 8px; text-align:center; vertical-align:middle; {{ $isRec ? 'background:#d4edda;' : '' }}">
                                    <div style="font-weight:bold; font-size:11px; line-height:1.25;">{{ $v['name'] ?? '—' }}</div>
                                    @if($vPic)<div style="font-weight:normal; font-size:10px; margin-top:3px; color:#333;">{{ $vPic }}</div>@endif
                                    @if($vPhone)<div style="font-weight:normal; font-size:10px; color:#333;">{{ $vPhone }}</div>@endif
                                </th>
                            @endforeach
                            @if ($hasFourthCol)
                                <th style="border:1px solid #000; padding:6px 8px; text-align:center; vertical-align:middle; font-weight:bold; font-size:10.5px;">
                                    PIC : TELP :
                                </th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Row 1: Vehicle Model & Offered Unit Price --}}
                        <tr style="height:36px;">
                            <td style="border:1px solid #000; padding:6px 4px; text-align:center; vertical-align:middle;">1</td>
                            <td style="border:1px solid #000; padding:6px 10px; vertical-align:middle; font-weight:bold; line-height:1.35;">
                                {{ $comparison->car_model }}
                            </td>
                            <td style="border:1px solid #000; padding:6px 4px; text-align:center; vertical-align:middle; color:#888; font-size:10px;">
                                —
                            </td>
                            <td style="border:1px solid #000; padding:6px 4px; text-align:center; vertical-align:middle; font-weight:bold;">
                                {{ $comparison->qty }}
                            </td>
                            <td style="border:1px solid #000; padding:6px 4px; text-align:center; vertical-align:middle;">
                                {{ $comparison->uom }}
                            </td>
                            @foreach ($vendors as $v)
                                @php
                                    $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                                    $offered = (float)($v['unit_price'] ?? $v['offered_price'] ?? $v['net_price'] ?? $comparison->pricelist_ori ?? 0);
                                @endphp
                                <td style="border:1px solid #000; padding:6px 6px; text-align:center; vertical-align:middle; font-weight:bold; color:#000; white-space:nowrap; {{ $isRec ? 'background:#f0fff4;' : '' }}">
                                    Rp. {{ number_format($offered, 0, ',', '.') }}/unit
                                </td>
                            @endforeach
                            @if ($hasFourthCol)
                                <td style="border:1px solid #000;"></td>
                            @endif
                        </tr>

                        {{-- Row Spacer: Blank row between Nama Barang and BBN (matching official form scan) --}}
                        <tr style="height:26px;">
                            <td style="border:1px solid #000; padding:4px 4px;">&nbsp;</td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            {!! $clvpSpacerVendorTds !!}
                        </tr>

                        {{-- Row 2: BBN (Vendor cells are completely BLANK like user's scan!) --}}
                        <tr style="height:28px;">
                            <td style="border:1px solid #000; padding:5px 4px; text-align:center; vertical-align:middle;"></td>
                            <td style="border:1px solid #000; padding:5px 10px; vertical-align:middle; font-size:11px;">
                                BBN : {{ $comparison->bbn ?: '—' }}
                            </td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            {!! $clvpSpacerVendorTds !!}
                        </tr>

                        {{-- Row 3: VC (Vendor cells are completely BLANK like user's scan!) --}}
                        <tr style="height:28px;">
                            <td style="border:1px solid #000; padding:5px 4px; text-align:center; vertical-align:middle;"></td>
                            <td style="border:1px solid #000; padding:5px 10px; vertical-align:middle; font-size:11px;">
                                VC : {{ $comparison->vin_code ?: '—' }}
                            </td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            {!! $clvpSpacerVendorTds !!}
                        </tr>

                        {{-- Row 4: Warna & Disc. (Disc sits on Row 4, aligned with Warna!) --}}
                        <tr style="height:28px;">
                            <td style="border:1px solid #000; padding:5px 4px; text-align:center; vertical-align:middle;"></td>
                            <td style="border:1px solid #000; padding:5px 10px; vertical-align:middle; font-size:11px;">
                                Warna : {{ $comparison->warna ?: '—' }}
                            </td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            @foreach ($vendors as $v)
                                @php
                                    $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                                    $disc = (float)($v['discount'] ?? 0);
                                @endphp
                                <td style="border:1px solid #000; padding:5px 6px; text-align:center; vertical-align:middle; font-size:11px; font-weight:normal; color:#000; white-space:nowrap; {{ $isRec ? 'background:#f0fff4;' : '' }}">
                                    {{ $fmtJuta($disc, 'Disc.') }}
                                </td>
                            @endforeach
                            @if ($hasFourthCol)
                                <td style="border:1px solid #000;"></td>
                            @endif
                        </tr>

                        {{-- Row 5: Cashback --}}
                        <tr style="height:28px;">
                            <td style="border:1px solid #000; padding:5px 4px; text-align:center; vertical-align:middle;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            @foreach ($vendors as $v)
                                @php
                                    $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                                    $cb = (float)($v['cashback'] ?? 0);
                                @endphp
                                <td style="border:1px solid #000; padding:5px 6px; text-align:center; vertical-align:middle; font-size:11px; font-weight:normal; color:#000; white-space:nowrap; {{ $isRec ? 'background:#f0fff4;' : '' }}">
                                    {{ $fmtJuta($cb, 'Cashback') }}
                                </td>
                            @endforeach
                            @if ($hasFourthCol)
                                <td style="border:1px solid #000;"></td>
                            @endif
                        </tr>

                        {{-- Row 6: Total Disc + Cashback --}}
                        <tr style="height:28px;">
                            <td style="border:1px solid #000; padding:5px 4px; text-align:center; vertical-align:middle;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            @foreach ($vendors as $v)
                                @php
                                    $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                                    $disc = (float)($v['discount'] ?? 0);
                                    $cb = (float)($v['cashback'] ?? 0);
                                    $totBen = (float)($v['total_benefit'] ?? ($disc + $cb));
                                @endphp
                                <td style="border:1px solid #000; padding:5px 6px; text-align:center; vertical-align:middle; font-size:10.5px; font-weight:bold; color:#000; white-space:normal; line-height:1.25; {{ $isRec ? 'background:#f0fff4;' : '' }}">
                                    {{ $fmtJuta($totBen, 'Total Disc+Cashback') }}
                                </td>
                            @endforeach
                            @if ($hasFourthCol)
                                <td style="border:1px solid #000;"></td>
                            @endif
                        </tr>

                        {{-- Spacer Row (1 box) between Total Disc+Cashback and TOTAL --}}
                        <tr style="height:26px;">
                            <td style="border:1px solid #000; padding:4px 4px;">&nbsp;</td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            {!! $clvpSpacerVendorTds !!}
                        </tr>

                        {{-- Row 7: TOTAL (Net Price * Qty matching General Comparison CLVP) --}}
                        <tr style="height:28px; font-weight:bold; background:#f9f9f9;">
                            <td colspan="5" style="border:1px solid #000; padding:5px 8px; text-align:right; vertical-align:middle; font-weight:bold; color:#000;">TOTAL</td>
                            @foreach ($vendors as $v)
                                @php
                                    $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                                    $offered = (float)($v['unit_price'] ?? $v['offered_price'] ?? $v['net_price'] ?? $comparison->pricelist_ori ?? 0);
                                    $disc = (float)($v['discount'] ?? 0);
                                    $cb = (float)($v['cashback'] ?? 0);
                                    $totBen = (float)($v['total_benefit'] ?? ($disc + $cb));
                                    $netUnit = $offered > 0 ? max(0, $offered - $totBen) : 0;
                                    $netTotal = $netUnit * $comparison->qty;
                                @endphp
                                <td style="border:1px solid #000; padding:5px 6px; text-align:center; vertical-align:middle; font-weight:bold; color:#000; white-space:nowrap; {{ $isRec ? 'background:#f0fff4;' : '' }}">
                                    {{ $netTotal > 0 ? 'Rp. ' . number_format($netTotal, 0, ',', '.') : '—' }}
                                </td>
                            @endforeach
                            @if ($hasFourthCol)
                                <td style="border:1px solid #000;"></td>
                            @endif
                        </tr>

                        {{-- Spacer Row (1 box) between TOTAL and Bonus / Notes (or Ready) --}}
                        <tr style="height:26px;">
                            <td style="border:1px solid #000; padding:4px 4px;">&nbsp;</td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            {!! $clvpSpacerVendorTds !!}
                        </tr>

                        {{-- Bonus / Notes Row per Dealer (before Ready / Indent) --}}
                        @if ($hasAnyDealerNotes)
                            <tr style="height:26px;">
                                <td style="border:1px solid #000; padding:4px 4px;"></td>
                                <td style="border:1px solid #000; padding:4px 10px; font-size:10px; font-style:italic; color:#333; vertical-align:middle;">
                                    Bonus / Notes :
                                </td>
                                <td style="border:1px solid #000;"></td>
                                <td style="border:1px solid #000;"></td>
                                <td style="border:1px solid #000;"></td>
                                @foreach ($vendors as $v)
                                    @php
                                        $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                                        $dNote = trim($v['notes'] ?? $v['bonus'] ?? '');
                                    @endphp
                                    <td style="border:1px solid #000; padding:4px 6px; text-align:center; vertical-align:middle; font-size:9.5px; color:#000; white-space:normal; word-break:break-word; line-height:1.35; {{ $isRec ? 'background:#f0fff4;' : '' }}">
                                        {!! nl2br(e($dNote)) !!}
                                    </td>
                                @endforeach
                                @if ($hasFourthCol)
                                    <td style="border:1px solid #000;"></td>
                                @endif
                            </tr>

                            {{-- Spacer Row (1 box) between Bonus / Notes and Ready --}}
                            <tr style="height:26px;">
                                <td style="border:1px solid #000; padding:4px 4px;">&nbsp;</td>
                                <td style="border:1px solid #000;"></td>
                                <td style="border:1px solid #000;"></td>
                                <td style="border:1px solid #000;"></td>
                                <td style="border:1px solid #000;"></td>
                                {!! $clvpSpacerVendorTds !!}
                            </tr>
                        @endif

                        {{-- Row 8: Dedicated READY ROW with Square Box --}}
                        <tr style="height:28px;">
                            <td style="border:1px solid #000; padding:4px 4px;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            @foreach ($vendors as $v)
                                @php
                                    $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                                    $avail = strtolower($v['availability'] ?? $v['ready_indent'] ?? '');
                                    $isReady = ($avail === 'ready' || !empty($v['ready']));
                                @endphp
                                <td style="border:1px solid #000; padding:4px 10px; vertical-align:middle; {{ $isRec ? 'background:#f0fff4;' : '' }}">
                                    <div style="display:inline-flex; align-items:center; gap:6px;">
                                        <span style="display:inline-block; width:13px; height:13px; border:1.5px solid #000; text-align:center; line-height:11px; font-size:10px; font-weight:bold; flex-shrink:0;">
                                            {{ $isReady ? 'V' : '' }}
                                        </span>
                                        <span style="font-size:10.5px; font-weight:normal; color:#000;">Ready</span>
                                    </div>
                                </td>
                            @endforeach
                            @if ($hasFourthCol)
                                <td style="border:1px solid #000;"></td>
                            @endif
                        </tr>

                        {{-- Row 9: Dedicated INDENT / KOSONG ROW with Square Box --}}
                        <tr style="height:28px;">
                            <td style="border:1px solid #000; padding:4px 4px;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            <td style="border:1px solid #000;"></td>
                            @foreach ($vendors as $v)
                                @php
                                    $isRec = ($v['name'] ?? '') === $comparison->selected_vendor;
                                    $avail = strtolower($v['availability'] ?? $v['ready_indent'] ?? '');
                                    $isIndent = ($avail === 'indent' || !empty($v['indent']));
                                @endphp
                                <td style="border:1px solid #000; padding:4px 10px; vertical-align:middle; {{ $isRec ? 'background:#f0fff4;' : '' }}">
                                    <div style="display:inline-flex; align-items:center; gap:6px; flex-wrap:nowrap;">
                                        <span style="display:inline-block; width:13px; height:13px; border:1.5px solid #000; text-align:center; line-height:11px; font-size:10px; font-weight:bold; flex-shrink:0;">
                                            {{ $isIndent ? 'V' : '' }}
                                        </span>
                                        <span style="font-size:10.5px; font-weight:normal; color:#000; white-space:nowrap;">Indent / Kosong</span>
                                        @if($isIndent && (!empty($v['indent_duration']) || !empty($v['delivery_days'])))
                                            <span style="font-size:9.5px; color:#555; white-space:nowrap;">({{ $v['indent_duration'] ?? ($v['delivery_days'].' hr') }})</span>
                                        @endif
                                    </div>
                                </td>
                            @endforeach
                            @if ($hasFourthCol)
                                <td style="border:1px solid #000;"></td>
                            @endif
                        </tr>
                    </tbody>
                </table>

                {{-- Footer Matching RFQ General (Clean, Elegant, with Natural Whitespace) --}}
                <div class="mt-3 d-flex justify-content-between align-items-start" style="font-size:11px;">
                    <div>
                        <div class="fw-bold">No. CLVP : {{ $comparison->comparison_code }}</div>
                        <div class="text-muted" style="margin-top:2px;">Ref PO: {{ $comparison->po_name }}</div>
                        @if ($comparison->notes)
                            <div class="text-muted mt-2" style="max-width:580px;">{{ $comparison->notes }}</div>
                        @endif
                    </div>
                    <div style="text-align:right;">
                        <div>Tgl {{ $comparison->created_at?->format('d/m/y') ?? '—' }}</div>
                        <div>Dibuat oleh,</div>
                        <div style="height:48px;"></div>
                        <div>({{ $comparison->prepared_by_name }})</div>
                        <div style="font-size:8px; color:#666; margin-top:4px;">SDP/FR/PCH/12, Rev.02</div>
                    </div>
                </div>

            </div>{{-- end clvpDocument --}}

        </div>{{-- end tabClvp --}}

        {{-- ════════════════════════════════════════════════════════ --}}
        {{-- TAB 3: AUDIT LOG (MATCHING RFQ GENERAL)                  --}}
        {{-- ════════════════════════════════════════════════════════ --}}
        <div class="tab-pane fade" id="tabLog" role="tabpanel">
            <div style="max-width: 760px;">

                {{-- Context Banner for Revisions --}}
                @if (isset($allRevisions) && $allRevisions->count() > 1)
                    @php
                        $isRevision = $comparison->id !== $allRevisions->first()->id;
                        $origCmp = $allRevisions->first();
                    @endphp
                    @if ($isRevision)
                        <div class="alert border-0 shadow-sm d-flex gap-3 align-items-start mb-3" style="background: #f0fdf4; border-left: 4px solid #16a34a !important;">
                            <i class="bi bi-arrow-repeat fs-4 text-success flex-shrink-0 mt-1"></i>
                            <div class="flex-grow-1">
                                <div class="fw-bold text-dark" style="font-size:0.92rem;">
                                    Komparasi Ini Adalah Komparasi Revisi Mobil (PO: {{ $comparison->po_name }})
                                </div>
                                <div class="text-secondary small mt-1">
                                    Dokumen ini diajukan untuk merevisi komparasi mobil sebelumnya (<strong>{{ $origCmp->comparison_code }}</strong>)
                                    @if ($origCmp->cancelled_at)
                                        yang dibatalkan oleh <strong>{{ $origCmp->cancelledBy->name ?? 'Manager' }}</strong> pada {{ $origCmp->cancelled_at?->format('d M Y H:i') }}.
                                    @elseif ($origCmp->rejected_at)
                                        yang ditolak oleh <strong>{{ $origCmp->rejectedBy->name ?? 'Approver' }}</strong> pada {{ $origCmp->rejected_at?->format('d M Y H:i') }}.
                                    @endif
                                </div>
                                @if ($origCmp->cancel_reason)
                                    <div class="mt-2 p-2 rounded bg-white border border-success-subtle small text-dark">
                                        <i class="bi bi-chat-quote-fill me-1 text-warning"></i><strong>Alasan Pembatalan / Catatan Revisi:</strong> "{{ $origCmp->cancel_reason }}"
                                    </div>
                                @elseif ($origCmp->rejection_reason)
                                    <div class="mt-2 p-2 rounded bg-white border border-danger-subtle small text-dark">
                                        <i class="bi bi-chat-quote-fill me-1 text-danger"></i><strong>Alasan Penolakan:</strong> "{{ $origCmp->rejection_reason }}"
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="alert border-0 shadow-sm d-flex gap-3 align-items-start mb-3" style="background: #fffbeb; border-left: 4px solid #f59e0b !important;">
                            <i class="bi bi-clock-history fs-4 text-warning flex-shrink-0 mt-1"></i>
                            <div class="flex-grow-1">
                                <div class="fw-bold text-dark" style="font-size:0.92rem;">
                                    Dokumen Ini Adalah Komparasi 1 Mobil (Original)
                                </div>
                                <div class="text-secondary small mt-1">
                                    Komparasi mobil ini telah dibatalkan untuk revisi. Pengadaan telah dilanjutkan pada dokumen komparasi revisi baru.
                                </div>
                                @if ($comparison->cancel_reason)
                                    <div class="mt-2 p-2 rounded bg-white border border-warning-subtle small text-dark">
                                        <i class="bi bi-chat-quote-fill me-1 text-warning"></i><strong>Alasan Pembatalan:</strong> "{{ $comparison->cancel_reason }}"
                                    </div>
                                @endif
                                <div class="mt-2">
                                    <a href="{{ route('car_comparisons.show', $allRevisions->last()) }}" class="btn btn-sm btn-outline-dark fw-semibold">
                                        <i class="bi bi-arrow-right-circle me-1"></i>Buka Comparison Revisi Aktif ({{ $allRevisions->last()->comparison_code }}) &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif
                @endif

                {{-- Activity Log Card --}}
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-light py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <h6 class="mb-0 fw-semibold text-dark">
                            <i class="bi bi-journal-text me-2 text-primary"></i>Activity Log
                        </h6>
                        @if (isset($allRevisions) && $allRevisions->count() > 1)
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-primary btn-sm active" id="btnCarLogAll" onclick="toggleCarLogView('all')">
                                    <i class="bi bi-clock-history me-1"></i>Semua Versi PO ({{ $allRevisions->sum(fn($r) => $r->logs->count()) }})
                                </button>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btnCarLogCurrent" onclick="toggleCarLogView('current')">
                                    Hanya Versi Ini ({{ $comparison->logs->count() }})
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="card-body p-0">
                        {{-- VIEW 1: Current Comparison Only --}}
                        <div id="carLogCurrentContainer" class="{{ isset($allRevisions) && $allRevisions->count() > 1 ? 'd-none' : '' }}">
                            @if ($comparison->logs->isEmpty())
                                <div class="p-4 text-center text-muted small">Belum ada riwayat aktivitas yang tercatat.</div>
                            @else
                                <ul class="list-group list-group-flush">
                                    @foreach ($comparison->logs as $log)
                                        @include('comparisons.partials.log_item', ['log' => $log])
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        {{-- VIEW 2: All Revisions Timeline --}}
                        @if (isset($allRevisions) && $allRevisions->count() > 1)
                            <div id="carLogAllContainer">
                                @foreach ($allRevisions as $revIdx => $rev)
                                    @php
                                        $isThisCmp = $rev->id === $comparison->id;
                                        $revTitle = $revIdx === 0 ? 'Comparison 1 (Original)' : ($allRevisions->count() === 2 ? 'Comparison Revisi' : 'Comparison Revisi ' . $revIdx);
                                    @endphp
                                    <div class="p-3 {{ $revIdx > 0 ? 'border-top' : '' }}" style="{{ $isThisCmp ? 'background: #f8fafc;' : '' }}">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 pb-2 border-bottom">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge {{ $isThisCmp ? 'bg-primary' : 'bg-secondary' }} px-2 py-1">
                                                    {{ $revTitle }}
                                                </span>
                                                <strong class="text-dark small">{{ $rev->comparison_code }}</strong>
                                                @if ($isThisCmp)
                                                    <span class="badge bg-primary-subtle text-primary border" style="font-size:0.68rem;">Dokumen Saat Ini</span>
                                                @else
                                                    <a href="{{ route('car_comparisons.show', $rev) }}" class="small text-decoration-none">
                                                        <i class="bi bi-box-arrow-up-right me-1"></i>Buka Dokumen
                                                    </a>
                                                @endif
                                            </div>
                                            <div>
                                                <span class="badge {{ $rev->statusBadgeClass() }}" style="font-size:0.72rem;">
                                                    {{ $rev->statusLabel() }}
                                                </span>
                                            </div>
                                        </div>

                                        @if ($rev->logs->isEmpty())
                                            <div class="text-muted small py-2 fst-italic">Tidak ada log tercatat untuk versi ini.</div>
                                        @else
                                            <ul class="list-group list-group-flush mb-0">
                                                @foreach ($rev->logs as $log)
                                                    @include('comparisons.partials.log_item', ['log' => $log])
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>
                                    @if ($revIdx < $allRevisions->count() - 1)
                                        <div class="py-1 px-3 bg-light text-center border-top border-bottom small text-muted d-flex align-items-center justify-content-center gap-2">
                                            <i class="bi bi-arrow-down-circle text-primary"></i>
                                            <span class="fw-semibold">Transisi Revisi Pengadaan</span>
                                            <i class="bi bi-arrow-down-circle text-primary"></i>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>

                @if (isset($allRevisions) && $allRevisions->count() > 1)
                    <script>
                        function toggleCarLogView(mode) {
                            const btnAll = document.getElementById('btnCarLogAll');
                            const btnCurr = document.getElementById('btnCarLogCurrent');
                            const cntAll = document.getElementById('carLogAllContainer');
                            const cntCurr = document.getElementById('carLogCurrentContainer');

                            if (mode === 'all') {
                                btnAll.classList.add('active');
                                btnCurr.classList.remove('active');
                                cntAll.classList.remove('d-none');
                                cntCurr.classList.add('d-none');
                            } else {
                                btnCurr.classList.add('active');
                                btnAll.classList.remove('active');
                                cntCurr.classList.remove('d-none');
                                cntAll.classList.add('d-none');
                            }
                        }
                    </script>
                @endif

            </div>
        </div>

    </div>

    {{-- REJECT MODAL --}}
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('car_comparisons.reject', $comparison) }}" class="modal-content">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-x-circle me-2"></i>Reject Car Comparison</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label fw-semibold">Rejection Reason <span class="text-danger">*</span></label>
                    <textarea name="rejection_reason" class="form-control" rows="3" required placeholder="Please state clearly why this comparison is rejected…"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-bold">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>

    {{-- CANCEL / RESUBMIT MODAL --}}
    <div class="modal fade" id="cancelModal" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('car_comparisons.cancel', $comparison) }}" class="modal-content">
                @csrf
                <input type="hidden" name="action_type" id="carCancelActionType" value="resubmit">
                <div class="modal-header bg-light border-bottom">
                    <h5 class="modal-title fw-bold text-dark" id="carCancelModalTitle"><i class="bi bi-arrow-repeat me-2 text-warning"></i>Minta Resubmit (Revisi)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    {{-- Tabs --}}
                    <div class="d-flex gap-2 mb-3">
                        <button type="button" class="btn btn-sm btn-warning text-dark active flex-fill" id="carBtnTabResubmit" onclick="setCarCancelAction('resubmit')">
                            <i class="bi bi-arrow-repeat me-1"></i> Minta Resubmit
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger flex-fill" id="carBtnTabCancel" onclick="setCarCancelAction('cancel')">
                            <i class="bi bi-x-circle me-1"></i> Batal Total
                        </button>
                    </div>

                    <div id="carResubmitInfoAlert" class="alert alert-warning py-2 small mb-3">
                        <i class="bi bi-info-circle me-1"></i> Staff pembuat (<strong>{{ $comparison->creator->name ?? 'Staff' }}</strong>) akan diminta mengajukan <strong>Comparison Revisi</strong>. Seluruh data mobil dan dealer lama akan otomatis ter-copy. Komparasi saat ini diarsipkan sebagai <strong>Comparison 1</strong>.
                    </div>
                    <div id="carCancelInfoAlert" class="alert alert-danger py-2 small mb-3 d-none">
                        <i class="bi bi-exclamation-triangle me-1"></i> Komparasi mobil ini akan <strong>dibatalkan total secara permanen</strong>.
                    </div>

                    <label class="form-label fw-semibold small" id="carLblReason">Alasan Permintaan Revisi <span class="text-danger">*</span></label>
                    <textarea name="cancel_reason" id="carTxtReason" class="form-control form-control-sm" rows="3" required placeholder="Tuliskan catatan revisi untuk staff…"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-warning btn-sm fw-bold text-dark" id="carBtnSubmitModal">
                        <i class="bi bi-arrow-repeat me-1"></i>Kirim Permintaan Resubmit
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function setCarCancelAction(type) {
            document.getElementById('carCancelActionType').value = type;
            const btnResubmit = document.getElementById('carBtnTabResubmit');
            const btnCancel = document.getElementById('carBtnTabCancel');
            const alertResubmit = document.getElementById('carResubmitInfoAlert');
            const alertCancel = document.getElementById('carCancelInfoAlert');
            const lblReason = document.getElementById('carLblReason');
            const txtReason = document.getElementById('carTxtReason');
            const btnSubmit = document.getElementById('carBtnSubmitModal');
            const title = document.getElementById('carCancelModalTitle');

            if (type === 'resubmit') {
                btnResubmit.className = 'btn btn-sm btn-warning text-dark active flex-fill';
                btnCancel.className = 'btn btn-sm btn-outline-danger flex-fill';

                alertResubmit.classList.remove('d-none');
                alertCancel.classList.add('d-none');

                title.innerHTML = '<i class="bi bi-arrow-repeat me-2 text-warning"></i>Minta Resubmit (Revisi)';
                lblReason.innerHTML = 'Alasan Permintaan Revisi <span class="text-danger">*</span>';
                txtReason.placeholder = 'Tuliskan catatan revisi untuk staff, e.g. Cari diskon yang lebih tinggi…';

                btnSubmit.className = 'btn btn-warning btn-sm fw-bold text-dark';
                btnSubmit.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i>Kirim Permintaan Resubmit';
            } else {
                btnCancel.className = 'btn btn-sm btn-danger text-white active flex-fill';
                btnResubmit.className = 'btn btn-sm btn-outline-warning text-dark flex-fill';

                alertCancel.classList.remove('d-none');
                alertResubmit.classList.add('d-none');

                title.innerHTML = '<i class="bi bi-x-circle me-2 text-danger"></i>Batalkan Komparasi Mobil';
                lblReason.innerHTML = 'Alasan Pembatalan Permanen <span class="text-danger">*</span>';
                txtReason.placeholder = 'Tuliskan alasan pembatalan permanen…';

                btnSubmit.className = 'btn btn-danger btn-sm fw-bold text-white';
                btnSubmit.innerHTML = '<i class="bi bi-x-circle me-1"></i>Konfirmasi Batal Total';
            }
        }
    </script>

@endsection

@push('scripts')
    <script>
        document.addEventListener('keydown', function(e) {
            if (['input', 'textarea', 'select'].includes(document.activeElement.tagName.toLowerCase())) {
                return;
            }
            @if (!empty($prevId))
                if (e.key === 'ArrowLeft') {
                    window.location.href = "{{ route('car_comparisons.show', ['comparison' => $prevId] + (!empty($statusFilter) ? ['status' => $statusFilter] : [])) }}";
                }
            @endif
            @if (!empty($nextId))
                if (e.key === 'ArrowRight') {
                    window.location.href = "{{ route('car_comparisons.show', ['comparison' => $nextId] + (!empty($statusFilter) ? ['status' => $statusFilter] : [])) }}";
                }
            @endif
        });
    </script>
@endpush
