<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;

/** Read only (FR-12.5). */
class AuditController extends Controller
{
    public function __invoke(Request $request)
    {
        return view('admin.audit', [
            'actions' => AuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'entries' => AuditLog::with('user')
                ->when($request->query('action'), fn ($q, $action) => $q->where('action', $action))
                ->when($request->query('q'), fn ($q, $term) => $q->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")))
                ->latest()->latest('id')->paginate(20)->withQueryString(),
        ]);
    }
}
