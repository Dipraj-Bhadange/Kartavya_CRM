<?php

namespace App\Services;

use Closure;

class TenantContext
{
    private ?int $bureauId = null;

    private bool $enforced = false;

    private bool $bypassed = false;

    public function setBureauId(?int $bureauId, bool $enforce = true): void
    {
        $this->bureauId = $bureauId;
        $this->enforced = $enforce;
        $this->bypassed = false;
    }

    public function getBureauId(): ?int
    {
        return $this->bureauId;
    }

    public function hasBureau(): bool
    {
        return $this->bureauId !== null;
    }

    public function isEnforced(): bool
    {
        return $this->enforced && ! $this->bypassed;
    }

    public function isBypassed(): bool
    {
        return $this->bypassed;
    }

    public function enableEnforcement(): void
    {
        $this->enforced = true;
        $this->bypassed = false;
    }

    public function clear(): void
    {
        $this->bureauId = null;
        $this->enforced = false;
        $this->bypassed = false;
    }

    /**
     * Execute a callback with tenant scoping bypassed (Super Admin, CLI, verified webhooks).
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function bypass(Closure $callback): mixed
    {
        $prevBypassed = $this->bypassed;
        $this->bypassed = true;

        try {
            return $callback();
        } finally {
            $this->bypassed = $prevBypassed;
        }
    }

    /**
     * Execute a callback scoped strictly to a specific bureau.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    public function runForBureau(int $bureauId, Closure $callback): mixed
    {
        $prevBureauId = $this->bureauId;
        $prevEnforced = $this->enforced;
        $prevBypassed = $this->bypassed;

        $this->bureauId = $bureauId;
        $this->enforced = true;
        $this->bypassed = false;

        try {
            return $callback();
        } finally {
            $this->bureauId = $prevBureauId;
            $this->enforced = $prevEnforced;
            $this->bypassed = $prevBypassed;
        }
    }
}
