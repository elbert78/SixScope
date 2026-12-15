{{-- Livewire pagination (SCR-6): "1-50 of 955" with previous and next buttons, in the dark theme. --}}
@php
    use App\Support\Format;

    $pageName = $paginator->getPageName();
@endphp

@if ($paginator->total() > 0)
    <nav class="flex items-center justify-between gap-4 text-sm text-muted" aria-label="{{ __('common.pagination') }}" data-pagination>
        <p>{{ __('common.showing', ['from' => Format::number((float) $paginator->firstItem()), 'to' => Format::number((float) $paginator->lastItem()), 'total' => Format::number((float) $paginator->total())]) }}</p>

        @if ($paginator->hasPages())
            <div class="flex items-center gap-3">
                <button type="button" wire:click="previousPage('{{ $pageName }}')" wire:loading.attr="disabled" class="btn-secondary" @disabled($paginator->onFirstPage())>{{ __('common.previous') }}</button>
                <span>{{ __('common.page_of', ['page' => Format::number((float) $paginator->currentPage()), 'last' => Format::number((float) $paginator->lastPage())]) }}</span>
                <button type="button" wire:click="nextPage('{{ $pageName }}')" wire:loading.attr="disabled" class="btn-secondary" @disabled(! $paginator->hasMorePages())>{{ __('common.next') }}</button>
            </div>
        @endif
    </nav>
@endif
