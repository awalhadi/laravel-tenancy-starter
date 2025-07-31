<?php
namespace App\Services\V1\Tenant\Tax;


use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\V1\Utils\FileUploadService;
use App\Services\V1\ServiceResponse;
use App\Services\V1\BaseService;
use App\Models\Tenant\Tax;
use App\Http\Requests\V1\Tenant\Tax\TaxRequest;

class TaxService extends BaseService
{
    public function __construct(Tax $model)
    {
        parent::__construct($model);
    }

    // store or update tax
    public function updateOrCreate(TaxRequest $request, $id=null): ServiceResponse
    {
        try {
            DB::beginTransaction();
            $validated_data = $request->validated();
            if($id){
                $tax = $this->model->find($id);
            }

            $tax = $this->model->updateOrCreate(
                ['id' => $id],
                $validated_data
            );
            $tax = $this->get($tax->id);
            DB::commit();
            return ServiceResponse::success('Tax created successfully', $tax);
        } catch (\Exception $e) {
            DB::rollBack();
            return ServiceResponse::error('Tax creation failed', null);
        }
    }
}
