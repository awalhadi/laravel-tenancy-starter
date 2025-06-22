<?php

namespace App\Http\Controllers\Api\V1\Tenant\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\Tenant\Customer\CustomerRequest;
use App\Http\Resources\V1\Tenant\User\UserResource;
use App\Services\V1\Tenant\Customer\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use PDF;

class CustomerController extends Controller
{
    public function __construct(private CustomerService $customerService)
    {
        //        $this->middleware(CheckTenantUserLimitAvailability::class)->only(['store']);
    }

    /**
     * @route /api/v1/customers
     * @method Get
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        // Check Permissions
        checkPermission('List Customer');

        // Response
        return response()->success(
            __('Customers list'),
            UserResource::collection($this->customerService->getPaginateData())->response()->getData()
        );
    }

    /**
     * @route /api/v1/customers/all
     * @method Get
     * @return JsonResponse
     */
    public function all(): JsonResponse
    {
        // Check Permissions
        checkPermission('List Customer');

        // Response
        return response()->success(
            __('All customers'),
            UserResource::collection($this->customerService->getActiveData('', 'user_info'))
        );
    }

    /**
     * @route /api/v1/customers
     * @method Post
     * @param CustomerRequest $request
     * @return JsonResponse
     */
    public function store(CustomerRequest $request): JsonResponse
    {
        // Check Permissions
        checkPermission('Add Customer');

        // Response
        $customer = $this->customerService->storeOrUpdate($request->validated());

        return response()->error(
            __('Customer created successfully'),
            new UserResource($customer),
            Response::HTTP_CREATED
        );
    }

    /**
     * @route /api/v1/customers/{id}
     * @method Get
     * @return JsonResponse
     */
    public function show($id): JsonResponse
    {
        // Check Permissions
        checkPermission('Show Customer');

        // Response
        $customer = $this->customerService->get($id, ['user_info','customer_channel']);

        return response()->success(
            __('Customer details'),
            new UserResource($customer),
            Response::HTTP_OK
        );
    }

    /**
     * @route /api/v1/customers/{id}
     * @method Put|Patch
     * @param CustomerRequest $request
     * @return JsonResponse
     */
    public function update(CustomerRequest $request, $id): JsonResponse
    {
        // Check Permissions
        checkPermission('Edit Customer');

        // Response
        $customer = $this->customerService->storeOrUpdate($request->validated(), $id);

        return response()->success(
            __('Customer updated successfully'),
            new UserResource($customer),
            Response::HTTP_ACCEPTED
        );
    }

    /**
     * @route /api/v1/customers/{id}
     * @method Delete
     * @return JsonResponse
     */
    public function destroy($id): JsonResponse
    {
        // Check Permissions
        checkPermission('Delete Customer');

        // Response
        $this->customerService->delete($id);

        return response()->success(__('Customer deleted successfully'));
    }

    /**
     * @route /api/v1/customers/trashed
     *
     * @method Get
     * @return JsonResponse
     */
    public function getAllTrashed(): JsonResponse
    {
        // Check Permissions
        checkPermission('Trashed Customer');

        return response()->success(
            __("Customers Trashed list"),
            UserResource::collection($this->customerService->getTrashCustomerList())->response()->getData()
        );
    }


    /**
     * @route /api/v1/customers/total
     * @method Get
     * @return JsonResponse
     */
    public function total(): JsonResponse
    {
        // Response
        return response()->success(
            'Total Customers',
            $this->customerService->getTotalCustomers()
        );
    }


    public function restore(int|string $ids)
    {
        // Check Permissions
        checkPermission('Restore Customer');

        $this->customerService->restore($ids);
        return response()->success(__('Customer restored successfully'));
    }

    public function forceDelete(int|string $ids)
    {
        // Check Permissions
        checkPermission('Force Delete Customer');

        $this->customerService->forceDelete($ids);
        return response()->success(__("Customer permanently removed"));
    }

    public function downloadCsvExcel($type)
    {
        // Check Permissions
        checkPermission('Export Warehouse');

        $records = $this->customerService->getAll();

        $data[] = [
            'First Name',
            'Last Name',
            'Email',
            'Phone',
            'Status',
        ];

        foreach ($records as $record) {
            $data[] = [
                $record->first_name,
                $record->last_name,
                $record->email,
                $record->phone,
                $record->status,
            ];
        }

        // excel download csv file without using export class set csv header once
        if ($type == 'csv') {
            $filename = 'customers.csv';
            $handle   = fopen($filename, 'w+');
            foreach ($data as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);

            $headers = array(
                'Content-Type' => 'text/csv',
            );
            return response()->download($filename, 'customers.csv', $headers)->deleteFileAfterSend(true);
        } else if ($type == 'excel') {
            // excel download csv file without using export class set csv header once
            $filename = 'customers.xlsx';
            $handle   = fopen($filename, 'w+');
            foreach ($data as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);

            $headers = array(
                'Content-Type' => 'text/xlsx',
            );
            return response()->download($filename, 'customers.xlsx', $headers)->deleteFileAfterSend(true);
        } else if ($type == 'pdf') {
            // make the pdf from blade file
            $pdf = PDF::loadView('pdf.customers', ['data' => $data]);

            //allow cors origin
            header('Access-Control-Allow-Origin: *');

            // download pdf file
            return $pdf->download('customers.pdf')->deleteFileAfterSend(true);
        } else {
            return response()->error('Please select correct type.');
        }
    }
}
