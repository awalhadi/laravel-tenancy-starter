<?php
namespace App\Http\Exceptions;

use Throwable;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Stancl\Tenancy\Exceptions\TenantCouldNotBeIdentifiedOnDomainException;
use League\OAuth2\Server\Exception\OAuthServerException;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\AuthenticationException;
use Exception;
use App\Traits\Responses\ApiResponse;


class CustomApiExceptionHandler extends ExceptionHandler
{
    use ApiResponse;
    public function render($request, Throwable $exception)
    {

        if ($this->expectsJson($request)) {
            return $this->handleApiException($exception, $request);
        }

        // Use Laravel's default exception handling for non-API requests
        return parent::render($request, $exception);
    }

    /**
     * Handle API exceptions and return consistent JSON responses
     */
    private function handleApiException(Throwable $exception, $request)
    {
        // Handle validation errors
        if ($exception instanceof ValidationException) {
            return $this->validationError(
                $exception->getMessage() ?: 'Validation Error',
                $exception->errors()
            );
        }

        // Handle authentication errors
        if ($exception instanceof AuthenticationException) {
            return $this->unauthorized(
                $exception->getMessage() ?: 'Unauthenticated'
            );
        }

        if ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
            return $this->forbidden(
                $exception->getMessage() ?: 'Forbidden.'
            );
        }

        // Handle authorization errors
        if ($exception instanceof AccessDeniedHttpException) {
            return $this->forbidden('You do not have permission to access this resource');
        }

        // Handle rate limiting
        if ($exception instanceof ThrottleRequestsException) {
            return $this->error('Too many requests', [], 429);
        }

         //TenantCouldNotBeIdentifiedOnDomainException
         if ($exception instanceof TenantCouldNotBeIdentifiedOnDomainException) {
            return $this->notFound(
                $exception->getMessage() ?: 'Tenant could not be identified on domain.'
            );
        }
         //QueryException
         if ($exception instanceof QueryException) {
            return $this->error(
                $exception->getMessage() ?: 'Query Exception',
                [
                    'error'     => config('app.debug') ? ['error' => $exception->getMessage()] : [],
                    'file'      => $exception->getFile(),
                    'line'      => $exception->getLine(),
                    'trace'     => $exception->getTraceAsString()
                ],
                500
            );
        }

        // Handle 404 errors
        if ($exception instanceof NotFoundHttpException || $exception instanceof ModelNotFoundException) {
            return $this->notFound(
                $exception->getMessage() ?: 'Resource not found'
            );
        }


        // Handle method not allowed errors
        if ($exception instanceof MethodNotAllowedHttpException) {
            return $this->error(
                $exception->getMessage() ?: 'Method not allowed',
                [],
                405
            );
        }

        // Handle all other errors
        $statusCode = method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : 500;
        $message = $exception->getMessage() ?: 'Server Error';

        if (config('app.debug')) {
            $data = [
                'file' => $exception->getFile(),
                'line' => $exception->getLine(),
                'trace' => $exception->getTrace(),
            ];
            return $this->error($message, $data, $statusCode);
        }

        if ($exception instanceof OAuthServerException) {
            return $this->error(
                $exception->getMessage() ?: 'Token has expired. Please refresh the token.',
                [],
                401
            );
        }



        return $this->error(
            config('app.debug') ? $exception->getMessage() : 'Internal Server Error.',
            config('app.debug') ? [
                    'file'      => $exception->getFile(),
                    'line'      => $exception->getLine(),
                    'trace'     => $exception->getTraceAsString()
                ] : [],
            $statusCode
        );
    }

     /**
     * Check if request expects JSON
     */
    protected function expectsJson(Request $request = null): bool
    {
        $request = $request ?? request();

        return $request->expectsJson() ||
               $request->is('api/*') ||
               $request->header('Accept') === 'application/json' ||
               $request->ajax() ||
               $request->wantsJson();
    }
}
