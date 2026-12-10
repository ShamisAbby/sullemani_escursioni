<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->filled('utente'), fn ($q) => $q->where('user_id', $request->integer('utente')))
            ->when($request->filled('azione'), fn ($q) => $q->where('action', 'like', $request->input('azione').'%'))
            ->latest('id')->paginate(50)->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name']);

        return view('admin.activity.index', compact('logs', 'users'));
    }
}
