---
paths:
  - 'app/Filament/Products/**'
---

# Filament Products

## ImageColumn needs disk('public') for FileUpload images
FileUploads store to the 'public' disk (FILESYSTEM_DISK=local by default, so images live in storage/app/public and are served via the public/storage symlink). Every ImageColumn displaying those paths MUST set ->disk('public'), otherwise Filament resolves the state against the 'local' disk, its existence check fails, and the <img src> renders empty (blank logo). Fixed for BrandsTable, CategoriesTable, ProductsTable (images.image_path and product image_path). In tests, use Storage::fake('public') + put a dummy file so Filament's existence check passes.

## Category/catalog CSV import via shared ImportCatalog page
Catalog CSV import is a single reusable standalone page ImportCatalog (/catalog/import-catalog) driven by CatalogImportService::bulkValidate/bulkCommit for type unit|brand|category|product. It accepts a ?type= query param (mount() reads request query 'type') so list pages can deep-link to a preselected type: each of ListCategories/ListBrands/ListProducts/ListUnits has an 'Import CSV' header Action::make('import')->url(fn () => ImportCatalog::getUrl(['type' => '<type>'])). Category import columns: name, code, unspsc, parent_code, description, is_active, sort_order (parent resolved by code or name). ImportCatalog::getUrl() only resolves inside the products panel context (not admin).

## Copy a product from the edit page
EditProduct has a "Copy" header Action whose URL is ProductResource::getUrl('create', ['copy' => $record->getKey()]); it is hidden when canCreate() is false. CreateProduct overrides fillForm(): it fills the form normally (so defaults apply), then re-fills with array_replace(getRawState(), ProductForm::copyPayload($source)) using ?copy={id}. copyPayload copies name, slug, customer_sku, brand_id, category_id, unit_id, description, the sales attributes except image_path (model_number, size, color, leadtime, supply_city) and metadata — never sku, prices, stock, status, is_featured, is_sellable or images. Because products.slug has a unique index that ALSO covers soft-deleted rows, the copied slug is run through ProductForm::uniqueSlug(): strip a trailing -copy(-N), then try -copy, -copy-2, ... against withTrashed(). Note KeyValue form state is a list of {key, value} rows, not the assoc array stored in products.metadata. Passing a non-null array to form->fill() skips component defaults, which is why the page fills twice.
