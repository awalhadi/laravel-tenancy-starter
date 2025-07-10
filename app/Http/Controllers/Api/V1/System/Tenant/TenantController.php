<?php

namespace App\Http\Controllers\Api\V1\System\Tenant;

use App\Models\User;
use App\Helpers\LogActivity;
//use App\Services\V1\Mail\SystemEmailService;
//use App\Services\V1\Utils\ShareAuthTokenService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\System\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Traits\HandlePassportToken;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Mail;
use App\Services\V1\System\Auth\AuthService;
use App\Services\V1\System\Tenant\TenantService;
use App\Http\Requests\V1\System\Auth\RegisterRequest;
use App\Http\Resources\V1\System\Tenant\TenantResource;
use App\Http\Requests\V1\System\Tenant\TenantUpdateRequest;
use App\Services\V1\System\User\UserService as SystemUserService;
use App\Services\V1\Tenant\User\UserService as TenantUserService;
use Mockery\Exception;

class TenantController extends Controller
{
    use HandlePassportToken;

    public function __construct(
        private TenantService $tenantService,
        private AuthService   $authService,
        private SystemUserService $systemUserService,
        private TenantUserService $tenantUserService,
    )
    {
    }

    /**
     * @route /api/v1/tenants
     * @method Get
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // Check Permissions
        if (auth()->user()->user_type == User::SYSTEM_USER) {
            checkPermission('List Tenant');
        }

        // Response
        return response()->success(
            __('Tenants lists'),
            TenantResource::collection($this->tenantService->getPaginate(['domains',]))->response()->getData()
        );
    }

    /**
     * @route /api/v1/tenants
     * @method Post
     * @return JsonResponse
     */
    public function store(RegisterRequest $request): JsonResponse
    {
        // Check Permissions
        if (auth()->user()->user_type == User::SYSTEM_USER) {
            checkPermission('Add Tenant');
        }
        $userData=[
            'first_name'=>$request->first_name,
            'last_name'=>$request->last_name,
            'email'=>$request->email,
            'phone'=>$request->phone,
            'password'=>$request->password,
            'password_confirmation'=>$request->password_confirmation,
            'company_name'=>$request->company_name
        ];

        $user=$this->authService->register($userData,true);

        if(isset($request->avatar))
        {
            $user_tenant = User::whereId($user['id'])->with(['tenant'])->first();
            $data=[
                'avatar'=>$request->avatar,
                'company_name'=>$request->company_name,
                'country'=>$request->country,
                'state'=>$request->state,
                'city'=>$request->city,
            ];

           // Update user data
           $this->systemUserService->storeOrUpdate($data, $user['id']);

           // Update to tenant database
           tenancy()->initialize($user_tenant->tenant);
           $tenant_user = $this->tenantUserService->getByColumnName('email', $user['email']);
           $this->tenantUserService->storeOrUpdate($data, $tenant_user->id);
           tenancy()->end();
        }


        // Response
        return response()->success(
            __('Tenant created'),
            true
        );
    }

    /**
     * @route /api/v1/tenants/{id}
     * @method GET
     * @return JsonResponse
     */
    public function show($id)
    {
        // Check Permissions
        checkPermission('List Tenant');

        // Response
        return response()->success(
            __('Tenant show'),
            new TenantResource($this->tenantService->get($id, ['domains', 'user']))
        );
    }

    /**
     * @route /api/v1/tenants/{id}
     * @method PUT
     * @return JsonResponse
     */
    public function update(TenantUpdateRequest $request, $id)
    {
        // Check Permissions
        checkPermission('Edit Tenant');
        $data = $request->validated();
        $response=$this->tenantService->storeOrUpdate($data, $id);


        // Response
        return response()->success(
            __('Tenant updated successfully'),
            $response
        );
    }

    /**
     * Disable tenant
     *
     * @route /api/v1/tenants/{id}
     * @method Delete
     * @param $id
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        // Check Permissions
        checkPermission('Disable Tenant');

        logActivity('Disable Tenant');

        // Response
        $this->tenantService->disable($id);

        return response()->success(__('Tenant disabled successfully'));
    }



    /**
     * Permanent remove
     *
     * @route /api/v1/tenants/{id}/force-delete
     * @method Delete
     * @param $id
     * @return JsonResponse
     */
    public function forceDelete($id): JsonResponse
    {
        // Check Permissions
//        checkPermission('Deleting Tenant');

        logActivity('Tenant Delete');

        // Response
        $this->tenantService->forceDelete($id);

        return response()->success(__('Tenant deleted successfully'));
    }


