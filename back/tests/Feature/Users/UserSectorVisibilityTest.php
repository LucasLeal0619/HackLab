<?php

namespace Tests\Feature\Users;

use App\Models\Event;
use App\Models\Sector;
use App\Models\User;
use Tests\DatabaseTestCase;

/**
 * Ponta a ponta: o Administrador cadastra Gestor/Editor escolhendo o setor na tela de Usuários, e cada
 * conta passa a enxergar só aquele setor.
 */
class UserSectorVisibilityTest extends DatabaseTestCase
{
    public function test_user_created_with_a_chosen_sector_sees_only_that_sector(): void
    {
        $event = Event::factory()->create();
        $tecnologia = Sector::factory()->create(['event_id' => $event->id, 'name' => 'Tecnologia']);
        $logistica = Sector::factory()->create(['event_id' => $event->id, 'name' => 'Logística']);
        $admin = $this->admin();

        // A tela lista os setores ativos do evento para escolher.
        $this->actingAs($admin)->getJson("/api/v1/events/{$event->id}/sectors")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $gestor = $this->createUser($admin, 'gestor@hacklab.test', 'MANAGER', $tecnologia);
        $editor = $this->createUser($admin, 'editor@hacklab.test', 'EDITOR', $logistica);

        foreach ([[$gestor, $tecnologia, $logistica], [$editor, $logistica, $tecnologia]] as [$user, $own, $other]) {
            $this->actingAs($user)->getJson("/api/v1/events/{$event->id}/sectors")
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $own->id)
                ->assertJsonPath('data.0.name', $own->name);

            $this->actingAs($user)->getJson("/api/v1/sectors/{$own->id}")->assertOk();
            $this->assertContains($this->actingAs($user)->getJson("/api/v1/sectors/{$other->id}")->status(), [403, 404]);

            $this->actingAs($user)->getJson('/api/v1/auth/me')
                ->assertOk()
                ->assertJsonPath('data.sector.id', $own->id);
        }

        // Filtro por setor na lista de usuários: só quem é daquele setor.
        $this->actingAs($admin)->getJson("/api/v1/users?sector_id={$tecnologia->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'gestor@hacklab.test')
            ->assertJsonPath('data.0.sector.name', 'Tecnologia');
    }

    private function createUser(User $admin, string $email, string $role, Sector $sector): User
    {
        $id = $this->actingAs($admin)->postJson('/api/v1/users', [
            'person' => ['full_name' => "Pessoa {$role}"],
            'email' => $email,
            'password' => 'senhaForte1',
            'role' => $role,
            'sector_id' => $sector->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.role.code', $role)
            ->assertJsonPath('data.sector.id', $sector->id)
            ->json('data.id');

        return User::query()->findOrFail($id);
    }
}
