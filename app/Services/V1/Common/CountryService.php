<?php

namespace App\Services\V1\Common;

use App\Http\Resources\V1\Common\CountryResource;
use App\Models\Country;
use App\Services\V1\BaseService;
use App\Utils\GlobalConstant;

class CountryService extends BaseService
{

    public function __construct(Country $model)
    {
        $this->model = $model;
    }

    public function getCountryList($request)
    {
        // return $this->getPaginateData([], $request->status);
        $searchKey=$request->searchKey;
        $query = $this->model::query()->latest()->with([]);
        $query->when(!empty($searchKey),function($q) use ($searchKey){
            return $q->whereRaw('LOWER("name") like ?', ['%' . strtolower($searchKey) . '%'])
                ->orWhereRaw('LOWER("phone_code") like ?', ['%' . strtolower($searchKey) . '%'])
                ->orWhereRaw('LOWER("currency") like ?', ['%' . strtolower($searchKey) . '%'])
                ->orWhereRaw('LOWER("currency_symbol") like ?', ['%' . strtolower($searchKey) . '%'])
                ->orWhereRaw('LOWER("iso2") like ?', ['%' . strtolower($searchKey) . '%'])
                ->orWhereRaw('LOWER("iso3") like ?', ['%' . strtolower($searchKey) . '%'])
                ->orWhereRaw('LOWER("status") like ?', ['%' . strtolower($searchKey) . '%']);
        });
        //get default pagination from config if not provided
        $limit = request('per_page',ic_config('default_paginate'));

        //match works like switch case
        $query = match($request->status) {
            GlobalConstant::STATUS_ACTIVE => $query->active(),
            GlobalConstant::STATUS_INACTIVE => $query->inactive(),
            default => $query,
        };

        return $query->paginate($limit);
    }

    public function allCountry()
    {
        return $this->model::orderBy('name')->get();
    }

    public function create($data)
    {
        $data['slug'] = generateSlug($data['name']);
        if (!array_key_exists('status', $data)) {
            $data['status'] = GlobalConstant::STATUS_ACTIVE;
        }

        return $this->storeOrUpdate($data);
    }

    public function update($data, $id)
    {
        $data['slug'] = generateSlug($data['name']);

        return $this->storeOrUpdate($data, $id);
    }

    //get formatted value from resource
    public function getFormattedData($id = null, $record = []): CountryResource
    {
        if ($id) {
            $record = $this->get($id);
        }
        return new CountryResource($record);
    }

    public function getCountryCode($name)
    {
        if ($name) {
            $name=urldecode($name);
            return $this->model::where('name', ucfirst($name))->first();
        }
        return [];

    }
    public function getByName($name)
    {
        //check small letter and capital letter
        $country = Country::whereRaw('LOWER("name") like ?', ['%' . strtolower($name) . '%'])->first();
        if(!$country)
        {
            return [];
        }

        return  new CountryResource($country);
    }

}
