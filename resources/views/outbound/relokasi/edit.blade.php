@extends('layout.index')
@section('title', 'Edit Relokasi')

@section('content')
    <div class="container-fluid flex-grow-1 container-p-y">
        <div class="row">
            <div class="col-12 mb-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h4 class="fw-bold mb-1">
                            <i class="ti tabler-edit me-2 text-primary"></i>Edit Relokasi:
                            <span class="text-primary">{{ $outbound->tks_dn_number ?? $outbound->number }}</span>
                        </h4>
                        <p class="text-muted mb-0 small">Ubah rute, PIC, dan informasi dokumen relokasi.</p>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('outbound.relokasi.show', $outbound->id) }}" class="btn btn-label-secondary btn-sm">
                            <i class="ti tabler-arrow-left me-1"></i> Kembali
                        </a>
                        <button class="btn btn-primary btn-sm" onclick="submitEdit()" id="btnSave">
                            <i class="ti tabler-device-floppy me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card mb-4 border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="row g-4">
                            <!-- Rute Relokasi -->
                            <div class="col-md-4">
                                <h6 class="fw-bold mb-3 d-flex align-items-center text-primary">
                                    <i class="ti tabler-map-route me-2"></i> Rute Relokasi
                                </h6>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-dark">Dari Site (Asal) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control border-light-subtle fw-bold mb-2" id="from_address"
                                        value="{{ old('from_address', $outbound->from_address) }}" placeholder="Alamat asal">
                                    <input type="text" class="form-control border-light-subtle mb-1" id="from_contact"
                                        value="{{ old('from_contact', $outbound->from_contact) }}" placeholder="PIC asal">
                                    <small class="text-muted">Alamat + PIC lokasi asal barang</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-dark">Ke Site (Tujuan) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control border-light-subtle fw-bold text-primary mb-2" id="pickup_address"
                                        value="{{ old('pickup_address', $outbound->pickup_address) }}" placeholder="Alamat tujuan">
                                    <input type="text" class="form-control border-light-subtle text-primary mb-1" id="to_contact"
                                        value="{{ old('to_contact', $outbound->to_contact) }}" placeholder="PIC tujuan">
                                    <small class="text-muted">Alamat + PIC lokasi tujuan barang</small>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label small fw-bold text-dark">Client</label>
                                    <select class="form-select border-light-subtle" id="client_id">
                                        <option value="">-- Opsional --</option>
                                        @foreach ($clients as $client)
                                            <option value="{{ $client->id }}" {{ (int) $outbound->client_id === (int) $client->id ? 'selected' : '' }}>
                                                {{ $client->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <!-- Informasi Dokumen -->
                            <div class="col-md-4">
                                <h6 class="fw-bold mb-3 d-flex align-items-center text-primary">
                                    <i class="ti tabler-file-description me-2"></i> Informasi Dokumen
                                </h6>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-dark">TKS DN#</label>
                                    <input type="text" class="form-control border-light-subtle" id="tks_dn_number"
                                        value="{{ old('tks_dn_number', $outbound->tks_dn_number) }}"
                                        placeholder="Akan digenerate otomatis jika kosong">
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-primary">Tanggal Relokasi <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control border-primary-subtle fw-bold" id="date"
                                        value="{{ old('outbound_date', $outbound->outbound_date) }}">
                                </div>
                                <div class="mb-0">
                                    <label class="form-label small fw-bold text-primary">Diproses Oleh <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control border-primary-subtle fw-bold" id="outbound_by"
                                        value="{{ old('outbound_by', $outbound->outbound_by) }}" placeholder="Nama petugas">
                                </div>
                            </div>

                            <!-- Keterangan -->
                            <div class="col-md-4">
                                <h6 class="fw-bold mb-3 d-flex align-items-center text-primary">
                                    <i class="ti tabler-message-2 me-2"></i> Keterangan
                                </h6>
                                <textarea class="form-control border-light-subtle" id="remarks" rows="6"
                                    placeholder="Catatan tambahan untuk relokasi ini...">{{ old('remarks', $outbound->remarks) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Item (read-only) -->
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-1 fw-bold text-dark"><i class="ti tabler-box-seam me-2 text-primary"></i>Item yang Direlokasi</h5>
                            <p class="text-muted small mb-0">Daftar item tidak dapat diubah dari halaman ini.</p>
                        </div>
                        <span class="badge bg-label-primary px-2 py-1">{{ $outbound->qty }} Item</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th width="40" class="ps-3">#</th>
                                        <th>Part Name</th>
                                        <th>Part Number</th>
                                        <th>Serial Number</th>
                                        <th>Kondisi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($outbound->details as $detail)
                                        <tr>
                                            <td class="ps-3">{{ $loop->iteration }}</td>
                                            <td class="fw-medium">{{ $detail->part_name }}</td>
                                            <td>{{ $detail->part_number }}</td>
                                            <td>{{ $detail->serial_number }}</td>
                                            <td>{{ $detail->condition }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
<script>
    function submitEdit() {
        const payload = {
            from_address:   document.getElementById('from_address').value.trim(),
            from_contact:   document.getElementById('from_contact').value.trim(),
            pickup_address: document.getElementById('pickup_address').value.trim(),
            to_contact:     document.getElementById('to_contact').value.trim(),
            outbound_date:  document.getElementById('date').value,
            outbound_by:    document.getElementById('outbound_by').value.trim(),
            tks_dn_number:  document.getElementById('tks_dn_number').value.trim(),
            client_id:      document.getElementById('client_id').value || null,
            remarks:        document.getElementById('remarks').value.trim(),
        };

        if (!payload.from_address || !payload.pickup_address || !payload.outbound_date || !payload.outbound_by) {
            Swal.fire({
                title: 'Form Belum Lengkap',
                text: 'Harap isi semua field yang bertanda *',
                icon: 'warning',
                customClass: { confirmButton: 'btn btn-primary' },
                buttonsStyling: false
            });
            return;
        }

        const btn = document.getElementById('btnSave');
        btn.disabled = true;

        fetch('{{ route('outbound.relokasi.update', $outbound->id) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
            .then(r => r.json())
            .then(res => {
                if (res.status) {
                    Swal.fire({
                        title: 'Berhasil',
                        text: 'Relokasi berhasil diperbarui.',
                        icon: 'success',
                        customClass: { confirmButton: 'btn btn-primary' },
                        buttonsStyling: false
                    }).then(() => window.location.href = '{{ route('outbound.relokasi.show', $outbound->id) }}');
                } else {
                    Swal.fire('Gagal', res.message || 'Gagal menyimpan perubahan.', 'error');
                    btn.disabled = false;
                }
            })
            .catch(err => {
                Swal.fire('Error', err.message || 'Terjadi kesalahan.', 'error');
                btn.disabled = false;
            });
    }
</script>
@endsection