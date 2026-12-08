<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $defaultPerPage = (int) config('cargotrace.pagination.per_page', 15);
        $maxPerPage = max(1, (int) config('cargotrace.pagination.max_per_page', 100));
        $perPage = min(
            max($request->integer('per_page', $defaultPerPage), 1),
            $maxPerPage
        );

        $users = User::query()
            ->select(['id', 'name', 'email', 'role', 'created_at'])
            ->orderBy('id')
            ->paginate($perPage);

        return UserResource::collection($users);
    }
}
