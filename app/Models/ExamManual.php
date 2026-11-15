<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CourseLevel;
use App\Enums\ExamProvider;
use Database\Factories\ExamManualFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** A private PDF shared by every preparation group of one certificate and level. */
#[Fillable(['provider', 'level', 'type', 'path', 'original_name', 'size'])]
final class ExamManual extends Model
{
    /** @use HasFactory<ExamManualFactory> */
    use HasFactory;

    public const array TYPES = ['uebungsbuch', 'modelltest'];

    protected function casts(): array
    {
        return [
            'provider' => ExamProvider::class,
            'level' => CourseLevel::class,
            'size' => 'integer',
        ];
    }
}
