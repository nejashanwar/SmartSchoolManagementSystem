<?php

namespace Tests\Feature;

use App\Filament\Pages\SchoolAssetsManagement;
use App\Models\User;
use App\Services\AssetManagementService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AssetManagementActionPermissionTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_user_without_action_permissions_cannot_execute_asset_actions(): void
    {
        $user = User::factory()->create();

        // User kun page ilaaluu qofa danda'a.
        $user->givePermissionTo(
            Permission::findOrCreate('ViewAny:Asset', 'web')
        );

        $this->actingAs($user);

        $this->assertTrue($user->can('ViewAny:Asset'));
        $this->assertFalse($user->can('Create:Asset'));
        $this->assertFalse($user->can('Assign:Asset'));
        $this->assertFalse($user->can('Transfer:Asset'));
        $this->assertFalse($user->can('Maintain:Asset'));
        $this->assertFalse($user->can('Dispose:Asset'));

        $page = app(SchoolAssetsManagement::class);
        $service = app(AssetManagementService::class);

        $actions = [
            'createAsset' => [],
            'assignAsset' => [$service],
            'returnAsset' => [1, $service],
            'requestAssetTransfer' => [$service],
            'receiveAssetTransfer' => [1, $service],
            'openAssetMaintenance' => [$service],
            'completeAssetMaintenance' => [1, $service],
            'requestAssetDisposal' => [$service],
            'decideAssetDisposal' => [1, true, $service],
        ];

        foreach ($actions as $method => $arguments) {
            try {
                $page->{$method}(...$arguments);

                $this->fail("The {$method} action should have returned HTTP 403.");
            } catch (HttpException $exception) {
                $this->assertSame(
                    403,
                    $exception->getStatusCode(),
                    "The {$method} action returned an unexpected HTTP status."
                );
            }
        }
    }
}
