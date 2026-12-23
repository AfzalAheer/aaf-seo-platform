<?php

/**
 * core/Support/ExceptionHandler.php component for the AAF platform.
 */

declare(strict_types=1);

namespace AAF\Support;

use AAF\Http\Response;
use Throwable;

/**
 * ExceptionHandler class implementation.
 */
final class ExceptionHandler
{
    /**
     * Execute the __construct operation.
     *
     * @return mixed
     */
    public function __construct(private readonly Logger $logger, private readonly bool $debug = false)
    {
    }

    /**
     * Execute the register operation.
     *
     * @return mixed
     */
    public function register(): void
    {
        set_exception_handler(function (Throwable $exception): void {
            $this->logger->error($exception::class . ': ' . $exception->getMessage());
            $payload = ['error' => 'Internal Server Error'];
            if ($this->debug) {
                $payload['exception'] = $exception::class;
                $payload['message'] = $exception->getMessage();
            }
            (new Response())->json($payload, 500)->send();
        });
    }
}
