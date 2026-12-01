@extends('layout.index')
@section('title', 'Other Case')

@section('js')
    <script>
        function cancelOtherCase(id, ref) {
            Swal.fire({
                title: 'Batalkan Other Case?',
                text: `Yakin ingin membatalkan DN ${ref}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Ya, batalkan!',
                cancelButtonText: 'Tidak',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return fetch('{{ route('outbound.other-case.cancel') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ id })
                    }).then(r => r.json()).catch(e => Swal.showValidationMessage(`Error: ${e}`));
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then(result => {
                if (result.isConfirmed) {
                    if (result.value.status) {
                        Swal.fire('Dibatalkan!', 'Other Case berhasil dibatalkan.', 'success').then(() => location.reload());
                    } else {
                        Swal.fire('Error', result.value.message || 'Gagal membatalkan Other Case.', 'error');
                    }
                }
            });
        }
    </script>
@endsection

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h4 class="fw-bold mb-1"><i class="ti tabler-file-description me-2 text-primary"></i>Other Case</h4>
                    <p class="text-muted mb-0 small">DNM / RNM untuk barang diluar data asset / tidak masuk inventory</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('outbound.other-case.create', ['direction' => 'outbound']) }}" class="btn btn-primary d-flex align-items-center shadow-sm px-4">
                        <i class="ti tabler-truck-delivery me-2 fs-5"></i> Outbound (DNM)
                    </a>
                    <a href="{{ route('outbound.other-case.create', ['direction' => 'receiving']) }}" class="btn btn-label-info d-flex align-items-center shadow-sm px-4">
                        <i class="ti tabler-archive me-2 fs-5"></i> Receiving (RNM)
                    </a>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header border-bottom">
                    <form action="{{ url()->current() }}" method="GET">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label fw-bold small">Global Search</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="ti tabler-search"></i></span>
                                    <input type="text" class="form-control" name="search"
                                        value="{{ request()->get('search') }}"
                                        placeholder="Cari DN#, Recipient, Part, SN...">
                                    <button class="btn btn-primary" type="submit">Filter</button>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label fw-bold small">Jenis</label>
                                <select name="direction" class="form-select" onchange="this.form.submit()">
                                    <option value="">Semua</option>
                                    <option value="outbound" {{ request('direction') == 'outbound' ? 'selected' : '' }}>Outbound (DNM)</option>
                                    <option value="receiving" {{ request('direction') == 'receiving' ? 'selected' : '' }}>Receiving (RNM)</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small">Case Type</label>
                                <select name="case_type" class="form-select" onchange="this.form.submit()">
                                    <option value="">All Case Types</option>
                                    @foreach ($caseTypes as $type)
                                        <option value="{{ $type }}" {{ request('case_type') == $type ? 'selected' : '' }}>{{ $type }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @if (Auth::user()->isAdminWMS())
                                <div class="col-md-3">
                                    <label class="form-label fw-bold small">Client</label>
                                    <select name="client_id" class="form-select" onchange="this.form.submit()">
                                        <option value="">All Clients</option>
                                        @foreach ($clients as $client)
                                            <option value="{{ $client->id }}" {{ request('client_id') == $client->id ? 'selected' : '' }}>{{ $client->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                        @if(request('search') || request('case_type') || request('client_id') || request('direction'))
                            <div class="mt-2">
                                <a href="{{ route('outbound.other-case.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                            </div>
                        @endif
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle table-sm mb-0">
                        <thead class="table-light">
                            <tr>
                                <th width="30">#</th>
                                <th>Tanggal</th>
                                <th>DN#</th>
                                <th>Recipient</th>
                                <th class="text-center" width="50">Qty</th>
                                <th width="90">Status</th>
                                <th class="text-center" width="120">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data as $item)
                                <tr>
                                    <td>{{ $loop->iteration + ($data->currentPage() - 1) * $data->perPage() }}</td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-bold text-dark">{{ $item->outbound_date ? \Carbon\Carbon::parse($item->outbound_date)->format('d/m/Y') : '-' }}</span>
                                            <small class="text-muted" style="font-size: 0.65rem;">By: {{ $item->outbound_by }}</small>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-bold text-primary small">{{ $item->dn_number }}</span>
                                            <div class="d-flex gap-1 mt-1">
                                                <span class="badge {{ $item->direction === 'receiving' ? 'bg-label-info' : 'bg-label-primary' }}" style="font-size: 0.65rem;">
                                                    {{ $item->direction === 'receiving' ? 'RNM' : 'DNM' }}
                                                </span>
                                                <span class="badge bg-label-secondary" style="font-size: 0.65rem;">{{ $item->case_type }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-bold text-dark small">{{ $item->recipient_name }}</span>
                                            <small class="text-muted" style="font-size: 0.65rem;">{{ $item->client?->name ?? '-' }}</small>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-label-secondary fw-bold px-2">{{ $item->qty }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $item->status == 'cancel' ? 'bg-label-danger' : 'bg-label-success' }}">
                                            {{ strtoupper($item->status) }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex gap-1 justify-content-center">
                                            <a href="{{ route('outbound.other-case.show', $item->id) }}"
                                                class="btn btn-icon btn-sm btn-label-primary" title="Lihat Detail">
                                                <i class="ti tabler-eye fs-5"></i>
                                            </a>
                                            <a href="{{ route('outbound.other-case.print', $item->id) }}" target="_blank"
                                                class="btn btn-icon btn-sm btn-label-info" title="{{ $item->direction === 'receiving' ? 'Print RN' : 'Print DN' }}">
                                                <i class="ti tabler-printer fs-5"></i>
                                            </a>
                                            @if ($item->status !== 'cancel')
                                                <button type="button" class="btn btn-icon btn-sm btn-label-danger"
                                                    onclick="cancelOtherCase({{ $item->id }}, '{{ $item->dn_number }}')"
                                                    title="Batalkan Other Case">
                                                    <i class="ti tabler-x fs-5"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-5">
                                        <div class="d-flex flex-column align-items-center justify-content-center">
                                            <i class="ti tabler-file-description text-muted mb-2" style="font-size: 3rem;"></i>
                                            <p class="text-muted mb-0">Belum ada data other case.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 px-3">
                    {{ $data->links() }}
                </div>
            </div>
        </div>
    </div>
@endsection