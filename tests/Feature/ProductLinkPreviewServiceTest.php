<?php

use App\Services\Products\ProductLinkPreviewService;
use Illuminate\Support\Facades\Http;

$url = 'https://www.kaercher.com/id/professional/high-pressure-cleaners/cold-water-high-pressure-cleaners/portable/hd-5-11-p-15209600.html';

it('parses a Karcher product link into preview fields', function () use ($url) {
    Http::fake([
        '*' => Http::response(file_get_contents(base_path('tests/Fixtures/hd-5-11-p-product.html'))),
    ]);

    $preview = app(ProductLinkPreviewService::class)->preview($url);

    expect($preview)->not->toHaveKey('category')
        ->and($preview['name'])->toBe('High-pressure cleaner HD 5/11 P')
        ->and($preview['slug'])->toBe('high-pressure-cleaner-hd-5-11-p')
        ->and($preview['sku'])->toBe('hd-5-11-p-15209600')
        ->and($preview['model_number'])->toBe('HD-5-11-P')
        ->and($preview['description'])->toContain('compact construction style')
        ->and($preview['image_path'])->toBe('https://s1.kaercher-media.com/mam/15209600/mainproduct/74876/d0.jpg')
        ->and($preview['specifications'])->toMatchArray([
            'Number of current phases (Ph)' => '1',
            'Voltage (V)' => '230',
            'Flow rate (l/h)' => '490',
            'Working pressure (bar/MPa)' => '110 / 11',
            'Colour' => 'Anthracite',
            'Weight (with accessories) (kg)' => '20,6',
            'Dimensions (L × W × H) (mm)' => '351 x 312 x 904',
            'Scope of supply' => 'Spray gun: EASY!Force; High-pressure hose length: 10 m; High-pressure hose specification: DN 6, 250 bar; Spray lance: 840 mm',
            'Equipment' => 'Pressure cut-off',
        ]);
});

it('rejects links that are not Karcher product pages', function () {
    expect(fn () => app(ProductLinkPreviewService::class)->preview('https://example.com/product.html'))
        ->toThrow(InvalidArgumentException::class, 'Only kaercher.com product links are supported.');

    expect(fn () => app(ProductLinkPreviewService::class)->preview('https://www.kaercher.com/id/professional/high-pressure-cleaners/'))
        ->toThrow(InvalidArgumentException::class, 'The link must point to a Kärcher product page (.html).');
});
