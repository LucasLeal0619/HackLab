<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Usuário logado (login e /auth/me): inclui as permissões efetivas para o front montar menus.
 * O front usa isso só para exibição; a autorização real é sempre do backend.
 */
class AuthenticatedUserResource extends UserResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $person = $this->resource->person;
        $photo = $person?->relationLoaded('profilePhoto') ? $person->profilePhoto : null;

        return parent::toArray($request) + [
            'permissions' => $this->resource->permissionCodes(),
            'profile_photo_url' => $photo === null
                ? null
                : route('api.v1.auth.me.photo', ['v' => $photo->updated_at?->timestamp], false),
        ];
    }
}
