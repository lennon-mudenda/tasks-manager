<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @mixin IdeHelperTask
 */
#[Fillable(['user_id', 'project_id', 'name', 'priority'])]
class Task extends Model
{
    /** @use HasFactory<\Database\Factories\TaskFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    /**
     * Get a task's priority ie when created before reorder.
     *
     * @return int
     */
    public static function getDefaultPriority(int $user_id, ?int $project_id): int
    {
        return self::query()
                ->where('user_id', $user_id)
                ->where('project_id', $project_id)
                ->max('priority') + 1;
    }
}
