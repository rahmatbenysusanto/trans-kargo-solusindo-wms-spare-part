<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\OtherCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OtherCaseController extends Controller
{
    public function index(Request $request): View
    {
        $title = 'Other Case';
        $query = OtherCase::with('client');
        $user = Auth::user();

        if ($user->isAdminWMS()) {
            if ($request->client_id) {
                $query->where('client_id', $request->client_id);
            }
        } else {
            $query->where(function ($q) use ($user) {
                $q->whereIn('client_id', $user->getAccessibleClientIds())
                    ->orWhereNull('client_id');
            });
        }

        $data = $query
            ->when($request->case_type, fn ($q) => $q->where('case_type', $request->case_type))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($inner) use ($request) {
                    $inner->where('dn_number', 'like', '%'.$request->search.'%')
                        ->orWhere('case_type', 'like', '%'.$request->search.'%')
                        ->orWhere('recipient_name', 'like', '%'.$request->search.'%')
                        ->orWhere('outbound_by', 'like', '%'.$request->search.'%')
                        ->orWhereHas('details', function ($dq) use ($request) {
                            $dq->where('part_name', 'like', '%'.$request->search.'%')
                                ->orWhere('part_number', 'like', '%'.$request->search.'%')
                                ->orWhere('serial_number', 'like', '%'.$request->search.'%');
                        });
                });
            })
            ->latest()
            ->paginate(15);

        $clients = Client::orderBy('name')->get();
        $caseTypes = OtherCase::distinct()->orderBy('case_type')->pluck('case_type');

        return view('outbound.other-case.index', compact('title', 'data', 'clients', 'caseTypes'));
    }

    public function create(): View
    {
        $title = 'Create Other Case';
        $clients = Auth::user()->getAvailableClients();

        return view('outbound.other-case.create', compact('title', 'clients'));
    }

    public function store(Request $request): \Illuminate\Http\JsonResponse
    {
        $request->validate([
            'case_type' => 'required|string|max:100',
            'client_id' => 'nullable|integer|exists:client,id',
            'recipient_name' => 'required|string|max:255',
            'recipient_address' => 'nullable|string',
            'outbound_date' => 'required|date',
            'outbound_by' => 'required|string|max:255',
            'remarks' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.part_name' => 'required|string|max:255',
            'items.*.part_number' => 'nullable|string|max:255',
            'items.*.description' => 'nullable|string',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.serial_number' => 'nullable|string|max:255',
        ]);

        $user = Auth::user();
        $clientId = $request->post('client_id') ?: null;
        if ($clientId && ! $user->isAdminWMS() && ! in_array((int) $clientId, $user->getAccessibleClientIds())) {
            return response()->json(['status' => false, 'message' => 'Client tidak dapat diakses.']);
        }

        try {
            DB::beginTransaction();

            $items = $request->post('items');

            $otherCase = OtherCase::create([
                'dn_number' => self::generateDnNumber(),
                'case_type' => $request->post('case_type'),
                'client_id' => $clientId,
                'recipient_name' => $request->post('recipient_name'),
                'recipient_address' => $request->post('recipient_address'),
                'outbound_date' => $request->post('outbound_date'),
                'outbound_by' => $request->post('outbound_by'),
                'qty' => array_sum(array_column($items, 'qty')),
                'remarks' => $request->post('remarks'),
                'status' => 'new',
            ]);

            foreach ($items as $item) {
                $otherCase->details()->create([
                    'part_name' => $item['part_name'],
                    'part_number' => $item['part_number'] ?? null,
                    'description' => $item['description'] ?? null,
                    'qty' => $item['qty'],
                    'serial_number' => $item['serial_number'] ?? null,
                ]);
            }

            DB::commit();

            return response()->json(['status' => true, 'id' => $otherCase->id]);
        } catch (\Throwable $err) {
            DB::rollBack();

            return response()->json(['status' => false, 'message' => $err->getMessage()]);
        }
    }

    public function show($id): View
    {
        $otherCase = OtherCase::with(['details', 'client'])->findOrFail($id);
        $title = 'Other Case';

        return view('outbound.other-case.show', compact('title', 'otherCase'));
    }

    public function print($id): View
    {
        $otherCase = OtherCase::with(['details', 'client'])->findOrFail($id);
        $title = 'Other Case';

        return view('outbound.other-case.pdf', compact('title', 'otherCase'));
    }

    public function cancel(Request $request): \Illuminate\Http\JsonResponse
    {
        try {
            DB::beginTransaction();

            $otherCase = OtherCase::findOrFail($request->post('id'));

            if ($otherCase->status === 'cancel') {
                return response()->json(['status' => false, 'message' => 'Other Case ini sudah dibatalkan.']);
            }

            $otherCase->update(['status' => 'cancel']);

            DB::commit();

            return response()->json(['status' => true]);
        } catch (\Throwable $err) {
            DB::rollBack();

            return response()->json(['status' => false, 'message' => $err->getMessage()]);
        }
    }

    public static function generateDnNumber(): string
    {
        $year = date('Y');
        $monthRoman = OutboundController::getRomanMonth(date('n'));
        $format = "/DN-OTH/WH/$monthRoman/$year";

        $last = OtherCase::where('dn_number', 'like', "%$format")->orderBy('dn_number', 'desc')->first();
        $lastSerial = 0;
        if ($last) {
            $parts = explode('/', $last->dn_number);
            $lastSerial = (int) $parts[0];
        }
        $newSerial = str_pad($lastSerial + 1, 6, '0', STR_PAD_LEFT);

        return "$newSerial$format";
    }
}
