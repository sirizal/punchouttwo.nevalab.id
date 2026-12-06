<?php

namespace App\Services\Products;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class ProductLinkPreviewService
{
    /**
     * Fetch a Kärcher product page and map it to catalog product fields.
     *
     * @return array{
     *     name: string,
     *     slug: string,
     *     sku: string,
     *     model_number: string,
     *     description: string,
     *     image_path: string|null,
     *     specifications: array<string, string>
     * }
     */
    public function preview(string $url): array
    {
        $this->ensureSupportedUrl($url);

        try {
            $response = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (compatible; KarcherCatalogLinkPreview/1.0)',
            ])->timeout(20)->get($url);
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Unable to fetch the product page: '.$e->getMessage(), previous: $e);
        }

        if (! $response->successful()) {
            throw new InvalidArgumentException("The product page returned HTTP {$response->status()}.");
        }

        $xpath = $this->xpath($response->body());

        $segments = $this->pathSegments($url);
        $sku = $this->skuFromPath($segments);

        if ($sku === '') {
            throw new InvalidArgumentException('The product SKU could not be read from the link.');
        }

        $name = $this->productName($xpath);

        if (blank($name)) {
            throw new InvalidArgumentException('The product name could not be found on the page.');
        }

        return [
            'name' => $name,
            'slug' => Str::slug(str_replace('/', '-', $name)),
            'sku' => $sku,
            'model_number' => Str::upper(preg_replace('/-\d+$/', '', $sku) ?? $sku),
            'description' => $this->description($xpath),
            'image_path' => $this->mainImage($xpath),
            'specifications' => $this->specifications($xpath),
        ];
    }

    private function ensureSupportedUrl(string $url): void
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Enter a valid http(s) product link.');
        }

        if ($host !== 'kaercher.com' && ! str_ends_with($host, '.kaercher.com')) {
            throw new InvalidArgumentException('Only kaercher.com product links are supported.');
        }

        if (! str_ends_with($path, '.html')) {
            throw new InvalidArgumentException('The link must point to a Kärcher product page (.html).');
        }
    }

    /**
     * @return array<int, string>
     */
    private function pathSegments(string $url): array
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return array_values(array_filter(
            explode('/', $path),
            fn (string $segment): bool => $segment !== '',
        ));
    }

    /**
     * @param  array<int, string>  $segments
     */
    private function skuFromPath(array $segments): string
    {
        $last = $segments[count($segments) - 1] ?? '';

        return (string) preg_replace('/\.html?$/i', '', $last);
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;

        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function productName(DOMXPath $xpath): ?string
    {
        $heading = $xpath->query('//h1')->item(0);

        if ($heading !== null && filled($name = $this->clean($heading->textContent))) {
            return $name;
        }

        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $data = json_decode($script->textContent, true);

            $name = $this->findProductName($data);

            if (filled($name)) {
                return $name;
            }
        }

        $title = $xpath->query('//title')->item(0)?->textContent;

        return filled($title) ? $this->clean(explode('|', $title)[0]) : null;
    }

    private function findProductName(mixed $data): ?string
    {
        if (! is_array($data)) {
            return null;
        }

        if (($data['@type'] ?? null) === 'Product' && is_string($data['name'] ?? null) && filled($data['name'])) {
            return $this->clean($data['name']);
        }

        foreach ($data as $value) {
            $name = $this->findProductName($value);

            if (filled($name)) {
                return $name;
            }
        }

        return null;
    }

    private function mainImage(DOMXPath $xpath): ?string
    {
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $script) {
            $data = json_decode($script->textContent, true);

            $image = $this->findProductImage($data);

            if (filled($image)) {
                return $image;
            }
        }

        $meta = $xpath->query('//meta[@property="og:image"]/@content')->item(0);

        if ($meta !== null && filled($meta->nodeValue)) {
            return $this->clean($meta->nodeValue);
        }

        $image = $xpath->query('//img[contains(@src, "mainproduct") or contains(@data-src, "mainproduct")]')->item(0);

        if ($image instanceof DOMElement) {
            $source = $image->getAttribute('data-src') ?: $image->getAttribute('src');

            return filled($source) ? $this->clean($source) : null;
        }

        return null;
    }

    private function findProductImage(mixed $data): ?string
    {
        if (! is_array($data)) {
            return null;
        }

        if (($data['@type'] ?? null) === 'Product' && filled($data['image'] ?? null)) {
            foreach ((array) $data['image'] as $candidate) {
                if (is_string($candidate) && filled($candidate)) {
                    return $this->clean($candidate);
                }

                if (is_array($candidate) && is_string($candidate['url'] ?? null) && filled($candidate['url'])) {
                    return $this->clean($candidate['url']);
                }
            }
        }

        foreach ($data as $value) {
            $image = $this->findProductImage($value);

            if (filled($image)) {
                return $image;
            }
        }

        return null;
    }

    private function description(DOMXPath $xpath): string
    {
        $node = $xpath->query('//div[@id="description"]//p[@property="description"]')->item(0)
            ?? $xpath->query('//div[@id="description"]//p')->item(0)
            ?? $xpath->query('//p[@property="description"]')->item(0);

        return $node !== null ? $this->clean($node->textContent) : '';
    }

    /**
     * @return array<string, string>
     */
    private function specifications(DOMXPath $xpath): array
    {
        $specifications = [];

        foreach ($xpath->query('//div[@id="specifications"]//table//tr') as $row) {
            if (! $row instanceof DOMElement) {
                continue;
            }

            $cells = $xpath->query('./td', $row);

            if ($cells->length < 2) {
                continue;
            }

            $label = $this->clean($cells->item(0)->textContent);
            $value = $this->clean($cells->item(1)->textContent);

            if ($label !== '') {
                $specifications[$label] = $value;
            }
        }

        foreach ($xpath->query('//div[@id="specifications"]//ul') as $list) {
            if (! $list instanceof DOMElement) {
                continue;
            }

            $label = $this->precedingLabel($list);

            if ($label === '') {
                continue;
            }

            $values = [];

            foreach ($xpath->query('./li', $list) as $item) {
                $value = $this->clean($item->textContent);

                if ($value !== '') {
                    $values[] = $value;
                }
            }

            if ($values !== []) {
                $specifications[$label] = implode('; ', $values);
            }
        }

        return $specifications;
    }

    private function precedingLabel(DOMElement $element): string
    {
        $sibling = $element->previousSibling;

        while ($sibling !== null) {
            if ($sibling instanceof DOMElement) {
                $text = $this->clean($sibling->textContent);

                if ($text !== '') {
                    return $text;
                }
            }

            $sibling = $sibling->previousSibling;
        }

        return '';
    }

    private function clean(string $text): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\u{00A0}", "\u{200B}"], ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
