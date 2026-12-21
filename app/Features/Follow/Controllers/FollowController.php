<?php

namespace App\Features\Follow\Controllers;

use App\Features\Account\Models\User;
use App\Features\Follow\Resources\UserResource;
use Illuminate\Http\JsonResponse;

class FollowController
{
    public function follow(User $user): JsonResponse
    {
        $authUser = auth()->user();
        if ($authUser->id == $user->id) {
            abort(422, 'You cannot follow yourself.');
        }
        $authUser->following()->syncWithoutDetaching([$user->id]);

        return response()->json([
            'message' => 'User followed successfully.',
        ]);
    }

    public function unfollow(User $user): JsonResponse
    {
        $authUser = auth()->user();
        $authUser->following()->detach($user);

        return response()->json([
            'message' => 'User unfollowed successfully.',
        ]);
    }

    public function showFollowers(User $user)
    {
        return UserResource::collection($user->followers());
    }

    public function showFollowings(User $user)
    {
        return UserResource::collection($user->following());
    }
}
