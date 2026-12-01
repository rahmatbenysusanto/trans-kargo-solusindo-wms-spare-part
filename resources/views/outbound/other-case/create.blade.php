@extends('layout.index')
@section('title', $title)

@section('js')
<script>
    const STORE_URL = '{{ route('outbound.other-case.store') }}';
    let items = [];

    function esc(v) {
        return String(v ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function renderItems() {
        const tbody = document.getElementById('itemTableBody');
        document.getElementById('totalItemsCount').innerText = items.length;
        tbody.innerHTML = '';

        if (items.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted small">Belum ada item. Klik "Tambah Baris".</td></tr>`;
            return;
        }

        items.forEach((item, i) => {
            tbody.innerHTML += `
                <tr>
                    <td class="text-center">${i + 1}</td>
                    <td><input type="text" class="form-control form-control-sm" value="${esc(item.part_name)}" onchange="updateItem(${i}, 'part_name', this.value)" placeholder="Part name"></td>
                    <td><input type="text" class="form-control form-control-sm" value="${esc(item.part_number)}" onchange="updateItem(${i}, 'part_number', this.value)" placeholder="Part number"></td>
                    <td><input type="text" class="form-control form-control-sm" value="${esc(item.description)}" onchange="updateItem(${i}, 'description', this.value)" placeholder="Deskripsi"></td>
                    <td><input type="number" min="1" class="form-control form-control-sm text-center" value="${parseInt(item.qty) || 1}" onchange="updateItem(${i}, 'qty', parseInt(this.value) || 1)"></td>
                    <td><input type="text" class="form-control form-control-sm" value="${esc(item.serial_number)}" onchange="updateItem(${i}, 'serial_number', this.value)" placeholder="SN (opsional)"></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-icon btn-sm btn-label-danger" onclick="removeItem(${i})">
                            <i class="ti tabler-trash"></i>
                        </button>
                    </td>
                </tr>`;
        });
    }

    function addItem() {
        items.push({ part_name: '', part_number: '', description: '', qty: 1, serial_number: '' });
        renderItems();
    }

    function removeItem(i) {
        items.splice(i, 1);
        renderItems();
    }

    function updateItem(i, field, value) {
        items[i][field] = value;
    }

    function submitOtherCase() {
        if (items.length === 0) {
            Swal.fire('List Kosong', 'Tambahkan minimal satu item.', 'error');
            return;
        }
        if (items.some(i => !i.part_name || !i.part_name.trim())) {
            Swal.fire('Data Belum Lengkap', 'Part name wajib diisi untuk setiap item.', 'warning');
            return;
        }

        const required = ['case_type', 'recipient_name', 'date', 'outbound_by'];
        if (required.some(id => !document.getElementById(id).value.trim())) {
            Swal.fire('Form Belum Lengkap', 'Harap isi semua field bertanda *', 'warning');
            return;
        }

        const data = {
            direction:         document.querySelector('input[name="direction"]:checked').value,
            case_type:         document.getElementById('case_type').value.trim(),
            client_id:         document.getElementById('client_id').value || null,
            recipient_name:    document.getElementById('recipient_name').value.trim(),
            recipient_address: document.getElementById('recipient_address').value.trim(),
            outbound_date:     document.getElementById('date').value,
            outbound_by:       document.getElementById('outbound_by').value.trim(),
            remarks:           document.getElementById('remarks').value,
            items:             items,
        };

        fetch(STORE_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            body: JSON.stringify(data)
        })
        .then(r => r.json().then(body => ({ ok: r.ok, body })))
        .then(({ ok, body }) => {
            if (ok && body.status) {
                Swal.fire('Berhasil!', 'Other Case berhasil disimpan.', 'success')
                    .then(() => window.location.href = '{{ route('outbound.other-case.index') }}');
            } else {
                const errors = body.errors ? Object.values(body.errors).flat().join('\n') : (body.message || 'Gagal menyimpan.');
                Swal.fire('Error', errors, 'error');
            }
        })
        .catch(e => Swal.fire('Error', e.message, 'error'));
    }

    function setDirection(dir) {
        const isReceiving = dir === 'receiving';
        document.getElementById('recipientLabel').innerHTML = (isReceiving ? 'Nama Pengirim' : 'Nama Penerima') + ' <span class="text-danger">*</span>';
        document.getElementById('recipientAddressLabel').innerText = isReceiving ? 'Alamat Pengirim' : 'Alamat Penerima';
        document.getElementById('recipientHint').innerText = isReceiving ? 'Nama pengirim / asal barang' : 'Nama penerima / tujuan';
        document.getElementById('saveLabel').innerText = isReceiving ? 'Simpan Receiving' : 'Simpan Outbound';
    }

    window.addEventListener('DOMContentLoaded', () => {
        renderItems();
        setDirection(document.querySelector('input[name="direction"]:checked').value);
    });
</script>
@endsection

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <div class="row">
        <div class="col-12">
            <div class="card mb-4 border-0 shadow-sm overflow-hidden" style="border-radius: 12px;">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center bg-white border-bottom py-3 px-4">
                    <div class="me-3">
                        <h4 class="mb-1 text-primary fw-bold">
                            <i class="ti tabler-file-description me-2"></i>{{ $title }}
                        </h4>
                        <p class="text-muted mb-0 small text-uppercase fw-medium">DN untuk barang diluar data asset (input manual)</p>
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-2 mt-md-0">
                        <a href="{{ route('outbound.other-case.index') }}" class="btn btn-label-secondary waves-effect btn-sm">
                            <i class="ti tabler-arrow-left me-1"></i> Batal
                        </a>
                        <button class="btn btn-primary shadow-sm btn-sm waves-effect waves-light" onclick="submitOtherCase()">
                            <i class="ti tabler-device-floppy me-1"></i> <span id="saveLabel">Simpan Other Case</span>
                        </button>
                    </div>
                </div>

                <div class="card-body p-4" style="background: linear-gradient(180deg, rgba(255,255,255,1) 0%, rgba(248,247,255,1) 100%);">
                    <div class="row g-4">
                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm bg-white p-3 h-100">
                                <h6 class="fw-bold mb-3 d-flex align-items-center text-primary">
                                    <i class="ti tabler-file-description me-2"></i> Informasi Dokumen
                                </h6>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-dark d-block">Jenis <span class="text-danger">*</span></label>
                                    <div class="btn-group w-100" role="group">
                                        <input type="radio" class="btn-check" name="direction" id="dir_outbound" value="outbound"
                                            {{ $direction === 'outbound' ? 'checked' : '' }} onchange="setDirection(this.value)">
                                        <label class="btn btn-outline-primary btn-sm" for="dir_outbound">
                                            <i class="ti tabler-truck-delivery me-1"></i> Outbound (DNM)
                                        </label>
                                        <input type="radio" class="btn-check" name="direction" id="dir_receiving" value="receiving"
                                            {{ $direction === 'receiving' ? 'checked' : '' }} onchange="setDirection(this.value)">
                                        <label class="btn btn-outline-primary btn-sm" for="dir_receiving">
                                            <i class="ti tabler-archive me-1"></i> Receiving (RNM)
                                        </label>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-dark">Case Type <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control border-light-subtle" id="case_type"
                                        list="caseTypeList" placeholder="Contoh: Demo, Konsinyasi, Sample...">
                                    <datalist id="caseTypeList">
                                        <option value="Demo">
                                        <option value="Konsinyasi">
                                        <option value="Sample">
                                        <option value="Lainnya">
                                    </datalist>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-dark">Tanggal <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control border-primary-subtle fw-bold" id="date" value="{{ date('Y-m-d') }}">
                                </div>
                                <div class="mb-0">
                                    <label class="form-label small fw-bold text-primary">Diproses Oleh <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control border-primary-subtle fw-bold" id="outbound_by" placeholder="Nama petugas">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm bg-white p-3 h-100">
                                <h6 class="fw-bold mb-3 d-flex align-items-center text-primary">
                                    <i class="ti tabler-user me-2"></i> Recipient
                                </h6>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-dark" id="recipientLabel">Nama Penerima <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control border-light-subtle" id="recipient_name" placeholder="Nama penerima / tujuan">
                                    <small class="text-muted" id="recipientHint">Nama penerima / tujuan</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-bold text-dark" id="recipientAddressLabel">Alamat Penerima</label>
                                    <textarea class="form-control border-light-subtle" id="recipient_address" rows="2" placeholder="Alamat tujuan (opsional)"></textarea>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label small fw-bold text-dark">Client</label>
                                    <select class="form-select border-light-subtle" id="client_id">
                                        <option value="">-- Opsional --</option>
                                        @foreach($clients as $client)
                                            <option value="{{ $client->id }}">{{ $client->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card border-0 shadow-sm bg-white p-3 h-100">
                                <h6 class="fw-bold mb-3 d-flex align-items-center text-primary">
                                    <i class="ti tabler-message-2 me-2"></i> Keterangan
                                </h6>
                                <div class="mb-0">
                                    <label class="form-label small fw-bold text-dark">Keterangan / Remarks</label>
                                    <textarea class="form-control border-light-subtle" id="remarks" rows="5" placeholder="Catatan tambahan..."></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
                <div class="card-header bg-white py-4 px-4 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1 fw-bold text-dark"><i class="ti tabler-box-seam me-2 text-primary"></i>Item Other Case</h5>
                        <p class="text-muted small mb-0">Total item: <span id="totalItemsCount" class="fw-bold text-primary">0</span></p>
                    </div>
                    <button type="button" class="btn btn-primary shadow-sm fw-bold px-4 py-2" onclick="addItem()">
                        <i class="ti tabler-plus me-2 fs-5"></i> Tambah Baris
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-label-primary text-uppercase small fw-bold">
                                <tr>
                                    <th class="text-center" style="width: 50px;">#</th>
                                    <th>Part Name <span class="text-danger">*</span></th>
                                    <th>Part Number</th>
                                    <th>Deskripsi</th>
                                    <th class="text-center" style="width: 90px;">Qty</th>
                                    <th>Serial Number</th>
                                    <th class="text-center" style="width: 70px;">Hapus</th>
                                </tr>
                            </thead>
                            <tbody id="itemTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection