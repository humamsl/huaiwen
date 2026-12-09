<?php

namespace App\Policies;

use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProductCategoryPolicy
{
    public function delete(User $user, ProductCategory $category): Response
    {
        if (! $user->can('categories.manage')) {
            return Response::deny();
        }

        return $category->products()->exists()
            ? Response::deny('This category still contains products. Move or delete them first.')
            : Response::allow();
    }
}
