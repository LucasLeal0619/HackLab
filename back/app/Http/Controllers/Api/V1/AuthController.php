<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Auth\AuthService;
use App\Domain\Users\ProfileService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Profile\ChangePasswordRequest;
use App\Http\Requests\Profile\StoreProfilePhotoRequest;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Http\Resources\AuthenticatedUserResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ProfileService $profiles,
    ) {}

    public function login(LoginRequest $request): AuthenticatedUserResource
    {
        $user = $this->auth->login($request->validated('email'), $request->validated('password'), $request);

        return AuthenticatedUserResource::make($user->load('person.profilePhoto', 'role', 'sector'));
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout($request);

        return response()->noContent();
    }

    public function me(Request $request): AuthenticatedUserResource
    {
        return AuthenticatedUserResource::make($request->user()->load('person.profilePhoto', 'role', 'sector'));
    }

    public function updateProfile(UpdateProfileRequest $request): AuthenticatedUserResource
    {
        return AuthenticatedUserResource::make(
            $this->profiles->update($request->user(), $request->validated()),
        );
    }

    public function changePassword(ChangePasswordRequest $request): AuthenticatedUserResource
    {
        return AuthenticatedUserResource::make($this->profiles->changePassword(
            $request->user(),
            $request->validated('password'),
            $request->session()->getId(),
        ));
    }

    public function showProfilePhoto(Request $request): Response
    {
        $photo = $this->profiles->photoFor($request->user()->person);
        abort_if($photo === null, 404);

        $contents = base64_decode($photo->contents, true);
        abort_if($contents === false, 500, 'A foto de perfil armazenada está inválida.');

        return response($contents, 200, [
            'Content-Type' => $photo->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function storeProfilePhoto(StoreProfilePhotoRequest $request): AuthenticatedUserResource
    {
        return AuthenticatedUserResource::make(
            $this->profiles->savePhoto($request->user(), $request->file('photo')),
        );
    }

    public function deleteProfilePhoto(Request $request): AuthenticatedUserResource
    {
        return AuthenticatedUserResource::make($this->profiles->removePhoto($request->user()));
    }
}
