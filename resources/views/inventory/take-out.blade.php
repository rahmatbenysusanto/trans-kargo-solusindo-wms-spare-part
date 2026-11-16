@extends('layout.index')
@section('title', 'Manual Take Out')

@section('content')
    <div class="row">
        <div class="col-12 mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="fw-bold mb-1"><i class="ti tabler-package-export me-2 text-primary"></i>Manual Take Out</h4>
                    <p class="text-muted small mb-0">Keluarkan unit yang sudah Put Away dari stok tanpa transaksi Outbound
                        (kasus salah input / barang tidak layak simpan).</p>
                </div>
                <a href="{{ route('inventory.index') }}" class="btn btn-sm btn-label-secondary">
                    <i class="ti tabler-arrow-left me-1"></i> Back to Inventory
                </a>
            </div>
        </div>

        <div class="col-12 mb-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <form method="GET" action="{{ route('inventory.take-out') }}" class="row g-2 align-items-end">
                        <div class="col-md-8">
                            <label class="form-label small fw-bold">Cari Serial Number / WH Asset ID</label>
                            <input type="text" name="search" class="form-control" value="{{ $search }}"
                                placeholder="Contoh: JAE224306ZD atau 2511160001" autofocus>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-primary w-100" type="submit">
                                <i class="ti tabler-search me-1"></i> Cari Item
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @if ($search !== '' && !$inventory)
            <div class="col-12 mb-4">
                <div class="alert alert-warning">Item dengan SN / Asset ID <strong>{{ $search }}</strong> tidak ditemukan
                    atau di luar akses client Anda.</div>
            </div>
        @endif

        @if ($inventory)
            @php
                $loc = 'N/A';
                $lvl = $inventory->storageLevel;
                if ($lvl && $lvl->bin?->rak?->zone) {
                    $loc = "{$lvl->bin->rak->zone->name}-{$lvl->bin->rak->name}-{$lvl->bin->name}-{$lvl->name}";
                }
            @endphp
            <div class="col-md-7 mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-primary py-3">
                        <h5 class="card-title mb-0 text-white fw-bold small"><i class="ti tabler-box me-2"></i>Item
                            Ditemukan</h5>
                    </div>
                    <div class="card-body">
                        <table class="table table-sm table-borderless mb-0">
                            <tr>
                                <th class="text-muted small w-50">WH Asset ID</th>
                                <td class="fw-bold">{{ $inventory->unique_id }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted small">Serial Number</th>
                                <td class="fw-bold">{{ $inventory->serial_number }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted small">Part Name</th>
                                <td>{{ $inventory->part_name }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted small">Part Number</th>
                                <td>{{ $inventory->part_number }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted small">Client</th>
                                <td>{{ $inventory->client?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted small">Lokasi</th>
                                <td>{{ $loc }}</td>
                            </tr>
                            <tr>
                                <th class="text-muted small">Status</th>
                                <td>
                                    <span class="badge {{ $inventory->qty > 0 ? 'bg-label-success' : 'bg-label-secondary' }}">
                                        {{ $inventory->status }} (qty {{ $inventory->qty }})
                                    </span>
                                </td>
                            </tr>
                        </table>

                        @if ($inventory->qty > 0)
                            <hr>
                            <label class="form-label small fw-bold">Alasan Take Out <span class="text-danger">*</span></label>
                            <textarea id="takeOutReason" class="form-control mb-3" rows="3"
                                placeholder="Contoh: salah input part number saat receiving, barang rusak, dsb."></textarea>
                            <button class="btn btn-danger w-100" id="btnTakeOut" onclick="submitTakeOut()">
                                <i class="ti tabler-package-export me-1"></i> Take Out dari Stok
                            </button>
                            <small class="text-muted d-block mt-2">
                                Status item menjadi <strong>Write-off</strong>, qty menjadi 0, dan alasan tercatat di
                                Inventory History.
                            </small>
                        @else
                            <div class="alert alert-secondary mb-0 mt-3">Item ini sudah tidak berada di stok (qty 0).</div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h6 class="card-title mb-0 fw-bold"><i class="ti tabler-history me-2 text-primary"></i>Take Out Terakhir</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">Tanggal</th>
                                    <th>Asset ID</th>
                                    <th>Serial Number</th>
                                    <th>Alasan</th>
                                    <th>Oleh</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recent as $row)
                                    <tr>
                                        <td class="ps-3">{{ $row->created_at?->format('d/m/Y H:i') }}</td>
                                        <td class="fw-bold text-primary">{{ $row->reference_number }}</td>
                                        <td>{{ $row->serial_number }}</td>
                                        <td class="small">{{ $row->description }}</td>
                                        <td>{{ $row->user }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Belum ada take out manual.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
<script>
    const TAKE_OUT_URL = '{{ route('inventory.take-out.store') }}';
    const INVENTORY_ID = {{ $inventory?->id ?? 'null' }};

    function submitTakeOut() {
        const reason = document.getElementById('takeOutReason').value.trim();

        if (!reason) {
            Swal.fire({ title: 'Alasan wajib diisi', text: 'Isi alasan take out dulu.', icon: 'warning', customClass: { confirmButton: 'btn btn-primary' }, buttonsStyling: false });
            return;
        }

        Swal.fire({
            title: 'Take out item?',
            html: 'Item akan dikeluarkan dari stok dan berstatus <strong>Write-off</strong>.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Take Out',
            cancelButtonText: 'Batal',
            customClass: { confirmButton: 'btn btn-danger me-1', cancelButton: 'btn btn-label-secondary' },
            buttonsStyling: false
        }).then(result => {
            if (!result.isConfirmed) return;

            const btn = document.getElementById('btnTakeOut');
            btn.disabled = true;

            fetch(TAKE_OUT_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ inventory_id: INVENTORY_ID, reason })
            })
                .then(r => r.json())
                .then(res => {
                    if (res.status) {
                        Swal.fire({ title: 'Berhasil', text: res.message, icon: 'success', customClass: { confirmButton: 'btn btn-primary' }, buttonsStyling: false })
                            .then(() => window.location.reload());
                    } else {
                        btn.disabled = false;
                        Swal.fire('Gagal', res.message || 'Terjadi kesalahan.', 'error');
                    }
                })
                .catch(err => {
                    btn.disabled = false;
                    Swal.fire('Error', err.message || 'Terjadi kesalahan.', 'error');
                });
        });
    }
</script>
@endsection