<?php

namespace App\Models\Scopes;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TenantScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        if (request()->hasHeader('X-Tenant-ID') && request()->attributes->has('tenant')) {
            $tenantId = request()->attributes->get('tenant')->id;
            $builder->where($model->getTable() . '.tenant_id', $tenantId);
        }
    }
}
