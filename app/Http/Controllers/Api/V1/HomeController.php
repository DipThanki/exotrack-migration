<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Api\ResponseController;
use Illuminate\Http\Request;
use App\Models\Request as RequestModel;
use App\Models\Project;
use Illuminate\Validation\Rule;

class HomeController extends ResponseController
{
    public function home(Request $request)
    {
        $userId = $request->user()->id;
        $limit = $request->limit ?? 10;
        $offset = $request->offset ?? 0;
        $search = $request->search ?? '';
        $startDate = $request->start_date ?? '';
        $endDate = $request->end_date ?? '';

        $totalProject = Project::where('user_id', $userId)->count();
        $totalProjectAmount = Project::where('user_id', $userId)->sum('amount');

        $totalRequest = RequestModel::where('user_id', $userId)->count();
        $totalRequestAmount = RequestModel::where('user_id', $userId)
            ->join('request_entities', 'requests.id', '=', 'request_entities.request_id')
            ->sum('request_entities.total');

        $query = Project::where('user_id', $userId);

        // Apply search filter
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%");
            });
        }

        // Apply date filters
        if (!empty($startDate)) {
            $query->whereDate('created_at', '>=', $startDate);
        }

        if (!empty($endDate)) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        // Final result
        $data = $query
            ->orderByDesc('created_at')
            ->limit($limit)
            ->offset($offset)
            ->Details()
            ->get();

        return ResponseHelper::send(200, __('api.success'), $data, [
            'total_project' => $totalProject,
            'total_amount_project' => round($totalProjectAmount, 2),
            'total_request' => $totalRequest,
            'total_amount_request' => round($totalRequestAmount, 2),
        ]);
    }
}
