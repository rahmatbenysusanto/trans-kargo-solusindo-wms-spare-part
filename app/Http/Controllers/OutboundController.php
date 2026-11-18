<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Client;
use App\Models\Inventory;
use App\Models\Outbound;
use App\Models\OutboundDetail;
use App\Models\ProductGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OutboundController extends Controller
{
    public function index(Request $request): View
    {
        $title = 'Outbound';
        $query = Outbound::with('client');
        $user = Auth::user();

        if ($user->isAdminWMS()) {
            if ($request->client_id) {
                $query->where('client_id', $request->client_id);
            }
        } else {
            $accessibleIds = $user->getAccessibleClientIds();
            if ($request->client_id && in_array($request->client_id, $accessibleIds)) {
                $query->where('client_id', $request->client_id);
            } else {
                $query->where(function ($q) use ($accessibleIds) {
                    $q->whereIn('client_id', $accessibleIds)
                        ->orWhereNull('client_id');
                });
            }
        }

        $data = $query
            ->when($request->category, function ($query) use ($request) {
                return $query->where('category', $request->category);
            })
            ->when($request->search, function ($query) use ($request) {
                return $query->where(function ($q) use ($request) {
                    $q->where('number', 'like', '%' . $request->search . '%')
                        ->orWhere('sap_po_number', 'like', '%' . $request->search . '%')
                        ->orWhere('ntt_dn_number', 'like', '%' . $request->search . '%')
                        ->orWhere('tks_dn_number', 'like', '%' . $request->search . '%')
                        ->orWhere('tks_invoice_number', 'like', '%' . $request->search . '%')
                        ->orWhere('rma_number', 'like', '%' . $request->search . '%')
                        ->orWhere('itsm_number', 'like', '%' . $request->search . '%')
                        ->orWhereHas('details', function ($dq) use ($request) {
                            $dq->where('serial_number', 'like', '%' . $request->search . '%')
                                ->orWhere('part_name', 'like', '%' . $request->search . '%')
                                ->orWhere('part_number', 'like', '%' . $request->search . '%');
                        });
                });
            })
            ->latest()
            ->paginate(15);

        $clients = Client::all();
        $categories = ['Spare Write Off', 'Spare from/to Loan', 'RMA', 'Faulty', 'Spare from/to Replacement', 'Spare Migration'];

        return view('outbound.index', compact('title', 'data', 'clients', 'categories'));
    }

    public function create(): View
    {
        return $this->createSpare();
    }

    public function createSpare(): View
    {
        $client = Client::all();
        $title = "Create Outbound Spare";
        $storeUrl = route('outbound.store.spare');
        $defaultCategory = 'Spare from/to Loan';
        $defaultRequestType = 'Loan';
        return view('outbound.create', compact('title', 'client', 'storeUrl', 'defaultCategory', 'defaultRequestType'));
    }

    public function createFaulty(): View
    {
        $client = Client::all();
        $title = "Create Outbound Faulty";
        $storeUrl = route('outbound.store.faulty');
        $defaultCategory = 'Faulty';
        $defaultRequestType = 'RMA';
        return view('outbound.create', compact('title', 'client', 'storeUrl', 'defaultCategory', 'defaultRequestType'));
    }

    public function createRma(): View
    {
        $client = Client::all();
        $title = "Create Outbound RMA";
        $storeUrl = route('outbound.store.rma');
        $defaultCategory = 'RMA';
        $defaultRequestType = 'RMA';
        return view('outbound.create', compact('title', 'client', 'storeUrl', 'defaultCategory', 'defaultRequestType'));
    }

    public function createWriteOff(): View
    {
        $client = Client::all();
        $title = "Create Outbound Write Off";
        $storeUrl = route('outbound.store.write-off');
        $defaultCategory = 'Spare Write Off';
        $defaultRequestType = 'Spare Write Off';
        return view('outbound.create', compact('title', 'client', 'storeUrl', 'defaultCategory', 'defaultRequestType'));
    }

    public function show($id): View
    {
        $outbound = Outbound::with(['client', 'details', 'invoices'])->findOrFail($id);
        $title = 'Outbound Detail';
        return view('outbound.show', compact('title', 'outbound'));
    }

    public function printPdf($id): View
    {
        $outbound = Outbound::with(['client', 'details.inventory'])->findOrFail($id);
        // We will just render a view for printing
        $title = 'Outbound Report';
        return view('outbound.pdf', compact('title', 'outbound'));
    }

    public function storeSpare(Request $request)
    {
        return $this->storeOutbound($request, 'Spare');
    }

    public function storeFaulty(Request $request)
    {
        return $this->storeOutbound($request, 'Faulty');
    }

    public function storeRma(Request $request)
    {
        return $this->storeOutbound($request, 'RMA');
    }

    public function storeWriteOff(Request $request)
    {
        return $this->storeOutbound($request, 'Write-off');
    }

    private static function getRomanMonth($month)
    {
        $roman = [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII'
        ];
        return $roman[(int)$month] ?? 'I';
    }

    public static function generateOutboundNumber(): string
    {
        $year = date('Y');
        $monthRoman = self::getRomanMonth(date('n'));
        $format = "/DN/WH/$monthRoman/$year";

        $lastOutbound = Outbound::where('number', 'like', "%$format")->orderBy('number', 'desc')->first();
        $lastSerial = 0;
        if ($lastOutbound) {
            $parts = explode('/', $lastOutbound->number);
            $lastSerial = (int) $parts[0];
        }
        $newSerial = str_pad($lastSerial + 1, 6, '0', STR_PAD_LEFT);
        return "$newSerial$format";
    }

    public static function generateTksDnNumber(): string
    {
        $year = date('Y');
        $monthRoman = self::getRomanMonth(date('n'));
        $format = "/DN/WH/$monthRoman/$year";

        $lastOutbound = Outbound::where('tks_dn_number', 'like', "%$format")->orderBy('tks_dn_number', 'desc')->first();
        $lastSerial = 0;
        if ($lastOutbound) {
            $parts = explode('/', $lastOutbound->tks_dn_number);
            $lastSerial = (int) $parts[0];
        }
        $newSerial = str_pad($lastSerial + 1, 6, '0', STR_PAD_LEFT);
        return "$newSerial$format";
    }

    private function storeOutbound(Request $request, $defaultCategory)
    {
        $request->validate([
            'client_id' => 'nullable',
            'outbound_date' => 'required',
            'outbound_by' => 'required',
            'products' => 'required|array|min:1',
        ]);

        try {
            DB::beginTransaction();

            $outbound = Outbound::create([
                'category' => $request->post('category') ?? $defaultCategory,
                'request_type' => $request->post('request_type'),
                'ntt_requestor' => $request->post('ntt_requestor'),
                'request_date' => $request->post('request_date'),
                'sap_po_number' => $request->post('sap_po_number'),
                'client_id' => $request->post('client_id') ?: null,
                'client_contact' => $request->post('client_contact'),
                'pickup_address' => $request->post('pickup_address'),
                'number' => $request->post('number') ?? self::generateOutboundNumber(), // PO# system ref
                'ntt_dn_number' => $request->post('ntt_dn_number'),
                'tks_dn_number' => $request->post('tks_dn_number') ?? self::generateTksDnNumber(),
                'tks_invoice_number' => $request->post('tks_invoice_number'),
                'rma_number' => $request->post('rma_number'),
                'itsm_number' => $request->post('itsm_number'),
                'qty' => count($request->post('products')),
                'status' => 'new',
                'outbound_date' => $request->post('outbound_date'),
                'outbound_by' => $request->post('outbound_by'),
                'remarks' => $request->post('remarks'),
            ]);

            foreach ($request->post('products') as $product) {
                $inventory = \App\Models\Inventory::where('serial_number', $product['serialNumber'])->first();
                $inventoryId = $inventory ? $inventory->id : null;

                OutboundDetail::create([
                    'outbound_id' => $outbound->id,
                    'product_id' => $product['product_id'] ?? 0,
                    'part_name' => $product['partName'],
                    'part_number' => $product['partNumber'],
                    'description' => $product['partDescription'] ?? '',
                    'qty' => 1,
                    'serial_number' => $product['serialNumber'],
                    'old_serial_number' => $product['oldSerialNumber'] ?? null,
                    'condition' => $product['condition'] ?? ($inventory->condition ?? 'Good'),
                ]);

                // Record Unified History

                \App\Models\InventoryHistory::create([
                    'inventory_id' => $inventoryId,
                    'serial_number' => $product['serialNumber'],
                    'type' => 'Outbound',
                    'category' => $outbound->category,
                    'reference_number' => $outbound->number ?? $outbound->tks_dn_number,
                    'description' => "Item shipped out via {$outbound->category} to " . ($outbound->client?->name ?? 'Client') . (isset($product['oldSerialNumber']) && $product['oldSerialNumber'] ? " - Replacing SN: {$product['oldSerialNumber']}" : ""),
                    'user' => $outbound->outbound_by,
                ]);

                // Update Inventory
                if ($inventory) {
                    $inventoryStatus = 'Shipped / Outbound'; // Default fallback

                    switch ($outbound->category) {
                        case 'RMA':
                        case 'Spare from/to Replacement':
                        case 'Spare from Replacement':
                        case 'Spare to Replacement':
                            $inventoryStatus = 'Out for Replacement/ Support';
                            break;
                        case 'Spare from/to Loan':
                        case 'Spare from Loan':
                        case 'Spare to Loan':
                        case 'Loan':
                            $inventoryStatus = 'Out for Loan';
                            break;
                        case 'Faulty':
                        case 'Out for Return':
                            $inventoryStatus = 'Out for Return';
                            break;
                        case 'Spare Write Off':
                        case 'Spare Write-off':
                        case 'Write-off':
                            $inventoryStatus = 'Write-off';
                            break;
                        case 'Spare Migration':
                        case 'New PO':
                            $inventoryStatus = 'Shipped / Outbound';
                            break;
                    }

                    $inventory->update([
                        'qty' => 0,
                        'status' => $inventoryStatus,
                        'last_movement_date' => now()
                    ]);
                }
            }

            DB::commit();
            return response()->json(['status' => true]);
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $err->getMessage()]);
        }
    }
    /**
     * Map outbound category to inventory status
     */
    private function getOutboundStatus(string $category): string
    {
        return match ($category) {
            'RMA', 'Spare from/to Replacement', 'Spare from Replacement', 'Spare to Replacement'
                => 'Out for Replacement/ Support',
            'Spare from/to Loan', 'Spare from Loan', 'Spare to Loan', 'Loan'
                => 'Out for Loan',
            'Faulty', 'Out for Return'
                => 'Out for Return',
            'Spare Write Off', 'Spare Write-off', 'Write-off'
                => 'Write-off',
            default => 'Shipped / Outbound',
        };
    }

    /**
     * Show Edit Outbound page
     */
    public function edit($id): View
    {
        $outbound = Outbound::with(['details.inventory', 'client'])->findOrFail($id);

        if ($outbound->status === 'cancel') {
            return redirect()->route('outbound.show', $id)
                ->with('error', 'Tidak bisa mengedit outbound yang sudah di-cancel.');
        }

        $title = 'Edit Outbound';
        $client = \App\Models\Client::all();
        return view('outbound.edit', compact('title', 'outbound', 'client'));
    }

    /**
     * Update Outbound items (add/remove SNs)
     */
    public function updateItems(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'removed_sns' => 'nullable|array',
            'added_sns'   => 'nullable|array',
        ]);

        try {
            DB::beginTransaction();

            $outbound = Outbound::with('details')->findOrFail($id);

            if ($outbound->status === 'cancel') {
                throw new \RuntimeException('Outbound sudah di-cancel, tidak bisa diedit.');
            }

            $removedSns = $request->post('removed_sns', []);
            $addedSns   = $request->post('added_sns', []);
            $userName   = Auth::user()->name;
            $status     = $this->getOutboundStatus($outbound->category);

            // --- Process removed items (return to inventory) ---
            foreach ($removedSns as $sn) {
                $detail = OutboundDetail::where('outbound_id', $id)
                    ->where('serial_number', $sn)
                    ->first();

                if (!$detail) continue;

                $inventory = \App\Models\Inventory::where('serial_number', $sn)->first();

                if ($inventory) {
                    $inventory->update([
                        'qty'                => 1,
                        'status'             => 'available',
                        'last_movement_date' => now()
                    ]);
                }

                \App\Models\InventoryHistory::create([
                    'inventory_id'     => $inventory?->id,
                    'serial_number'    => $sn,
                    'type'             => 'Movement',
                    'category'         => 'Edit Outbound',
                    'reference_number' => $outbound->number ?? $outbound->tks_dn_number,
                    'description'      => "Item dikembalikan ke inventory (dihapus dari Outbound {$outbound->number})",
                    'user'             => $userName,
                ]);

                $detail->delete();
            }

            // --- Process added items (check out from inventory) ---
            foreach ($addedSns as $snData) {
                $sn = is_string($snData) ? $snData : ($snData['serial_number'] ?? '');

                if (empty($sn)) continue;

                // Prevent adding SN that's already in this outbound
                $alreadyExists = OutboundDetail::where('outbound_id', $id)
                    ->where('serial_number', $sn)
                    ->exists();
                if ($alreadyExists) continue;

                $inventory = \App\Models\Inventory::where('serial_number', $sn)
                    ->where('qty', '>', 0)
                    ->first();

                if (!$inventory) {
                    throw new \RuntimeException("Item SN {$sn} tidak tersedia atau stok habis.");
                }

                OutboundDetail::create([
                    'outbound_id'  => $outbound->id,
                    'product_id'   => $inventory->product_id,
                    'part_name'    => $inventory->part_name,
                    'part_number'  => $inventory->part_number,
                    'description'  => $inventory->part_description,
                    'qty'          => 1,
                    'serial_number' => $sn,
                    'condition'    => $inventory->condition,
                ]);

                $inventory->update([
                    'qty'                => 0,
                    'status'             => $status,
                    'last_movement_date' => now()
                ]);

                \App\Models\InventoryHistory::create([
                    'inventory_id'     => $inventory->id,
                    'serial_number'    => $sn,
                    'type'             => 'Outbound',
                    'category'         => $outbound->category,
                    'reference_number' => $outbound->number ?? $outbound->tks_dn_number,
                    'description'      => "Item ditambahkan ke Outbound {$outbound->number} (edit)",
                    'user'             => $userName,
                ]);
            }

            // Update qty
            $newQty = $outbound->details()->count();
            $outbound->update(['qty' => max(0, $newQty)]);

            DB::commit();
            return response()->json(['status' => true]);
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $err->getMessage()]);
        }
    }

    public function cancel(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            DB::beginTransaction();

            $outbound = Outbound::with('details')->findOrFail($request->post('id'));

            // Check if already cancelled
            if ($outbound->status === 'cancel') {
                return response()->json(['status' => false, 'message' => 'This outbound is already cancelled.']);
            }

            foreach ($outbound->details as $detail) {
                // Find inventory record
                $inventory = \App\Models\Inventory::where('serial_number', $detail->serial_number)->first();

                if ($inventory) {
                    // Update Inventory
                    $inventory->update([
                        'qty' => 1,
                        'status' => 'available',
                        'last_movement_date' => now()
                    ]);

                    // Record unified history for the cancellation
                    \App\Models\InventoryHistory::create([
                        'inventory_id' => $inventory->id,
                        'serial_number' => $detail->serial_number,
                        'type' => 'Movement',
                        'category' => 'Cancel Outbound',
                        'reference_number' => $outbound->number ?? $outbound->tks_dn_number,
                        'description' => "Item returned to inventory due to Outbound cancellation ({$outbound->category})",
                        'user' => \Illuminate\Support\Facades\Auth::user()->name,
                    ]);
                }
            }

            // Update Outbound status
            $outbound->update(['status' => 'cancel']);

            DB::commit();
            return response()->json(['status' => true]);
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $err->getMessage()]);
        }
    }

    // ─────────────────────────────────────────────
    // RELOKASI
    // ─────────────────────────────────────────────

    public function indexRelokasi(Request $request): View
    {
        $title = 'Relokasi';
        $query = Outbound::with('client')->where('category', 'Relokasi');
        $user = Auth::user();

        if ($user->isAdminWMS()) {
            if ($request->client_id) {
                $query->where('client_id', $request->client_id);
            }
        } else {
            $accessibleIds = $user->getAccessibleClientIds();
            $query->where(function ($q) use ($accessibleIds) {
                $q->whereIn('client_id', $accessibleIds)->orWhereNull('client_id');
            });
        }

        $data = $query
            ->when($request->search, function ($q) use ($request) {
                return $q->where(function ($inner) use ($request) {
                    $inner->where('number', 'like', '%' . $request->search . '%')
                        ->orWhere('tks_dn_number', 'like', '%' . $request->search . '%')
                        ->orWhere('pickup_address', 'like', '%' . $request->search . '%')
                        ->orWhere('from_address', 'like', '%' . $request->search . '%')
                        ->orWhereHas('details', function ($dq) use ($request) {
                            $dq->where('serial_number', 'like', '%' . $request->search . '%')
                                ->orWhere('part_name', 'like', '%' . $request->search . '%')
                                ->orWhere('part_number', 'like', '%' . $request->search . '%');
                        });
                });
            })
            ->latest()
            ->paginate(15);

        $clients = Client::all();

        return view('outbound.relokasi.index', compact('title', 'data', 'clients'));
    }

    public function createRelokasi(): View
    {
        $title = 'Create Relokasi';
        return view('outbound.relokasi.create', compact('title'));
    }

    public function showRelokasi($id): View
    {
        $outbound = Outbound::with(['details', 'client'])->where('category', 'Relokasi')->findOrFail($id);

        // Build relocation chain per serial number from inventory history
        $histories = \App\Models\InventoryHistory::whereIn('serial_number', $outbound->details->pluck('serial_number'))
            ->where('category', 'Relokasi')
            ->orderBy('created_at')
            ->get()
            ->groupBy('serial_number');

        $title = 'Relokasi Detail';
        return view('outbound.relokasi.show', compact('title', 'outbound', 'histories'));
    }

    public function editRelokasi($id): View
    {
        $outbound = Outbound::with(['details', 'client'])
            ->where('category', 'Relokasi')
            ->findOrFail($id);

        if ($outbound->status === 'cancel') {
            return redirect()->route('outbound.relokasi.show', $id)
                ->with('error', 'Relokasi yang sudah dibatalkan tidak bisa diedit.');
        }

        $title = 'Edit Relokasi';
        $clients = Client::all();

        return view('outbound.relokasi.edit', compact('title', 'outbound', 'clients'));
    }

    public function updateRelokasi(Request $request, $id): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'from_address'   => 'required|string',
            'from_contact'   => 'nullable|string|max:255',
            'pickup_address' => 'required|string',
            'to_contact'     => 'nullable|string|max:255',
            'outbound_date'  => 'required|date',
            'outbound_by'    => 'required|string|max:255',
            'tks_dn_number'  => 'nullable|string|max:255',
            'client_id'      => 'nullable|integer',
            'remarks'        => 'nullable|string',
        ]);

        $outbound = Outbound::where('category', 'Relokasi')->findOrFail($id);

        if ($outbound->status === 'cancel') {
            return response()->json(['status' => false, 'message' => 'Relokasi sudah dibatalkan.']);
        }

        $outbound->update($request->only([
            'from_address', 'from_contact', 'pickup_address', 'to_contact',
            'outbound_date', 'outbound_by', 'tks_dn_number', 'client_id', 'remarks',
        ]));

        return response()->json(['status' => true]);
    }

    public function printRelokasi($id): View
    {
        $outbound = Outbound::with(['details', 'client'])
            ->where('category', 'Relokasi')
            ->findOrFail($id);

        $title = 'Relokasi';
        return view('outbound.relokasi.pdf', compact('title', 'outbound'));
    }

    public function storeRelokasi(Request $request)
    {
        $request->validate([
            'from_address'  => 'required',
            'from_contact'  => 'nullable|string|max:255',
            'pickup_address' => 'required',
            'to_contact'    => 'nullable|string|max:255',
            'outbound_date' => 'required',
            'outbound_by'   => 'required',
            'products'      => 'required|array|min:1',
        ]);

        try {
            DB::beginTransaction();

            $outbound = Outbound::create([
                'category'       => 'Relokasi',
                'request_type'   => 'Relokasi',
                'client_id'      => $request->post('client_id') ?: null,
                'number'         => self::generateOutboundNumber(),
                'tks_dn_number'  => $request->post('tks_dn_number') ?: self::generateTksDnNumber(),
                'from_address'   => $request->post('from_address'),
                'from_contact'   => $request->post('from_contact'),
                'pickup_address' => $request->post('pickup_address'),
                'to_contact'     => $request->post('to_contact'),
                'qty'            => count($request->post('products')),
                'status'         => 'new',
                'outbound_date'  => $request->post('outbound_date'),
                'outbound_by'    => $request->post('outbound_by'),
                'remarks'        => $request->post('remarks'),
            ]);

            foreach ($request->post('products') as $product) {
                $inventory = \App\Models\Inventory::where('serial_number', $product['serialNumber'])->first();

                OutboundDetail::create([
                    'outbound_id'   => $outbound->id,
                    'product_id'    => $product['product_id'] ?? 0,
                    'part_name'     => $product['partName'],
                    'part_number'   => $product['partNumber'],
                    'description'   => $product['partDescription'] ?? '',
                    'qty'           => 1,
                    'serial_number' => $product['serialNumber'],
                    'condition'     => $product['condition'] ?? ($inventory?->condition ?? 'Good'),
                ]);

                \App\Models\InventoryHistory::create([
                    'inventory_id'     => $inventory?->id,
                    'serial_number'    => $product['serialNumber'],
                    'type'             => 'Outbound',
                    'category'         => 'Relokasi',
                    'reference_number' => $outbound->tks_dn_number ?? $outbound->number,
                    'description'      => "Item direlokasi dari {$outbound->from_address} ke {$outbound->pickup_address}",
                    'user'             => $outbound->outbound_by,
                    'from_location'    => $outbound->from_address,
                    'to_location'      => $outbound->pickup_address,
                ]);

                if ($inventory) {
                    $inventory->update([
                        'qty'                => 0,
                        'status'             => 'On Relocation',
                        'last_movement_date' => now(),
                    ]);
                }
            }

            DB::commit();
            return response()->json(['status' => true]);
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $err->getMessage()]);
        }
    }

    public function cancelRelokasi(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            DB::beginTransaction();

            $outbound = Outbound::with('details')
                ->where('category', 'Relokasi')
                ->findOrFail($request->post('id'));

            if ($outbound->status === 'cancel') {
                return response()->json(['status' => false, 'message' => 'Relokasi ini sudah dibatalkan.']);
            }

            foreach ($outbound->details as $detail) {
                $sn = $detail->serial_number;
                $inventory = \App\Models\Inventory::where('serial_number', $sn)->first();

                // If another active relokasi still contains this SN → keep On Relocation
                $hasOtherRelokasi = OutboundDetail::where('serial_number', $sn)
                    ->whereHas('outbound', function ($q) use ($outbound) {
                        $q->where('category', 'Relokasi')
                            ->where('status', '!=', 'cancel')
                            ->where('id', '!=', $outbound->id);
                    })
                    ->exists();

                $restoreStatus = $hasOtherRelokasi ? 'On Relocation' : 'available';
                $restoreQty    = $hasOtherRelokasi ? 0 : 1;

                if ($inventory) {
                    $inventory->update([
                        'qty'                => $restoreQty,
                        'status'             => $restoreStatus,
                        'last_movement_date' => now(),
                    ]);

                    \App\Models\InventoryHistory::create([
                        'inventory_id'     => $inventory->id,
                        'serial_number'    => $sn,
                        'type'             => 'Movement',
                        'category'         => 'Cancel Relokasi',
                        'reference_number' => $outbound->tks_dn_number ?? $outbound->number,
                        'description'      => "Relokasi ({$outbound->from_address} → {$outbound->pickup_address}) dibatalkan. Status dikembalikan ke: {$restoreStatus}",
                        'user'             => Auth::user()->name,
                    ]);
                }
            }

            $outbound->update(['status' => 'cancel']);

            DB::commit();
            return response()->json(['status' => true]);
        } catch (\Throwable $err) {
            DB::rollBack();
            return response()->json(['status' => false, 'message' => $err->getMessage()]);
        }
    }

    public function getInventoryRelokasi(Request $request)
    {
        // Statuses that mean "already outbounded via another transaction" — shown with a warning flag
        $outboundedStatuses = [
            'Shipped / Outbound',
            'Out for Replacement/ Support',
            'Out for Loan',
            'Out for Return',
        ];

        try {
            // Include: available (qty>0), On Relocation (multi-hop), AND already-OB items (flagged)
            // Exclude only: Write-off, staging
            $query = \App\Models\Inventory::with(['storageLevel.bin.rak.zone', 'brand', 'productGroup'])
                ->where(function ($q) use ($outboundedStatuses) {
                    $q->where('qty', '>', 0)                      // available di WH
                        ->orWhereIn('status', array_merge(
                            $outboundedStatuses,
                            ['On Relocation']
                        ));
                })
                ->whereNotIn('status', ['Write-off', 'staging']);

            if ($request->search) {
                $s = $request->search;
                $query->where(function ($q) use ($s) {
                    $q->where('unique_id', 'like', "%$s%")
                        ->orWhere('serial_number', 'like', "%$s%")
                        ->orWhere('part_name', 'like', "%$s%")
                        ->orWhere('part_number', 'like', "%$s%");
                });
            }

            $serialNumbersInput = $request->get('serial_numbers');
            $isSerialNumberLookup = false;
            if ($serialNumbersInput) {
                $sns = preg_split('/[\r\n,;]+/', $serialNumbersInput);
                $sns = array_map('trim', $sns);
                $sns = array_filter($sns, fn($v) => $v !== '');
                if (!empty($sns)) {
                    $query->whereIn('serial_number', $sns);
                    $isSerialNumberLookup = true;
                }
            }

            if ($request->exclude_ids && $request->exclude_ids !== '') {
                $excludeIds = explode(',', $request->exclude_ids);
                $query->whereNotIn('id', $excludeIds);
            }

            $data = $query->latest()
                ->when(!$isSerialNumberLookup, fn($q) => $q->limit(50))
                ->get()
                ->map(function ($item) use ($outboundedStatuses) {
                    $location = 'N/A';
                    if ($item->storageLevel && $item->storageLevel->bin && $item->storageLevel->bin->rak && $item->storageLevel->bin->rak->zone) {
                        $location = $item->storageLevel->bin->rak->zone->name . '-' .
                            $item->storageLevel->bin->rak->name . '-' .
                            $item->storageLevel->bin->name . '-' .
                            $item->storageLevel->name;
                    }
                    return [
                        'id'               => $item->id,
                        'unique_id'        => $item->unique_id,
                        'part_name'        => $item->part_name,
                        'part_number'      => $item->part_number,
                        'part_description' => $item->part_description,
                        'serial_number'    => $item->serial_number,
                        'brand'            => $item->brand ? $item->brand->name : '-',
                        'product_group'    => $item->productGroup ? $item->productGroup->name : '-',
                        'condition'        => $item->condition,
                        'status'           => $item->status,
                        'location'         => $location,
                        'is_outbounded'    => in_array($item->status, $outboundedStatuses),
                    ];
                });

            return response()->json($data);
        } catch (\Throwable $e) {
            return response()->json(['error' => true, 'message' => $e->getMessage()], 500);
        }
    }

    // ─────────────────────────────────────────────

    public function getInventory(Request $request)
    {
        try {
            $clientId = $request->get('client_id');
            $query = \App\Models\Inventory::with(['storageLevel.bin.rak.zone', 'brand', 'productGroup', 'details.inboundDetail.inbound'])
                ->where('qty', '>', 0)
                ->when(!in_array($request->category, ['RMA', 'Faulty', 'Spare from/to Replacement']), function ($query) {
                    return $query->where('condition', '!=', 'faulty');
                })
                ->whereNotIn('status', [
                    'Shipped / Outbound',
                    'Out for Replacement/ Support',
                    'Out for Loan',
                    'Out for Return',
                    'Write-off',
                    'staging'
                ]);

            if ($clientId) {
                $query->where(function ($q) use ($clientId) {
                    $q->where('client_id', $clientId)
                        ->orWhereNull('client_id');
                });
            } else {
                // If category is RMA, Faulty, or Loan, don't strictly filter by NULL client
                // because items usually belong to a client but the UI might hide the client selector
                if (!in_array($request->category, ['RMA', 'Faulty', 'Spare from/to Replacement', 'Spare from/to Loan'])) {
                    $query->whereNull('client_id');
                }
            }

            if ($request->search) {
                $s = $request->search;
                $query->where(function ($q) use ($s) {
                    $q->where('unique_id', 'like', "%$s%")
                        ->orWhere('serial_number', 'like', "%$s%")
                        ->orWhere('part_name', 'like', "%$s%")
                        ->orWhere('part_number', 'like', "%$s%");
                });
            }

            // Filter by SAP PO# (from originating inbound)
            if ($request->po) {
                $po = $request->po;
                $query->whereHas('details.inboundDetail.inbound', function ($q) use ($po) {
                    $q->where('sap_po_number', 'like', "%$po%");
                });
            }

            // Bulk lookup by exact serial numbers (from paste feature)
            $serialNumbersInput = $request->get('serial_numbers');
            $isSerialNumberLookup = false;
            if ($serialNumbersInput) {
                $sns = preg_split('/[\r\n,;]+/', $serialNumbersInput);
                $sns = array_map('trim', $sns);
                $sns = array_filter($sns, fn($v) => $v !== '');
                if (!empty($sns)) {
                    $query->whereIn('serial_number', $sns);
                    $isSerialNumberLookup = true;
                }
            }

            if ($request->exclude_ids && $request->exclude_ids !== '') {
                $excludeIds = explode(',', $request->exclude_ids);
                $query->whereNotIn('id', $excludeIds);
            }

            $data = $query->latest()
                ->when(!$isSerialNumberLookup, fn($q) => $q->limit($request->po ? 1000 : 50))
                ->get()
                ->map(function ($item) {
                $location = 'N/A';
                if ($item->storageLevel && $item->storageLevel->bin && $item->storageLevel->bin->rak && $item->storageLevel->bin->rak->zone) {
                    $location = $item->storageLevel->bin->rak->zone->name . '-' .
                        $item->storageLevel->bin->rak->name . '-' .
                        $item->storageLevel->bin->name . '-' .
                        $item->storageLevel->name;
                }

                $inbound = $item->details->first()?->inboundDetail?->inbound;

                return [
                    'id' => $item->id,
                    'unique_id' => $item->unique_id,
                    'part_name' => $item->part_name,
                    'part_number' => $item->part_number,
                    'part_description' => $item->part_description,
                    'serial_number' => $item->serial_number,
                    'brand' => ($item->brand ? $item->brand->name : '-'),
                    'product_group' => ($item->productGroup ? $item->productGroup->name : '-'),
                    'condition' => $item->condition,
                    'status' => $item->status,
                    'location' => $location,
                    'sap_po_number' => $inbound?->sap_po_number,
                    'inbound_number' => $inbound?->number
                ];
            });

            return response()->json($data);
        } catch (\Throwable $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage(),
                'line' => $e->getLine()
            ], 500);
        }
    }
}
