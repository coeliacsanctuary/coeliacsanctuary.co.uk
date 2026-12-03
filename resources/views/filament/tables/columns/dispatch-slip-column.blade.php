<div class="px-3">
    <x-filament::button
        tag="a"
        size="sm"
        color="gray"
        :href="\App\Filament\Resources\Shop\Orders\OrderResource::getUrl('dispatch-slip', ['ids' => $getRecord()->getKey()])"
        target="_blank"
        x-on:click.stop
    >
        View Dispatch Slip
    </x-filament::button>
</div>
