<?php

namespace App\Services\Dashboard;

final class ClientPortalPresenter
{
    /** @param array<string, mixed> $totals @return array<string, mixed> */
    public function summary(array $totals): array
    {
        return $this->only($totals, [
            'spend', 'leads', 'total_payable', 'amount_received', 'balance',
        ]);
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    public function campaign(array $row): array
    {
        return [
            'id' => $row['id'],
            'name' => $row['name'],
            'status' => $row['status'],
            'project' => ['id' => $row['project']['id'], 'name' => $row['project']['name']],
            'metrics' => $this->only($row['metrics'], ['spend', 'leads']),
            'billing' => $this->only($row['billing'], [
                'fixed_billing_cpl', 'total_payable', 'amount_received', 'balance',
            ]),
        ];
    }

    /** @param array<string, mixed> $detail @return array<string, mixed> */
    public function detail(array $detail): array
    {
        return array_merge($this->campaign($detail), $this->only($detail, ['date_from', 'date_to']));
    }

    /** @param array<string, mixed> $data @param list<string> $keys @return array<string, mixed> */
    private function only(array $data, array $keys): array
    {
        return array_intersect_key($data, array_flip($keys));
    }
}
