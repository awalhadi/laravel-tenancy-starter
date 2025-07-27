<?php

namespace App\Http\Controllers\Traits;

use App\Services\V1\ServiceResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Trait to handle service responses consistently across controllers
 */
trait HandlesServiceResponses
{
    /**
     * Handle service response and return JSON response
     */
    protected function handleServiceResponse(ServiceResponse $serviceResponse): JsonResponse
    {
        return response()->json(
            $serviceResponse->toArray(),
            $serviceResponse->getStatusCode()
        );
    }

    /**
     * Handle successful service response
     */
    protected function successResponse(
        string $message,
        mixed $data = null,
        int $statusCode = Response::HTTP_OK
    ): JsonResponse {
        $response = ServiceResponse::success($message, $data, $statusCode);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle error service response
     */
    protected function errorResponse(
        string $message,
        mixed $data = null,
        ?array $errors = null,
        int $statusCode = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        $response = ServiceResponse::error($message, $data, $errors, $statusCode);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle model response
     */
    protected function modelResponse(
        mixed $model,
        string $message = 'Record retrieved successfully',
        int $statusCode = Response::HTTP_OK
    ): JsonResponse {
        $response = ServiceResponse::model($model, $message, $statusCode);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle collection response
     */
    protected function collectionResponse(
        mixed $collection,
        string $message = 'Records retrieved successfully',
        int $statusCode = Response::HTTP_OK
    ): JsonResponse {
        $response = ServiceResponse::collection($collection, $message, $statusCode);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle paginated response
     */
    protected function paginatedResponse(
        mixed $paginator,
        string $message = 'Records retrieved successfully',
        int $statusCode = Response::HTTP_OK
    ): JsonResponse {
        $response = ServiceResponse::paginated($paginator, $message, $statusCode);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle created response
     */
    protected function createdResponse(
        mixed $model,
        string $message = 'Record created successfully'
    ): JsonResponse {
        $response = ServiceResponse::created($model, $message);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle updated response
     */
    protected function updatedResponse(
        mixed $model,
        string $message = 'Record updated successfully'
    ): JsonResponse {
        $response = ServiceResponse::updated($model, $message);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle deleted response
     */
    protected function deletedResponse(
        string $message = 'Record deleted successfully'
    ): JsonResponse {
        $response = ServiceResponse::deleted($message);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle not found response
     */
    protected function notFoundResponse(
        string $message = 'Record not found'
    ): JsonResponse {
        $response = ServiceResponse::notFound($message);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle validation error response
     */
    protected function validationErrorResponse(
        array $errors,
        string $message = 'Validation failed'
    ): JsonResponse {
        $response = ServiceResponse::validationError($errors, $message);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle unauthorized response
     */
    protected function unauthorizedResponse(
        string $message = 'Unauthorized access'
    ): JsonResponse {
        $response = ServiceResponse::unauthorized($message);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle forbidden response
     */
    protected function forbiddenResponse(
        string $message = 'Access forbidden'
    ): JsonResponse {
        $response = ServiceResponse::forbidden($message);
        return $this->handleServiceResponse($response);
    }

    /**
     * Handle service response with automatic success/error handling
     */
    protected function handleServiceResult(ServiceResponse $serviceResponse): JsonResponse
    {
        if ($serviceResponse->isSuccessful()) {
            return $this->successResponse(
                $serviceResponse->getMessage(),
                $serviceResponse->getData(),
                $serviceResponse->getStatusCode()
            );
        }

        return $this->errorResponse(
            $serviceResponse->getMessage(),
            $serviceResponse->getData(),
            $serviceResponse->errors,
            $serviceResponse->getStatusCode()
        );
    }
}
