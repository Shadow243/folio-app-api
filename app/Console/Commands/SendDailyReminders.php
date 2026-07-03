<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Loan;
use App\Models\Task;
use App\Models\User;
use App\Notifications\GenericReminderNotification;
use App\Services\ExpoPushService;
use Illuminate\Console\Command;
use Illuminate\Notifications\Notification;

class SendDailyReminders extends Command
{
    protected $signature = 'app:daily-reminders {--dry-run : Simuler sans envoyer}';

    protected $description = 'Rappels quotidiens : tâches du jour, tâches en retard, prêts en retard, échéances';

    public function handle(): void
    {
        $dryRun = $this->option('dry-run');
        $push = app(ExpoPushService::class);
        $today = now()->toDateString();

        $this->info("=== Rappels quotidiens ({$today}) ===");
        if ($dryRun) {
            $this->warn('Mode dry-run : aucun envoi réel');
        }

        $this->remindTasksDueToday($push, $today, $dryRun);
        $this->remindOverdueTasks($push, $today, $dryRun);
        $this->remindOverdueLoans($push, $today, $dryRun);
        $this->remindUpcomingLoanDueDates($push, $today, $dryRun);

        $this->newLine();
        $this->info('✅ Rappels terminés.');
    }

    private function remindTasksDueToday(ExpoPushService $push, string $today, bool $dryRun): void
    {
        $tasks = Task::where('due_date', $today)
            ->where('is_completed', false)
            ->get();

        $this->line("📋 Tâches du jour : {$tasks->count()} trouvées");

        if ($tasks->isEmpty()) {
            return;
        }

        $grouped = $tasks->groupBy('created_by');

        foreach ($grouped as $userId => $userTasks) {
            $user = User::find($userId);
            if (! $user) {
                continue;
            }

            $count = $userTasks->count();
            $titles = $userTasks->pluck('title')->take(3)->join(', ');
            $message = "{$count} tâche".($count > 1 ? 's' : '')." aujourd'hui : {$titles}";

            $this->line("  → {$user->full_name} : {$count} tâche(s)");

            if (! $dryRun) {
                // Notification in-app
                $user->notify(new GenericReminderNotification(
                    'tasks_due_today',
                    '📋 Tâches d\'aujourd\'hui',
                    $message,
                    ['count' => $count, 'task_ids' => $userTasks->pluck('id')->toArray()]
                ));
                // Push
                $push->sendToUser($user, '📋 Tâches d\'aujourd\'hui', $message, ['type' => 'tasks_due_today']);
                if (! $user->expo_push_token) {
                    $this->warn("    ⚠ Pas de token push pour {$user->full_name}");
                }
            }
        }
    }

    private function remindOverdueTasks(ExpoPushService $push, string $today, bool $dryRun): void
    {
        $tasks = Task::where('due_date', '<', $today)
            ->where('is_completed', false)
            ->whereNotNull('due_date')
            ->get();

        $this->line("⚠️  Tâches en retard : {$tasks->count()} trouvées");

        if ($tasks->isEmpty()) {
            return;
        }

        $grouped = $tasks->groupBy('created_by');
        foreach ($grouped as $userId => $userTasks) {
            $user = User::find($userId);
            if (! $user) {
                continue;
            }

            $count = $userTasks->count();
            $message = "{$count} tâche".($count > 1 ? 's' : '').' en retard — à traiter rapidement';

            $this->line("  → {$user->full_name} : {$count} en retard");

            if (! $dryRun) {
                $user->notify(new GenericReminderNotification(
                    'tasks_overdue', '⚠️ Tâches en retard', $message, ['count' => $count]
                ));
                $push->sendToUser($user, '⚠️ Tâches en retard', $message, ['type' => 'tasks_overdue']);
            }
        }
    }

    private function remindOverdueLoans(ExpoPushService $push, string $today, bool $dryRun): void
    {
        $loans = Loan::where('due_date', '<', now()->toDateString())
            ->where('status', 'active')
            ->whereNotNull('due_date')
            ->with('organisation.users')
            ->get();

        $this->line("🔴 Prêts en retard : {$loans->count()} trouvés");

        foreach ($loans as $loan) {
            $members = $loan->organisation?->users ?? collect();
            $daysLate = (int) abs(now()->diffInDays($loan->due_date));
            $message = "Prêt de {$loan->contact_name} (".
                        number_format($loan->amount_remaining / 100, 0, '.', ' ').
                        " {$loan->currency}) en retard de {$daysLate}j";

            $this->line("  → {$loan->contact_name} : {$daysLate}j de retard");

            if (! $dryRun) {
                $members->each(function (User $m) use ($loan, $message, $push): void {
                    $m->notify(new GenericReminderNotification(
                        'loan_overdue', '🔴 Prêt en retard !', $message, ['loan_id' => $loan->id]
                    ));
                    $push->sendToUser($m, '🔴 Prêt en retard !', $message, ['type' => 'loan_overdue', 'loan_id' => $loan->id]);
                });
            }
        }
    }

    private function remindUpcomingLoanDueDates(ExpoPushService $push, string $today, bool $dryRun): void
    {
        $in3days = now()->addDays(3)->toDateString();

        $loans = Loan::where('due_date', $in3days)
            ->where('status', 'active')
            ->with('organisation.users')
            ->get();

        $this->line("⏰ Prêts dans 3 jours : {$loans->count()} trouvés");

        foreach ($loans as $loan) {
            $members = $loan->organisation?->users ?? collect();
            $message = "Prêt avec {$loan->contact_name} : ".
                       number_format($loan->amount_remaining / 100, 0, '.', ' ').
                       " {$loan->currency} à rembourser dans 3 jours";

            $this->line("  → {$loan->contact_name} : échéance le {$loan->due_date}");

            if (! $dryRun) {
                $members->each(function (User $m) use ($loan, $message, $push): void {
                    $m->notify(new GenericReminderNotification(
                        'loan_due_soon', '⏰ Prêt bientôt dû', $message, ['loan_id' => $loan->id]
                    ));
                    $push->sendToUser($m, '⏰ Prêt bientôt dû', $message, ['type' => 'loan_due_soon', 'loan_id' => $loan->id]);
                });
            }
        }
    }
}