    /**
     * Restore tenant
     *
     * @route /api/v1/tenants/{id}
     * @method PUT
     * @param $id
     * @return JsonResponse
     */
    public function restore($id): JsonResponse
    {
        // Check Permissions
        checkPermission('Restore Tenant');

        logActivity('Restore Tenant');

        // Restore tenant
        $tenant = $this->tenantService->restore($id);

        return response()->success(
            __('Tenant restored successfully'),
            new TenantResource($tenant)
        );
    }

    public function disableTenants(Request $request)
    {
        $ids = $request->ids;

        foreach ($ids as $id) {
            if($request->action == 'disable') {
                $this->tenantService->disable($id);
            } else {
                return response()->success(
                    __('Invalid Action')
                );
            }
        }

        return response()->success(
            __('Tenant disabled successfully')
        );
    }

    public function restoreTenants(Request $request)
    {
        $ids = $request->ids;

        foreach ($ids as $id) {
            if($request->action == 'enable') {
                $this->tenantService->restore($id);
            } else {
                return response()->success(
                    __('Invalid Action')
                );
            }
        }

        return response()->success(
            __('Tenant enabled successfully')
        );
    }

    public function forceDeleteTenants(Request $request)
    {
        $ids = $request->ids;

        if(!is_array($ids) || empty($ids)) {
            return response()->error(__('Invalid IDs provided'), [], 422);
        }

        foreach ($ids as $id) {
            if($request->action == 'force_delete') {
                $this->tenantService->forceDelete($id);
            } else {
                return response()->success(
                    __('Invalid Action')
                );
            }
        }

        return response()->success(
            __('Tenant deleted successfully')
        );
    }

    public function verifyTenant(Request $request)
    {
       $data = $this->validate($request,[
           'user_id'=>'required|exists:users,id'
       ]);

        try {

            $user=User::with(['tenant'])->find($data['user_id']);
            if($user)
            {
                $user->update([
                    'email_verified_at' => now()
                ]);

                tenancy()->initialize($user->tenant);
                $tenantAdmin=User::where('email',$user->email)->first();
                $tenantAdmin->update([
                    'email_verified_at' => now()
                ]);

//                // Send Tenant Verified mail
//                $tenantMailService = app(SystemEmailService::class);
//                $tenantMailService->tenantEmailVerified($user);

                tenancy()->end();

                return response()->success('Tenant Verify Successfully.');
            }else{
                throw new Exception('Tenant Not Found');
            }

        }catch (\Exception $e){
            logger('tenant Validation',[$e]);
            throw new Exception('Tenant Not Found');
        }

    }

    public function verifyTenantByEmail(Request $request)
    {
        $data = $request->validate(
            [
                'user_id' => 'required|exists:users,id',
            ]
        );

        try {

            $user = User::with(['tenant'])->find($data['user_id']);
            if($user)
            {
//                $systemMailService = app(SystemEmailService::class);
//
//                tenancy()->initialize($user->tenant);
//                    $systemMailService->tenantEmailVerification($user);
//                tenancy()->end();

                return response()->success('Tenant Successfully Send Verification Mail.');
            }else{
                throw new Exception('Tenant Not Found');
            }

        }catch (\Exception $e){
            throw new Exception('Tenant Not Found');
        }
    }


    // Function to search by name
    function getValueByName($data, $name) {
        foreach ($data as $item) {
            if ($item["name"] === $name) {
                return (int) $item["value"];
            }
        }
        return null; // Return null if no match is found
    }


    public function restoreMakeDisable()
    {
        // remove deleted at and set is_disabled to true
        $tenants = Tenant::onlyTrashed()->get();

        foreach ($tenants as $key => $tenant) {
            $tenant->restore();
            $tenant->update([
                'is_disabled' => true
            ]);

        }

        return 'done';
    }

    public function setIsDisable()
    {
        $tenants = Tenant::get();

        foreach ($tenants as $key => $tenant) {
            // set is disable property if not present
            if(!$tenant->is_disabled) {
                $tenant->update([
                    'is_disabled' => false
                ]);
            }

            $tenant->update([
                'country' => 'Not Detected',
                'ip_address' => '',
                'user_agent' => '',
                'state' => '',
                'city' => '',
            ]);
        }

        return 'done';
    }

    public function forgetPasswordMail(string $tenant_id)
    {
        $tenant = Tenant::find($tenant_id);

        if($tenant) {
            $user = $tenant->user;

            $this->authService->sendResetPasswordLink(['email' => $user->email]);

            return response()->success('Forget Password Mail Sent Successfully.');
        } else {
            return response()->error('Tenant Not Found.');
        }
    }
}
