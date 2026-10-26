<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Contracts\View\View;

class ConfigHistoryController extends Controller
{
    public function __invoke(): View
    {
        $logs = AuditLog::with('user')
            ->whereIn('entity_type', ['service', 'platform_setting'])
            ->latest('created_at')
            ->latest('id')
            ->simplePaginate(15);

        return view('admin.history', compact('logs'));
    }
}
