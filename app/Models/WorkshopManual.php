<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CourseLevel;
use App\Enums\WorkshopTheme;
use Database\Factories\WorkshopManualFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** The private PDF shared by every workshop group of one theme and level. */
#[Fillable(['theme', 'level', 'path', 'original_name', 'size'])]
final class WorkshopManual extends Model
{
    /** @use HasFactory<WorkshopManualFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'theme' => WorkshopTheme::class,
            'level' => CourseLevel::class,
            'size' => 'integer',
        ];
    }
}
