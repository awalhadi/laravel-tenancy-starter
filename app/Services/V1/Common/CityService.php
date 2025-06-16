<?php

namespace App\Services\V1\Common;

use App\Http\Resources\V1\Common\CityResource;
use App\Models\City;
use App\Services\V1\BaseService;
use App\Utils\GlobalConstant;

class CityService extends BaseService
{
    public function __construct(City $model)
    {
        $this->model = $model;
    }

    public function getCities($request)
    {
        $searchKey=$request->searchKey;

        $query = $this->model->orderByDesc('id')->newQuery()
            ->with(['country','state'])
            ->when(!empty($searchKey),function($q) use ($searchKey){
                return $q->whereRaw('LOWER("name") like ?', ['%' . strtolower($searchKey) . '%'])
                ->orWhereRaw('LOWER("status") like ?', ['%' . strtolower($searchKey) . '%'])
                ->orWhereHas('country',function($qu) use ($searchKey){
                    return $qu->whereRaw('LOWER("name") like ?', ['%' . strtolower($searchKey) . '%']);
                })
                ->orWhereHas('state',function($qui) use ($searchKey){
                    return $qui->whereRaw('LOWER("name") like ?', ['%' . strtolower($searchKey) . '%']);
                });
            })
            ->when($request->country_id, function ($q) use ($request) {
                return $q->where('country_id', $request->country_id);
            })
            ->when($request->state_id, function ($q) use ($request) {
                return $q->where('state_id', $request->state_id);
            });
        return $this->paginateWithStatus($query, $request->status);

    }

    public function getAll($request, string|array $with = [])
    {
//        logger('all request',[$request->all()]);
        if(($request->country_id == null && $request->state_id == null) || (empty($request->country_id) && empty($request->state_id)) || (!isset($request->country_id) && !isset($request->state_id)))
        {
            return [];
        }
        $cities=$this->model->query()
            ->with($with)
            ->when($request->country_id && $request->country_id != '', function ($q) use ($request) {
                return $q->where('country_id', $request->country_id);
            })
            ->when($request->state_id && $request->state_id != '', function ($q) use ($request) {
                return $q->where('state_id', $request->state_id);
            })
            ->orderBy('name')
            ->get();
        return $cities;
    }

    public function create($data)
    {
        $data['status'] = GlobalConstant::STATUS_ACTIVE;

        return $this->storeOrUpdate($data);
    }

    public function update($data, $id)
    {
        return $this->storeOrUpdate($data, $id);
    }

    //get formatted value from resource
    public function getFormattedData($id = null, $record = []): CityResource
    {
        if ($id) {
            $record = $this->get($id,['country','state']);
        }
        return new CityResource($record);
    }
    public function getByName($name)
    {
        $city = City::whereRaw('LOWER("name") like ?', ['%' . strtolower($name) . '%'])->first();
        if(!$city)
        {
            return [];
        }
        return new CityResource($city);
    }
}
