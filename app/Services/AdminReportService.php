<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\DepositRequest;
use App\Models\Withdrawal;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

class AdminReportService
{
    /**
     * @param  array{
     *     start?: string|null,
     *     end?: string|null,
     *     jenis?: string|null,
     *     waste_type_id?: int|string|null,
     *     status?: string|null,
     *     kategori?: string
     * }  $filters
     */
    public function rows(array $filters): Builder
    {
        $category = $filters['kategori'] ?? 'semua';
        $queries = [];

        if (in_array($category, ['semua', 'setoran', 'pengelolaan'], true)) {
            $queries[] = $this->depositRows($category === 'pengelolaan');

            if ($category !== 'pengelolaan') {
                $queries[] = $this->depositRequestRows();
            }
        }

        if (in_array($category, ['semua', 'penarikan'], true)) {
            $queries[] = $this->withdrawalRows();
            $queries[] = $this->withdrawalRequestRows();
        }

        if ($category === 'mutasi') {
            $queries[] = $this->balanceRows();
        }

        $union = array_shift($queries);

        foreach ($queries as $query) {
            $union->unionAll($query);
        }

        $rows = DB::query()->fromSub($union, 'report_rows')->select('report_rows.*');

        if (! empty($filters['start'])) {
            $rows->whereDate('report_date', '>=', $filters['start']);
        }

        if (! empty($filters['end'])) {
            $rows->whereDate('report_date', '<=', $filters['end']);
        }

        if (! empty($filters['jenis'])) {
            $rows->where('transaction_category', $filters['jenis']);
        }

        if (! empty($filters['waste_type_id'])) {
            $rows->where('waste_type_id', $filters['waste_type_id']);
        }

        if (! empty($filters['status'])) {
            $rows->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $term = '%'.$filters['search'].'%';
            $rows->where(function (Builder $query) use ($term): void {
                $query->where('transaction_code', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('waste_type_name', 'like', $term);
            });
        }

        return $rows;
    }

    /**
     * @param  array{
     *     start?: string|null,
     *     end?: string|null,
     *     jenis?: string|null,
     *     waste_type_id?: int|string|null,
     *     status?: string|null,
     *     kategori?: string
     * }  $filters
     * @return array{deposit: float, withdrawal: float, weight: float, count: int}
     */
    public function summary(array $filters): array
    {
        if (($filters['kategori'] ?? 'semua') === 'mutasi') {
            $totals = $this->rows($filters)
                ->where('source_type', 'balance_transaction')
                ->select([])
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN transaction_category = 'setoran' AND ledger_type = 'deposit' THEN amount ELSE 0 END), 0) as deposit_total,
                    COALESCE(SUM(CASE WHEN transaction_category = 'penarikan' AND ledger_type = 'withdrawal' THEN amount ELSE 0 END), 0) as withdrawal_total,
                    COALESCE(SUM(CASE WHEN transaction_category = 'setoran' AND ledger_type = 'deposit' THEN weight ELSE 0 END), 0) as weight_total,
                    COUNT(*) as transaction_count
                ")
                ->first();

            return [
                'deposit' => (float) $totals->deposit_total,
                'withdrawal' => (float) $totals->withdrawal_total,
                'weight' => (float) $totals->weight_total,
                'count' => (int) $totals->transaction_count,
            ];
        }

        $summaryFilters = $filters;
        $summaryFilters['kategori'] = 'semua';

        $sourceTypes = match ($filters['kategori'] ?? 'semua') {
            'setoran', 'pengelolaan' => ['deposit'],
            'penarikan' => ['withdrawal'],
            default => ['deposit', 'withdrawal'],
        };

        if (($filters['jenis'] ?? null) === 'setoran') {
            $sourceTypes = array_intersect($sourceTypes, ['deposit']);
        } elseif (($filters['jenis'] ?? null) === 'penarikan') {
            $sourceTypes = array_intersect($sourceTypes, ['withdrawal']);
        }

