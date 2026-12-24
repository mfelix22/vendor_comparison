<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Vendor Comparison') – Harent</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @stack('styles')

    <style>
        :root {
            --brand: #6d28d9;
            --brand-light: #ede9fe;
        }

        body {
            background-color: #f8f7ff;
            font-size: 0.875rem;
        }

        /* Navbar */
        .navbar-brand {
            font-weight: 700;
            letter-spacing: .03em;
        }

        .navbar {
            background: var(--brand) !important;
        }

        .navbar .navbar-brand,
        .navbar .nav-link {
            color: #fff !important;
            white-space: nowrap;
        }

        @media (min-width: 992px) {
            .navbar .nav-link {
                padding-left: 0.45rem;
                padding-right: 0.45rem;
                font-size: 0.84rem;
            }
        }

        .navbar .navbar-text {
            white-space: nowrap;
        }

        .navbar .nav-link:hover {
            opacity: .8;
        }

        /* Cards */
        .card {
            border: 1px solid #e5e7eb;
            border-radius: .75rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
        }

        .card-header {
            background: var(--brand-light);
            border-bottom: 1px solid #d8d4f8;
            border-radius: .75rem .75rem 0 0 !important;
        }

        .card-header h5 {
            margin: 0;
            font-weight: 600;
            color: var(--brand);
        }

        /* Tables */
        .table th,
        .table thead th {
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .05em;
            background: #f3f4f6;
            vertical-align: middle !important;
        }

        .table-hover tbody tr:hover td {
            background: var(--brand-light);
        }

        /* Badges */
        .badge-rfq {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .badge-sent {
            background: #d1fae5;
            color: #065f46;
        }

        /* Price comparison */
        .price-best {
            background: #dcfce7 !important;
            font-weight: 600;
            color: #15803d;
        }

        .price-worst {
            background: #fee2e2 !important;
            color: #b91c1c;
        }

        .price-current {
            background: #fef9c3 !important;
            color: #854d0e !important;
        }

        /* Sticky product header within comparison card */
        .product-block {
            margin-bottom: 2rem;
        }

        .product-name {
            font-weight: 600;
            font-size: .95rem;
        }

        /* Footer */
        footer {
            font-size: .75rem;
            color: #9ca3af;
            margin-top: 3rem;
            padding-bottom: 1.5rem;
            text-align: center;
        }

        /* Pagination Alignment & Styling */
        nav:has(.pagination),
        .card-footer nav {
            width: 100% !important;
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
        }
        nav:has(.pagination) p,
        .card-footer nav p {
            margin-bottom: 0 !important;
            line-height: 1.5;
        }
        .pagination {
            margin-bottom: 0 !important;
            gap: 2px;
            display: flex !important;
            align-items: center !important;
        }
        .pagination svg {
            width: 1em !important;
            height: 1em !important;
            vertical-align: middle;
            max-width: 16px;
            max-height: 16px;
        }
        .page-item .page-link {
            border-radius: 4px;
            font-size: 0.82rem;
            padding: 0.25rem 0.55rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
    </style>
</head>

<body>

    <nav class="navbar navbar-expand-lg mb-3 d-print-none">
        <div class="container-xl">
            @php
                $isCostingModule = request()->is('costing*');
                $isCarModule = request()->is('car*');
                $hasCostingAccess = Auth::check() && Auth::user()->canAccessCosting();
                $pendingMasterPriceCount = 0;
                if (Auth::check() && (Auth::user()->isManager() || Auth::user()->isAdmin())) {
                    $pendingMasterPriceCount = \App\Models\CostingVehicleTypePriceHistory::where('status', 'pending')->count();
                }
            @endphp

            <div class="dropdown me-3">
                <button class="btn btn-link text-white text-decoration-none dropdown-toggle fw-bold p-0 fs-6 d-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    @if ($isCostingModule)
                        <i class="bi bi-calculator me-2 fs-5"></i>Costing
                    @elseif ($isCarModule)
                        <i class="bi bi-car-front-fill me-2 fs-5"></i>Car Comparison
                    @else
                        <i class="bi bi-bar-chart-steps me-2 fs-5"></i>Vendor Comparison
                    @endif
                </button>
                <ul class="dropdown-menu shadow">
                    <li>
                        <a class="dropdown-item d-flex align-items-center gap-2 {{ (!$isCostingModule && !$isCarModule) ? 'active' : '' }}" href="{{ Auth::check() && Auth::user()->isViewer() ? route('rfq.list') : route('rfq.index') }}">
                            <i class="bi bi-bar-chart-steps {{ (!$isCostingModule && !$isCarModule) ? '' : 'text-primary' }}"></i>
                            <div>
                                <div class="fw-semibold">Vendor Comparison</div>
                                <div class="small {{ (!$isCostingModule && !$isCarModule) ? 'text-white-50' : 'text-muted' }}">General RFQ &amp; Approvals (/POO/)</div>
                            </div>
                        </a>
                    </li>
                    @if (Auth::check() && Auth::user()->canAccessCar())
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 {{ $isCarModule ? 'active' : '' }}" href="{{ route('car_rfq.index') }}">
                                <i class="bi bi-car-front-fill {{ $isCarModule ? '' : 'text-info' }}"></i>
                                <div>
                                    <div class="fw-semibold">Car Comparison</div>
                                    <div class="small {{ $isCarModule ? 'text-white-50' : 'text-muted' }}">Vehicle RFQ &amp; Approvals (/POU/)</div>
                                </div>
                            </a>
                        </li>
                    @endif
                    @if ($hasCostingAccess)
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 {{ $isCostingModule ? 'active' : '' }}" href="{{ route('costing.index') }}">
                                <i class="bi bi-calculator {{ $isCostingModule ? '' : 'text-success' }}"></i>
                                <div class="w-100">
                                    <div class="fw-semibold d-flex align-items-center justify-content-between">
                                        <span>Costing</span>
                                        @if ($pendingMasterPriceCount > 0)
                                            <span class="badge bg-warning text-dark rounded-pill ms-2" style="font-size: 0.65rem;">{{ $pendingMasterPriceCount }} Pending</span>
                                        @endif
                                    </div>
                                    <div class="small {{ $isCostingModule ? 'text-white-50' : 'text-muted' }}">Vehicle Costing &amp; Estimation</div>
                                </div>
                            </a>
                        </li>
                    @endif
                </ul>
            </div>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    @if ($isCostingModule)
                        {{-- Costing Module Navigation --}}
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('costing.index') ? 'active fw-bold' : '' }}" href="{{ route('costing.index') }}">
                                <i class="bi bi-table me-1"></i>Costing List
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('costing.create') ? 'active fw-bold' : '' }}" href="{{ route('costing.create') }}">
                                <i class="bi bi-plus-circle me-1"></i>New Costing
                            </a>
                        </li>
                        @php
                            $costingPendingCount = \App\Models\Costing::where('fph_type', 'tender')->where('approval_status', 'pending')->count();
                        @endphp
                        <li class="nav-item">
                            <a class="nav-link d-flex align-items-center gap-1 {{ request()->routeIs('costing.approvals') ? 'active fw-bold' : '' }}" href="{{ route('costing.approvals') }}">
                                <i class="bi bi-check2-square me-1"></i>Approvals
                                @if ($costingPendingCount > 0)
                                    <span class="badge bg-danger rounded-pill px-2 py-1" style="font-size: 0.7rem;">{{ $costingPendingCount }}</span>
                                @endif
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center gap-1 {{ request()->is('costing/master*') ? 'active fw-bold' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-database me-1"></i>Master Data
                                @if ($pendingMasterPriceCount > 0)
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-0 fw-bold shadow-sm" style="font-size: 0.68rem;" title="{{ $pendingMasterPriceCount }} perubahan harga master menunggu persetujuan">
                                        <i class="bi bi-clock-history me-1"></i>{{ $pendingMasterPriceCount }}
                                    </span>
                                @endif
                            </a>
                            <ul class="dropdown-menu shadow">
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('costing.master.index', ['tab' => 'brands']) }}">
                                        <i class="bi bi-tag text-primary"></i>Brand Kendaraan
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center justify-content-between" href="{{ route('costing.master.index', ['tab' => 'types']) }}">
                                        <span class="d-flex align-items-center gap-2">
                                            <i class="bi bi-car-front text-success"></i>Type Kendaraan
                                        </span>
                                        @if ($pendingMasterPriceCount > 0)
                                            <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.68rem;">
                                                {{ $pendingMasterPriceCount }} Pending
                                            </span>
                                        @endif
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('costing.master.index', ['tab' => 'pemakaian']) }}">
                                        <i class="bi bi-geo-alt text-info"></i>Lokasi Pemakaian
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item d-flex align-items-center gap-2" href="{{ route('costing.master.index', ['tab' => 'bbn']) }}">
                                        <i class="bi bi-card-heading text-danger"></i>BBN (Wilayah)
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @elseif ($isCarModule)
                        {{-- Dedicated Car Comparison Navigation --}}
                        @if (Auth::check() && Auth::user()->canAccessCar())
                            @php
                                $carPendingCount = 0;
                                if (Auth::user()->isAdmin()) {
                                    $carPendingCount = \App\Models\CarVendorComparison::whereIn('status', ['pending_manager', 'pending_controller'])->count();
                                } elseif (Auth::user()->isManager()) {
                                    $carPendingCount = \App\Models\CarVendorComparison::where('status', 'pending_manager')->count();
                                } elseif (Auth::user()->isController()) {
                                    $carPendingCount = \App\Models\CarVendorComparison::where('status', 'pending_controller')->count();
                                } elseif (Auth::user()->isSupervisor()) {
                                    $carPendingCount = \App\Models\CarVendorComparison::where('status', 'pending_supervisor')
                                        ->where(function ($q) {
                                            $q->where('supervisor_id', Auth::id())->orWhereNull('supervisor_id');
                                        })->count();
                                }
                            @endphp
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('car_rfq.*') ? 'active fw-bold' : '' }}" href="{{ route('car_rfq.index') }}">
                                    <i class="bi bi-list-ul me-1"></i>Car RFQ List
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link d-flex align-items-center gap-1 {{ request()->routeIs('car_comparisons.*') ? 'active fw-bold' : '' }}" href="{{ route('car_comparisons.index') }}">
                                    <i class="bi bi-check2-square me-1"></i>Approvals
                                    @if ($carPendingCount > 0)
                                        <span class="badge bg-danger rounded-pill px-2 py-1" style="font-size: 0.7rem;">{{ $carPendingCount }}</span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    @else
                        {{-- Vendor Comparison Module Navigation (100% Unchanged as before!) --}}
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('rfq.list') ? 'active fw-bold' : '' }}" href="{{ route('rfq.list') }}">
                                <i class="bi bi-file-earmark-text me-1"></i>RFQ List
                            </a>
                        </li>
                        @auth
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('rfq.index') ? 'active fw-bold' : '' }}" href="{{ route('rfq.index') }}">
                                    <i class="bi bi-list-ul me-1"></i>Comparison List
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('comparisons.index') ? 'active fw-bold' : '' }}" href="{{ route('comparisons.index') }}">
                                    <i class="bi bi-check2-square me-1"></i>Approvals
                                </a>
                            </li>
                            @if (!Auth::user()->isController() && !Auth::user()->isViewer())
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('master-suppliers.*') ? 'active fw-bold' : '' }}" href="{{ route('master-suppliers.index') }}">
                                        <i class="bi bi-building me-1"></i>Master Supplier
                                    </a>
                                </li>
                            @endif
                            @if (Auth::user()->isController() || Auth::user()->isManager() || Auth::user()->isAdmin())
                                <li class="nav-item">
                                    <a class="nav-link d-flex align-items-center gap-1 {{ request()->routeIs('comparisons.karoseri') ? 'active fw-bold' : '' }}" href="{{ route('comparisons.karoseri') }}">
                                        <i class="bi bi-eye-fill me-1"></i>Karoseri Ack.
                                    </a>
                                </li>
                            @endif
                        @endauth
                    @endif
                    @auth
                        @if (Auth::user()->isAdmin())
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.*') ? 'active fw-bold' : '' }}" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-shield-lock me-1"></i>Admin
                                </a>
                                <ul class="dropdown-menu shadow">
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 {{ request()->routeIs('admin.announcements.*') ? 'active' : '' }}" href="{{ route('admin.announcements.index') }}">
                                            <i class="bi bi-megaphone {{ request()->routeIs('admin.announcements.*') ? '' : 'text-primary' }}"></i>Announcements
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 {{ request()->routeIs('admin.users') ? 'active' : '' }}" href="{{ route('admin.users') }}">
                                            <i class="bi bi-people {{ request()->routeIs('admin.users') ? '' : 'text-info' }}"></i>Users
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 {{ request()->routeIs('admin.backups.*') ? 'active' : '' }}" href="{{ route('admin.backups.index') }}">
                                            <i class="bi bi-database-down {{ request()->routeIs('admin.backups.*') ? '' : 'text-success' }}"></i>Backups
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center justify-content-between gap-2 {{ request()->routeIs('admin.cutover.*') ? 'active' : '' }}" href="{{ route('admin.cutover.index') }}">
                                            <span class="d-flex align-items-center gap-2">
                                                <i class="bi bi-arrow-left-right {{ request()->routeIs('admin.cutover.*') ? '' : 'text-warning' }}"></i>Migration / Cutover
                                            </span>
                                            @if (\App\Support\CutoverControl::hasAnyActive())
                                                <span class="badge bg-danger rounded-pill" style="font-size: 0.65rem;">ON</span>
                                            @endif
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        @elseif (Auth::user()->isManager())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.announcements.*') ? 'active fw-bold' : '' }}" href="{{ route('admin.announcements.index') }}">
                                    <i class="bi bi-megaphone me-1"></i>Announcements
                                </a>
                            </li>
                        @endif
                    @endauth
                </ul>
                @auth
                    <ul class="navbar-nav ms-auto align-items-center gap-2">
                        <li class="nav-item">
                            <span class="navbar-text d-inline-flex align-items-center gap-2 py-0 text-white-50">
                                <i class="bi bi-person-circle fs-5"></i>
                                <span class="d-flex flex-column align-items-start lh-1">
                                    <span class="text-white fw-medium" style="font-size: 0.76rem; margin-bottom: 2px;">{{ Auth::user()->name }}</span>
                                    <span class="badge bg-white text-dark" style="font-size: 0.62rem; padding: 0.18em 0.45em;">
                                        {{ Auth::user()->roleBadge() }}
                                    </span>
                                </span>
                            </span>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-light">
                                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                @endauth
            </div>
        </div>
    </nav>

    @auth
        <div class="container-xl d-print-none">
            @include('partials.announcement-banner')
        </div>
    @endauth

    <main class="@yield('main_container_class', 'container-xl') pb-4">
        @if (Auth::check() && Auth::user()->isAdmin() && \App\Support\CutoverControl::hasAnyActive())
            <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 small shadow-sm d-print-none">
                <div class="d-flex align-items-center gap-2 flex-wrap fw-semibold">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>CUTOVER CONTROL AKTIF:</span>
                    @if (\App\Support\CutoverControl::isMaintenanceMode())
                        <span class="badge bg-warning text-dark">MAINTENANCE MODE</span>
                    @endif
                    @if (\App\Support\CutoverControl::isSyncFrozen())
                        <span class="badge bg-danger">SYNC &amp; JOBS FROZEN</span>
                    @endif
                    @if (\App\Support\CutoverControl::isRedirectEnabled())
                        <span class="badge bg-primary">AUTO-REDIRECT</span>
                    @endif
                </div>
                <a href="{{ route('admin.cutover.index') }}" class="fw-bold text-dark text-decoration-underline">
                    Kelola Cutover &rarr;
                </a>
            </div>
        @endif
        {{-- Flash messages --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @yield('content')
    </main>

    <footer class="d-print-none">
        &copy; {{ date('Y') }} Harent &middot; Vendor Comparison Portal
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>

</html>
