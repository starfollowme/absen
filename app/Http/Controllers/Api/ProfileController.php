<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\UserResource;

class ProfileController extends Controller
{
    /**
     * Get the authenticated user's information.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \App\Http\Resources\UserResource
     */
    public function getAuthenticatedUser(Request $request)
    {
        // The authenticated user is available via the request object
        // We wrap it in the UserResource to ensure consistent JSON formatting
        return new UserResource($request->user());
    }
}