        $totals = $this->rows($summaryFilters)
            ->whereIn('source_type', $sourceTypes)
            ->where('status', 'berhasil')
            ->select([])
            ->selectRaw("
                COALESCE(SUM(CASE WHEN source_type = 'deposit' THEN amount ELSE 0 END), 0) as deposit_total,
                COALESCE(SUM(CASE WHEN source_type = 'withdrawal' THEN amount ELSE 0 END), 0) as withdrawal_total,
                COALESCE(SUM(CASE WHEN source_type = 'deposit' THEN weight ELSE 0 END), 0) as weight_total,
                COUNT(*) as transaction_count
            ")
            ->first();

        return [
            'deposit' => (float) $totals->deposit_total,
            'withdrawal' => (float) $totals->withdrawal_total,
            'weight' => (float) $totals->weight_total,
            'count' => (int) $totals->transaction_count,
        ];
    }

    public function reportTitle(string $category): string
    {
        return match ($category) {
            'setoran' => 'Laporan Setoran',
            'penarikan' => 'Laporan Penarikan',
            'mutasi' => 'Laporan Mutasi Saldo',
            'pengelolaan' => 'Laporan Pengelolaan Sampah',
            default => 'Laporan Transaksi',
        };
    }

    private function depositRows(bool $successfulOnly): Builder
    {
        $query = DB::table('deposits')
            ->join('users', 'users.id', '=', 'deposits.user_id')
            ->leftJoin('waste_types', 'waste_types.id', '=', 'deposits.waste_type_id')
            ->selectRaw("'deposit' as source_type")
            ->addSelect('deposits.id as record_id', 'deposits.transaction_date as report_date', 'deposits.transaction_code')
            ->selectRaw("'Setoran' as transaction_type, 'setoran' as transaction_category")
            ->addSelect('users.name as customer_name', 'deposits.waste_type_id', 'waste_types.name as waste_type_name')
            ->addSelect('deposits.weight', 'deposits.total_amount as amount', 'deposits.status')
            ->selectRaw('COALESCE(deposits.notes, deposits.cancellation_reason) as details')
            ->selectRaw('NULL as balance_before, NULL as balance_after, NULL as ledger_type');

        if ($successfulOnly) {
            $query->where('deposits.status', 'berhasil');
        }

        return $query;
    }

