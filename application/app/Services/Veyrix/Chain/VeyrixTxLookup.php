<?php

namespace App\Services\Veyrix\Chain;

use App\Models\User;
use App\Models\VeyrixCommission;
use App\Models\VeyrixPoolPayout;
use App\Models\VeyrixSlotNode;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Finds the blockchain transaction behind an income row. The income tables do
 * not store it; veyrix_chain_events holds every Payout / RebirthFunded event
 * with its hash, so each row is matched to its own event (read only).
 * Sets $row->tx to the hash, or null when there is no event (demo mode).
 */
class VeyrixTxLookup
{
    protected const KINDS = ['direct' => 1, 'level' => 2, 'salary' => 3, 'one_stroke' => 4, 'weekly_reward' => 5, 'lottery' => 6];

    /** veyrix_commissions rows: receiver + type + level + the ID that paid it. */
    public function commissions(iterable $rows): void
    {
        $rows = collect($rows);
        $events = $this->events($rows);
        $wallets = $this->wallets($rows->pluck('receiver_id'));
        $nodes = VeyrixSlotNode::whereIn('id', $rows->pluck('from_node_id')->merge($rows->pluck('receiver_node_id'))->filter()->unique())
            ->pluck('chain_node_id', 'id');

        foreach ($rows as $c) {
            $ref = (int) ($nodes[$c->from_node_id] ?? 0);
            $c->tx = $c->commission_type === VeyrixCommission::TYPE_REBIRTH
                ? ($events['fund|'.(int) ($nodes[$c->receiver_node_id] ?? 0).'|'.$ref] ?? null)
                : ($events['pay|'.($wallets[$c->receiver_id] ?? '').'|'.(self::KINDS[$c->commission_type] ?? 0).'|'.(int) $c->level.'|'.$ref] ?? null);
        }
    }

    /** veyrix_pool_payouts rows: winner + pool + stage / rank + time of the closing. */
    public function payouts(iterable $rows): void
    {
        $rows = collect($rows);
        $events = $this->events($rows);
        $wallets = $this->wallets($rows->pluck('user_id'));

        foreach ($rows as $p) {
            // only salary (stage) and weekly reward (rank) have a level
            $level = (int) match ($p->type) { 'salary' => $p->stage, 'weekly_reward' => $p->rank, default => 0 };
            $p->tx = $events['pool|'.($wallets[$p->user_id] ?? '').'|'.(self::KINDS[$p->type] ?? 0).'|'.$level.'|'.$this->time($p)] ?? null;
        }
    }

    /** ewallet_logs rows, through the commission / pool payout that made them. */
    public function logs(iterable $logs): void
    {
        $logs = collect($logs);
        $ids = $logs->pluck('id');
        $commissions = VeyrixCommission::whereIn('ewallet_log_id', $ids)->get();
        $payouts = VeyrixPoolPayout::whereIn('ewallet_log_id', $ids)->get();
        $this->commissions($commissions);
        $this->payouts($payouts);
        $tx = $commissions->concat($payouts)->pluck('tx', 'ewallet_log_id');

        foreach ($logs as $l) {
            $l->tx = $tx[$l->id] ?? null;
        }
    }

    /** @return array<string,string> key => transaction hash */
    protected function events(Collection $rows): array
    {
        $times = $rows->map(fn ($r) => $this->time($r))->filter()->unique()->values();
        if ($times->isEmpty()) {
            return [];
        }

        $out = [];
        // the sync stores a row with the time of its block
        foreach (DB::table('veyrix_chain_events')->whereIn('event', ['Payout', 'RebirthFunded'])->whereIn('block_time', $times)
            ->get(['tx_hash', 'block_time', 'data']) as $e) {
            $d = json_decode((string) $e->data, true) ?: [];
            if (($d['event'] ?? '') === 'RebirthFunded') {
                $out['fund|'.(int) $d['node'].'|'.(int) $d['from_id']] = $e->tx_hash;

                continue;
            }
            $who = strtolower((string) ($d['to'] ?? '')).'|'.(int) ($d['kind'] ?? 0).'|'.(int) ($d['level'] ?? 0).'|';
            $out['pay|'.$who.(int) ($d['ref'] ?? 0)] = $e->tx_hash;
            $kind = (int) ($d['kind'] ?? 0);
            $out['pool|'.strtolower((string) ($d['to'] ?? '')).'|'.$kind.'|'.(in_array($kind, [3, 5], true) ? (int) ($d['level'] ?? 0) : 0).'|'.\Carbon\Carbon::parse($e->block_time)->toDateTimeString()] = $e->tx_hash;
        }

        return $out;
    }

    protected function time($row): string
    {
        return $row->created_at ? \Carbon\Carbon::parse($row->created_at)->toDateTimeString() : '';
    }

    protected function wallets(Collection $ids): Collection
    {
        return User::whereIn('id', $ids->filter()->unique())->pluck('username', 'id')
            ->map(fn ($w) => strtolower(explode('-', (string) $w)[0]));
    }
}
