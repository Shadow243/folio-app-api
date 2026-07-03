<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Organisation;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\ProjectCompletedNotification;
use Illuminate\Database\Eloquent\Collection;

class ProjectService
{
    /** @return Collection<int, Project> */
    public function listForOrganisation(Organisation $organisation): Collection
    {
        $projects = Project::where('organisation_id', $organisation->id)
            ->withCount('transactions')
            ->orderByDesc('created_at')
            ->get();

        return $projects->each(function (Project $project): void {
            // Montant total dépensé dans ce projet (toutes dépenses approuvées)
            $project->spent = (int) Transaction::where('project_id', $project->id)
                ->where('type', TransactionType::Expense->value)
                ->where('status', TransactionStatus::Approved->value)
                ->sum('amount');
        });
    }

    /** @param array<string, mixed> $data */
    public function create(Organisation $organisation, User $creator, array $data): Project
    {
        return Project::create(array_merge($data, ['organisation_id' => $organisation->id]));
    }

    /** @param array<string, mixed> $data */
    public function update(Project $project, array $data): Project
    {
        $project->update($data);

        return $project->fresh();
    }

    public function markCompleted(Project $project, User $completedBy): Project
    {
        $project->update(['is_completed' => true, 'completed_at' => now()]);
        $fresh = $project->fresh();

        // Notifier tous les membres de l'organisation
        $push = app(ExpoPushService::class);
        $org = $fresh->organisation;
        $members = $org->users()->get();
        $members->each(fn (User $m) => $m->notify(new ProjectCompletedNotification($fresh, $completedBy)));
        $push->sendToUsers(
            $members,
            '🎯 Projet terminé !',
            "\"{$fresh->name}\" clôturé par {$completedBy->full_name}",
            ['type' => 'project_completed', 'project_id' => $fresh->id]
        );

        return $fresh;
    }

    public function delete(Project $project): void
    {
        $project->delete();
    }
}
