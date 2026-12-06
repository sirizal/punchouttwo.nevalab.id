<x-filament-panels::page>
    <form wire:submit="preview" class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="fi-section-header px-6 py-4">
            <h2 class="fi-section-header-heading text-base font-semibold leading-6 text-gray-950 dark:text-white">Import from link</h2>
        </div>
        <div class="fi-section-content px-6 pb-6">
            {{ $this->form }}

            <div class="mt-4">
                <button type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-500">
                    Show Preview
                </button>
            </div>
            <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                Paste a Kärcher product page link. The name, slug, SKU, model number, description, specifications and main
                image are read from the page. Choose a category and unit, then enter a selling price. Nothing is saved until
                you click Import to Database.
            </p>
        </div>
    </form>

    @if ($previewData !== null)
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="fi-section-header flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                <div>
                    <h2 class="fi-section-header-heading text-base font-semibold leading-6 text-gray-950 dark:text-white">Preview</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Review the data, then import it to the catalog.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" wire:click="import" wire:loading.attr="disabled" wire:target="import"
                        class="inline-flex items-center justify-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-500 disabled:cursor-wait disabled:opacity-70">
                        <span wire:loading.remove wire:target="import">Import to Database</span>
                        <span wire:loading wire:target="import">Importing…</span>
                    </button>
                    <button type="button" wire:click="clearPreview"
                        class="inline-flex items-center justify-center rounded-lg bg-gray-100 px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                        Clear preview
                    </button>
                </div>
            </div>

            <div class="fi-section-content px-6 pb-6">
                <dl class="divide-y divide-gray-100 border-b border-gray-100 pb-2 dark:divide-gray-800 dark:border-gray-800">
                    @foreach ([
                        'Category' => $previewData['category'] ?: null,
                        'Brand' => $previewData['brand'] ?? null,
                        'Name' => $previewData['name'] ?: null,
                        'Slug' => $previewData['slug'] ?: null,
                        'SKU' => $previewData['sku'] ?: null,
                        'Model number' => $previewData['model_number'] ?: null,
                        'Unit' => $previewData['unit'],
                        'Selling price' => $previewData['selling_price'] !== null
                            ? 'Rp '.number_format($previewData['selling_price'], 0, ',', '.')
                            : null,
                    ] as $label => $value)
                        <div class="flex flex-col gap-1 py-3 sm:flex-row sm:gap-6">
                            <dt class="shrink-0 text-xs font-medium uppercase tracking-wide text-gray-500 sm:w-48 dark:text-gray-400">{{ $label }}</dt>
                            <dd class="min-w-0 break-words text-sm font-semibold text-gray-950 dark:text-white">
                                {{ filled($value) ? $value : '—' }}
                            </dd>
                        </div>
                    @endforeach
                </dl>

                @if (filled($previewData['image_path'] ?? null))
                    <div class="pt-6">
                        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Main image</h3>
                        <div class="mt-2 flex flex-wrap items-start gap-4">
                            <img src="{{ $previewData['image_path'] }}" alt="{{ $previewData['name'] }}"
                                class="h-40 w-40 max-w-full rounded-lg border border-gray-200 bg-white object-contain p-2 dark:border-gray-700">
                            <p class="max-w-xl break-all text-xs text-gray-500 dark:text-gray-400">{{ $previewData['image_path'] }}</p>
                        </div>
                    </div>
                @endif

                <div class="pt-6">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Description</h3>
                    <p class="mt-2 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                        {{ $previewData['description'] ?: 'No description found on the page.' }}
                    </p>
                </div>

                <div class="pt-6">
                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">Specifications</h3>

                    @if ($previewData['specifications'] !== [])
                        <div class="mt-2 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                        <th class="px-4 py-3 font-medium">Specification</th>
                                        <th class="px-4 py-3 font-medium">Value</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    @foreach ($previewData['specifications'] as $label => $value)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                            <td class="px-4 py-2 text-gray-500 dark:text-gray-400">{{ $label }}</td>
                                            <td class="px-4 py-2 font-medium text-gray-950 dark:text-white">{{ $value }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">No specifications found on the page.</p>
                    @endif
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>
