<?php

namespace App\Services\V1;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use App\Utils\GlobalConstant;
use App\Services\V1\ServiceResponse;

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
                return $this->model::with($with)->find($id);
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

    public function toggleStatus(int|string $id): ServiceResponse
    {
        try {
            $status = $this->model::query()->where('id', $id)->first()->status;
            $statusToUpdate = $status == GlobalConstant::STATUS_ACTIVE ? GlobalConstant::STATUS_INACTIVE : GlobalConstant::STATUS_ACTIVE;
            if(request()->has('status')){
                $statusToUpdate = request()->status;
            }
            $this->model::query()->where('id', $id)->update(['status' => $statusToUpdate]);
            return ServiceResponse::success('Status toggled successfully', $this->model::query()->where('id', $id)->first());
        } catch (\Exception $e) {
            return ServiceResponse::error('Status toggled failed', null);
        }
    }

    // =========bulk action=========
    public function bulkDelete(array $ids): ServiceResponse
    {
        try {
            $this->model::query()->whereIn('id', $ids)->delete();
            return ServiceResponse::success('Bulk deleted successfully');
        } catch (\Exception $e) {
            return ServiceResponse::error($e->getMessage(), null);
        }
    }

    public function bulkForceDelete(array $ids): ServiceResponse
    {
        try{
            $this->model::query()
                ->onlyTrashed()
                ->whereIn('id', $ids)
                ->forceDelete();
            return ServiceResponse::success('Bulk force deleted successfully');
        }catch(\Exception $e){
            return ServiceResponse::error($e->getMessage(), null);
        }

    }

    public function bulkRestore(array $ids): ServiceResponse
    {
        try{
            $this->model::query()
                ->onlyTrashed()
                ->whereIn('id', $ids)
                ->restore();
            return ServiceResponse::success('Bulk restored successfully');
        }catch(\Exception $e){
            return ServiceResponse::error($e->getMessage(), null);
        }

    }

    public function bulkActionStatus(array $ids, $status): ServiceResponse
    {
        try{
            $statusToUpdate = $status == GlobalConstant::STATUS_ACTIVE ? GlobalConstant::STATUS_ACTIVE : GlobalConstant::STATUS_INACTIVE;
            $this->model::query()->whereIn('id', $ids)->update(['status' => $statusToUpdate]);
            return ServiceResponse::success('Bulk status changed successfully');
        }catch(\Exception $e){
            return ServiceResponse::error($e->getMessage(), null);
        }
    }
    // =========bulk action=========

}
