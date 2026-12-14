<?php

namespace Tests\Feature\Auth;

use App\Domain\Audit\AuditAction;
use App\Domain\Users\Enums\RoleCode;
use App\Models\PersonProfilePhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\DatabaseTestCase;

class ProfileManagementTest extends DatabaseTestCase
{
    public function test_authenticated_user_updates_only_their_own_personal_information(): void
    {
        $user = $this->userWithRole(RoleCode::Consultant, ['email' => 'antigo@hacklab.test']);
        $other = $this->userWithRole(RoleCode::Voter, ['email' => 'outro@hacklab.test']);

        $this->actingAs($user)
            ->patchJson('/api/v1/auth/me/profile', [
                'full_name' => 'Maria Souza',
                'email' => ' NOVO@hacklab.test ',
                'phone' => '(11) 99999-0000',
                'gender' => 'NAO_BINARIO',
                'user_id' => $other->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.email', 'novo@hacklab.test')
            ->assertJsonPath('data.person.full_name', 'Maria Souza')
            ->assertJsonPath('data.person.email', 'novo@hacklab.test')
            ->assertJsonPath('data.person.phone', '(11) 99999-0000')
            ->assertJsonPath('data.person.gender', 'NAO_BINARIO')
            ->assertJsonPath('data.email_verified_at', null)
            ->assertJsonPath('data.profile_photo_url', null)
            ->assertJsonMissingPath('data.password');

        $this->assertSame('outro@hacklab.test', $other->fresh()->email);
        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditAction::PERSON_UPDATED,
            'entity_id' => (string) $user->person_id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditAction::USER_UPDATED,
            'entity_id' => (string) $user->id,
        ]);
    }

    public function test_profile_rejects_duplicate_email_and_unknown_gender(): void
    {
        $user = $this->userWithRole(RoleCode::Consultant, ['email' => 'user@hacklab.test']);
        $this->userWithRole(RoleCode::Voter, ['email' => 'existente@hacklab.test']);

        $this->actingAs($user)
            ->patchJson('/api/v1/auth/me/profile', [
                'full_name' => 'Nome',
                'email' => 'EXISTENTE@hacklab.test',
                'gender' => 'INVALIDO',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'gender']);

        $this->assertSame('user@hacklab.test', $user->fresh()->email);
    }

    public function test_profile_photo_can_be_uploaded_read_and_removed_without_exposing_other_photos(): void
    {
        $user = $this->userWithRole(RoleCode::Consultant);
        $photo = UploadedFile::fake()->createWithContent(
            'perfil.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jY7sAAAAASUVORK5CYII='),
        );

        $this->actingAs($user)->fromSpa()
            ->post('/api/v1/auth/me/photo', ['photo' => $photo], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.profile_photo_url', fn (string $url) => str_starts_with($url, '/api/v1/auth/me/photo?v='));

        $saved = PersonProfilePhoto::query()->where('person_id', $user->person_id)->sole();
        $this->assertSame('image/png', $saved->mime_type);
        $this->assertSame(
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jY7sAAAAASUVORK5CYII='),
            base64_decode($saved->contents),
        );

        $this->actingAs($user)->get('/api/v1/auth/me/photo')->assertOk()->assertHeader('Content-Type', 'image/png');
        $other = $this->userWithRole(RoleCode::Voter);
        $this->actingAs($other)->getJson('/api/v1/auth/me/photo')->assertNotFound();
        $this->actingAs($other)
            ->deleteJson('/api/v1/auth/me/photo')
            ->assertOk();
        $this->assertDatabaseHas('person_profile_photos', ['person_id' => $user->person_id]);

        $this->actingAs($user)->deleteJson('/api/v1/auth/me/photo')->assertOk()->assertJsonPath('data.profile_photo_url', null);
        $this->assertDatabaseMissing('person_profile_photos', ['person_id' => $user->person_id]);
        $this->assertDatabaseHas('audit_logs', ['action' => AuditAction::USER_PROFILE_PHOTO_UPDATED, 'entity_id' => (string) $user->id]);
    }

    public function test_photo_route_requires_authentication_and_upload_rejects_non_images(): void
    {
        $this->getJson('/api/v1/auth/me/photo')->assertUnauthorized();

        $user = $this->userWithRole(RoleCode::Consultant);
        $file = UploadedFile::fake()->createWithContent('script.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $this->actingAs($user)->fromSpa()
            ->post('/api/v1/auth/me/photo', ['photo' => $file], ['Accept' => 'application/json'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['photo']);
    }

    public function test_password_change_requires_current_password_policy_and_matching_confirmation(): void
    {
        $user = $this->userWithRole(RoleCode::Consultant);
        $this->actingAs($user)->fromSpa()
            ->postJson('/api/v1/auth/me/password', [
                'current_password' => 'senha-errada1',
                'password' => 'novaSenha9',
                'password_confirmation' => 'novaSenha9',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        $this->postJson('/api/v1/auth/me/password', [
            'current_password' => 'password1',
            'password' => 'novaSenha9',
            'password_confirmation' => 'diferente9',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->postJson('/api/v1/auth/me/password', [
            'current_password' => 'password1',
            'password' => 'fraca',
            'password_confirmation' => 'fraca',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->assertTrue(Hash::check('password1', $user->fresh()->password));
    }

    public function test_password_change_updates_timestamp_preserves_current_session_and_revokes_others(): void
    {
        $user = $this->userWithRole(RoleCode::Consultant);
        DB::table('sessions')->insert([
            'id' => 'outra-sessao',
            'user_id' => $user->id,
            'payload' => '',
            'last_activity' => time(),
        ]);

        $this->actingAs($user)->fromSpa()
            ->postJson('/api/v1/auth/me/password', [
                'current_password' => 'password1',
                'password' => 'novaSenha9',
                'password_confirmation' => 'novaSenha9',
            ])
            ->assertOk()
            ->assertJsonMissingPath('data.password')
            ->assertJsonPath('data.password_changed_at', fn (?string $value) => $value !== null);

        $this->assertTrue(Hash::check('novaSenha9', $user->fresh()->password));
        $this->assertNotNull($user->fresh()->password_changed_at);
        $this->assertDatabaseMissing('sessions', ['id' => 'outra-sessao']);
        $this->assertDatabaseHas('audit_logs', ['action' => AuditAction::PASSWORD_CHANGED, 'entity_id' => (string) $user->id]);

        $log = DB::table('audit_logs')->where('action', AuditAction::PASSWORD_CHANGED)->sole();
        $this->assertStringNotContainsString('novaSenha9', json_encode($log));
        $this->assertStringNotContainsString('password1', json_encode($log));
    }
}
