<?php

namespace App\Features\Account\Controllers;

use App\Features\Account\Models\User;
use App\Features\Account\Requests\UpdateUserRoleRequest;
use Illuminate\Http\JsonResponse;

class UserController
{
    public function updateRole(UpdateUserRoleRequest $request, User $user): JsonResponse
    {
        // Prevent admin from changing their own role
        if ($request->user()->id == $user->id && $user->hasRole('admin')) {
            return response()->json([
                'message' => 'You cannot change your own admin role.',
            ], 403);
        }
        $user->syncRoles([$request->validated('role')]);

        return response()->json([
            'message' => 'User role updated successfully.',
            'user' => [
                'id' => $user->id,
                'username' => $user->username,
                'roles' => $user->getRoleNames(),
            ],
        ]);
    }
}
