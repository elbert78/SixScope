<?php

namespace App\Livewire;

use App\Enums\AlertType;
use App\Livewire\Concerns\PicksStock;
use App\Models\Alert;
use App\Models\Stock;
use App\Models\User;
use App\Services\Alerts\AlertService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * The Alerts page (ALT-1..6): the user's Alerts with their status, a create/edit form and the Notification history.
 * Alerts and Notifications are always read through the signed-in user, so another user's are never reachable.
 */
class Alerts extends Component
{
    use PicksStock;

    public const HISTORY_LIMIT = 30;

    public bool $formOpen = false;

    public ?int $editingId = null;

    /** @var array{type: string, threshold: string} */
    public array $form = ['type' => 'price_above', 'threshold' => ''];

    public ?string $flash = null;

    /** A ticker in the query string (`/alerts?ticker=BBCA`) opens the form with that stock chosen. */
    public function mount(): void
    {
        $ticker = request()->query('ticker');

        if (is_string($ticker) && $ticker !== '') {
            $stock = Stock::query()->active()->where('ticker', strtoupper($ticker))->first();

            if ($stock !== null) {
                $this->formOpen = true;
                $this->pickStock($stock->id);
            }
        }
    }

    private function user(): User
    {
        return Auth::user();
    }

    /**
     * @return Builder<Alert>
     */
    private function ownAlerts(): Builder
    {
        return $this->user()->alerts()->getQuery();
    }

    public function startCreate(): void
    {
        $this->resetForm();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $alert = $this->ownAlerts()->with('stock')->findOrFail($id);

        $this->resetForm();
        $this->formOpen = true;
        $this->editingId = $alert->id;
        $this->stockId = $alert->stock_id;
        $this->stockQuery = $alert->stock->ticker;
        $this->form = [
            'type' => $alert->type->value,
            'threshold' => $alert->threshold === null ? '' : rtrim(rtrim((string) $alert->threshold, '0'), '.'),
        ];
    }

    public function save(AlertService $service): void
    {
        $data = [
            'stock_id' => $this->stockId,
            'type' => $this->form['type'],
            'threshold' => trim($this->form['threshold']) === '' ? null : trim($this->form['threshold']),
        ];

        try {
            if ($this->editingId !== null) {
                $service->update($this->ownAlerts()->findOrFail($this->editingId), $data);
            } else {
                $service->create($this->user(), $data);
            }
        } catch (ValidationException $exception) {
            $this->showServiceErrors($exception, 'form');

            return;
        }

        $this->flash = __($this->editingId !== null ? 'alerts.updated' : 'alerts.created');
        $this->resetForm();
    }

    public function rearm(int $id, AlertService $service): void
    {
        $service->rearm($this->ownAlerts()->findOrFail($id));
        $this->flash = __('alerts.rearmed');
    }

    public function disarm(int $id, AlertService $service): void
    {
        $service->disarm($this->ownAlerts()->findOrFail($id));
        $this->flash = __('alerts.disarmed');
    }

    public function delete(int $id, AlertService $service): void
    {
        $service->delete($this->ownAlerts()->findOrFail($id));
        $this->flash = __('alerts.deleted');
    }

    public function markRead(string $id): void
    {
        $this->user()->unreadNotifications()->findOrFail($id)->markAsRead();
    }

    public function markAllRead(): void
    {
        $this->user()->unreadNotifications->markAsRead();
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetErrorBag();
        $this->formOpen = false;
        $this->editingId = null;
        $this->clearStock();
        $this->form = ['type' => AlertType::PriceAbove->value, 'threshold' => ''];
    }

    public function render()
    {
        $user = $this->user();

        return view('livewire.alerts', [
            'alerts' => $user->alerts()->with(['stock.quote'])->orderByDesc('id')->get(),
            'notifications' => $user->notifications()->limit(self::HISTORY_LIMIT)->get(),
            'unreadCount' => $user->unreadNotifications()->count(),
            'types' => AlertType::cases(),
            'stockResults' => $this->stockResults,
        ])->layout('components.layouts.app', [
            'title' => __('nav.items.alerts'),
            'breadcrumbs' => [__('nav.groups.mine'), __('nav.items.alerts')],
        ]);
    }
}
