<?php
namespace App\Services\V1\Tenant\Category;


use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Services\V1\Utils\FileUploadService;
use App\Services\V1\ServiceResponse;
use App\Services\V1\BaseService;
use App\Models\Tenant\Category;
use App\Http\Requests\V1\Tenant\Category\CategoryRequest;

class CategoryService extends BaseService
{
    public $fileUploadService;
    public function __construct(Category $model, FileUploadService $fileUploadService)
    {
        parent::__construct($model);
        $this->fileUploadService = $fileUploadService;
    }

    // store or update category
    public function updateOrCreate(CategoryRequest $request, $id=null): ServiceResponse
    {
        try {
            DB::beginTransaction();
            $validated_data = $request->validated();
            // dd($validated_data);
            $validated_data['created_by'] = Auth::user()->id ?? null;
            $file_name = null;
            if($id){
                $category = $this->model->find($id);
                $file_name =  $category->image;
            }
            if($request->hasFile('image')){

                $file_name = $this->fileUploadService->uploadFileWithName($validated_data['image'], Category::FILE_PATH);
                if(!empty($category?->image)){
                    $this->fileUploadService->delete(Category::FILE_PATH . '/' . $category->image);
                }
            }
            $validated_data['image'] = $file_name;
            $validated_data['slug'] = Str::slug($validated_data['name']);
            $category = $this->model->updateOrCreate(
                ['id' => $id],
                $validated_data
            );
            $category = $this->get($category->id, ['parent', 'children']);
            DB::commit();
            return ServiceResponse::success('Category created successfully', $category);
        } catch (\Exception $e) {
            DB::rollBack();
            return ServiceResponse::error('Category creation failed', null);
        }
    }
}
