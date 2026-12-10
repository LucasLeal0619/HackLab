<?php

namespace App\Domain\Users;

use App\Domain\Audit\AuditAction;
use App\Domain\Audit\AuditLogger;
use App\Domain\People\PersonService;
use App\Models\Person;
use App\Models\PersonProfilePhoto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProfileService
{
    public function __construct(
        private readonly PersonService $people,
        private readonly UserService $users,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{full_name: string, email: string, phone?: ?string, gender?: ?string}  $data
     */
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data) {
            $user->loadMissing('person');
            $person = $user->person;

            $personData = [
                'full_name' => $data['full_name'],
                'email' => $data['email'],
            ];
            foreach (['phone', 'gender'] as $field) {
                if (array_key_exists($field, $data)) {
                    $personData[$field] = $data[$field];
                }
            }
            $this->people->update($person, $personData);

            if ($user->email !== $data['email']) {
                $this->users->update($user, ['email' => $data['email']]);
            }

            return $user->refresh()->load('person', 'person.profilePhoto', 'role', 'sector');
        });
    }

    public function changePassword(User $user, string $password, string $currentSessionId): User
    {
        return DB::transaction(function () use ($user, $password, $currentSessionId) {
            $user->forceFill([
                'password' => $password,
                'password_changed_at' => now(),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();

            $this->audit->record(
                AuditAction::PASSWORD_CHANGED,
                'auth',
                'Senha alterada pelo próprio usuário.',
                entity: $user,
                actor: $user,
            );

            return $user->refresh()->load('person', 'person.profilePhoto', 'role', 'sector');
        });
    }

    public function savePhoto(User $user, UploadedFile $file): User
    {
        return DB::transaction(function () use ($user, $file) {
            $person = $user->person()->firstOrFail();
            $photo = $person->profilePhoto()->firstOrNew();
            $photo->fill([
                'contents' => base64_encode($file->getContent()),
                'mime_type' => $file->getMimeType(),
            ]);
            $photo->person()->associate($person);
            $photo->save();

            $this->audit->record(
                AuditAction::USER_PROFILE_PHOTO_UPDATED,
                'auth',
                'Foto do perfil atualizada.',
                entity: $user,
                after: ['photo_updated' => true],
                actor: $user,
            );

            return $user->refresh()->load('person', 'person.profilePhoto', 'role', 'sector');
        });
    }

    public function removePhoto(User $user): User
    {
        return DB::transaction(function () use ($user) {
            $person = $user->person()->firstOrFail();
            $photo = $person->profilePhoto()->first();

            if ($photo !== null) {
                $photo->delete();
                $this->audit->record(
                    AuditAction::USER_PROFILE_PHOTO_UPDATED,
                    'auth',
                    'Foto do perfil removida.',
                    entity: $user,
                    after: ['photo_updated' => false],
                    actor: $user,
                );
            }

            return $user->refresh()->load('person', 'person.profilePhoto', 'role', 'sector');
        });
    }

    public function photoFor(Person $person): ?PersonProfilePhoto
    {
        return $person->profilePhoto()->first();
    }
}
