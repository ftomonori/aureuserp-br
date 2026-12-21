<?php

use Filament\Facades\Filament;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification;
use Filament\Notifications\NotificationMailbox;
use Webkul\Security\Enums\PermissionType;
use Webkul\Security\Models\User;
use Webkul\Support\Models\Company;

require_once __DIR__.'/SecurityHelper.php';
require_once __DIR__.'/CompanyHelper.php';

class FilamentHelper
{
    public static function bootAdminPanel(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        Filament::bootCurrentPanel();
    }

    /**
     * Admin panel resources of the given namespace that build their own global
     * search details instead of inheriting the Filament default.
     *
     * @return array<int, class-string>
     */
    public static function resourcesWithOwnGlobalSearchDetails(string $namespace): array
    {
        static::bootAdminPanel();

        $resources = [];

        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            if (! str_starts_with($resource, $namespace)) {
                continue;
            }

            $method = new ReflectionMethod($resource, 'getGlobalSearchResultDetails');

            if ($method->getDeclaringClass()->getName() === $resource) {
                $resources[] = $resource;
            }
        }

        sort($resources);

        return $resources;
    }

    public static function actingAs(array $permissions = [], bool $global = true): User
    {
        $user = SecurityHelper::authenticateWithPermissions($permissions);

        $attributes = ['default_company_id' => Company::query()->value('id')];

        if ($global) {
            $attributes['resource_permission'] = PermissionType::GLOBAL;
        }

        $user->forceFill($attributes)->saveQuietly();

        static::bootAdminPanel();

        return $user;
    }

    /**
     * How many notifications with this title the user sees. The notifications
     * component keys them by id, so one sent twice with the same id counts once.
     */
    public static function visibleNotificationCount(string $title): int
    {
        app(NotificationMailbox::class)->flush();

        $notifications = new Notifications;
        $notifications->mount();
        $notifications->pullNotificationsFromSession();

        return $notifications->notifications
            ->filter(fn (Notification $notification): bool => $notification->getTitle() === $title)
            ->count();
    }

    public static function actingAsCompanyUser($companies, array $permissions = [], bool $global = true): User
    {
        $user = CompanyHelper::actingAsCompanyUser($companies, $permissions);

        if ($global) {
            $user->forceFill(['resource_permission' => PermissionType::GLOBAL])->saveQuietly();
        }

        static::bootAdminPanel();

        return $user;
    }
}
