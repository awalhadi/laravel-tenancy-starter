<?php

namespace App\Services\V1;

use App\Utils\GlobalConstant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

class BaseService
{
    protected $model;

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    public function getByUserId($id, $with = [])
    {
        try {
            return $this->model::with($with)->where('user_id', $id)->first();

        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }

    public function get($id = null, $with = [])
    {
        try {
            if ($id) {
                return $this->model::with($with)->findOrFail($id);
            } else {
                return $this->model::with($with)->latest()->get();
            }
        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }

    public function getActiveData($id = null, $with = [])
    {
        try {
            if ($id) {
                return $this->model::with($with)->active()->findOrFail($id);
            } else {
                return $this->model::with($with)->active()->latest()->get();
            }
        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }

    /**
     * @param array|string $with
     * @param string|null $status
     * @return LengthAwarePaginator
     */
    public function getPaginateData(array|string $with = [], string $status = null)
    {
        $query = $this->model::query()->latest()->with($with);

        //get default pagination from config if not provided
        $limit = request('per_page',ic_config('default_paginate'));

        //match works like switch case
        $query = match($status) {
            GlobalConstant::STATUS_ACTIVE => $query->active(),
            GlobalConstant::STATUS_INACTIVE => $query->inactive(),
            default => $query,
        };

        return $query->paginate($limit);
    }

    public function storeOrUpdate($data, $id = null)
    {
        try {
            if ($id) {
                // Update
                return tap($this->model::findOrFail($id))->update($data);
            } else {
                // Create
                return $this->model::create($data);
            }
        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }

    public function delete($id)
    {
        try {
            return $this->model::findOrfail($id)->delete();
        } catch (\Exception $e) {
            $this->logErrorResponse($e);
        }
    }

    //get paginated data with status
    public function paginateWithStatus($query, $status = GlobalConstant::STATUS_ACTIVE)
    {
        //get default pagination from config if not provided
        $limit = request('per_page',ic_config('default_paginate'));

        //match works like switch case
        $query = match($status) {
            GlobalConstant::STATUS_ACTIVE => $query->active(),
            GlobalConstant::STATUS_INACTIVE => $query->inactive(),
            default => $query,
        };

        return $query->paginate($limit);
    }

    public function getTrashedPaginateData(array|string $with = [], string $status = null)
    {
        $query = $this->model::query()
            ->onlyTrashed()
            ->latest('deleted_at')
            ->with($with);

        //get default pagination from config if not provided
        $limit = request('per_page',ic_config('default_paginate'));

        //match works like switch case
        $query = match($status) {
            GlobalConstant::STATUS_ACTIVE => $query->active(),
            GlobalConstant::STATUS_INACTIVE => $query->inactive(),
            default => $query,
        };

        return $query->paginate($limit);
    }

    public function restore(int|string $ids)
    {
        return $this->model::query()
            ->onlyTrashed()
            ->whereIn('id', explode(',', $ids))
            ->restore();
    }

    public function forceDelete(int|string $ids)
    {
        return $this->model::query()
            ->onlyTrashed()
            ->whereIn('id', explode(',', $ids))
            ->forceDelete();
    }

    public function logErrorResponse($e)
    {
        throw $e;
    }
}
