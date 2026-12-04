<?php

namespace App\Http\Controllers;

use App\Models\BalanceTransaction;
use App\Models\Deposit;
use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use App\Models\WithdrawalRequest;
use App\Notifications\WithdrawalRequestStatusNotification;
use App\Services\DepositRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NasabahController extends Controller
{
    public function dashboard(Request $r)
    {
        if ($shell = $this->asyncShell($r, 'Dashboard Nasabah', 'Dashboard', 'customer-dashboard')) {
            return $shell;
        }

        $user = $r->user();
        $deposits = Deposit::where('user_id', $user->id)->where('status', 'berhasil');
        $recentDepositRequests = DepositRequest::query()
            ->where('user_id', $user->id)
            ->with('wasteType')
            ->latest('request_date')
            ->take(5)
            ->get();

        return view('nasabah.dashboard', ['user' => $user, 'totalSetoran' => (clone $deposits)->count(), 'totalBerat' => (float) (clone $deposits)->sum('weight'), 'totalNilai' => (float) (clone $deposits)->sum('total_amount'), 'recent' => (clone $deposits)->with('wasteType')->latest()->take(5)->get(), 'recentDepositRequests' => $recentDepositRequests]);
    }

    public function wastes(Request $request)
    {
        if ($shell = $this->asyncShell($request, 'Informasi Harga Sampah', 'Harga Sampah', 'cards')) {
            return $shell;
        }

        return view('nasabah.wastes', ['wastes' => WasteType::where('status', 'aktif')->get()]);
    }

    public function depositRequests(Request $request): View
    {
        if ($shell = $this->asyncShell($request, 'Pengajuan Setoran', 'Pengajuan Setoran', 'table')) {
            return $shell;
        }

        $depositRequests = DepositRequest::query()
            ->where('user_id', $request->user()->id)
            ->with('wasteType')
            ->latest('request_date')
            ->paginate(10);

        return view('nasabah.deposit-requests.index', compact('depositRequests'));
    }

    public function createDepositRequest(Request $request): View
    {
        if ($shell = $this->asyncShell($request, 'Ajukan Setoran', 'Ajukan Setoran', 'form')) {
            return $shell;
        }

        $wastes = WasteType::query()->where('status', 'aktif')->orderBy('name')->get();

        return view('nasabah.deposit-requests.create', compact('wastes'));
    }

    public function storeDepositRequest(Request $request, DepositRequestService $depositRequestService): RedirectResponse
    {
        $data = $request->validate([
            'waste_type_id' => ['required', 'integer', 'exists:waste_types,id'],
            'estimated_weight' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $customer = $request->user();

        abort_unless($customer instanceof User, 403);

        $depositRequestService->submit(
            $customer,
            (int) $data['waste_type_id'],
            (string) $data['estimated_weight'],
            $data['customer_note'] ?? null,
        );

        return redirect()
            ->route('nasabah.deposit-requests.index')
            ->with('success', 'Pengajuan setoran berhasil dikirim dan menunggu pemeriksaan Petugas.');
    }

    public function showDepositRequest(Request $request, DepositRequest $depositRequest): View
    {
        $this->ensureDepositRequestOwner($request, $depositRequest);

        if ($shell = $this->asyncShell($request, 'Detail Pengajuan Setoran', 'Detail Pengajuan', 'detail')) {
            return $shell;
        }

        $depositRequest->load([
            'wasteType',
            'actualWasteType',
            'inspector',
            'verifier',
            'deposit',
            'inspections' => fn ($query) => $query->with(['inspector', 'actualWasteType', 'verifier'])->latest('id'),
        ]);
        $latestInspection = $depositRequest->inspections->first();

        return view('nasabah.deposit-requests.show', compact('depositRequest', 'latestInspection'));
    }

    public function editDepositRequest(Request $request, DepositRequest $depositRequest): View
    {
        $this->ensureDepositRequestOwner($request, $depositRequest);
        abort_unless($depositRequest->status === DepositRequest::STATUS_REVISION, 403);

        if ($shell = $this->asyncShell($request, 'Perbaiki Pengajuan Setoran', 'Pengajuan Setoran', 'form')) {
            return $shell;
        }

        $depositRequest->load('wasteType');
        $wastes = WasteType::query()->where('status', 'aktif')->orderBy('name')->get();

        return view('nasabah.deposit-requests.edit', compact('depositRequest', 'wastes'));
    }

    public function updateDepositRequest(
        Request $request,
        DepositRequest $depositRequest,
        DepositRequestService $depositRequestService,
    ): RedirectResponse {
        $this->ensureDepositRequestOwner($request, $depositRequest);
        $data = $request->validate([
            'waste_type_id' => ['required', 'integer', 'exists:waste_types,id'],
            'estimated_weight' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'customer_note' => ['nullable', 'string', 'max:1000'],
        ]);
        $customer = $request->user();

        abort_unless($customer instanceof User, 403);

        $depositRequestService->revise(
            $depositRequest,
            $customer,
            (int) $data['waste_type_id'],
            (string) $data['estimated_weight'],
            $data['customer_note'] ?? null,
        );

        return redirect()
            ->route('nasabah.deposit-requests.show', $depositRequest)
            ->with('success', 'Pengajuan diperbarui dan dikirim kembali untuk pemeriksaan Petugas.');
    }

    private function ensureDepositRequestOwner(Request $request, DepositRequest $depositRequest): void
    {
        abort_unless($depositRequest->user_id === $request->user()->id, 404);
    }

    public function deposits(Request $r)
    {
        if ($shell = $this->asyncShell($r, 'Riwayat Setoran', 'Riwayat Setoran', 'history')) {
            return $shell;
        }

        $query = Deposit::with('wasteType')->where('user_id', $r->user()->id)->when($r->search, fn ($q, $s) => $q->whereHas('wasteType', fn ($w) => $w->where('name', 'like', "%$s%")))->when($r->date, fn ($q, $d) => $q->whereDate('transaction_date', $d))->latest();
        $deposits = $query->paginate(10)->withQueryString();
        $summary = ['weight' => (float) Deposit::where('user_id', $r->user()->id)->where('status', 'berhasil')->sum('weight'), 'value' => (float) Deposit::where('user_id', $r->user()->id)->where('status', 'berhasil')->sum('total_amount')];

        return view('nasabah.deposits', compact('deposits', 'summary'));
    }

    public function balance(Request $request): View
    {
        if ($shell = $this->asyncShell($request, 'Saldo Saya', 'Saldo Saya', 'cards')) {
            return $shell;
        }

        return view('nasabah.balance', ['user' => $request->user()]);
    }

    public function transactions(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'in:deposit,withdrawal,adjustment'],
        ]);

        if ($shell = $this->asyncShell($request, 'Riwayat Transaksi', 'Riwayat Transaksi', 'history')) {
            return $shell;
        }

        $transactions = BalanceTransaction::query()
            ->where('user_id', $request->user()->id)
            ->when($filters['type'] ?? null, fn ($query, string $type) => $query->where('type', $type))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('nasabah.transactions', compact('transactions'));
    }

    public function withdrawal(Request $r)
    {
        if ($shell = $this->asyncShell($r, 'Penarikan Saldo', 'Penarikan Saldo', 'withdrawal')) {
            return $shell;
        }

        $user = $r->user();
        $requests = WithdrawalRequest::where('user_id', $user->id)->latest()->paginate(10);
        $pendingAmount = (float) WithdrawalRequest::query()
            ->where('user_id', $user->id)
            ->where('status', 'menunggu')
            ->sum('amount');
        $availableBalance = max(0, (float) $user->balance - $pendingAmount);

        return view('nasabah.withdrawal', compact('requests', 'user', 'availableBalance', 'pendingAmount'));
    }

    public function storeWithdrawal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:100', 'max:9999999999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        DB::transaction(function () use ($data, $user): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $reservedAmount = (float) WithdrawalRequest::query()
                ->where('user_id', $lockedUser->id)
                ->where('status', 'menunggu')
                ->sum('amount');
            $availableBalance = (float) $lockedUser->balance - $reservedAmount;

            if ((float) $data['amount'] > $availableBalance) {
                throw ValidationException::withMessages([
                    'amount' => 'Jumlah penarikan melebihi saldo yang belum dicadangkan oleh pengajuan lain.',
                ]);
            }

            $withdrawalRequest = WithdrawalRequest::query()->create([
                'request_code' => 'REQ-'.now()->format('YmdHis').'-'.strtoupper(bin2hex(random_bytes(4))),
                'user_id' => $lockedUser->id,
                'amount' => $data['amount'],
                'request_date' => now(),
                'status' => 'menunggu',
                'notes' => $data['notes'] ?? null,
            ]);

            User::query()
                ->where('role', 'admin')
                ->where('status', 'aktif')
                ->chunkById(100, function ($admins) use ($withdrawalRequest): void {
                    foreach ($admins as $admin) {
                        $admin->notify(new WithdrawalRequestStatusNotification(
                            'Pengajuan penarikan baru',
                            'Pengajuan '.$withdrawalRequest->request_code.' menunggu persetujuan Admin.',
                            $withdrawalRequest->id,
                        ));
                    }
                });
        });

        return back()->with('success', 'Pengajuan penarikan berhasil dikirim dan saldo telah dicadangkan.');
    }
}