    private function depositRequestRows(): Builder
    {
        return DB::table('deposit_requests')
            ->join('users', 'users.id', '=', 'deposit_requests.user_id')
            ->leftJoin('waste_types', 'waste_types.id', '=', 'deposit_requests.waste_type_id')
            ->whereNull('deposit_requests.deposit_id')
            ->whereIn('deposit_requests.status', [
                DepositRequest::STATUS_WAITING,
                DepositRequest::STATUS_REVISION,
                DepositRequest::STATUS_INSPECTING,
                DepositRequest::STATUS_PENDING_ADMIN,
                DepositRequest::STATUS_APPROVED,
                DepositRequest::STATUS_REJECTED,
            ])
            ->selectRaw("'deposit_request' as source_type")
            ->addSelect('deposit_requests.id as record_id', 'deposit_requests.request_date as report_date', 'deposit_requests.request_code as transaction_code')
            ->selectRaw("'Pengajuan Setoran' as transaction_type, 'setoran' as transaction_category")
            ->addSelect('users.name as customer_name', 'deposit_requests.waste_type_id', 'waste_types.name as waste_type_name')
            ->selectRaw('NULL as weight, NULL as amount')
            ->selectRaw("
                CASE
                    WHEN deposit_requests.status IN (?, ?, ?) THEN 'menunggu'
                    WHEN deposit_requests.status IN (?, ?) THEN 'diproses'
                    ELSE 'ditolak'
                END as status
            ", [
                DepositRequest::STATUS_WAITING,
                DepositRequest::STATUS_REVISION,
                DepositRequest::STATUS_INSPECTING,
                DepositRequest::STATUS_PENDING_ADMIN,
                DepositRequest::STATUS_APPROVED,
            ])
            ->selectRaw('COALESCE(deposit_requests.rejection_reason, deposit_requests.admin_note, deposit_requests.inspection_note, deposit_requests.customer_note) as details')
            ->selectRaw('NULL as balance_before, NULL as balance_after, NULL as ledger_type');
    }

    private function withdrawalRows(): Builder
    {
        return DB::table('withdrawals')
            ->join('users', 'users.id', '=', 'withdrawals.user_id')
            ->selectRaw("'withdrawal' as source_type")
            ->addSelect('withdrawals.id as record_id', 'withdrawals.transaction_date as report_date', 'withdrawals.transaction_code')
            ->selectRaw("'Penarikan' as transaction_type, 'penarikan' as transaction_category")
            ->addSelect('users.name as customer_name')
            ->selectRaw('NULL as waste_type_id, NULL as waste_type_name, NULL as weight')
            ->addSelect('withdrawals.amount')
            ->selectRaw("'berhasil' as status")
            ->addSelect('withdrawals.notes as details')
            ->selectRaw('NULL as balance_before, NULL as balance_after, NULL as ledger_type');
    }

    private function withdrawalRequestRows(): Builder
    {
        return DB::table('withdrawal_requests')
            ->join('users', 'users.id', '=', 'withdrawal_requests.user_id')
            ->whereIn('withdrawal_requests.status', ['menunggu', 'ditolak'])
            ->selectRaw("'withdrawal_request' as source_type")
            ->addSelect('withdrawal_requests.id as record_id', 'withdrawal_requests.request_date as report_date', 'withdrawal_requests.request_code as transaction_code')
            ->selectRaw("'Pengajuan Penarikan' as transaction_type, 'penarikan' as transaction_category")
            ->addSelect('users.name as customer_name')
            ->selectRaw('NULL as waste_type_id, NULL as waste_type_name, NULL as weight, NULL as amount')
            ->addSelect('withdrawal_requests.status')
            ->selectRaw('COALESCE(withdrawal_requests.rejection_reason, withdrawal_requests.notes) as details')
            ->selectRaw('NULL as balance_before, NULL as balance_after, NULL as ledger_type');
    }

    private function balanceRows(): Builder
    {
        return DB::table('balance_transactions')
            ->join('users', 'users.id', '=', 'balance_transactions.user_id')
            ->leftJoin('deposits as reference_deposit', function (JoinClause $join): void {
                $join->on('reference_deposit.id', '=', 'balance_transactions.reference_id')
                    ->where('balance_transactions.reference_type', Deposit::class);
            })
            ->leftJoin('withdrawals as reference_withdrawal', function (JoinClause $join): void {
                $join->on('reference_withdrawal.id', '=', 'balance_transactions.reference_id')
                    ->where('balance_transactions.reference_type', Withdrawal::class);
            })
            ->leftJoin('waste_types as reference_waste_type', 'reference_waste_type.id', '=', 'reference_deposit.waste_type_id')
            ->selectRaw("'balance_transaction' as source_type")
            ->addSelect('balance_transactions.id as record_id', 'balance_transactions.created_at as report_date')
            ->selectRaw('COALESCE(reference_deposit.transaction_code, reference_withdrawal.transaction_code, balance_transactions.id) as transaction_code')
            ->selectRaw("'Mutasi Saldo' as transaction_type")
            ->selectRaw("
                CASE
                    WHEN reference_deposit.id IS NOT NULL THEN 'setoran'
                    WHEN reference_withdrawal.id IS NOT NULL THEN 'penarikan'
                    ELSE 'mutasi'
                END as transaction_category
            ")
            ->addSelect('users.name as customer_name')
            ->selectRaw('reference_deposit.waste_type_id as waste_type_id, reference_waste_type.name as waste_type_name')
            ->selectRaw("
                CASE
                    WHEN balance_transactions.type = 'deposit' AND reference_deposit.status = 'berhasil' THEN reference_deposit.weight
                    ELSE NULL
                END as weight
            ")
            ->addSelect('balance_transactions.amount')
            ->selectRaw("'berhasil' as status")
            ->addSelect('balance_transactions.description as details', 'balance_transactions.balance_before', 'balance_transactions.balance_after', 'balance_transactions.type as ledger_type');
    }
}
