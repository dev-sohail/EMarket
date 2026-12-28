<?php

namespace App\Support;

use Illuminate\Support\Str;

class AdminRoutePermissions
{
    public static function forRouteName(?string $routeName): ?string
    {
        if ($routeName === null) {
            return null;
        }

        $map = config('admin.route_permissions', []);

        if (isset($map[$routeName])) {
            return $map[$routeName];
        }

        foreach ($map as $pattern => $requiredPermission) {
            if (Str::is($pattern, $routeName)) {
                return $requiredPermission;
            }
        }

        return null;
    }
}
