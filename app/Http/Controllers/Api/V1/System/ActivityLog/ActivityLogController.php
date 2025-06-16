<?php

namespace App\Http\Controllers\Api\V1\System\ActivityLog;

use App\Models\ActivityLog;
use Carbon\Carbon;
use App\Helpers\LogActivity;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\System\ActivityLog\ActivityLogResource;

class ActivityLogController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        checkPermission('List Activity Log');
        $search=request('search');

        $query=ActivityLog::query();
        $limit=Request('per_page',ic_config('default_paginate'));
        $query->orderBy('id','DESC');
        $query->when(!empty($search),function($q) use ($search){
            return $q->whereRaw('LOWER("subject") like ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER("url") like ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER("method") like ?', ['%' . strtolower($search) . '%'])
                    ->orWhereRaw('LOWER("ip") like ?', ['%' . strtolower($search) . '%'])
                    ->when(str_contains($search, '-'), function ($qur) use ($search) {
                        return $qur->orWhereDate('created_at', Carbon::parse($search)->toDateString());
                    })
                    ->orWhereHas('user',function($qu) use ($search){
                        return $qu->whereRaw('LOWER("first_name") like ?', ['%' . strtolower($search) . '%'])
                                ->orWhereRaw('LOWER("last_name") like ?', ['%' . strtolower($search) . '%']);
                    });
        });
        $query->with(['user']);
        $data = $query->paginate($limit);
        return response()->success(__("Activity Log List"),ActivityLogResource::collection($data)->response()->getData());
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        checkPermission('Delete Activity Log');

        $activityLog=ActivityLog::findOrFail($id);

        if($activityLog->delete())
        {
            return response()->success(__('Activity Log Delete Successfully'));
        }
    }
}
