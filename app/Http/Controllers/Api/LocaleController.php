<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateLocaleRequest;
use App\Http\Resources\UserResource;

class LocaleController extends Controller
{
    public function update(UpdateLocaleRequest $request): UserResource
    {
        $user = $request->user();
        $user->updateLocale($request->validated('locale'));

        return new UserResource($user->fresh());
    }
}
