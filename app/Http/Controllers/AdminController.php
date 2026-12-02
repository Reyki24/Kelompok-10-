<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use App\Models\Withdrawal;
use App\Models\WithdrawalRequest;
use App\Services\BalanceService;
use App\Services\DepositRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(Request $request): View
    {
        $validated = $request->validate([
            'period' => ['sometimes', 'in:year,six_months,three_months'],
        ]);
        if ($shell = $this->asyncShell($request, 'Dashboard Admin', 'Dashboard', 'dashboard')) {
            return $shell;
        }

        $period = $validated['period'] ?? 'year';
        $periodOptions = [
            'year' => 'Tahun ini',
            'six_months' => '6 bulan terakhir',
            'three_months' => '3 bulan terakhir',
        ];
        $today = now();
        $currentMonth = $today->copy()->startOfMonth();
        $periodStart = match ($period) {
            'six_months' => $currentMonth->copy()->subMonths(5),
            'three_months' => $currentMonth->copy()->subMonths(2),
            default => $today->copy()->startOfYear(),
        };
        $monthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%m', transaction_date) AS INTEGER)"
            : 'MONTH(transaction_date)';
        $monthly = Deposit::query()
            ->selectRaw($monthExpression.' as month, SUM(total_amount) as total')
            ->whereBetween('transaction_date', [$periodStart->toDateString(), $today->toDateString()])
            ->where('status', 'berhasil')
            ->groupBy('month')
            ->pluck('total', 'month');
        $labels = [];
        $data = [];
        for ($month = $periodStart->copy(); $month->lte($currentMonth); $month->addMonth()) {
            $monthNumber = (int) $month->format('n');
            $label = $month->copy()->locale('id')->shortMonthName;

            if ($month->year !== $today->year) {
                $label .= ' '.$month->format('y');
            }

            $labels[] = $label;
            $data[] = (float) ($monthly[$monthNumber] ?? 0);
        }
        $recent = Deposit::with(['user', 'wasteType'])
            ->latest('transaction_date')
            ->latest('id')
            ->take(5)
            ->get();

        return view('admin.dashboard', [
            'totalNasabah' => User::where('role', 'nasabah')->whereNull('deleted_at')->count(),
            'totalSetoran' => Deposit::where('status', 'berhasil')->count(),
            'pending' => WithdrawalRequest::where('status', 'menunggu')->count(),
            'pendingDepositRequests' => DepositRequest::whereIn('status', [DepositRequest::STATUS_WAITING, DepositRequest::STATUS_REVISION])->count(),
            'totalSaldo' => User::where('role', 'nasabah')->sum('balance'),
            'recent' => $recent,
            'labels' => $labels,
            'chartData' => $data,
            'period' => $period,
            'periodOptions' => $periodOptions,
        ]);
    }

    public function users(Request $r)
    {
        if ($shell = $this->asyncShell($r, 'Data Nasabah', 'Data Nasabah', 'table')) {
            return $shell;
        }

        $users = User::query()
            ->where('role', 'nasabah')
            ->when($r->search, fn ($query, $search) => $query->where(
                fn ($searchQuery) => $searchQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('username', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%'),
            ))
            ->when($r->status, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.users', compact('users'));
    }

    public function storeUser(Request $r)
    {
        $data = $r->validate(['name' => 'required|max:150', 'username' => 'required|max:50|alpha_dash|unique:users', 'email' => 'required|email|max:150|unique:users', 'phone' => 'nullable|max:20', 'password' => 'required|min:8', 'status' => 'required|in:aktif,nonaktif']);
        $data['role'] = 'nasabah';
        $data['balance'] = 0;
        $data['password'] = bcrypt($data['password']);
        User::create($data);

        return back()->with('success', 'Nasabah berhasil ditambahkan.');
    }

    public function updateUser(Request $r, User $user)
    {
        abort_unless($user->role === 'nasabah', 404);
        $data = $r->validate(['name' => 'required|max:150', 'username' => 'required|max:50|alpha_dash|unique:users,username,'.$user->id, 'email' => 'required|email|max:150|unique:users,email,'.$user->id, 'phone' => 'nullable|max:20', 'status' => 'required|in:aktif,nonaktif', 'password' => 'nullable|min:8']);
        if (! empty($data['password'])) {
            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }
        $user->update($data);

        return back()->with('success', 'Nasabah berhasil diperbarui.');
    }

    public function deleteUser(User $user)
    {
        abort_unless($user->role === 'nasabah', 404);
        $user->delete();

        return back()->with('success', 'Data nasabah berhasil dihapus.');
    }

    public function wastes(Request $r)
    {
        if ($shell = $this->asyncShell($r, 'Jenis & Harga Sampah', 'Jenis & Harga Sampah', 'table')) {
            return $shell;
        }

        $wastes = WasteType::withTrashed()->when($r->search, fn ($q, $s) => $q->where('name', 'like', "%$s%"))->latest()->paginate(10)->withQueryString();

        return view('admin.wastes', compact('wastes'));
    }

    public function storeWaste(Request $r)
    {
        $data = $r->validate(['name' => 'required|max:100|unique:waste_types', 'price_per_kg' => 'required|numeric|min:0', 'description' => 'nullable', 'status' => 'required|in:aktif,nonaktif']);
        WasteType::create($data);

        return back()->with('success', 'Jenis sampah berhasil ditambahkan.');
    }

    public function updateWaste(Request $r, WasteType $waste)
    {
        $data = $r->validate(['name' => 'required|max:100|unique:waste_types,name,'.$waste->id, 'price_per_kg' => 'required|numeric|min:0', 'description' => 'nullable', 'status' => 'required|in:aktif,nonaktif']);
        $waste->update($data);

        return back()->with('success', 'Jenis sampah berhasil diperbarui.');
    }

    public function deleteWaste(WasteType $waste)
    {
        $waste->update(['status' => 'nonaktif']);
        $waste->delete();

        return back()->with('success', 'Jenis sampah dinonaktifkan.');
    }

    public function deposits(Request $r)
    {
        if ($shell = $this->asyncShell($r, 'Transaksi Setoran', 'Transaksi Setoran', 'transactions')) {
            return $shell;
        }

        $depositQuery = Deposit::query()
            ->when($r->filled('search'), fn ($query) => $query->whereHas(
                'user',
                fn ($userQuery) => $userQuery->where('name', 'like', '%'.$r->input('search').'%'),
            ))
            ->when($r->filled('date'), fn ($query) => $query->whereDate('transaction_date', $r->input('date')))
            ->when(
                in_array($r->input('status'), ['berhasil', 'dibatalkan'], true),
                fn ($query) => $query->where('status', $r->input('status')),
            );
        $summary = (clone $depositQuery)
            ->selectRaw(
                'COUNT(*) as total_transactions, COALESCE(SUM(weight), 0) as total_weight, COALESCE(SUM(total_amount), 0) as total_value, COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as successful_transactions',
                ['berhasil'],
            )
            ->first();
        $deposits = $depositQuery
            ->with(['user', 'wasteType'])
            ->latest()
            ->paginate(10)
            ->withQueryString();
        $users = User::where('role', 'nasabah')->whereNull('deleted_at')->get();
        $wastes = WasteType::where('status', 'aktif')->get();

        return view('admin.deposits', compact('deposits', 'summary', 'users', 'wastes'));
    }

    public function storeDeposit(Request $r, BalanceService $balance)
    {
        $data = $r->validate(['user_id' => 'required|exists:users,id', 'transaction_date' => 'required|date', 'waste_type_id' => 'required|exists:waste_types,id', 'weight' => 'required|numeric|min:0.01', 'notes' => 'nullable']);
        $waste = WasteType::findOrFail($data['waste_type_id']);
        $user = User::findOrFail($data['user_id']);
        $total = ((float) $data['weight']) * (float) $waste->price_per_kg;
        DB::transaction(function () use ($data, $waste, $user, $total, $balance, $r) {
            $deposit = Deposit::create(['transaction_code' => 'DEP-'.now()->format('YmdHis').'-'.str_pad((string) ($depositId = rand(100, 999)), 3, '0', STR_PAD_LEFT), 'user_id' => $user->id, 'waste_type_id' => $waste->id, 'transaction_date' => $data['transaction_date'], 'weight' => $data['weight'], 'price_per_kg' => $waste->price_per_kg, 'total_amount' => $total, 'notes' => $data['notes'] ?? null, 'processed_by' => $r->user()->id, 'status' => 'berhasil']);
            $balance->add($user, 'deposit', $total, $deposit->id, Deposit::class, 'Setoran sampah '.$waste->name, $r->user()->id);
        });

        return back()->with('success', 'Setoran berhasil disimpan dan saldo bertambah.');
    }

    public function cancelDeposit(Deposit $deposit, BalanceService $balance, Request $r)
    {
        if ($deposit->status === 'dibatalkan') {
            return back()->withErrors(['error' => 'Setoran sudah dibatalkan.']);
        }
        $data = $r->validate(['cancellation_reason' => 'required|string|max:1000']);
        $cancelled = DB::transaction(function () use ($deposit, $data, $balance, $r): bool {
            $lockedDeposit = Deposit::query()
                ->whereKey($deposit->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDeposit->status !== 'berhasil') {
                return false;
            }

            $user = User::withTrashed()
                ->lockForUpdate()
                ->findOrFail($lockedDeposit->user_id);
            $lockedDeposit->update([
                'status' => 'dibatalkan',
                'cancellation_reason' => $data['cancellation_reason'],
            ]);
            $balance->adjust(
                $user,
                -(float) $lockedDeposit->total_amount,
                $lockedDeposit->id,
                Deposit::class,
                'Pembatalan setoran '.$lockedDeposit->transaction_code,
                $r->user()->id,
            );

            return true;
        });

        if (! $cancelled) {
            return back()->withErrors(['error' => 'Setoran sudah dibatalkan.']);
        }

        return back()->with('success', 'Setoran dibatalkan dan saldo dikembalikan.');
    }

    public function depositRequests(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:menunggu_verifikasi,menunggu_revisi,disetujui,ditolak,selesai'],
        ]);

        if ($shell = $this->asyncShell($request, 'Verifikasi Pengajuan Setoran', 'Verifikasi Setoran', 'table')) {
            return $shell;
        }

        $requests = DepositRequest::query()
            ->with(['user', 'wasteType'])
            ->when($filters['search'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('request_code', 'like', '%'.$search.'%')
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when($filters['date'] ?? null, fn ($query, string $date) => $query->whereDate('request_date', $date))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('request_date')
            ->paginate(10)
            ->withQueryString();

        return view('admin.deposit-requests.index', compact('requests'));
    }

    public function showDepositRequest(Request $request, DepositRequest $depositRequest): View
    {
        if ($shell = $this->asyncShell($request, 'Verifikasi Pengajuan Setoran', 'Detail Verifikasi', 'detail')) {
            return $shell;
        }

        $depositRequest->load(['user', 'wasteType', 'verifier', 'deposit']);

        return view('admin.deposit-requests.show', compact('depositRequest'));
    }

    public function approveDepositRequest(
        Request $request,
        DepositRequest $depositRequest,
        DepositRequestService $depositRequestService,
    ): RedirectResponse {
        $data = $request->validate([
            'actual_weight' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'actual_price_per_kg' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $depositRequestService->approve($depositRequest, $request->user(), $data);

        return redirect()
            ->route('admin.deposit-requests.show', $depositRequest)
            ->with('success', 'Pengajuan disetujui, transaksi setoran dicatat, dan saldo nasabah diperbarui.');
    }

    public function rejectDepositRequest(
        Request $request,
        DepositRequest $depositRequest,
        DepositRequestService $depositRequestService,
    ): RedirectResponse {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);

        $depositRequestService->reject($depositRequest, $request->user(), $data['rejection_reason']);

        return redirect()
            ->route('admin.deposit-requests.show', $depositRequest)
            ->with('success', 'Pengajuan setoran berhasil ditolak.');
    }

    public function requestDepositRevision(
        Request $request,
        DepositRequest $depositRequest,
        DepositRequestService $depositRequestService,
    ): RedirectResponse {
        $data = $request->validate([
            'admin_note' => ['required', 'string', 'max:1000'],
        ]);

        $depositRequestService->requestRevision($depositRequest, $request->user(), $data['admin_note']);

        return redirect()
            ->route('admin.deposit-requests.show', $depositRequest)
            ->with('success', 'Catatan revisi berhasil dikirim kepada nasabah.');
    }

    public function withdrawals(Request $r)
    {
        if ($shell = $this->asyncShell($r, 'Penarikan Saldo', 'Penarikan Saldo', 'table')) {
            return $shell;
        }

        $requests = WithdrawalRequest::with('user')->when($r->status, fn ($q, $s) => $q->where('status', $s))->when($r->date, fn ($q, $d) => $q->whereDate('request_date', $d))->latest()->paginate(10)->withQueryString();

        return view('admin.withdrawals', compact('requests'));
    }

    public function approveWithdrawal(WithdrawalRequest $request, BalanceService $balance)
    {
        DB::transaction(function () use ($request, $balance) {
            $locked = WithdrawalRequest::whereKey($request->id)->lockForUpdate()->first();
            if ($locked->status !== 'menunggu') {
                throw new \RuntimeException('Pengajuan sudah diproses.');
            }
            $user = User::lockForUpdate()->findOrFail($locked->user_id);
            if ((float) $user->balance < (float) $locked->amount) {
                throw new \RuntimeException('Saldo nasabah tidak mencukupi.');
            }
            $withdrawal = Withdrawal::create(['transaction_code' => 'WDR-'.now()->format('YmdHis').'-'.rand(100, 999), 'withdrawal_request_id' => $locked->id, 'user_id' => $user->id, 'amount' => $locked->amount, 'transaction_date' => now(), 'processed_by' => auth()->id(), 'notes' => $locked->notes]);
            $balance->subtract($user, (float) $locked->amount, $withdrawal->id, Withdrawal::class, 'Penarikan saldo disetujui', auth()->id());
            $locked->update(['status' => 'disetujui', 'processed_by' => auth()->id(), 'processed_at' => now()]);
        });

        return back()->with('success', 'Penarikan disetujui.');
    }

    public function rejectWithdrawal(Request $r, WithdrawalRequest $request)
    {
        $data = $r->validate(['rejection_reason' => 'required|max:1000']);
        if ($request->status !== 'menunggu') {
            return back()->withErrors(['error' => 'Pengajuan sudah diproses.']);
        }
        $request->update(['status' => 'ditolak', 'rejection_reason' => $data['rejection_reason'], 'processed_by' => $r->user()->id, 'processed_at' => now()]);

        return back()->with('success', 'Penarikan ditolak.');
    }

    public function reports(Request $r)
    {
        if ($shell = $this->asyncShell($r, 'Laporan Transaksi', 'Laporan', 'report')) {
            return $shell;
        }

        $deposits = Deposit::with(['user', 'wasteType'])->where('status', 'berhasil')->when($r->start, fn ($q, $d) => $q->whereDate('transaction_date', '>=', $d))->when($r->end, fn ($q, $d) => $q->whereDate('transaction_date', '<=', $d))->latest()->get();
        $withdrawals = Withdrawal::with('user')->when($r->start, fn ($q, $d) => $q->whereDate('transaction_date', '>=', $d))->when($r->end, fn ($q, $d) => $q->whereDate('transaction_date', '<=', $d))->latest()->get();
        $users = User::where('role', 'nasabah')->get();
        $wastes = WasteType::all();
        $summary = ['deposit' => (float) $deposits->sum('total_amount'), 'weight' => (float) $deposits->sum('weight'), 'withdrawal' => (float) $withdrawals->sum('amount'), 'count' => $deposits->count() + $withdrawals->count()];

        return view('admin.reports', compact('deposits', 'withdrawals', 'users', 'wastes', 'summary'));
    }
}
