<?php

namespace App\Services\V1\Common;

use App\Http\Resources\V1\Common\StateResource;
use App\Models\State;
use App\Services\V1\BaseService;
use App\Utils\GlobalConstant;

class StateService extends BaseService
{
    public function __construct(State $model)
    {
        $this->model = $model;
    }

    public function getStates($request)
    {
        $searchKey=$request->searchKey;
        //get default paginate data from config if not provided
        $query = $this->model->orderByDesc('id')->newQuery()
            ->with('country')
            ->when(!empty($searchKey),function($q) use ($searchKey){
                    return $q->whereRaw('LOWER("name") like ?', ['%' . strtolower($searchKey) . '%'])
                    ->orWhere('latitude','like', '%' . $searchKey . '%')
                    ->orWhere('longitude','like', '%' . $searchKey . '%')
                    ->orWhereRaw('LOWER("status") like ?', ['%' . strtolower($searchKey) . '%'])
                    ->orWhereHas('country',function($qu) use ($searchKey){
                        return $qu->whereRaw('LOWER("name") like ?', ['%' . strtolower($searchKey) . '%']);
                    });
            })
            ->when($request->country_id, function ($q) use ($request) {
                return $q->where('country_id', $request->country_id);
            });

        return $this->paginateWithStatus($query, $request->status);
    }

    public function allStateByCountry($request): \Illuminate\Database\Eloquent\Collection|array
    {
        return $this->model->newQuery()
            ->with('country')
            ->when($request->country_id, function ($q) use ($request) {
                return $q->where('country_id', $request->country_id);
            })
            ->orderBy('name')
            ->get();
    }

    public function create($data)
    {
        $data['status'] = GlobalConstant::STATUS_ACTIVE;
        return $this->storeOrUpdate($data);
    }

    public function update($data, $id)
    {
        $data['slug'] = generateSlug($data['name']);

        return $this->storeOrUpdate($data, $id);
    }

    //get formatted value from resource
    public function getFormattedData($id = null, $record = []): StateResource
    {
        if ($id) {
            $record = $this->get($id,['country']);
        }
        return new StateResource($record);
    }

    public function getByName($name)
    {
        $state = State::whereRaw('LOWER("name") like ?', ['%' . strtolower($name) . '%'])->first();
        if(!$state)
        {
            return [];
        }
        return new StateResource($state);
    }

}
