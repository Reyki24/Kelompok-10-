<?php

namespace App\Http\Controllers;

use App\Models\Deposit;
use App\Models\DepositRequest;
use App\Models\User;
use App\Models\WasteType;
use App\Models\Withdrawal;
use App\Models\WithdrawalRequest;
use App\Notifications\WithdrawalRequestStatusNotification;
use App\Services\AdminReportService;
use App\Services\BalanceService;
use App\Services\DepositRequestService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
            'totalPetugas' => User::where('role', 'petugas')->where('status', 'aktif')->count(),
            'totalSetoran' => Deposit::where('status', 'berhasil')->count(),
            'pending' => WithdrawalRequest::where('status', 'menunggu')->count(),
            'pendingDepositRequests' => DepositRequest::where('status', DepositRequest::STATUS_PENDING_ADMIN)->count(),
            'totalDepositRequests' => DepositRequest::whereIn('status', [
                DepositRequest::STATUS_WAITING,
                DepositRequest::STATUS_REVISION,
                DepositRequest::STATUS_INSPECTING,
                DepositRequest::STATUS_PENDING_ADMIN,
            ])->count(),
            'totalTransactions' => Deposit::count() + Withdrawal::count(),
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

    public function petugas(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:aktif,nonaktif,menunggu_persetujuan,ditolak'],
        ]);

        if ($shell = $this->asyncShell($request, 'Data Petugas', 'Kelola Petugas', 'table')) {
            return $shell;
        }

        $users = User::query()
            ->where('role', 'petugas')
            ->when($filters['search'] ?? null, fn ($query, string $search) => $query->where(
                fn ($searchQuery) => $searchQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('username', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%'),
            ))
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.petugas', compact('users'));
    }

    public function showPetugas(Request $request, User $user): View
    {
        abort_unless($user->role === 'petugas', 404);

        if ($shell = $this->asyncShell($request, 'Detail Petugas', 'Detail Petugas', 'detail')) {
            return $shell;
        }

        return view('admin.petugas.show', compact('user'));
    }

    public function storePetugas(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);
        $data['role'] = 'petugas';
        $data['balance'] = 0;
        $data['password'] = bcrypt($data['password']);

        User::query()->create($data);

        return redirect()->route('admin.petugas')->with('success', 'Akun Petugas berhasil ditambahkan.');
    }

    public function updatePetugas(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'petugas', 404);
        abort_unless(in_array($user->status, [User::STATUS_ACTIVE, User::STATUS_INACTIVE], true), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username,'.$user->id],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'password' => ['nullable', 'string', 'min:8'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ]);

        if (
            $data['status'] === 'nonaktif'
            && $user->inspectedDepositRequests()->where('status', DepositRequest::STATUS_INSPECTING)->exists()
        ) {
            throw ValidationException::withMessages([
                'status' => 'Petugas masih memiliki pemeriksaan aktif dan harus menyelesaikannya sebelum dinonaktifkan.',
            ]);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = bcrypt($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.petugas')->with('success', 'Akun Petugas berhasil diperbarui.');
    }

    public function approvePetugas(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'petugas', 404);
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        DB::transaction(function () use ($user): void {
            $lockedPetugas = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedPetugas->role !== 'petugas' || $lockedPetugas->status !== User::STATUS_PENDING_APPROVAL) {
                throw ValidationException::withMessages([
                    'status' => 'Pendaftaran Petugas ini sudah diproses atau tidak lagi menunggu persetujuan.',
                ]);
            }

            $lockedPetugas->forceFill([
                'status' => User::STATUS_ACTIVE,
                'petugas_rejection_reason' => null,
            ])->save();
        });

        return redirect()
            ->route('admin.petugas.show', $user)
            ->with('success', 'Pendaftaran Petugas disetujui. Akun sekarang dapat digunakan.');
    }

    public function rejectPetugas(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'petugas', 404);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($data, $user): void {
            $lockedPetugas = User::query()->lockForUpdate()->findOrFail($user->id);

            if ($lockedPetugas->role !== 'petugas' || $lockedPetugas->status !== User::STATUS_PENDING_APPROVAL) {
                throw ValidationException::withMessages([
                    'status' => 'Pendaftaran Petugas ini sudah diproses atau tidak lagi menunggu persetujuan.',
                ]);
            }

            $lockedPetugas->forceFill([
                'status' => User::STATUS_REJECTED,
                'petugas_rejection_reason' => $data['reason'],
            ])->save();
        });

        return redirect()
            ->route('admin.petugas.show', $user)
            ->with('success', 'Pendaftaran Petugas ditolak dan alasan telah disimpan.');
    }

    public function deletePetugas(User $user): RedirectResponse
    {
        abort_unless($user->role === 'petugas', 404);

        if (DepositRequest::query()
            ->where('status', DepositRequest::STATUS_INSPECTING)
            ->where('inspected_by', $user->id)
            ->exists()) {
            return back()->withErrors([
                'error' => 'Petugas tidak dapat dihapus selama masih memiliki pemeriksaan yang sedang berjalan.',
            ]);
        }

        $user->delete();

        return redirect()->route('admin.petugas')->with('success', 'Akun Petugas diarsipkan; riwayat pemeriksaan tetap tersimpan.');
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
        $data = $r->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'transaction_date' => ['required', 'date'],
            'waste_type_id' => ['required', 'integer', 'exists:waste_types,id'],
            'weight' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $waste = WasteType::findOrFail($data['waste_type_id']);
        $user = User::query()
            ->where('role', 'nasabah')
            ->where('status', 'aktif')
            ->findOrFail($data['user_id']);
        $total = ((float) $data['weight']) * (float) $waste->price_per_kg;
        DB::transaction(function () use ($data, $waste, $user, $total, $balance, $r): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $deposit = Deposit::query()->create([
                'transaction_code' => 'DEP-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'user_id' => $lockedUser->id,
                'waste_type_id' => $waste->id,
                'transaction_date' => $data['transaction_date'],
                'weight' => $data['weight'],
                'price_per_kg' => $waste->price_per_kg,
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
                'processed_by' => $r->user()->id,
                'status' => 'berhasil',
            ]);
            $balance->add($lockedUser, 'deposit', $total, $deposit->id, Deposit::class, 'Setoran sampah '.$waste->name, $r->user()->id);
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
            'status' => ['nullable', 'in:'.implode(',', [
                DepositRequest::STATUS_WAITING,
                DepositRequest::STATUS_REVISION,
                DepositRequest::STATUS_INSPECTING,
                DepositRequest::STATUS_PENDING_ADMIN,
                DepositRequest::STATUS_APPROVED,
                DepositRequest::STATUS_REJECTED,
                DepositRequest::STATUS_COMPLETED,
            ])],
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

        $depositRequest->load([
            'user',
            'wasteType',
            'actualWasteType',
            'inspector',
            'verifier',
            'deposit',
            'inspections' => fn ($query) => $query->with(['inspector', 'actualWasteType', 'verifier'])->latest('id'),
        ]);
        $latestInspection = $depositRequest->inspections->first();

        return view('admin.deposit-requests.show', compact('depositRequest', 'latestInspection'));
    }

    public function approveDepositRequest(
        Request $request,
        DepositRequest $depositRequest,
        DepositRequestService $depositRequestService,
    ): RedirectResponse {
        $data = $request->validate([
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

    public function approveWithdrawal(WithdrawalRequest $request, BalanceService $balance): RedirectResponse
    {
        DB::transaction(function () use ($request, $balance): void {
            $locked = WithdrawalRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'menunggu') {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses.']);
            }

            $user = User::withTrashed()->lockForUpdate()->findOrFail($locked->user_id);

            if ((float) $user->balance < (float) $locked->amount) {
                throw ValidationException::withMessages(['amount' => 'Saldo nasabah tidak mencukupi untuk menyetujui penarikan ini.']);
            }
            $withdrawal = Withdrawal::query()->create([
                'transaction_code' => 'WDR-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
                'withdrawal_request_id' => $locked->id,
                'user_id' => $user->id,
                'amount' => $locked->amount,
                'transaction_date' => now(),
                'processed_by' => auth()->id(),
                'notes' => $locked->notes,
            ]);
            $balance->subtract($user, (float) $locked->amount, $withdrawal->id, Withdrawal::class, 'Penarikan saldo disetujui', auth()->id());
            $locked->update(['status' => 'disetujui', 'processed_by' => auth()->id(), 'processed_at' => now()]);

            $this->notifyWithdrawalUser(
                $user,
                $locked,
                'Penarikan disetujui',
                'Pengajuan '.$locked->request_code.' disetujui dan saldo Anda telah dikurangi.',
            );
        });

        return back()->with('success', 'Penarikan disetujui.');
    }

    public function rejectWithdrawal(Request $r, WithdrawalRequest $request): RedirectResponse
    {
        $data = $r->validate(['rejection_reason' => ['required', 'string', 'max:1000']]);

        DB::transaction(function () use ($request, $data, $r): void {
            $locked = WithdrawalRequest::query()->whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'menunggu') {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah diproses.']);
            }

            $locked->update([
                'status' => 'ditolak',
                'rejection_reason' => $data['rejection_reason'],
                'processed_by' => $r->user()->id,
                'processed_at' => now(),
            ]);

            $this->notifyWithdrawalUser(
                $locked->user,
                $locked,
                'Penarikan ditolak',
                'Pengajuan '.$locked->request_code.' ditolak: '.$data['rejection_reason'],
            );
        });

        return back()->with('success', 'Penarikan ditolak.');
    }

    private function notifyWithdrawalUser(
        ?User $user,
        WithdrawalRequest $withdrawalRequest,
        string $title,
        string $message,
    ): void {
        if ($user?->role !== 'nasabah' || $user->status !== 'aktif' || $user->trashed()) {
            return;
        }

        $user->notify(new WithdrawalRequestStatusNotification(
            $title,
            $message,
            $withdrawalRequest->id,
        ));
    }

    public function reports(Request $r, AdminReportService $reportService): View|StreamedResponse
    {
        $filters = $r->validate([
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start'],
            'jenis' => ['nullable', 'in:setoran,penarikan'],
            'waste_type_id' => ['nullable', 'integer', 'exists:waste_types,id'],
            'status' => ['nullable', 'in:menunggu,diproses,berhasil,ditolak,dibatalkan'],
            'kategori' => ['nullable', 'in:semua,setoran,penarikan,mutasi,pengelolaan'],
            'search' => ['nullable', 'string', 'max:100'],
            'format' => ['nullable', 'in:print,excel'],
        ]);
        $filters['kategori'] = $filters['kategori'] ?? 'semua';
        $reportTitle = $reportService->reportTitle($filters['kategori']);
        $period = $this->reportPeriod($filters);

        if (($filters['format'] ?? null) === 'excel') {
            $summary = $reportService->summary($filters);
            $filename = 'recyclehub-laporan-'.$filters['kategori'].'.csv';

            return response()->streamDownload(function () use ($reportService, $filters, $reportTitle, $period, $summary): void {
                $output = fopen('php://output', 'w');

                if ($output === false) {
                    throw new \RuntimeException('Tidak dapat membuka aliran ekspor laporan.');
                }

                fwrite($output, "\xEF\xBB\xBF");
                $this->writeReportCsvRow($output, ['RecycleHub']);
                $this->writeReportCsvRow($output, [$reportTitle]);
                $this->writeReportCsvRow($output, ['Periode', $period]);
                $this->writeReportCsvRow($output, ['Dibuat pada', now()->format('d/m/Y H:i')]);
                $this->writeReportCsvRow($output, ['Total Setoran', $summary['deposit']]);
                $this->writeReportCsvRow($output, ['Total Penarikan', $summary['withdrawal']]);
                $this->writeReportCsvRow($output, ['Total Berat (kg)', $summary['weight']]);
                $this->writeReportCsvRow($output, ['Jumlah Transaksi', $summary['count']]);
                $this->writeReportCsvRow($output, []);
                $this->writeReportCsvRow($output, [
                    'Tanggal',
                    'Kode Transaksi',
                    'Jenis Transaksi',
                    'Nama Nasabah',
                    'Jenis Sampah',
                    'Berat Aktual (kg)',
                    'Total Transaksi',
                    'Status',
                    'Detail',
                ]);

                $rows = $reportService->rows($filters)
                    ->orderByDesc('report_date')
                    ->orderByDesc('record_id')
                    ->cursor();

                foreach ($rows as $row) {
                    $this->writeReportCsvRow($output, [
                        Carbon::parse($row->report_date)->format('d/m/Y H:i'),
                        $this->spreadsheetSafeText((string) $row->transaction_code),
                        $this->spreadsheetSafeText($row->transaction_type),
                        $this->spreadsheetSafeText($row->customer_name),
                        $this->spreadsheetSafeText($row->waste_type_name ?? '-'),
                        $row->weight ?? '-',
                        $row->amount ?? '-',
                        ucfirst($row->status),
                        $this->spreadsheetSafeText($row->details ?? ''),
                    ]);
                }

                fclose($output);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        if (($filters['format'] ?? null) === 'print') {
            return view('admin.reports-print', [
                'rows' => $reportService->rows($filters)
                    ->orderByDesc('report_date')
                    ->orderByDesc('record_id')
                    ->get(),
                'summary' => $reportService->summary($filters),
                'reportTitle' => $reportTitle,
                'period' => $period,
                'generatedAt' => now(),
            ]);
        }

        if ($shell = $this->asyncShell($r, $reportTitle, 'Laporan', 'report')) {
            return $shell;
        }

        $transactions = $reportService->rows($filters)
            ->orderByDesc('report_date')
            ->orderByDesc('record_id')
            ->paginate(15)
            ->withQueryString();
        $summary = $reportService->summary($filters);
        $wastes = WasteType::withTrashed()->orderBy('name')->get(['id', 'name', 'deleted_at']);
        $categories = [
            'semua' => 'Semua Laporan',
            'setoran' => 'Laporan Setoran',
            'penarikan' => 'Laporan Penarikan',
            'mutasi' => 'Laporan Mutasi Saldo',
            'pengelolaan' => 'Laporan Pengelolaan Sampah',
        ];

        return view('admin.reports', compact('transactions', 'summary', 'wastes', 'categories', 'filters', 'reportTitle', 'period'));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function reportPeriod(array $filters): string
    {
        if (! empty($filters['start']) && ! empty($filters['end'])) {
            return $filters['start'].' - '.$filters['end'];
        }

        if (! empty($filters['start'])) {
            return 'Sejak '.$filters['start'];
        }

        if (! empty($filters['end'])) {
            return 'Sampai '.$filters['end'];
        }

        return 'Semua Periode';
    }

    /**
     * @param  resource  $output
     * @param  array<int, string|int|float|null>  $fields
     */
    private function writeReportCsvRow($output, array $fields): void
    {
        if (fputcsv($output, $fields, ',', '"', '\\') === false) {
            throw new \RuntimeException('Gagal menulis baris ekspor laporan.');
        }
    }

    private function spreadsheetSafeText(string $value): string
    {
        return preg_match('/^\s*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
    }
}
