<?php

namespace App\Http\Controllers\Api\V1\System\Auth;

use App\Models\PasswordResetToken;
use Illuminate\Database\Eloquent\Model;

class VerifyTokenService {
    public function __construct(PasswordResetToken $model)
    {
        $this->model = $model;
    }

    public function createOrUpdateToken($data)
    {
        $record = $this->model->where('email', $data['email'])->first();

        if ($record) {
            $record->update($data);
        } else {
            $record = $this->model->create($data);
        }

        return $record->token;
    }

    public function getVerifyToken($token)
    {
        return $this->model->where('token', $token)->where('email', request()->email)->first();
    }

    public function destroy($email)
    {
        return $this->model->where('email', $email)->delete();
    }
}
