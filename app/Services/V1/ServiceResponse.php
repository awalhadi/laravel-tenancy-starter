<?php

namespace App\Services\V1;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use App\Traits\Responses\ApiResponse;

/**
 * Standardized service response class for consistent API responses
 */
final class ServiceResponse
{
    use ApiResponse;
    public function __construct(
        public readonly bool $success,
        public readonly string $message,
        public readonly mixed $data = null,
        public readonly ?array $errors = null,
        public readonly int $statusCode = 200
    ) {}

    /**
     * Create a successful response
     */
    public static function success(
        string $message = 'Operation completed successfully',
        mixed $data = null,
        int $statusCode = 200
    ): self {
        return new self(
            success: true,
            message: $message,
            data: $data,
            statusCode: $statusCode
        );
    }

    /**
     * Create an error response
     */
    public static function error(
        string $message = 'Operation failed',
        mixed $data = null,
        ?array $errors = null,
        int $statusCode = 400
    ): self {
        return new self(
            success: false,
            message: $message,
            data: $data,
            errors: $errors,
            statusCode: $statusCode
        );
    }

    /**
     * Create a response for a single model
     */
    public static function model(
        Model $model,
        string $message = 'Record retrieved successfully',
        int $statusCode = 200
    ): self {
        return self::success($message, $model, $statusCode);
    }

    /**
     * Create a response for a collection of models
     */
    public static function collection(
        Collection $collection,
        string $message = 'Records retrieved successfully',
        int $statusCode = 200
    ): self {
        return self::success($message, $collection, $statusCode);
    }

    /**
     * Create a response for paginated data
     */
    public static function paginated(
        LengthAwarePaginator $paginator,
        string $message = 'Records retrieved successfully',
        int $statusCode = 200
    ): self {
        return self::success($message, $paginator, $statusCode);
    }

    /**
     * Create a response for created resource
     */
    public static function created(
        Model $model,
        string $message = 'Record created successfully'
    ): self {
        return self::model($model, $message, 201);
    }

    /**
     * Create a response for updated resource
     */
    public static function updated(
        Model $model,
        string $message = 'Record updated successfully'
    ): self {
        return self::model($model, $message, 200);
    }

    /**
     * Create a response for deleted resource
     */
    public static function deleted(
        string $message = 'Record deleted successfully'
    ): self {
        return self::success($message, null, 200);
    }

    /**
     * Create a response for not found
     */
    public static function notFound(
        string $message = 'Record not found'
    ): self {
        return self::error($message, null, null, 404);
    }

    /**
     * Create a response for validation errors
     */
    public static function validationError(
        array $errors,
        string $message = 'Validation failed'
    ): self {
        return self::error($message, null, $errors, 422);
    }

    /**
     * Create a response for unauthorized access
     */
    public static function unauthorized(
        string $message = 'Unauthorized access'
    ): self {
        return self::error($message, null, null, 401);
    }

    /**
     * Create a response for forbidden access
     */
    public static function forbidden(
        string $message = 'Access forbidden'
    ): self {
        return self::error($message, null, null, 403);
    }

    /**
     * Convert to array for JSON response
     */
    public function toArray(): array
    {
        $response = [
            'success' => $this->success,
            'message' => $this->message,
        ];

        if ($this->data !== null) {
            $response['data'] = $this->data;
        }

        if ($this->errors !== null) {
            $response['errors'] = $this->errors;
        }

        return $response;
    }

    /**
     * Check if response is successful
     */
    public function isSuccessful(): bool
    {
        return $this->success;
    }

    /**
     * Get the data from response
     */
    public function getData(): mixed
    {
        return $this->data;
    }

    /**
     * Get the message from response
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * Get the status code from response
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    // response to json
    public function toJson()
    {
        return $this->responseHandler($this);
    }
}
