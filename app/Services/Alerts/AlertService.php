<?php

namespace App\Services\Alerts;

use App\Enums\AlertStatus;
use App\Enums\AlertType;
use App\Models\Alert;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Create, edit, re-arm, disarm and delete a user's Alerts (ALT-1, ALT-4, ALT-5). Authorisation is the caller's job.
 *
 * Thresholds: price above/below is a price greater than 0; daily move a percent in (0, 100]; volume spike a
 * multiplier of at least 1; ex-dividend soon a whole number of days from 1 to 90; news takes none (it is ignored).
 */
class AlertService
{
    /**
     * @param  array{stock_id: int, type: AlertType|string, threshold?: numeric|null}  $data
     */
    public function create(User $user, array $data): Alert
    {
        $validated = $this->validated($data);

        return $user->alerts()->create($validated + ['status' => AlertStatus::Armed]);
    }

    /**
     * Editing re-arms the Alert, since the condition changed.
     *
     * @param  array{stock_id?: int, type?: AlertType|string, threshold?: numeric|null}  $data
     */
    public function update(Alert $alert, array $data): Alert
    {
        $validated = $this->validated($data + ['stock_id' => $alert->stock_id, 'type' => $alert->type, 'threshold' => $alert->threshold]);

        $alert->update($validated + ['status' => AlertStatus::Armed, 'last_triggered_on' => null]);

        return $alert;
    }

    public function rearm(Alert $alert): Alert
    {
        $alert->refresh()->update(['status' => AlertStatus::Armed]);

        return $alert;
    }

    public function disarm(Alert $alert): Alert
    {
        $alert->refresh()->update(['status' => AlertStatus::Disarmed]);

        return $alert;
    }

    public function delete(Alert $alert): void
    {
        $alert->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{stock_id: int, type: AlertType, threshold: string|null}
     */
    private function validated(array $data): array
    {
        $type = $data['type'] instanceof AlertType ? $data['type'] : AlertType::tryFrom((string) ($data['type'] ?? ''));
        $data['type'] = $type?->value;

        $thresholdRules = match ($type) {
            AlertType::PriceAbove, AlertType::PriceBelow => ['required', 'numeric', 'gt:0'],
            AlertType::DailyMove => ['required', 'numeric', 'gt:0', 'lte:100'],
            AlertType::VolumeSpike => ['required', 'numeric', 'gte:1'],
            AlertType::ExDividendSoon => ['required', 'integer', 'between:1,90'],
            default => ['nullable'],
        };

        $validated = Validator::make($data, [
            'stock_id' => ['required', 'integer', Rule::exists('stocks', 'id')],
            'type' => ['required', Rule::enum(AlertType::class)],
            'threshold' => $thresholdRules,
        ])->validate();

        return [
            'stock_id' => $validated['stock_id'],
            'type' => $type,
            'threshold' => $type === AlertType::News ? null : (string) $validated['threshold'],
        ];
    }
}
