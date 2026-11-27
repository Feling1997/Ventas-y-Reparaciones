<div class="erp-card p-3">
    <p class="mb-2">Livewire responde: el contador vale <strong data-contador>{{ $contador }}</strong>.</p>
    <button type="button" class="btn btn-primary" wire:click="incrementar" wire:loading.attr="disabled">
        Sumar uno
    </button>
    <span wire:loading class="ms-2 text-muted">Procesando…</span>
</div>
