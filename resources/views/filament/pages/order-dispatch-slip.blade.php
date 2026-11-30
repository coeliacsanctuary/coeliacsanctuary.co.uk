<x-filament-panels::page>
    <x-filament::section>
        <div class="flex flex-col gap-y-4">
            <p class="text-lg font-semibold text-red-500">
                Do NOT use any normal print methods, use the big button below to print the dispatch slips!! Do NOT press print until the red box below disappears!!
            </p>

            <x-filament::button size="xl" class="h-12 text-2xl" wire:click="print">
                Print
            </x-filament::button>

            <iframe
                id="iFramePdf"
                src="{{ $this->pdfUrl() }}"
                class="w-full border border-black bg-red-500"
                style="height: 800px"
            ></iframe>
        </div>
    </x-filament::section>
</x-filament-panels::page>
