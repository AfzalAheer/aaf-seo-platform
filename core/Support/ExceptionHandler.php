<?php

declare(strict_types=1);

namespace AAF\Support;

use AAF\Http\Response;
use Throwable;

final class ExceptionHandler
{
    public function __construct(private readonly Logger $logger, private readonly bool $debug = false)
    {
    }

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
