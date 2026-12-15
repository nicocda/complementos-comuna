<?php

namespace App\Filament\Pages;

use App\Filament\Resources\RepairRequests\RepairRequestResource;
use App\Models\User;
use App\Support\Permissions;
use Filament\Pages\Dashboard as BaseDashboard;

/**
 * The overview is only for roles that look beyond repairs (proposals, approvals,
 * user management). Everyone else, e.g. the maintenance supervisor or drivers,
 * lands directly on the repair requests list.
 */
class Dashboard extends BaseDashboard
{
    public static function hasOverview(?User $user): bool
    {
        return $user !== null && (
            $user->can(Permissions::PROPOSALS_VIEW)
            || $user->can(Permissions::REPAIRS_APPROVE)
            || $user->can(Permissions::USERS_MANAGE)
        );
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        return static::hasOverview($user instanceof User ? $user : null);
    }

    public function mount(): void
    {
        $user = auth()->user();

        if (! static::hasOverview($user instanceof User ? $user : null)) {
            $this->redirect(RepairRequestResource::getUrl('index'), navigate: true);
        }
    }
}
