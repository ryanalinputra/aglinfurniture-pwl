<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogPresenter;
use App\Support\QueryFilter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $dari = QueryFilter::validDate($request, 'dari', '') ?? '';
        $sampai = QueryFilter::validDate($request, 'sampai', '') ?? '';
        $modul = QueryFilter::scalarString($request, 'modul');
        $aksi = QueryFilter::scalarString($request, 'aksi');
        $userFilter = QueryFilter::scalarString($request, 'id_user');
        $referensi = QueryFilter::scalarString($request, 'referensi');
        $referensiLike = QueryFilter::escapeLike($referensi);

        $logs = ActivityLog::query()
            ->with('user')
            ->when($dari !== '', function ($query) use ($dari): void {
                $query->where('created_at', '>=', Carbon::parse($dari)->startOfDay());
            })
            ->when($sampai !== '', function ($query) use ($sampai): void {
                $query->where('created_at', '<=', Carbon::parse($sampai)->endOfDay());
            })
            ->when($modul !== '', function ($query) use ($modul): void {
                $query->where('modul', $modul);
            })
            ->when($aksi !== '', function ($query) use ($aksi): void {
                $query->where('aksi', $aksi);
            })
            ->when($userFilter === 'anonim', function ($query): void {
                $query->where(function ($sub): void {
                    $sub->whereNull('id_user')
                        ->orWhere('aksi', 'LOGIN_GAGAL');
                });
            })
            ->when(ctype_digit($userFilter) && (int) $userFilter > 0, function ($query) use ($userFilter): void {
                $query->where('id_user', (int) $userFilter);
            })
            ->when($referensi !== '', function ($query) use ($referensiLike): void {
                $query->where('referensi_id', 'like', "%{$referensiLike}%");
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id_log')
            ->paginate(20)
            ->withQueryString();

        $users = User::query()
            ->orderBy('nama_lengkap')
            ->get(['id_user', 'nama_lengkap', 'username', 'role']);

        return view('owner.activity-logs.index', [
            'logs' => $logs,
            'users' => $users,
            'modulOptions' => ActivityLogPresenter::modulOptions(),
            'aksiOptions' => ActivityLogPresenter::aksiOptions(),
            'filters' => [
                'dari' => $dari,
                'sampai' => $sampai,
                'modul' => $modul,
                'aksi' => $aksi,
                'id_user' => $userFilter,
                'referensi' => $referensi,
            ],
        ]);
    }
}
