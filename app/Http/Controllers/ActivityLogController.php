<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = ActivityLog::query()->with('user');

        if ($search = trim((string) $request->string('search'))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('deskripsi', 'like', "%{$search}%")
                    ->orWhere('aksi', 'like', "%{$search}%");
            });
        }

        if ($aksi = $request->string('aksi')->toString()) {
            $query->where('aksi', $aksi);
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $aksiList = ActivityLog::query()->select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');

        return view('activity-logs.index', [
            'logs' => $logs,
            'aksiList' => $aksiList,
        ]);
    }
}
