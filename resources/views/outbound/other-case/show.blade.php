@extends('layout.index')
@section('title', 'Detail Other Case')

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
    <div class="col-12 mb-4">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h4 class="fw-bold mb-1">
                    <i class="ti tabler-file-description me-2 text-primary"></i>
                    Detail Other Case: <span class="text-primary">{{ $otherCase->dn_number }}</span>
                </h4>
                <p class="text-muted mb-0">Informasi {{ $otherCase->direction === 'receiving' ? 'RNM (Receiving)' : 'DNM (Delivery)' }} untuk barang diluar data asset.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('outbound.other-case.index') }}" class="btn btn-label-secondary">
                    <i class="ti tabler-arrow-left me-1"></i> Kembali
                </a>
                <a href="{{ route('outbound.other-case.print', $otherCase->id) }}" target="_blank" class="btn btn-primary">
                    <i class="ti tabler-printer me-1"></i> Print {{ $otherCase->direction === 'receiving' ? 'RN' : 'DN' }} PDF
                </a>
                @if ($otherCase->status !== 'cancel')
                    <button type="button" class="btn btn-danger"
                        onclick="cancelOtherCase({{ $otherCase->id }}, '{{ $otherCase->dn_number }}')">
                        <i class="ti tabler-x me-1"></i> Batalkan
                    </button>
                @endif
            </div>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card mb-4 shadow-sm border border-light-subtle">
            <div class="card-header bg-light py-2 px-3 border-bottom">
                <h6 class="card-title mb-0 text-dark fw-bold">
                    <i class="ti tabler-file-description me-2 text-secondary"></i>Informasi Umum
                </h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0 table-sm">
                        <tbody>
                            <tr>
                                <th class="bg-light-subtle text-muted w-25 py-2 px-3 small fw-medium">{{ $otherCase->direction === 'receiving' ? 'RN#' : 'DN#' }}</th>
                                <td class="fw-bold py-2 px-3 text-primary small">
                                    {{ $otherCase->dn_number }}
                                    <span class="badge {{ $otherCase->direction === 'receiving' ? 'bg-label-info' : 'bg-label-primary' }} ms-1">
                                        {{ $otherCase->direction === 'receiving' ? 'RNM' : 'DNM' }}
                                    </span>
                                </td>
                                <th class="bg-light-subtle text-muted w-25 py-2 px-3 small fw-medium">Case Type</th>
                                <td class="py-2 px-3 small"><span class="badge bg-label-info">{{ $otherCase->case_type }}</span></td>
                            </tr>
                            <tr>
                                <th class="bg-light-subtle text-muted w-25 py-2 px-3 small fw-medium">Tanggal</th>
                                <td class="fw-bold py-2 px-3 text-dark small">
                                    {{ $otherCase->outbound_date ? \Carbon\Carbon::parse($otherCase->outbound_date)->format('d/m/Y') : '-' }}
                                </td>
                                <th class="bg-light-subtle text-muted w-25 py-2 px-3 small fw-medium">Diproses Oleh</th>
                                <td class="fw-bold py-2 px-3 text-dark small">{{ $otherCase->outbound_by ?? '-' }}</td>
                            </tr>
                            <tr>
                                <th class="bg-light-subtle text-muted w-25 py-2 px-3 small fw-medium">Status</th>
                                <td class="py-2 px-3 small">
                                    <span class="badge {{ $otherCase->status == 'cancel' ? 'bg-label-danger' : 'bg-label-success' }}">
                                        {{ strtoupper($otherCase->status) }}
                                    </span>
                                </td>
                                <th class="bg-light-subtle text-muted w-25 py-2 px-3 small fw-medium">Total Item</th>
                                <td class="fw-bold py-2 px-3 text-dark small">
                                    <span class="badge bg-label-primary">{{ $otherCase->qty }} qty</span>
                                </td>
                            </tr>
                            <tr>
                                <th class="bg-light-subtle text-muted w-25 py-2 px-3 small fw-medium">{{ $otherCase->direction === 'receiving' ? 'Pengirim' : 'Recipient' }}</th>
                                <td class="fw-bold py-2 px-3 text-dark small">{{ $otherCase->recipient_name }}</td>
                                <th class="bg-light-subtle text-muted w-25 py-2 px-3 small fw-medium">Client</th>
                                <td class="fw-bold py-2 px-3 text-dark small">{{ $otherCase->client?->name ?? '-' }}</td>
                            </tr>
                            @if ($otherCase->recipient_address)
                                <tr>
                                    <th class="bg-light-subtle text-muted py-2 px-3 small fw-medium">{{ $otherCase->direction === 'receiving' ? 'Alamat Pengirim' : 'Alamat Penerima' }}</th>
                                    <td class="py-2 px-3 small text-dark" colspan="3" style="white-space: pre-wrap;">{{ $otherCase->recipient_address }}</td>
                                </tr>
                            @endif
                            @if ($otherCase->remarks)
                                <tr>
                                    <th class="bg-light-subtle text-muted py-2 px-3 small fw-medium">Keterangan</th>
                                    <td class="py-2 px-3 small text-dark" colspan="3" style="white-space: pre-wrap;">{{ $otherCase->remarks }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header border-bottom bg-light py-2 px-3 d-flex justify-content-between align-items-center">
                <h6 class="card-title mb-0 small fw-bold">
                    <i class="ti tabler-box-seam me-2 text-primary"></i>Item Other Case
                </h6>
                <span class="badge bg-label-primary px-2 py-1 small">{{ $otherCase->qty }} Qty</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped mb-0 text-nowrap table-sm" style="font-size: 0.82rem;">
                        <thead class="table-light">
                            <tr>
                                <th width="30" class="py-2 px-3">#</th>
                                <th class="py-2 px-3">Part Name</th>
                                <th class="py-2 px-3">Part Number</th>
                                <th class="py-2 px-3">Serial Number</th>
                                <th class="py-2 px-3">Deskripsi</th>
                                <th class="py-2 px-3 text-center">Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($otherCase->details as $detail)
                                <tr>
                                    <td class="py-2 px-3">{{ $loop->iteration }}</td>
                                    <td class="py-2 px-3 fw-bold text-dark">{{ $detail->part_name }}</td>
                                    <td class="py-2 px-3">{{ $detail->part_number ?? '-' }}</td>
                                    <td class="py-2 px-3">{{ $detail->serial_number ?? '-' }}</td>
                                    <td class="py-2 px-3">{{ $detail->description ?? '-' }}</td>
                                    <td class="py-2 px-3 text-center">{{ $detail->qty }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow-sm border-light-subtle">
            <div class="card-header bg-light py-2 px-3 border-bottom">
                <h6 class="card-title mb-0 text-dark fw-bold">
                    <i class="ti tabler-info-circle me-2 text-secondary"></i>Catatan
                </h6>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-0">
                    Barang pada Other Case <strong>tidak terdaftar di inventory/asset</strong>.
                    Data ini hanya dokumen DN dan tidak mengubah stok.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection