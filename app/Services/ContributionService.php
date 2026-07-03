<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContributionGroup;
use App\Models\ContributionMember;
use App\Models\ContributionPayment;
use App\Models\Organisation;
use App\Models\User;
use App\Notifications\ContributionPaymentNotification;
use App\Notifications\TontineReceivedNotification;
use Illuminate\Database\Eloquent\Collection;

class ContributionService
{
    /** @return Collection<int, ContributionGroup> */
    public function listForOrganisation(Organisation $organisation): Collection
    {
        $groups = ContributionGroup::where('organisation_id', $organisation->id)
            ->withCount('members')
            ->with('members')
            ->orderByDesc('created_at')
            ->get();

        return $groups->each(function (ContributionGroup $group): void {
            $cycle = $group->currentCycleLabel();

            // Total collecté ce cycle
            $group->total_collected_cycle = (int) ContributionPayment::where('group_id', $group->id)
                ->where('cycle_label', $cycle)
                ->sum('amount');

            // Nombre de membres ayant payé ce cycle
            $paidMemberIds = ContributionPayment::where('group_id', $group->id)
                ->where('cycle_label', $cycle)
                ->pluck('member_id')
                ->unique()
                ->toArray();
            $group->paid_count = count($paidMemberIds);

            // Marquer chaque membre comme ayant payé ou non
            $payments = ContributionPayment::where('group_id', $group->id)
                ->where('cycle_label', $cycle)
                ->get()
                ->keyBy('member_id');

            $group->members->each(function (ContributionMember $m) use ($payments): void {
                $payment = $payments->get($m->id);
                $m->paid_this_cycle = $payment !== null;
                $m->payment_id = $payment?->id;
            });
        });
    }

    /** @param array<string, mixed> $data */
    public function createGroup(Organisation $organisation, User $creator, array $data): ContributionGroup
    {
        return ContributionGroup::create(array_merge($data, [
            'organisation_id' => $organisation->id,
        ]));
    }

    /** @param array<string, mixed> $data */
    public function addMember(ContributionGroup $group, array $data): ContributionMember
    {
        $order = $group->allMembers()->max('tontine_order') + 1;

        return ContributionMember::create([
            'group_id' => $group->id,
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'tontine_order' => $data['tontine_order'] ?? $order,
        ]);
    }

    /** @param array<string, mixed> $data */
    public function recordPayment(ContributionGroup $group, ContributionMember $member, User $recorder, array $data): ContributionPayment
    {
        $payment = ContributionPayment::create([
            'group_id' => $group->id,
            'member_id' => $member->id,
            'amount' => $data['amount'] ?? $group->amount,
            'currency' => $group->currency,
            'cycle_label' => $data['cycle_label'] ?? $group->currentCycleLabel(),
            'payment_method' => $data['payment_method'] ?? 'cash',
            'account_id' => $data['account_id'] ?? $group->account_id,
            'note' => $data['note'] ?? null,
            'created_by' => $recorder->id,
            'paid_at' => $data['paid_at'] ?? now(),
        ]);

        // Notifier les admins du groupe
        $push = app(ExpoPushService::class);
        $admins = $group->organisation->users()->wherePivot('role', 'admin')->get();
        $admins->each(fn (User $a) => $a->notify(new ContributionPaymentNotification($group, $member, $payment)));
        $push->sendToUsers(
            $admins,
            '✅ Cotisation reçue',
            "{$member->name} a payé ".number_format($payment->amount / 100, 0, '.', ' ')." {$payment->currency} — {$group->name}",
            ['type' => 'contribution_payment', 'group_id' => $group->id]
        );

        return $payment;
    }

    /** Marquer un membre tontine comme ayant reçu le pot */
    public function markTontineReceived(ContributionMember $member): ContributionMember
    {
        $member->update([
            'has_received_tontine' => true,
            'received_at' => now(),
        ]);

        $fresh = $member->fresh();

        // Notifier tous les membres du groupe
        $push = app(ExpoPushService::class);
        $group = $fresh->group;
        $members = $group->organisation->users()->get();
        $members->each(fn (User $u) => $u->notify(new TontineReceivedNotification($group, $fresh)));
        $push->sendToUsers(
            $members,
            '🎉 Pot de tontine remis !',
            "{$fresh->name} a reçu le pot de la tontine \"{$group->name}\"",
            ['type' => 'tontine_received', 'group_id' => $group->id]
        );

        return $fresh;
    }

    public function deleteGroup(ContributionGroup $group): void
    {
        $group->delete();
    }
}
