<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.manage');
    }

    public function view(User $user, Product $product): bool
    {
        return $user->can('products.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('products.manage');
    }

    public function update(User $user, Product $product): bool
    {
        return $user->can('products.manage');
    }

    public function delete(User $user, Product $product): Response
    {
        if (! $user->can('products.manage')) {
            return Response::deny();
        }

        return $product->serialNumbers()->exists()
            ? Response::deny('This product has registered serial numbers. Remove or reassign them before deleting the product, or set the product to Draft instead.')
            : Response::allow();
    }
}
