<?php

declare(strict_types=1);

namespace AAF\Http;

/**
 * Response class implementation.
 */
final class Response
{
    private int $status = 200;
    /** @var array<string, string|string[]> */
    private array $headers = [];
    private string $body = '';

    /**
     * Execute the status operation.
     *
     * @return mixed
     */
    public function status(int $status): self
    {
        $this->status = $status;
        return $this;
    }

    /**
     * Execute the header operation.
     *
     * @return mixed
     */
    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    /**
     * Execute the body operation.
     *
     * @return mixed
     */
    public function body(string $body): self
    {
        $this->body = $body;
        return $this;
    }

    /**
     * Execute the json operation.
     *
     * @return mixed
     */
    public function json(mixed $data, ?int $status = null): self
    {
        if ($status !== null) {
            $this->status = $status;
        }
        $this->headers['Content-Type'] = 'application/json; charset=utf-8';
        $this->body = (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return $this;
    }

    /**
     * Execute the send operation.
     *
     * @return mixed
     */
    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        echo $this->body;
    }

    /**
     * Return the response body without sending headers or output.
     */
    public function bodyContent(): string
    {
        return $this->body;
    }

    /**
     * Return the response Content-Type header, if configured.
     */
    public function contentType(): ?string
    {
        foreach ($this->headers as $name => $value) {
            if (strcasecmp($name, 'Content-Type') === 0) {
                return is_array($value) ? (string) reset($value) : $value;
            }
        }
        return null;
    }

    /**
     * Return the HTTP status code configured for this response.
     */
    public function statusCode(): int
    {
        return $this->status;
    }
}
