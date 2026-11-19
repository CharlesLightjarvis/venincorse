<?php

declare(strict_types=1);

namespace App\Enums;

enum PermissionEnum: string
{
    case ReserveTrial = 'trial-reservations.create';
    case ViewOwnTrials = 'trial-reservations.view-own';
    case ViewAllTrials = 'trial-reservations.view-all';
    case UpdateTrials = 'trial-reservations.update';
    case ManageAvailability = 'trial-availability.manage';
    case ManageCourses = 'course-cohorts.manage';
    case EnrollInCourses = 'course-enrollments.create';
    case ViewOwnCourses = 'course-enrollments.view-own';
    case ManageExams = 'exam-cohorts.manage';
    case EnrollInExams = 'exam-enrollments.create';
    case ViewOwnExams = 'exam-enrollments.view-own';
    case ManageWorkshops = 'workshop-cohorts.manage';
    case EnrollInWorkshops = 'workshop-enrollments.create';
    case ViewOwnWorkshops = 'workshop-enrollments.view-own';
}
