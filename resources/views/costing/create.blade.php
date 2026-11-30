@extends('layouts.app')

@section('title', 'New Vehicle Costing Sheet')
@section('main_container_class', 'container-fluid px-3 px-xl-4')

@push('styles')

    <style>
        .costing-table {
            width: 100% !important;
            border-collapse: separate;
            border-spacing: 0;
        }
        .costing-table th, .costing-table td {
            vertical-align: middle;
            padding: 0.25rem 0.4rem;
        }
        .costing-label-col {
            width: 235px !important;
            min-width: 235px !important;
            background-color: #f8fafc;
            font-weight: 600;
            position: sticky;
            left: 0;
            z-index: 2;
            font-size: 0.82rem;
            vertical-align: middle;
        }
        .costing-header-col,
        .costing-table th:not(.costing-label-col),
        .costing-table td:not(.costing-label-col) {
            min-width: 210px !important;
            box-sizing: border-box;
        }
        .costing-table input.form-control,
        .costing-table select.form-select {
            font-size: 0.82rem;
            padding: 0.2rem 0.4rem;
            height: 29px;
        }
        .costing-table textarea.auto-expand {
            min-height: 29px !important;
            height: 29px;
            resize: none !important;
            overflow: hidden !important;
            line-height: 1.35 !important;
            padding: 0.25rem 0.4rem !important;
            font-size: 0.82rem !important;
            word-wrap: break-word !important;
            overflow-wrap: break-word !important;
            white-space: pre-wrap !important;
            display: block !important;
            width: 100% !important;
            box-sizing: border-box !important;
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            background-color: #fff;
            transition: border-color 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        .costing-table textarea.auto-expand:focus {
            border-color: #86b7fe;
            outline: 0;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        .type-suggestions-dropdown {
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            min-width: 260px;
            max-height: 220px;
            overflow-y: auto;
            z-index: 1060;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            margin-top: 2px;
        }
        .type-suggestion-item {
            padding: 6px 10px;
            font-size: 0.8rem;
            cursor: pointer;
            border-bottom: 1px solid #f1f5f9;
            transition: background-color 0.15s ease;
            line-height: 1.3;
        }
        .type-suggestion-item:last-child {
            border-bottom: none;
        }
        .type-suggestion-item:hover,
        .type-suggestion-item.active {
            background-color: #e0f2fe;
            color: #0369a1;
        }
        .type-suggestion-item .item-brand {
            font-size: 0.7rem;
            font-weight: 600;
            color: #64748b;
            text-transform: uppercase;
        }
        .type-suggestion-item .item-name {
            font-weight: 500;
            color: #1e293b;
        }
        .type-suggestion-item:hover .item-name,
        .type-suggestion-item.active .item-name {
            color: #0369a1;
        }
        .costing-calc-row {
            background-color: #f0fdf4 !important;
            font-weight: 600;
        }
        .costing-inc-row {
            background-color: #fefce8 !important;
            font-weight: 600;
        }
        .costing-grand-row {
            background-color: #ede9fe !important;
            font-weight: 700;
            font-size: 0.875rem;
        }
        .province-qty-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 8px;
            max-height: 140px;
            overflow-y: auto;
            scrollbar-width: thin;
        }
    </style>
@endpush

@section('content')

    <form method="POST" action="{{ route('costing.store') }}" id="costingForm">
        @csrf

        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('costing.index') }}" class="btn btn-sm btn-outline-secondary back-guard-link" title="Back to Costing List">
                        <i class="bi bi-arrow-left"></i>
                    </a>
                    <h4 class="fw-bold mb-0"><i class="bi bi-file-earmark-spreadsheet me-2 text-primary"></i>New Vehicle Costing Sheet</h4>
                </div>
                <p class="text-muted small mb-0 mt-1">Configure side-by-side vehicle options and dynamic accessories.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('costing.index') }}" class="btn btn-outline-secondary btn-sm back-guard-link">Cancel</a>
                <button type="submit" name="action" value="draft" class="btn btn-outline-primary btn-sm px-3">
                    <i class="bi bi-file-earmark me-1"></i>Save as Draft
                </button>
                <button type="submit" name="action" value="save" class="btn btn-primary btn-sm px-3">
                    <i class="bi bi-check-lg me-1"></i>Save Costing
                </button>
            </div>
        </div>

        {{-- Master Info Card --}}
        <div class="card mb-4 border-0 shadow-sm">
            <div class="card-header bg-white py-3 border-bottom">
                <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-info-circle me-2 text-primary"></i>Project & Customer Details</h6>
            </div>
            <div class="card-body">
                <div class="row g-3 align-items-start">
                    {{-- Section 1: Customer / Project (Left) --}}
                    <div class="col-lg-4 col-md-5">
                        <label class="form-label small fw-semibold">Nama Customer / Project <span class="text-danger">*</span></label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="bi bi-building"></i></span>
                            <input type="text" name="customer_name" id="customerNameInput"
                                class="form-control form-control-sm @error('customer_name') is-invalid @enderror"
                                placeholder="Masukkan nama customer / project..."
                                value="{{ old('customer_name') }}" required autocomplete="off">
                        </div>
                        <div class="text-muted small mt-1">Ketik nama customer atau instansi project.</div>
                        @error('customer_name')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror

                        {{-- Tanggal FPH --}}
                        <div class="mt-3">
                            <label class="form-label small fw-semibold mb-1">Tanggal FPH</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="bi bi-calendar-check"></i></span>
                                <input type="date" name="tanggal_fph" id="inputTanggalFph"
                                    class="form-control form-control-sm @error('tanggal_fph') is-invalid @enderror"
                                    value="{{ old('tanggal_fph') }}">
                            </div>
                            <div class="text-muted small mt-1" style="font-size: 0.75rem;">Tanggal permintaan FPH.</div>
                        </div>

                        {{-- Tanggal Revisi FPH --}}
                        <div class="mt-2">
                            <label class="form-label small fw-semibold mb-1">Tanggal Revisi FPH</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="bi bi-arrow-repeat"></i></span>
                                <input type="date" name="tanggal_revisi_fph" id="inputTanggalRevisiFph"
                                    class="form-control form-control-sm @error('tanggal_revisi_fph') is-invalid @enderror"
                                    value="{{ old('tanggal_revisi_fph') }}">
                            </div>
                            <div class="text-muted small mt-1" style="font-size: 0.75rem;">Tanggal revisi FPH.</div>
                        </div>

                        {{-- Tanggal PCH Email ke SMD --}}
                        <div class="mt-2">
                            <label class="form-label small fw-semibold mb-1">Tanggal PCH Email ke SMD</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text"><i class="bi bi-envelope-check"></i></span>
                                <input type="date" name="tanggal_email_smd" id="inputTanggalEmailSmd"
                                    class="form-control form-control-sm @error('tanggal_email_smd') is-invalid @enderror"
                                    value="{{ old('tanggal_email_smd') }}">
                            </div>
                            <div class="text-muted small mt-1" style="font-size: 0.75rem;">Tanggal PCH mengirim email costing ke SMD.</div>
                        </div>
                    </div>

                    {{-- Section 2 & 3: Contract Details, Notes, and Province Qty Summary (Right, col-lg-8) --}}
                    <div class="col-lg-8 col-md-7 ps-lg-4" style="border-left: 1px solid #e9ecef;">
                        <div class="row g-3">
                            {{-- Contract Details (SMD, Masa Sewa, Delivery Date) --}}
                            <div class="col-lg-7 col-md-12">
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold mb-1">SMD</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                            <select name="smd" class="form-select form-select-sm">
                                                <option value="">Select SMD</option>
                                                @foreach ($smdList as $smd)
                                                    <option value="{{ $smd }}" {{ old('smd') === $smd ? 'selected' : '' }}>{{ $smd }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Masa Sewa</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text"><i class="bi bi-calendar3-range"></i></span>
                                            <input type="text" name="masa_sewa" list="masaSewaOptions" class="form-control form-control-sm"
                                                placeholder="e.g. 12 Bulan" value="{{ old('masa_sewa') }}">
                                            <datalist id="masaSewaOptions">
                                                <option value="12 Bulan">
                                                <option value="24 Bulan">
                                                <option value="36 Bulan">
                                                <option value="48 Bulan">
                                                <option value="60 Bulan">
                                            </datalist>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold mb-1">Request Delivery Date</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text"><i class="bi bi-calendar-event"></i></span>
                                            <input type="date" name="request_delivery_date" class="form-control form-control-sm"
                                                value="{{ old('request_delivery_date') }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Internal Notes / Reference (Right side of row 1) --}}
                            <div class="col-lg-5 col-md-12 ps-lg-3" style="border-left: 1px solid #f1f5f9;">
                                <label class="form-label small fw-semibold mb-1">Internal Notes / Reference</label>
                                <textarea name="notes" rows="4" class="form-control form-control-sm" style="resize: vertical; min-height: 86px;"
                                    placeholder="Optional remarks or procurement notes...">{{ old('notes') }}</textarea>
                            </div>

                            {{-- Total Quantity per Provinsi Live Summary Box (Extends across FULL width under SMD & Notes) --}}
                            <div class="col-12 mt-2">
                                <div class="p-2 px-3 rounded border" id="provinceQtySummaryBox" style="background-color: #f8fafc; border-color: #e2e8f0;">
                                    <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                        <span class="fw-bold small text-dark d-flex align-items-center gap-1" style="font-size: 0.8rem;">
                                            <i class="bi bi-geo-alt-fill text-primary"></i>TOTAL QUANTITY Per Provinsi
                                            <span class="badge bg-secondary-subtle text-secondary border ms-1" id="badgeProvCount" style="font-size: 0.7rem; display: none;"></span>
                                        </span>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold px-2 py-1" id="badgeGrandTotalQty" style="font-size: 0.78rem;">
                                            Total: 0 Unit
                                        </span>
                                    </div>
                                    <div id="provinceQtyList" class="province-qty-grid">
                                        <span class="text-muted small fst-italic" style="font-size: 0.75rem;">Belum ada unit kendaraan ditambahkan.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Comparison Sheet Card --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3 flex-wrap">
                    <h6 class="mb-0 fw-bold text-dark"><i class="bi bi-grid-3x3-gap me-2 text-primary"></i>Vehicle Comparison Grid</h6>
                    <div class="form-check form-switch mb-0 d-flex align-items-center gap-2 ps-0 border-start ps-3">
                        <input class="form-check-input ms-0 mt-0" type="checkbox" role="switch" name="is_tender" id="isTenderSwitch" value="1" {{ old('is_tender') ? 'checked' : '' }} style="cursor: pointer; width: 2.2em; height: 1.2em;">
                        <label class="form-check-label fw-bold small text-dark d-flex align-items-center gap-1" for="isTenderSwitch" style="cursor: pointer;">
                            <span class="badge bg-warning text-dark border border-warning-subtle px-2 py-1"><i class="bi bi-award me-1"></i>Tender FPH</span>
                            <span class="text-muted fw-normal small d-none d-md-inline">(Memerlukan Approval Manager)</span>
                        </label>
                    </div>

                    {{-- 4 Checkmarks for Same Brand, Same Type, Same Pemakaian, Same BBN --}}
                    <div class="d-flex align-items-center gap-3 border-start ps-3 flex-wrap">
                        <div class="form-check mb-0 d-flex align-items-center gap-1">
                            <input class="form-check-input mt-0" type="checkbox" id="syncSameBrand" style="cursor: pointer;">
                            <label class="form-check-label small fw-semibold text-dark" for="syncSameBrand" style="cursor: pointer; user-select: none;">
                                Same Brand
                            </label>
                        </div>
                        <div class="form-check mb-0 d-flex align-items-center gap-1">
                            <input class="form-check-input mt-0" type="checkbox" id="syncSameType" style="cursor: pointer;">
                            <label class="form-check-label small fw-semibold text-dark" for="syncSameType" style="cursor: pointer; user-select: none;">
                                Same Type
                            </label>
                        </div>
                        <div class="form-check mb-0 d-flex align-items-center gap-1">
                            <input class="form-check-input mt-0" type="checkbox" id="syncSamePemakaian" style="cursor: pointer;">
                            <label class="form-check-label small fw-semibold text-dark" for="syncSamePemakaian" style="cursor: pointer; user-select: none;">
                                Same Pemakaian
                            </label>
                        </div>
                        <div class="form-check mb-0 d-flex align-items-center gap-1">
                            <input class="form-check-input mt-0" type="checkbox" id="syncSameBbn" style="cursor: pointer;">
                            <label class="form-check-label small fw-semibold text-dark" for="syncSameBbn" style="cursor: pointer; user-select: none;">
                                Same BBN
                            </label>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="refreshCatalogBtn" onclick="refreshCostingCatalog(this)" title="Sync latest vehicle catalog, BBN & suppliers from Odoo without losing entered data">
                        <i class="bi bi-arrow-clockwise me-1"></i><span>Sync from Odoo</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addVehicleBtn">
                        <i class="bi bi-plus-circle me-1"></i>Add Vehicle Column (+)
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0 costing-table" id="costingGrid">
                        <thead>
                            <tr class="table-light" id="vehicleHeaderRow">
                                <th class="costing-label-col py-3">Vehicle Details</th>
                                {{-- Dynamically populated columns --}}
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Row: Pulau --}}
                            <tr id="rowPulau">
                                <td class="costing-label-col">
                                    PULAU : <span class="badge bg-light text-muted border py-0 px-1 ms-1 fw-normal" style="font-size: 0.65rem;" title="Auto-filled from Lokasi Pemakaian"><i class="bi bi-lock me-1"></i>Auto</span>
                                </td>
                            </tr>
                            {{-- Row: Provinsi --}}
                            <tr id="rowProvinsi">
                                <td class="costing-label-col">
                                    PROVINSI : <span class="badge bg-light text-muted border py-0 px-1 ms-1 fw-normal" style="font-size: 0.65rem;" title="Auto-filled from Lokasi Pemakaian"><i class="bi bi-lock me-1"></i>Auto</span>
                                </td>
                            </tr>
                            {{-- Row: Brand --}}
                            <tr id="rowBrand">
                                <td class="costing-label-col">Brand :</td>
                            </tr>
                            {{-- Row: Type Kendaraan --}}
                            <tr id="rowType">
                                <td class="costing-label-col">Type Kendaraan :</td>
                            </tr>
                            {{-- Row: NIK --}}
                            <tr id="rowNik">
                                <td class="costing-label-col">NIK :</td>
                            </tr>
                            {{-- Row: BBN --}}
                            <tr id="rowBbn">
                                <td class="costing-label-col">BBN :</td>
                            </tr>
                            {{-- Row: Pemakaian --}}
                            <tr id="rowPemakaian">
                                <td class="costing-label-col">Lokasi Pemakaian :</td>
                            </tr>
                            {{-- Row: Qty Unit --}}
                            <tr id="rowQty">
                                <td class="costing-label-col">Qty Unit :</td>
                            </tr>
                            {{-- Row: Harga OTR --}}
                            <tr id="rowOtr">
                                <td class="costing-label-col">Harga OTR :</td>
                            </tr>
                            {{-- Row: Diskon --}}
                            <tr id="rowDiskon">
                                <td class="costing-label-col">Diskon :</td>
                            </tr>
                            {{-- Row: Harga Nett (Formula) --}}
                            <tr id="rowNett" class="costing-calc-row">
                                <td class="costing-label-col text-success fw-bold">Harga Nett :</td>
                            </tr>
                            {{-- Row: Estimasi Kenaikan --}}
                            <tr id="rowEstimasi">
                                <td class="costing-label-col">Estimasi kenaikan harga :</td>
                            </tr>
                            {{-- Row: Harga Setelah Kenaikan (Formula) --}}
                            <tr id="rowAfterInc" class="costing-inc-row">
                                <td class="costing-label-col text-dark fw-bold text-nowrap">Harga setelah estimasi kenaikan :</td>
                            </tr>

                            {{-- Section: Accessories Header --}}
                            <tr class="table-light">
                                <td class="fw-bold text-primary py-2 px-3 border-top border-bottom bg-light" id="accHeaderCell" colspan="3">
                                    <div class="d-flex align-items-center justify-content-between">
                                        <span><i class="bi bi-wrench-adjustable me-1"></i>Tambahan (Accessories & Upgrades)</span>
                                        <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" onclick="addAccessoryRow(''); return false;">
                                            <i class="bi bi-plus me-1"></i>Add Row (+)
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            {{-- Dynamic Accessories Rows Container --}}
                            {{-- accessories rows will be appended here with id prefix accRow_ --}}

                            {{-- Row: Total Acc (Formula) --}}
                            <tr id="rowTotalAcc" class="table-secondary fw-bold">
                                <td class="costing-label-col">Total Acc :</td>
                            </tr>

                            {{-- Row: Harga Unit + Aksesoris (Grand Total Formula) --}}
                            <tr id="rowGrandTotal" class="costing-grand-row">
                                <td class="costing-label-col text-primary">Harga Unit + Aksesoris :</td>
                            </tr>

                            {{-- Row: Note Kendaraan (Per Column) --}}
                            <tr id="rowVehicleNote">
                                <td class="costing-label-col">Note :</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-light py-2 text-muted small d-flex justify-content-between align-items-center">
                <span><i class="bi bi-info-circle me-1"></i>Calculations update live automatically. You can add or remove vehicle columns and accessory rows dynamically.</span>
                <div class="d-flex gap-2">
                    <button type="submit" name="action" value="draft" class="btn btn-outline-primary btn-sm px-3">
                        <i class="bi bi-file-earmark me-1"></i>Save as Draft
                    </button>
                    <button type="submit" name="action" value="save" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-check-lg me-1"></i>Save Costing
                    </button>
                </div>
            </div>
        </div>
    </form>

    {{-- Datalists for brands, products, pulau, provinsi and pemakaian --}}
    <datalist id="globalBrandList">
        @foreach ($brands as $b)
            <option value="{{ $b }}"></option>
        @endforeach
    </datalist>
    <datalist id="pulauListDatalist">
        @foreach ($pulauList as $p)
            <option value="{{ $p }}"></option>
        @endforeach
    </datalist>
    <datalist id="provinsiListDatalist">
        @foreach ($provinsiList as $pr)
            <option value="{{ $pr }}"></option>
        @endforeach
    </datalist>
    <datalist id="pemakaianListDatalist">
        @foreach ($pemakaianList as $lok)
            <option value="{{ $lok->name }}">{{ $lok->provinsi }} · {{ $lok->pulau }}</option>
        @endforeach
    </datalist>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script>
        function onSupplierSelected(sel) {
            if (sel && sel.value) {
                const inp = document.getElementById('customerNameInput');
                if (inp) inp.value = sel.value;
            }
        }

        // State
        let vehicleCount = 0;
        let accessoryCount = 0;
        let bbnOptions = @json($bbnList);
        let pemakaianOptions = @json($pemakaianList);
        let odooBrands = @json($brands);
        let odooProducts = @json($products);
        let allRegions = {!! $regionsJson !!};

        // Seamless live refresh of Odoo vehicle catalog, BBN & suppliers without reloading or losing typed form data
        async function refreshCostingCatalog(btn) {
            if (!btn) return;
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Syncing Odoo...`;

            try {
                const response = await fetch('{{ route('costing.api.refresh', [], false) }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                if (!response.ok) {
                    throw new Error('Network error syncing catalog from Odoo');
                }

                const data = await response.json();
                if (data.success) {
                    // 1. Update vehicle brands & products
                    odooBrands = data.brands || [];
                    odooProducts = data.products || [];

                    const dl = document.getElementById('globalBrandList');
                    if (dl) {
                        dl.innerHTML = '';
                        odooBrands.forEach(b => {
                            const opt = document.createElement('option');
                            opt.value = b;
                            dl.appendChild(opt);
                        });
                    }

                    // 2. Update BBN Options & existing vehicle BBN dropdowns (preserve current selections)
                    if (data.bbn && data.bbn.length) {
                        bbnOptions = data.bbn;
                        document.querySelectorAll('tr#rowBbn select').forEach(sel => {
                            const curVal = sel.value;
                            let html = '<option value="">-- BBN (Samsat) --</option>';
                            let matched = false;
                            bbnOptions.forEach(b => {
                                const val = b.name || b.kode;
                                const text = (b.display_name && b.display_name !== b.name) ? b.display_name : (b.name || b.kode);
                                const isSel = (b.name === curVal || b.kode === curVal || b.display_name === curVal) ? 'selected' : '';
                                if (isSel) matched = true;
                                html += `<option value="${val}" data-pulau="${b.pulau || ''}" data-provinsi="${b.provinsi || ''}" ${isSel}>${text}</option>`;
                            });
                            if (curVal && !matched) {
                                html += `<option value="${curVal}" selected>${curVal}</option>`;
                            }
                            sel.innerHTML = html;
                        });
                    }

                    // 3. Update Supplier Dropdown (preserve current selection)
                    if (data.vendors && data.vendors.length) {
                        const supSel = document.getElementById('supplierSelect');
                        if (supSel) {
                            const curSup = supSel.value;
                            let supHtml = '<option value="">— Pilih supplier —</option>';
                            data.vendors.forEach(v => {
                                const optVal = v.name || '';
                                const optLabel = optVal + (v.city ? ' - ' + v.city : '');
                                const isSel = (optVal === curSup) ? 'selected' : '';
                                supHtml += `<option value="${optVal}" ${isSel}>${optLabel}</option>`;
                            });
                            supSel.innerHTML = supHtml;
                        }
                    }

                    // Success feedback
                    btn.className = 'btn btn-sm btn-success text-white';
                    btn.innerHTML = `<i class="bi bi-check-lg me-1"></i>Synced (${data.counts.brands} brands, ${data.counts.products} types, ${data.counts.bbn} BBN, ${data.counts.suppliers} suppliers)`;

                    setTimeout(() => {
                        btn.className = 'btn btn-sm btn-outline-secondary';
                        btn.innerHTML = originalHtml;
                        btn.disabled = false;
                    }, 3500);
                } else {
                    throw new Error(data.message || 'Sync failed');
                }
            } catch (err) {
                console.error('Error syncing Odoo catalog:', err);
                btn.className = 'btn btn-sm btn-outline-danger';
                btn.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i>Sync Failed`;
                setTimeout(() => {
                    btn.className = 'btn btn-sm btn-outline-secondary';
                    btn.innerHTML = originalHtml;
                    btn.disabled = false;
                }, 3000);
            }
        }

        function formatRupiah(num) {
            if (isNaN(num) || num === null || num === '') num = 0;
            return 'Rp ' + Math.round(num).toLocaleString('id-ID');
        }

        function getFirstVehicleIndex() {
            const firstTh = document.querySelector('#vehicleHeaderRow th.costing-header-col');
            if (!firstTh) return null;
            const match = firstTh.id.match(/^colHeader_(\d+)$/);
            return match ? parseInt(match[1]) : null;
        }

        function getAllVehicleIndices() {
            const indices = [];
            document.querySelectorAll('#vehicleHeaderRow th.costing-header-col').forEach(th => {
                const m = th.id.match(/^colHeader_(\d+)$/);
                if (m) indices.push(parseInt(m[1]));
            });
            return indices;
        }

        function syncBrandToAll() {
            const isChecked = document.getElementById('syncSameBrand')?.checked;
            if (!isChecked) return;
            const firstIdx = getFirstVehicleIndex();
            if (firstIdx === null) return;
            const firstVal = document.getElementById(`inputBrand_${firstIdx}`)?.value || '';

            getAllVehicleIndices().forEach(idx => {
                if (idx !== firstIdx) {
                    const input = document.getElementById(`inputBrand_${idx}`);
                    if (input) {
                        input.value = firstVal;
                    }
                }
            });
        }

        function syncTypeToAll() {
            const isChecked = document.getElementById('syncSameType')?.checked;
            if (!isChecked) return;
            const firstIdx = getFirstVehicleIndex();
            if (firstIdx === null) return;
            const firstTypeInp = document.getElementById(`inputType_${firstIdx}`);
            const firstProdIdInp = document.getElementById(`inputOdooProductId_${firstIdx}`);
            if (!firstTypeInp) return;

            const firstVal = firstTypeInp.value || '';
            const firstProdId = firstProdIdInp ? firstProdIdInp.value : '';
            const firstOtr = document.getElementById(`inputOtr_${firstIdx}`)?.value || '';
            const firstDiskon = document.getElementById(`inputDiskon_${firstIdx}`)?.value || '';

            getAllVehicleIndices().forEach(idx => {
                if (idx !== firstIdx) {
                    const inp = document.getElementById(`inputType_${idx}`);
                    const prodInp = document.getElementById(`inputOdooProductId_${idx}`);
                    if (inp) {
                        inp.value = firstVal;
                        autoResize(inp);
                    }
                    if (prodInp) {
                        prodInp.value = firstProdId;
                    }
                    const otrInp = document.getElementById(`inputOtr_${idx}`);
                    const discInp = document.getElementById(`inputDiskon_${idx}`);
                    if (firstOtr && otrInp && (!otrInp.value || Number(otrInp.value) === 0)) {
                        otrInp.value = firstOtr;
                        if (discInp) discInp.value = firstDiskon;
                        calculateColumn(idx);
                    }
                }
            });
        }

        function syncPemakaianToAll() {
            const isChecked = document.getElementById('syncSamePemakaian')?.checked;
            if (!isChecked) return;
            const firstIdx = getFirstVehicleIndex();
            if (firstIdx === null) return;
            const firstPemakaian = document.getElementById(`inputPemakaian_${firstIdx}`)?.value || '';
            const firstPulau = document.getElementById(`inputPulau_${firstIdx}`)?.value || '';
            const firstProvinsi = document.getElementById(`inputProvinsi_${firstIdx}`)?.value || '';

            getAllVehicleIndices().forEach(idx => {
                if (idx !== firstIdx) {
                    const pInpField = document.getElementById(`inputPemakaian_${idx}`);
                    if (pInpField) pInpField.value = firstPemakaian;
                    const pInp = document.getElementById(`inputPulau_${idx}`);
                    if (pInp) pInp.value = firstPulau;
                    const prInp = document.getElementById(`inputProvinsi_${idx}`);
                    if (prInp) prInp.value = firstProvinsi;
                }
            });
            updateProvinceQtySummary();
        }

        function syncBbnToAll() {
            const isChecked = document.getElementById('syncSameBbn')?.checked;
            if (!isChecked) return;
            const firstIdx = getFirstVehicleIndex();
            if (firstIdx === null) return;
            const firstSelect = document.querySelector(`#cellBbn_${firstIdx} select`);
            if (!firstSelect) return;
            const firstVal = firstSelect.value || '';

            getAllVehicleIndices().forEach(idx => {
                if (idx !== firstIdx) {
                    const sel = document.querySelector(`#cellBbn_${idx} select`);
                    if (sel) sel.value = firstVal;
                }
            });
        }

        function lookupRegion(areaName) {
            if (!areaName || !allRegions || !allRegions.length) return null;
            const clean = areaName.trim().toLowerCase();
            let found = allRegions.find(r => r.area.toLowerCase() === clean);
            if (found) return found;
            found = allRegions.find(r => clean.includes(r.area.toLowerCase()) || r.area.toLowerCase().includes(clean));
            return found || null;
        }

        function onBbnChanged(vIndex) {
            const firstIdx = getFirstVehicleIndex();
            if (vIndex === firstIdx && document.getElementById('syncSameBbn')?.checked) {
                syncBbnToAll();
            }
        }

        function onPemakaianChanged(vIndex) {
            const firstIdx = getFirstVehicleIndex();
            const pemInp = document.getElementById(`inputPemakaian_${vIndex}`);
            const val = pemInp ? pemInp.value : '';

            const pInp = document.getElementById(`inputPulau_${vIndex}`);
            const prInp = document.getElementById(`inputProvinsi_${vIndex}`);

            if (val) {
                const opt = pemInp.options ? pemInp.options[pemInp.selectedIndex] : null;
                const optPulau = opt ? opt.getAttribute('data-pulau') : null;
                const optProv = opt ? opt.getAttribute('data-provinsi') : null;

                if (optPulau && optProv) {
                    if (pInp) pInp.value = optPulau;
                    if (prInp) prInp.value = optProv;
                } else {
                    const match = lookupRegion(val);
                    if (match) {
                        if (pInp) pInp.value = match.pulau || '';
                        if (prInp) prInp.value = match.provinsi || '';
                    }
                }
            } else {
                if (pInp) pInp.value = '';
                if (prInp) prInp.value = '';
            }

            if (vIndex === firstIdx && document.getElementById('syncSamePemakaian')?.checked) {
                syncPemakaianToAll();
            } else {
                updateProvinceQtySummary();
            }
        }

        function onQtyChanged(vIndex) {
            updateProvinceQtySummary();
        }

        function updateProvinceQtySummary() {
            const summaryContainer = document.getElementById('provinceQtyList');
            const badgeGrandTotal = document.getElementById('badgeGrandTotalQty');
            if (!summaryContainer || !badgeGrandTotal) return;

            const indices = getAllVehicleIndices();
            const provMap = {};
            let grandTotalQty = 0;

            indices.forEach(idx => {
                const qtyInp = document.getElementById(`inputQty_${idx}`);
                const qty = qtyInp ? (parseInt(qtyInp.value, 10) || 1) : 1;

                const provInp = document.getElementById(`inputProvinsi_${idx}`);
                let prov = provInp ? provInp.value.trim().toUpperCase() : '';

                const pemInp = document.getElementById(`inputPemakaian_${idx}`);
                let pem = pemInp ? pemInp.value.trim() : '';

                if (!prov && pem) {
                    const match = lookupRegion(pem);
                    if (match && match.provinsi) {
                        prov = match.provinsi.trim().toUpperCase();
                    }
                }
                if (!prov) prov = 'UNSPECIFIED';

                if (!provMap[prov]) {
                    provMap[prov] = { totalQty: 0, locations: {} };
                }
                provMap[prov].totalQty += qty;
                grandTotalQty += qty;

                const locKey = pem || 'Standard';
                provMap[prov].locations[locKey] = (provMap[prov].locations[locKey] || 0) + qty;
            });

            badgeGrandTotal.textContent = `Total: ${Number(grandTotalQty).toLocaleString('id-ID')} Unit`;

            const provKeys = Object.keys(provMap).sort();
            const badgeCount = document.getElementById('badgeProvCount');
            if (badgeCount) {
                if (provKeys.length > 0 && grandTotalQty > 0) {
                    badgeCount.textContent = `${provKeys.length} Provinsi`;
                    badgeCount.style.display = 'inline-block';
                } else {
                    badgeCount.style.display = 'none';
                }
            }

            if (provKeys.length === 0 || grandTotalQty === 0) {
                summaryContainer.innerHTML = '<span class="text-muted small fst-italic" style="font-size: 0.75rem;">Belum ada unit kendaraan ditambahkan.</span>';
                return;
            }

            // Compact scaling when there are many provinces (> 8)
            const isMany = provKeys.length > 8;
            if (isMany) {
                summaryContainer.style.gridTemplateColumns = 'repeat(auto-fill, minmax(160px, 1fr))';
                summaryContainer.style.gap = '5px';
                summaryContainer.style.maxHeight = '180px';
            } else {
                summaryContainer.style.gridTemplateColumns = 'repeat(auto-fill, minmax(200px, 1fr))';
                summaryContainer.style.gap = '8px';
                summaryContainer.style.maxHeight = '140px';
            }

            let html = '';
            provKeys.forEach(p => {
                const item = provMap[p];
                const cardPad = isMany ? 'py-1 px-2' : 'p-2';
                const provFont = isMany ? '0.72rem' : '0.78rem';
                const badgeFont = isMany ? '0.69rem' : '0.75rem';
                const badgePad = isMany ? 'padding: 2px 6px;' : '';

                html += `
                    <div class="${cardPad} rounded border bg-white shadow-sm d-flex align-items-center justify-content-between gap-1" title="${p}: ${Number(item.totalQty).toLocaleString('id-ID')} Unit">
                        <span class="fw-bold text-dark text-truncate" style="font-size: ${provFont}; line-height: 1.25;">${p}</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-bold text-nowrap ms-auto" style="font-size: ${badgeFont}; ${badgePad}">${Number(item.totalQty).toLocaleString('id-ID')} Unit</span>
                    </div>
                `;
            });
            summaryContainer.innerHTML = html;
        }

        // Add Vehicle Column
        function addVehicleColumn(data = {}) {
            const vIndex = vehicleCount;
            vehicleCount++;

            // If sync checkmarks are active and this is not the first column, auto-populate from Vehicle #1
            const firstIdx = getFirstVehicleIndex();
            let pulau = data.pulau || '';
            let provinsi = data.provinsi || '';
            let brand = data.brand || '';
            let vType = data.vehicle_type || '';
            let odooProdId = data.odoo_product_id || '';
            let nik = data.nik || '';
            let bbn = data.bbn || '';
            let pemakaian = data.pemakaian || '';
            let note = data.note || '';

            if (firstIdx !== null && vIndex !== firstIdx) {
                if (!brand && document.getElementById('syncSameBrand')?.checked) {
                    brand = document.getElementById(`inputBrand_${firstIdx}`)?.value || '';
                }
                if (!vType && document.getElementById('syncSameType')?.checked) {
                    vType = document.getElementById(`inputType_${firstIdx}`)?.value || '';
                    odooProdId = document.getElementById(`inputOdooProductId_${firstIdx}`)?.value || '';
                }
                if (!pemakaian && document.getElementById('syncSamePemakaian')?.checked) {
                    pemakaian = document.getElementById(`inputPemakaian_${firstIdx}`)?.value || '';
                    if (!pulau) pulau = document.getElementById(`inputPulau_${firstIdx}`)?.value || '';
                    if (!provinsi) provinsi = document.getElementById(`inputProvinsi_${firstIdx}`)?.value || '';
                }
                if (!bbn && document.getElementById('syncSameBbn')?.checked) {
                    const firstBbnSel = document.querySelector(`#cellBbn_${firstIdx} select`);
                    if (firstBbnSel) bbn = firstBbnSel.value || '';
                }
            }

            let otr = (data.harga_otr !== undefined && data.harga_otr !== null && data.harga_otr !== '') ? data.harga_otr : '';
            let diskon = (data.diskon !== undefined && data.diskon !== null && data.diskon !== '') ? data.diskon : '';
            const estimasi = (data.estimasi_kenaikan !== undefined && data.estimasi_kenaikan !== null && data.estimasi_kenaikan !== '') ? data.estimasi_kenaikan : '';
            const qty = (data.qty !== undefined && data.qty !== null && data.qty !== '') ? data.qty : 1;

            // Auto-fill OTR & Diskon from master vehicle catalog if type is specified and price is not set
            if ((!otr || Number(otr) === 0) && vType && Array.isArray(odooProducts)) {
                const matched = odooProducts.find(p => (p.name || '').trim().toLowerCase() === vType.trim().toLowerCase());
                if (matched && Number(matched.harga_otr || 0) > 0) {
                    otr = Number(matched.harga_otr);
                    if (!diskon && (Number(matched.diskon || 0) > 0 || Number(matched.harga_otr) > 0)) {
                        diskon = Number(matched.diskon || 0);
                    }
                }
            }

            // 1. Header Cell
            const th = document.createElement('th');
            th.className = 'costing-header-col text-center py-2';
            th.id = `colHeader_${vIndex}`;
            th.innerHTML = `
                <div class="d-flex align-items-center justify-content-between bg-white p-2 rounded border shadow-sm">
                    <span class="fw-bold text-primary small vehicle-col-title"><i class="bi bi-car-front me-1"></i>Vehicle #${vIndex + 1}</span>
                    <button type="button" class="btn btn-xs btn-outline-danger py-0 px-2 remove-col-btn" title="Remove Vehicle (-)" onclick="removeVehicleColumn(${vIndex})">
                        <i class="bi bi-dash-lg"></i>
                    </button>
                </div>
            `;
            document.getElementById('vehicleHeaderRow').appendChild(th);

            // 1a. Pulau Cell (Locked & driven automatically by Lokasi Pemakaian)
            const tdPulau = document.createElement('td');
            tdPulau.id = `cellPulau_${vIndex}`;
            tdPulau.innerHTML = `
                <input type="text" name="vehicles[${vIndex}][pulau]" id="inputPulau_${vIndex}"
                    class="form-control form-control-sm text-uppercase fw-semibold bg-light" placeholder="PULAU (Auto)..." value="${pulau}" readonly tabindex="-1" style="cursor: not-allowed;" title="Auto-filled from Lokasi Pemakaian">
            `;
            document.getElementById('rowPulau').appendChild(tdPulau);

            // 1b. Provinsi Cell (Locked & driven automatically by Lokasi Pemakaian)
            const tdProvinsi = document.createElement('td');
            tdProvinsi.id = `cellProvinsi_${vIndex}`;
            tdProvinsi.innerHTML = `
                <input type="text" name="vehicles[${vIndex}][provinsi]" id="inputProvinsi_${vIndex}"
                    class="form-control form-control-sm text-uppercase fw-semibold bg-light" placeholder="PROVINSI (Auto)..." value="${provinsi}" readonly tabindex="-1" style="cursor: not-allowed;" title="Auto-filled from Lokasi Pemakaian">
            `;
            document.getElementById('rowProvinsi').appendChild(tdProvinsi);

            // 2. Brand Cell
            const tdBrand = document.createElement('td');
            tdBrand.id = `cellBrand_${vIndex}`;
            tdBrand.innerHTML = `
                <input type="text" name="vehicles[${vIndex}][brand]" id="inputBrand_${vIndex}" list="globalBrandList" class="form-control form-control-sm"
                    placeholder="Brand..." value="${brand}" oninput="onBrandChanged(${vIndex})">
            `;
            document.getElementById('rowBrand').appendChild(tdBrand);

            // 3. Type Kendaraan Cell (Linked to Odoo products with auto-expanding downward multi-line support)
            const tdType = document.createElement('td');
            tdType.id = `cellType_${vIndex}`;
            tdType.innerHTML = `
                <div class="position-relative w-100">
                    <textarea name="vehicles[${vIndex}][vehicle_type]" id="inputType_${vIndex}"
                        class="form-control form-control-sm auto-expand" placeholder="Type kendaraan..."
                        rows="1" autocomplete="off"
                        oninput="handleTypeInput(${vIndex})"
                        onfocus="showTypeSuggestions(${vIndex})"
                        onblur="handleTypeBlur(${vIndex})"
                        onkeydown="handleTypeKeyDown(event, ${vIndex})">${vType}</textarea>
                    <input type="hidden" name="vehicles[${vIndex}][odoo_product_id]" id="inputOdooProductId_${vIndex}" value="${odooProdId}">
                    <div id="typeSuggestions_${vIndex}" class="type-suggestions-dropdown shadow rounded border bg-white" style="display: none;"></div>
                </div>
            `;
            document.getElementById('rowType').appendChild(tdType);

            // 3b. NIK Cell
            const tdNik = document.createElement('td');
            tdNik.id = `cellNik_${vIndex}`;
            tdNik.innerHTML = `
                <input type="text" name="vehicles[${vIndex}][nik]" id="inputNik_${vIndex}"
                    class="form-control form-control-sm text-uppercase" placeholder="NIK..." value="${nik}" maxlength="50" autocomplete="off">
            `;
            document.getElementById('rowNik').appendChild(tdNik);

            // 4. BBN Cell (Tax / Samsat only - decoupled from Pulau/Provinsi)
            const tdBbn = document.createElement('td');
            tdBbn.id = `cellBbn_${vIndex}`;
            let bbnOptsHtml = `<option value="">-- BBN (Samsat) --</option>`;
            let matchedBbn = false;
            bbnOptions.forEach(b => {
                const val = b.name || b.kode;
                const text = (b.display_name && b.display_name !== b.name) ? b.display_name : (b.name || b.kode);
                const isSel = (
                    b.name === bbn ||
                    b.kode === bbn ||
                    b.display_name === bbn ||
                    (bbn === 'Jakarta' && b.name === 'DKI Jakarta') ||
                    (bbn === 'Jabodetabek' && b.name === 'DKI Jakarta') ||
                    (bbn === 'Semarang' && b.name === 'Jawa Tengah') ||
                    (bbn === 'MAKASSAR' && b.name === 'Sulawesi Selatan') ||
                    (bbn === 'Makassar' && b.name === 'Sulawesi Selatan')
                ) ? 'selected' : '';
                if (isSel) matchedBbn = true;
                bbnOptsHtml += `<option value="${val}" ${isSel}>${text}</option>`;
            });
            if (bbn && !matchedBbn) {
                bbnOptsHtml += `<option value="${bbn}" selected>${bbn}</option>`;
            }
            tdBbn.innerHTML = `
                <select name="vehicles[${vIndex}][bbn]" class="form-select form-select-sm" onchange="onBbnChanged(${vIndex})">
                    ${bbnOptsHtml}
                </select>
            `;
            document.getElementById('rowBbn').appendChild(tdBbn);

            // 5. Lokasi Pemakaian Cell (Selection dropdown just like BBN)
            const tdPemakaian = document.createElement('td');
            tdPemakaian.id = `cellPemakaian_${vIndex}`;
            let pemakaianOptsHtml = `<option value="">-- Lokasi Pemakaian --</option>`;
            let matchedPem = false;

            const cleanVal = pemakaian ? pemakaian.toLowerCase().replace(/^(kota|kabupaten|kab\.)\s+/i, '').trim() : '';

            // Group pemakaian options by Provinsi (Pulau)
            const groupedPem = {};
            pemakaianOptions.forEach(p => {
                const groupKey = p.provinsi ? (p.pulau ? `${p.provinsi} (${p.pulau})` : p.provinsi) : 'Lainnya';
                if (!groupedPem[groupKey]) groupedPem[groupKey] = [];
                groupedPem[groupKey].push(p);
            });

            for (const [groupLabel, items] of Object.entries(groupedPem)) {
                pemakaianOptsHtml += `<optgroup label="${groupLabel}">`;
                items.forEach(p => {
                    const cleanName = p.name ? p.name.toLowerCase().replace(/^(kota|kabupaten|kab\.)\s+/i, '').trim() : '';
                    const isSel = (
                        p.name === pemakaian ||
                        (pemakaian && p.name.toLowerCase() === pemakaian.toLowerCase()) ||
                        (cleanVal && cleanName && cleanVal === cleanName)
                    ) ? 'selected' : '';
                    if (isSel) matchedPem = true;
                    pemakaianOptsHtml += `<option value="${p.name}" data-pulau="${p.pulau || ''}" data-provinsi="${p.provinsi || ''}" ${isSel}>${p.name}</option>`;
                });
                pemakaianOptsHtml += `</optgroup>`;
            }

            if (pemakaian && !matchedPem) {
                pemakaianOptsHtml += `<option value="${pemakaian}" selected>${pemakaian}</option>`;
            }

            tdPemakaian.innerHTML = `
                <select name="vehicles[${vIndex}][pemakaian]" id="inputPemakaian_${vIndex}"
                    class="form-select form-select-sm" onchange="onPemakaianChanged(${vIndex})">
                    ${pemakaianOptsHtml}
                </select>
            `;
            document.getElementById('rowPemakaian').appendChild(tdPemakaian);

            // 5b. Qty Unit Cell
            const tdQty = document.createElement('td');
            tdQty.id = `cellQty_${vIndex}`;
            tdQty.innerHTML = `
                <input type="number" min="1" step="1" name="vehicles[${vIndex}][qty]" id="inputQty_${vIndex}"
                    class="form-control form-control-sm text-center num-input fw-semibold" value="${qty}" placeholder="1" title="Quantity Unit"
                    oninput="onQtyChanged(${vIndex})" onchange="onQtyChanged(${vIndex})">
            `;
            document.getElementById('rowQty').appendChild(tdQty);

            autoResize(tdType.querySelector('textarea'));

            // 6. OTR Cell
            const tdOtr = document.createElement('td');
            tdOtr.id = `cellOtr_${vIndex}`;
            tdOtr.innerHTML = `
                <input type="number" step="any" name="vehicles[${vIndex}][harga_otr]" class="form-control form-control-sm text-end num-input"
                    id="inputOtr_${vIndex}" value="${otr}" placeholder="0" oninput="calculateColumn(${vIndex})" title="${otr ? formatRupiah(otr) : ''}">
            `;
            document.getElementById('rowOtr').appendChild(tdOtr);

            // 7. Diskon Cell
            const tdDiskon = document.createElement('td');
            tdDiskon.id = `cellDiskon_${vIndex}`;
            tdDiskon.innerHTML = `
                <input type="number" step="any" name="vehicles[${vIndex}][diskon]" class="form-control form-control-sm text-end num-input"
                    id="inputDiskon_${vIndex}" value="${diskon}" placeholder="0" oninput="calculateColumn(${vIndex})" title="${diskon ? formatRupiah(diskon) : ''}">
            `;
            document.getElementById('rowDiskon').appendChild(tdDiskon);

            // 8. Nett Cell (Calculated)
            const tdNett = document.createElement('td');
            tdNett.id = `cellNett_${vIndex}`;
            tdNett.className = 'fw-bold text-success';
            tdNett.innerHTML = `<div class="text-end small" id="valNett_${vIndex}">Rp 0</div>`;
            document.getElementById('rowNett').appendChild(tdNett);

            // 9. Estimasi Kenaikan Cell
            const tdEstimasi = document.createElement('td');
            tdEstimasi.id = `cellEstimasi_${vIndex}`;
            tdEstimasi.innerHTML = `
                <input type="number" step="any" name="vehicles[${vIndex}][estimasi_kenaikan]" class="form-control form-control-sm text-end num-input"
                    id="inputEstimasi_${vIndex}" value="${estimasi}" placeholder="0" oninput="calculateColumn(${vIndex})" title="${estimasi ? formatRupiah(estimasi) : ''}">
            `;
            document.getElementById('rowEstimasi').appendChild(tdEstimasi);

            // 10. Harga Setelah Kenaikan Cell (Calculated)
            const tdAfterInc = document.createElement('td');
            tdAfterInc.id = `cellAfterInc_${vIndex}`;
            tdAfterInc.className = 'fw-bold';
            tdAfterInc.innerHTML = `<div class="text-end small" id="valAfterInc_${vIndex}">Rp 0</div>`;
            document.getElementById('rowAfterInc').appendChild(tdAfterInc);

            // 11. Add cells for each existing accessory row
            document.querySelectorAll('tr[id^="accRow_"]').forEach(accRow => {
                const aIdx = accRow.getAttribute('data-acc-index');
                const tdAcc = document.createElement('td');
                tdAcc.id = `cellAcc_${aIdx}_${vIndex}`;
                const defAmt = accRow.getAttribute('data-default-amount') || '';
                tdAcc.innerHTML = `
                    <input type="number" step="any" name="accessories[${aIdx}][amounts][${vIndex}]" class="form-control form-control-sm text-end num-input"
                        id="inputAcc_${aIdx}_${vIndex}" value="${defAmt}" placeholder="0" oninput="calculateColumn(${vIndex})" title="${defAmt ? formatRupiah(defAmt) : ''}">
                `;
                accRow.appendChild(tdAcc);
            });

            // 12. Total Acc Cell (Calculated)
            const tdTotalAcc = document.createElement('td');
            tdTotalAcc.id = `cellTotalAcc_${vIndex}`;
            tdTotalAcc.className = 'fw-bold';
            tdTotalAcc.innerHTML = `<div class="text-end small" id="valTotalAcc_${vIndex}">Rp 0</div>`;
            document.getElementById('rowTotalAcc').appendChild(tdTotalAcc);

            // 13. Grand Total Cell (Calculated)
            const tdGrand = document.createElement('td');
            tdGrand.id = `cellGrand_${vIndex}`;
            tdGrand.className = 'fw-bold text-primary';
            tdGrand.innerHTML = `<div class="text-end small" id="valGrand_${vIndex}">Rp 0</div>`;
            document.getElementById('rowGrandTotal').appendChild(tdGrand);

            // 14. Note Cell (Per column at bottom)
            const tdNote = document.createElement('td');
            tdNote.id = `cellNote_${vIndex}`;
            tdNote.innerHTML = `
                <textarea name="vehicles[${vIndex}][note]" id="inputNote_${vIndex}"
                    class="form-control form-control-sm auto-expand" placeholder="Vehicle notes / remarks..."
                    rows="2" oninput="autoResize(this)">${note}</textarea>
            `;
            document.getElementById('rowVehicleNote').appendChild(tdNote);
            autoResize(tdNote.querySelector('textarea'));

            updateRemoveColButtonsState();
            renumberVehicleColumns();
            updateAccHeaderColspan();
            calculateColumn(vIndex);
            updateProvinceQtySummary();
        }

        // Auto-resize textarea to expand height downward when text wraps
        function autoResize(el) {
            if (!el) return;
            el.style.height = 'auto';
            const newHeight = Math.max(29, el.scrollHeight);
            el.style.height = newHeight + 'px';
        }

        let activeTypeIndex = {};

        function getFilteredProducts(vIndex, query = '') {
            const brandInput = document.getElementById(`inputBrand_${vIndex}`);
            const selectedBrand = brandInput ? brandInput.value.trim().toLowerCase() : '';
            const q = (query || '').trim().toLowerCase();

            return odooProducts.filter(p => {
                const pBrand = (Array.isArray(p.vehicle_brand_id) && p.vehicle_brand_id[1]) ? p.vehicle_brand_id[1].toLowerCase() : '';
                const pName = (p.name || '').toLowerCase();
                const pDisp = (p.display_name || '').toLowerCase();

                if (selectedBrand && !pBrand.includes(selectedBrand)) {
                    return false;
                }
                if (q && !pName.includes(q) && !pDisp.includes(q)) {
                    return false;
                }
                return true;
            }).slice(0, 30);
        }

        function showTypeSuggestions(vIndex) {
            const textarea = document.getElementById(`inputType_${vIndex}`);
            const dropdown = document.getElementById(`typeSuggestions_${vIndex}`);
            if (!textarea || !dropdown) return;

            const matches = getFilteredProducts(vIndex, textarea.value);
            dropdown.innerHTML = '';

            if (matches.length === 0) {
                dropdown.style.display = 'none';
                return;
            }

            activeTypeIndex[vIndex] = -1;

            matches.forEach((p, idx) => {
                const item = document.createElement('div');
                item.className = 'type-suggestion-item';
                item.dataset.index = idx;

                const pBrand = (Array.isArray(p.vehicle_brand_id) && p.vehicle_brand_id[1]) ? p.vehicle_brand_id[1] : '';

                if (pBrand) {
                    const brandDiv = document.createElement('div');
                    brandDiv.className = 'item-brand';
                    brandDiv.textContent = pBrand;
                    item.appendChild(brandDiv);
                }

                const nameDiv = document.createElement('div');
                nameDiv.className = 'item-name';
                nameDiv.textContent = p.name || p.display_name || '';
                item.appendChild(nameDiv);

                item.addEventListener('mousedown', function(e) {
                    e.preventDefault();
                    selectTypeSuggestion(vIndex, p);
                });

                dropdown.appendChild(item);
            });

            dropdown.style.display = 'block';
        }

        function handleTypeInput(vIndex) {
            const textarea = document.getElementById(`inputType_${vIndex}`);
            if (textarea) {
                autoResize(textarea);
            }
            showTypeSuggestions(vIndex);
            const firstIdx = getFirstVehicleIndex();
            if (vIndex === firstIdx && document.getElementById('syncSameType')?.checked) {
                syncTypeToAll();
            }
        }

        function selectTypeSuggestion(vIndex, product) {
            const textarea = document.getElementById(`inputType_${vIndex}`);
            const hiddenId = document.getElementById(`inputOdooProductId_${vIndex}`);
            const brandInput = document.getElementById(`inputBrand_${vIndex}`);
            const dropdown = document.getElementById(`typeSuggestions_${vIndex}`);

            if (textarea) {
                textarea.value = product.name || product.display_name || '';
                autoResize(textarea);
            }
            if (hiddenId) {
                hiddenId.value = product.id || '';
            }
            if (brandInput && !brandInput.value.trim()) {
                const pBrand = (Array.isArray(product.vehicle_brand_id) && product.vehicle_brand_id[1]) ? product.vehicle_brand_id[1] : '';
                if (pBrand) {
                    brandInput.value = pBrand.split(' - ')[0] || pBrand;
                }
            }

            // Auto-populate Harga OTR and Diskon from Master Data
            const otrInput = document.getElementById(`inputOtr_${vIndex}`);
            const diskonInput = document.getElementById(`inputDiskon_${vIndex}`);
            const masterOtr = Number(product.harga_otr || 0);
            const masterDisc = Number(product.diskon || 0);

            if (otrInput && masterOtr > 0) {
                otrInput.value = masterOtr;
            }
            if (diskonInput && (masterDisc > 0 || masterOtr > 0)) {
                diskonInput.value = masterDisc;
            }
            calculateColumn(vIndex);

            if (dropdown) {
                dropdown.style.display = 'none';
            }

            const firstIdx = getFirstVehicleIndex();
            if (vIndex === firstIdx) {
                if (document.getElementById('syncSameBrand')?.checked && brandInput && brandInput.value) {
                    syncBrandToAll();
                }
                if (document.getElementById('syncSameType')?.checked) {
                    syncTypeToAll();
                }
            }
        }

        function handleTypeBlur(vIndex) {
            setTimeout(() => {
                const dropdown = document.getElementById(`typeSuggestions_${vIndex}`);
                if (dropdown) dropdown.style.display = 'none';

                const textarea = document.getElementById(`inputType_${vIndex}`);
                const otrInput = document.getElementById(`inputOtr_${vIndex}`);
                const diskonInput = document.getElementById(`inputDiskon_${vIndex}`);

                if (textarea && textarea.value.trim() && otrInput && (!otrInput.value || Number(otrInput.value) === 0)) {
                    const typed = textarea.value.trim().toLowerCase();
                    const matched = odooProducts.find(p => (p.name || '').trim().toLowerCase() === typed || (p.display_name || '').trim().toLowerCase() === typed);
                    if (matched && Number(matched.harga_otr || 0) > 0) {
                        otrInput.value = Number(matched.harga_otr);
                        if (diskonInput && (Number(matched.diskon || 0) > 0 || Number(matched.harga_otr) > 0)) {
                            diskonInput.value = Number(matched.diskon || 0);
                        }
                        calculateColumn(vIndex);
                    }
                }
            }, 250);
        }

        function handleTypeKeyDown(e, vIndex) {
            const dropdown = document.getElementById(`typeSuggestions_${vIndex}`);
            if (!dropdown || dropdown.style.display === 'none') {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    e.target.blur();
                }
                return;
            }

            const items = dropdown.querySelectorAll('.type-suggestion-item');
            if (!items.length) return;

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                let cur = activeTypeIndex[vIndex] ?? -1;
                cur = (cur + 1) % items.length;
                activeTypeIndex[vIndex] = cur;
                highlightSuggestion(items, cur);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                let cur = activeTypeIndex[vIndex] ?? -1;
                cur = (cur - 1 + items.length) % items.length;
                activeTypeIndex[vIndex] = cur;
                highlightSuggestion(items, cur);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                const cur = activeTypeIndex[vIndex] ?? -1;
                if (cur >= 0 && items[cur]) {
                    items[cur].dispatchEvent(new MouseEvent('mousedown', { bubbles: true, cancelable: true }));
                } else {
                    dropdown.style.display = 'none';
                }
            } else if (e.key === 'Escape') {
                dropdown.style.display = 'none';
            }
        }

        function highlightSuggestion(items, index) {
            items.forEach((it, i) => {
                if (i === index) {
                    it.classList.add('active');
                    it.scrollIntoView({ block: 'nearest' });
                } else {
                    it.classList.remove('active');
                }
            });
        }

        function onBrandChanged(vIndex) {
            const dropdown = document.getElementById(`typeSuggestions_${vIndex}`);
            if (dropdown && dropdown.style.display !== 'none') {
                showTypeSuggestions(vIndex);
            }
            const firstIdx = getFirstVehicleIndex();
            if (vIndex === firstIdx && document.getElementById('syncSameBrand')?.checked) {
                syncBrandToAll();
            }
        }

        // Remove Vehicle Column
        function removeVehicleColumn(vIndex) {
            const activeCols = document.querySelectorAll('th[id^="colHeader_"]');
            if (activeCols.length <= 1) {
                alert('A costing sheet requires at least one vehicle column.');
                return;
            }

            if (!confirm(`Are you sure you want to remove this vehicle column?`)) {
                return;
            }

            const idsToRemove = [
                `colHeader_${vIndex}`,
                `cellPulau_${vIndex}`,
                `cellProvinsi_${vIndex}`,
                `cellBrand_${vIndex}`,
                `cellType_${vIndex}`,
                `cellNik_${vIndex}`,
                `cellBbn_${vIndex}`,
                `cellPemakaian_${vIndex}`,
                `cellQty_${vIndex}`,
                `cellOtr_${vIndex}`,
                `cellDiskon_${vIndex}`,
                `cellNett_${vIndex}`,
                `cellEstimasi_${vIndex}`,
                `cellAfterInc_${vIndex}`,
                `cellTotalAcc_${vIndex}`,
                `cellGrand_${vIndex}`,
                `cellNote_${vIndex}`
            ];

            idsToRemove.forEach(id => {
                const el = document.getElementById(id);
                if (el) el.remove();
            });

            document.querySelectorAll(`td[id^="cellAcc_"][id$="_${vIndex}"]`).forEach(el => el.remove());

            updateRemoveColButtonsState();
            renumberVehicleColumns();
            updateAccHeaderColspan();
            updateProvinceQtySummary();
        }

        function updateAccHeaderColspan() {
            const accHdr = document.getElementById('accHeaderCell');
            const headerRow = document.getElementById('vehicleHeaderRow');
            if (!accHdr || !headerRow) return;

            const totalCols = headerRow.querySelectorAll('th').length;
            accHdr.colSpan = totalCols;
            accHdr.setAttribute('colspan', totalCols);

            // Force Chromium/Blink table layout engine to recalculate column span across all columns
            accHdr.style.display = 'none';
            void accHdr.offsetHeight;
            accHdr.style.display = '';
        }

        function renumberVehicleColumns() {
            const activeHeaders = document.querySelectorAll('th[id^="colHeader_"]');
            activeHeaders.forEach((th, idx) => {
                const titleSpan = th.querySelector('.vehicle-col-title');
                if (titleSpan) {
                    titleSpan.innerHTML = `<i class="bi bi-car-front me-1"></i>Vehicle #${idx + 1}`;
                }
            });
        }

        function updateRemoveColButtonsState() {
            const btns = document.querySelectorAll('.remove-col-btn');
            btns.forEach(btn => {
                btn.disabled = btns.length <= 1;
            });
        }

        // Add Accessory Row
        function addAccessoryRow(name = '', defaultAmount = '') {
            const aIndex = accessoryCount;
            accessoryCount++;

            const tr = document.createElement('tr');
            tr.id = `accRow_${aIndex}`;
            tr.setAttribute('data-acc-index', aIndex);
            tr.setAttribute('data-default-amount', defaultAmount);

            const tdLabel = document.createElement('td');
            tdLabel.className = 'costing-label-col';
            tdLabel.innerHTML = `
                <div class="d-flex align-items-start gap-1">
                    <button type="button" class="btn btn-xs btn-outline-danger p-0 px-1 mt-1" title="Remove Accessory Row (-)" onclick="removeAccessoryRow(${aIndex})">
                        <i class="bi bi-dash"></i>
                    </button>
                    <textarea name="accessories[${aIndex}][name]" id="inputAccName_${aIndex}"
                        class="form-control form-control-sm auto-expand py-1 fw-semibold"
                        placeholder="Accessory / Upgrade name..." rows="1" style="font-size:0.8rem"
                        oninput="autoResize(this)"
                        onkeydown="if(event.key==='Enter' && !event.shiftKey){ event.preventDefault(); this.blur(); }">${name}</textarea>
                </div>
            `;
            tr.appendChild(tdLabel);
            autoResize(tdLabel.querySelector('textarea'));

            document.querySelectorAll('th[id^="colHeader_"]').forEach(col => {
                const vIndex = col.id.replace('colHeader_', '');
                const tdAcc = document.createElement('td');
                tdAcc.id = `cellAcc_${aIndex}_${vIndex}`;
                tdAcc.innerHTML = `
                    <input type="number" step="any" name="accessories[${aIndex}][amounts][${vIndex}]" class="form-control form-control-sm text-end num-input"
                        id="inputAcc_${aIndex}_${vIndex}" value="${defaultAmount}" placeholder="0" oninput="calculateColumn(${vIndex})" title="${defaultAmount ? formatRupiah(defaultAmount) : ''}">
                `;
                tr.appendChild(tdAcc);
            });

            const rowTotalAcc = document.getElementById('rowTotalAcc');
            rowTotalAcc.parentNode.insertBefore(tr, rowTotalAcc);

            document.querySelectorAll('th[id^="colHeader_"]').forEach(col => {
                const vIndex = col.id.replace('colHeader_', '');
                calculateColumn(vIndex);
            });

            updateAccHeaderColspan();
        }

        function removeAccessoryRow(aIndex) {
            const tr = document.getElementById(`accRow_${aIndex}`);
            if (tr) {
                tr.remove();
                document.querySelectorAll('th[id^="colHeader_"]').forEach(col => {
                    const vIndex = col.id.replace('colHeader_', '');
                    calculateColumn(vIndex);
                });
            }
        }

        // Real-time calculation per column
        function calculateColumn(vIndex) {
            const otrInput = document.getElementById(`inputOtr_${vIndex}`);
            const diskonInput = document.getElementById(`inputDiskon_${vIndex}`);
            const estimasiInput = document.getElementById(`inputEstimasi_${vIndex}`);

            if (!otrInput) return;

            const otr = parseFloat(otrInput.value) || 0;
            const diskon = parseFloat(diskonInput ? diskonInput.value : 0) || 0;
            const estimasi = parseFloat(estimasiInput ? estimasiInput.value : 0) || 0;

            if (otrInput) otrInput.title = otr ? formatRupiah(otr) : '';
            if (diskonInput) diskonInput.title = diskon ? formatRupiah(diskon) : '';
            if (estimasiInput) estimasiInput.title = estimasi ? formatRupiah(estimasi) : '';

            // 1. Nett = OTR - Diskon
            const nett = Math.max(0, otr - diskon);
            const valNett = document.getElementById(`valNett_${vIndex}`);
            if (valNett) valNett.innerText = formatRupiah(nett);

            // 2. After Increase = Nett + Estimasi Kenaikan
            const afterInc = nett + estimasi;
            const valAfterInc = document.getElementById(`valAfterInc_${vIndex}`);
            if (valAfterInc) valAfterInc.innerText = formatRupiah(afterInc);

            // 3. Total Acc = SUM of all accessory inputs for this vehicle column
            let totalAcc = 0;
            document.querySelectorAll(`input[id^="inputAcc_"][id$="_${vIndex}"]`).forEach(accInp => {
                const amt = parseFloat(accInp.value) || 0;
                totalAcc += amt;
                accInp.title = amt ? formatRupiah(amt) : '';
            });

            const valTotalAcc = document.getElementById(`valTotalAcc_${vIndex}`);
            if (valTotalAcc) valTotalAcc.innerText = formatRupiah(totalAcc);

            // 4. Grand Total = After Increase + Total Acc
            const grandTotal = afterInc + totalAcc;
            const valGrand = document.getElementById(`valGrand_${vIndex}`);
            if (valGrand) valGrand.innerText = formatRupiah(grandTotal);
        }

        // Form Dirty Tracking for Unsaved Changes Guard
        let isFormDirty = false;

        // Initialize default state: 2 clean empty columns with 10 default accessories
        document.addEventListener('DOMContentLoaded', function() {
            // Start with 2 clean empty columns ready for user input
            addVehicleColumn();
            addVehicleColumn();

            // Add 10 default accessory rows
            const defaultAccessories = [
                'Gage',
                'Surat Jalan',
                'SIO',
                'KIR',
                'Wallcharging',
                'Lepas wallcharging',
                'Maintenace wallcharging',
                'Talang air',
                'Dashcam',
                'GPS + Memory'
            ];
            defaultAccessories.forEach(acc => addAccessoryRow(acc, ''));

            updateAccHeaderColspan();

            // Add Vehicle Button Event
            document.getElementById('addVehicleBtn').addEventListener('click', function() {
                addVehicleColumn();
            });

            // Listeners for Same Brand, Same Type, Same Pemakaian, Same BBN checkmarks
            document.getElementById('syncSameBrand')?.addEventListener('change', function() {
                if (this.checked) syncBrandToAll();
            });
            document.getElementById('syncSameType')?.addEventListener('change', function() {
                if (this.checked) syncTypeToAll();
            });
            document.getElementById('syncSamePemakaian')?.addEventListener('change', function() {
                if (this.checked) syncPemakaianToAll();
            });
            document.getElementById('syncSameBbn')?.addEventListener('change', function() {
                if (this.checked) syncBbnToAll();
            });

            // Dirty Form Tracking
            const costingForm = document.getElementById('costingForm');
            if (costingForm) {
                costingForm.addEventListener('input', function() {
                    isFormDirty = true;
                });
                costingForm.addEventListener('change', function() {
                    isFormDirty = true;
                });
                costingForm.addEventListener('submit', function() {
                    isFormDirty = false;
                });
            }

            // Window BeforeUnload Guard
            window.addEventListener('beforeunload', function(e) {
                if (isFormDirty) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });

            // Navigation Links Guard (.back-guard-link)
            document.querySelectorAll('.back-guard-link').forEach(link => {
                link.addEventListener('click', function(e) {
                    if (isFormDirty) {
                        if (!confirm('You have unsaved changes on this Costing Sheet. Are you sure you want to leave without saving? Any unsaved data will be lost.')) {
                            e.preventDefault();
                        }
                    }
                });
            });

            // Close suggestion dropdowns on click outside
            document.addEventListener('click', function(e) {
                if (!e.target.closest('.position-relative')) {
                    document.querySelectorAll('.type-suggestions-dropdown').forEach(d => d.style.display = 'none');
                }
            });

            // Adjust heights on window resize
            window.addEventListener('resize', function() {
                document.querySelectorAll('textarea.auto-expand').forEach(autoResize);
            });
        });
    </script>
@endpush
