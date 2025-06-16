<?php

namespace App\Services\V1\Tenant\User;

use App\Models\UserInfo;
use App\Services\V1\BaseService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class UserInfoService extends BaseService
{
    public function __construct(UserInfo $model)
    {
        parent::__construct($model);
    }

    /**
     * @param $data
     * @param $userId
     * @return UserInfo|Model
     */
    public function updateOrCreate($data, $userId): UserInfo|Model
    {
        try {
            DB::beginTransaction();

            $userInfo = $this->model::updateOrCreate([
                'user_id' => $userId
            ], $data);

            //todo:: create addresses

            DB::commit();
            return $userInfo;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->logErrorResponse($e);
        }
    }
}
