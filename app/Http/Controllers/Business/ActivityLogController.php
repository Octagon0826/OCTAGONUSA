<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function index(Request $request, Business $business): View
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'user_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $filters = array_merge([
            'action' => '',
            'user_id' => '',
            'from' => '',
            'to' => '',
        ], $filters);

        $query = $business->activityLogs()
            ->with('user')
            ->latest('created_at');

        if ($filters['action'] !== '') {
            $query->where('action', $filters['action']);
        }

        if ($filters['user_id'] !== '') {
            $query->where('user_id', $filters['user_id']);
        }

        if ($filters['from'] !== '') {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if ($filters['to'] !== '') {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        $activityLogs = $query->paginate(15)->withQueryString();

        $actions = $business->activityLogs()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        $users = User::query()
            ->whereIn(
                'id',
                $business->activityLogs()
                    ->whereNotNull('user_id')
                    ->select('user_id')
                    ->distinct()
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('business.activity-logs.index', compact(
            'business',
            'activityLogs',
            'actions',
            'users',
            'filters'
        ));
    }
}
