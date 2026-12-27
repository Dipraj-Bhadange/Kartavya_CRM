<?php

namespace App\Models\Concerns;

use App\Exceptions\ApiException;
use App\Models\Bureau;
use App\Services\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToBureau
{
    public static function bootBelongsToBureau(): void
    {
        static::addGlobalScope('bureau', function (Builder $builder): void {
            /** @var TenantContext $context */
            $context = app(TenantContext::class);

            if ($context->isBypassed()) {
                return;
            }

            if ($context->hasBureau()) {
                $builder->where(
                    $builder->getModel()->getTable().'.bureau_id',
                    '=',
                    $context->getBureauId(),
                );

                return;
            }

            if ($context->isEnforced()) {
                // Fail closed when tenant enforcement is active without a bureau ID.
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function ($model): void {
            /** @var TenantContext $context */
            $context = app(TenantContext::class);

            if ($context->isBypassed()) {
                return;
            }

            if ($context->hasBureau()) {
                $activeBureauId = $context->getBureauId();

                if ($model->bureau_id !== null && (int) $model->bureau_id !== $activeBureauId) {
                    throw ApiException::forbidden('Cross-tenant record creation is forbidden.');
                }

                $model->bureau_id = $activeBureauId;
            } elseif ($context->isEnforced() && $model->bureau_id === null) {
                throw ApiException::forbidden('Tenant context is required to create this record.');
            }
        });

        static::updating(function ($model): void {
            /** @var TenantContext $context */
            $context = app(TenantContext::class);

            if ($context->isBypassed()) {
                return;
            }

            if ($model->isDirty('bureau_id') && (int) $model->getOriginal('bureau_id') !== (int) $model->bureau_id) {
                throw ApiException::forbidden('Reassigning a record to another bureau is forbidden.');
            }
        });
    }

    public function bureau(): BelongsTo
    {
        return $this->belongsTo(Bureau::class);
    }

    public function scopeForBureau(Builder $query, int $bureauId): Builder
    {
        return $query->withoutGlobalScope('bureau')
            ->where($this->getTable().'.bureau_id', $bureauId);
    }
}
