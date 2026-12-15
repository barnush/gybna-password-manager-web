<?php

namespace App\Http\Controllers;

use App\Http\Resources\ActivityLogResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivityLogController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $activityLogs = $request->user()->activityLogs()
            ->latest()
            ->latest('id')
            ->limit(50)
            ->get();

        return ActivityLogResource::collection($activityLogs);
    }
}
