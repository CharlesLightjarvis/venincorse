<?php

namespace App\Http\Middleware;

use App\Enums\PermissionEnum;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                'can' => [
                    'reserveTrial' => $request->user()?->can(PermissionEnum::ReserveTrial->value) ?? false,
                    'viewOwnTrials' => $request->user()?->can(PermissionEnum::ViewOwnTrials->value) ?? false,
                    'viewAllTrials' => $request->user()?->can(PermissionEnum::ViewAllTrials->value) ?? false,
                    'updateTrials' => $request->user()?->can(PermissionEnum::UpdateTrials->value) ?? false,
                    'manageAvailability' => $request->user()?->can(PermissionEnum::ManageAvailability->value) ?? false,
                    'manageCourses' => $request->user()?->can(PermissionEnum::ManageCourses->value) ?? false,
                    'enrollInCourses' => $request->user()?->can(PermissionEnum::EnrollInCourses->value) ?? false,
                    'viewOwnCourses' => $request->user()?->can(PermissionEnum::ViewOwnCourses->value) ?? false,
                    'manageExams' => $request->user()?->can(PermissionEnum::ManageExams->value) ?? false,
                    'enrollInExams' => $request->user()?->can(PermissionEnum::EnrollInExams->value) ?? false,
                    'viewOwnExams' => $request->user()?->can(PermissionEnum::ViewOwnExams->value) ?? false,
                    'manageWorkshops' => $request->user()?->can(PermissionEnum::ManageWorkshops->value) ?? false,
                    'enrollInWorkshops' => $request->user()?->can(PermissionEnum::EnrollInWorkshops->value) ?? false,
                    'viewOwnWorkshops' => $request->user()?->can(PermissionEnum::ViewOwnWorkshops->value) ?? false,
                ],
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
