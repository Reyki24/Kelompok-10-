<?php

namespace App\Http\Controllers;

use App\Models\DepositRequest;
use App\Models\DepositRequestInspection;
use App\Models\User;
use App\Models\WasteType;
use App\Services\DepositRequestService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PetugasController extends Controller
{
    public function dashboard(Request $request): View
    {
        if ($shell = $this->asyncShell($request, 'Dashboard Petugas', 'Dashboard', 'dashboard')) {
            return $shell;
        }

        $petugas = $request->user();
        abort_unless($petugas instanceof User, 403);

        $waiting = DepositRequest::query()
            ->whereIn('status', [DepositRequest::STATUS_WAITING, DepositRequest::STATUS_REVISION]);
        $assigned = DepositRequest::query()
            ->where('status', DepositRequest::STATUS_INSPECTING)
            ->where('inspected_by', $petugas->id);
        $pendingAdmin = DepositRequest::query()
            ->where('status', DepositRequest::STATUS_PENDING_ADMIN)
            ->where('inspected_by', $petugas->id);

        $recentRequests = (clone $waiting)
            ->with(['user', 'wasteType'])
            ->latest('request_date')
            ->take(5)
            ->get();
        $recentInspections = DepositRequestInspection::query()
            ->with(['depositRequest.user', 'depositRequest.wasteType', 'actualWasteType'])
            ->where('inspected_by', $petugas->id)
            ->latest('inspected_at')
            ->take(5)
            ->get();

        return view('petugas.dashboard', [
            'waitingCount' => $waiting->count(),
            'assignedCount' => $assigned->count(),
            'pendingAdminCount' => $pendingAdmin->count(),
            'completedCount' => DepositRequestInspection::query()
                ->where('inspected_by', $petugas->id)
                ->count(),
            'recentRequests' => $recentRequests,
            'recentInspections' => $recentInspections,
        ]);
    }

    public function requests(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:'.implode(',', [
                DepositRequest::STATUS_WAITING,
                DepositRequest::STATUS_REVISION,
                DepositRequest::STATUS_INSPECTING,
            ])],
        ]);

        if ($shell = $this->asyncShell($request, 'Pengajuan Setoran', 'Pengajuan Setoran', 'table')) {
            return $shell;
        }

        $petugas = $request->user();
        abort_unless($petugas instanceof User, 403);

        $requests = DepositRequest::query()
            ->with(['user', 'wasteType', 'inspector'])
            ->where(function (Builder $query) use ($petugas): void {
                $query->whereIn('status', [DepositRequest::STATUS_WAITING, DepositRequest::STATUS_REVISION])
                    ->orWhere(function (Builder $query) use ($petugas): void {
                        $query->where('status', DepositRequest::STATUS_INSPECTING)
                            ->where('inspected_by', $petugas->id);
                    });
            })
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('request_code', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('request_date', $date))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('request_date')
            ->paginate(10)
            ->withQueryString();

        return view('petugas.deposit-requests.index', compact('requests'));
    }

    public function inspections(Request $request): View
    {
        if ($shell = $this->asyncShell($request, 'Pemeriksaan Setoran', 'Pemeriksaan Setoran', 'table')) {
            return $shell;
        }

        $petugas = $request->user();
        abort_unless($petugas instanceof User, 403);

        $requests = DepositRequest::query()
            ->with(['user', 'wasteType'])
            ->where('status', DepositRequest::STATUS_INSPECTING)
            ->where('inspected_by', $petugas->id)
            ->latest('inspection_started_at')
            ->paginate(10)
            ->withQueryString();

        return view('petugas.inspections.index', compact('requests'));
    }

    public function showRequest(Request $request, DepositRequest $depositRequest): View
    {
        $petugas = $request->user();
        abort_unless($petugas instanceof User, 403);

        $isAvailable = $depositRequest->canBeInspected();
        $isAssignedToPetugas = $depositRequest->status === DepositRequest::STATUS_INSPECTING
            && $depositRequest->inspected_by === $petugas->id;
        abort_unless($isAvailable || $isAssignedToPetugas, 404);

        if ($shell = $this->asyncShell($request, 'Pemeriksaan Setoran', 'Detail Pemeriksaan', 'detail')) {
            return $shell;
        }

        $depositRequest->load(['user', 'wasteType', 'inspector']);
        $wastes = WasteType::query()->where('status', 'aktif')->orderBy('name')->get();

        return view('petugas.inspections.show', compact('depositRequest', 'wastes'));
    }

    public function startInspection(
        Request $request,
        DepositRequest $depositRequest,
        DepositRequestService $depositRequestService,
    ): RedirectResponse {
        $petugas = $request->user();
        abort_unless($petugas instanceof User, 403);

        $depositRequestService->startInspection($depositRequest, $petugas);

        return redirect()
            ->route('petugas.inspections.show', $depositRequest)
            ->with('success', 'Pemeriksaan dimulai. Lengkapi hasil timbang dan jenis sampah aktual.');
    }

    public function submitInspection(
        Request $request,
        DepositRequest $depositRequest,
        DepositRequestService $depositRequestService,
    ): RedirectResponse {
        $data = $request->validate([
            'actual_waste_type_id' => ['required', 'integer', 'exists:waste_types,id'],
            'actual_weight' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'inspection_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $petugas = $request->user();
        abort_unless($petugas instanceof User, 403);

        $depositRequestService->submitInspection(
            $depositRequest,
            $petugas,
            (int) $data['actual_waste_type_id'],
            (string) $data['actual_weight'],
            $data['inspection_note'] ?? null,
        );

        return redirect()
            ->route('petugas.requests.index')
            ->with('success', 'Hasil pemeriksaan berhasil dikirim kepada Admin untuk verifikasi akhir.');
    }

    public function history(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:'.implode(',', [
                DepositRequestInspection::STATUS_PENDING_ADMIN,
                DepositRequestInspection::STATUS_APPROVED,
                DepositRequestInspection::STATUS_REJECTED,
                DepositRequestInspection::STATUS_REVISION,
            ])],
        ]);

        if ($shell = $this->asyncShell($request, 'Riwayat Pemeriksaan', 'Riwayat Pemeriksaan', 'history')) {
            return $shell;
        }

        $petugas = $request->user();
        abort_unless($petugas instanceof User, 403);

        $inspections = DepositRequestInspection::query()
            ->with(['depositRequest.user', 'depositRequest.wasteType', 'actualWasteType', 'verifier'])
            ->where('inspected_by', $petugas->id)
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->whereHas('depositRequest', function (Builder $requestQuery) use ($search): void {
                    $requestQuery->where('request_code', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['date'] ?? null, fn (Builder $query, string $date) => $query->whereDate('inspected_at', $date))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('inspected_at')
            ->paginate(10)
            ->withQueryString();

        return view('petugas.inspections.history', compact('inspections'));
    }

    public function showHistory(Request $request, DepositRequestInspection $inspection): View
    {
        $petugas = $request->user();
        abort_unless($petugas instanceof User, 403);
        abort_unless($inspection->inspected_by === $petugas->id, 404);

        if ($shell = $this->asyncShell($request, 'Riwayat Pemeriksaan', 'Detail Riwayat', 'detail')) {
            return $shell;
        }

        $inspection->load([
            'depositRequest.user',
            'depositRequest.wasteType',
            'actualWasteType',
            'verifier',
        ]);

        return view('petugas.inspections.history-show', compact('inspection'));
    }
}
