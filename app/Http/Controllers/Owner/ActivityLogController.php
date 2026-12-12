<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\ActivityLogPresenter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));
        $modul = trim((string) $request->query('modul', ''));
        $aksi = trim((string) $request->query('aksi', ''));
        $userFilter = trim((string) $request->query('id_user', ''));
        $referensi = trim((string) $request->query('referensi', ''));

        $logs = ActivityLog::query()
            ->with('user')
            ->when($dari !== '', function ($query) use ($dari): void {
                $query->whereDate('created_at', '>=', $dari);
            })
            ->when($sampai !== '', function ($query) use ($sampai): void {
                $query->whereDate('created_at', '<=', $sampai);
            })
            ->when($modul !== '', function ($query) use ($modul): void {
                $query->where('modul', $modul);
            })
            ->when($aksi !== '', function ($query) use ($aksi): void {
                $query->where('aksi', $aksi);
            })
            ->when($userFilter === 'anonim', function ($query): void {
                $query->whereNull('id_user');
            })
            ->when(ctype_digit($userFilter) && (int) $userFilter > 0, function ($query) use ($userFilter): void {
                $query->where('id_user', (int) $userFilter);
            })
            ->when($referensi !== '', function ($query) use ($referensi): void {
                $query->where('referensi_id', 'like', "%{$referensi}%");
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
