<?php

declare(strict_types=1);

namespace AAF\Security;

final class IpGuard
{
    public function __construct(private readonly array $allowList = [], private readonly array $denyList = [])
    {
    }

    public function allowed(string $ip): bool
    {
        if ($this->matches($ip, $this->denyList)) {
            return false;
        }
        return $this->allowList === [] || $this->matches($ip, $this->allowList);
    }

    private function matches(string $ip, array $rules): bool
    {
        foreach ($rules as $rule) {
            if ($rule === $ip) {
                return true;
            }
            if (str_contains($rule, '/') && $this->inCidr($ip, $rule)) {
                return true;
            }
        }
        return false;
    }

    private function inCidr(string $ip, string $cidr): bool
    {
        [$network, $bits] = explode('/', $cidr, 2);
        $ipBinary = @inet_pton($ip);
        $networkBinary = @inet_pton($network);
        if ($ipBinary === false || $networkBinary === false || strlen($ipBinary) !== strlen($networkBinary)) {
            return false;
        }
        $prefix = max(0, min(strlen($ipBinary) * 8, (int) $bits));
        $fullBytes = intdiv($prefix, 8);
        $remaining = $prefix % 8;
        if (substr($ipBinary, 0, $fullBytes) !== substr($networkBinary, 0, $fullBytes)) {
            return false;
        }
        if ($remaining === 0) {
            return true;
        }
        $mask = (0xff << (8 - $remaining)) & 0xff;
        return (ord($ipBinary[$fullBytes]) & $mask) === (ord($networkBinary[$fullBytes]) & $mask);
    }
}
