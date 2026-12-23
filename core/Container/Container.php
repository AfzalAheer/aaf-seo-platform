<?php

declare(strict_types=1);

namespace AAF\Container;

use Closure;
use ReflectionClass;
use RuntimeException;

/**
 * Container class implementation.
 */
final class Container
{
    /** @var array<string, mixed> */
    private array $instances = [];
    /** @var array<string, callable> */
    private array $bindings = [];

    /**
     * Execute the bind operation.
     *
     * @return mixed
     */
    public function bind(string $id, callable $factory): void
    {
        $this->bindings[$id] = $factory;
    }

    /**
     * Execute the singleton operation.
     *
     * @return mixed
     */
    public function singleton(string $id, callable $factory): void
    {
        $this->bindings[$id] = function (Container $container) use ($id, $factory): mixed {
            if (!array_key_exists($id, $this->instances)) {
                $this->instances[$id] = $factory($container);
            }
            return $this->instances[$id];
        };
    }

    /**
     * Execute the instance operation.
     *
     * @return mixed
     */
    public function instance(string $id, mixed $instance): void
    {
        $this->instances[$id] = $instance;
    }

    /**
     * Execute the has operation.
     *
     * @return mixed
     */
    public function has(string $id): bool
    {
        return array_key_exists($id, $this->instances) || isset($this->bindings[$id]) || class_exists($id);
    }

    /**
     * Execute the get operation.
     *
     * @return mixed
     */
    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }
        if (isset($this->bindings[$id])) {
            $value = ($this->bindings[$id])($this);
            if (isset($this->bindings[$id])) {
                return $value;
            }
        }
        if (!class_exists($id)) {
            throw new RuntimeException("Container entry not found: {$id}");
        }
        $reflection = new ReflectionClass($id);
        if (!$reflection->isInstantiable()) {
            throw new RuntimeException("Container cannot instantiate: {$id}");
        }
        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            $instance = $reflection->newInstance();
            $this->instances[$id] = $instance;
            return $instance;
        }
        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();
            if ($type !== null && !$type->isBuiltin()) {
                $arguments[] = $this->get($type->getName());
            } elseif ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
            } else {
                throw new RuntimeException("Cannot resolve parameter \${$parameter->getName()} for {$id}");
            }
        }
        $instance = $reflection->newInstanceArgs($arguments);
        $this->instances[$id] = $instance;
        return $instance;
    }
}
