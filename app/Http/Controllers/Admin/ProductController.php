<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductUnit;
use App\Http\Controllers\Concerns\ManagesProductImages;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Grade;
use App\Models\Product;
use App\Services\CommissionService;
use App\Services\ProductVariantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    use ManagesProductImages;

    public function __construct(
        protected CommissionService $commission,
        protected ProductVariantService $variants,
    ) {}

    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['category', 'vendor', 'images', 'grade', 'variants'])
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->category_id, fn ($q, $id) => $q->where('category_id', $id))
            ->when($request->featured === '1', fn ($q) => $q->where('is_featured', true))
            ->when($request->featured === '0', fn ($q) => $q->where('is_featured', false))
            ->latest()
            ->paginate(15);

        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(new Product));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProduct($request);
        $variantRows = $data['variants'];
        unset($data['variants']);
        $product = Product::query()->create($data);
        $this->variants->sync($product, $variantRows);
        $this->syncProductImages($request, $product);

        return redirect()->route('admin.products.index')->with('success', 'Product created successfully.');
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'vendor', 'images', 'grade', 'variants']);

        return view('admin.products.show', compact('product'));
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'variants']);

        return view('admin.products.form', $this->formData($product));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validateProduct($request, $product);
        $variantRows = $data['variants'];
        unset($data['variants']);
        $product->update($data);
        $this->variants->sync($product, $variantRows);
        $this->syncProductImages($request, $product->fresh('images'));

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with(
            'success',
            'Product removed from catalog. Existing orders are unchanged; cart items for this product were cleared.'
        );
    }

    private function formData(Product $product): array
    {
        $categories = Category::query()->where('is_active', true)->orderBy('name')->get();

        return [
            'product' => $product,
            'categories' => $categories,
            'grades' => Grade::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'units' => ProductUnit::cases(),
            'commissionRates' => $this->commission->rateMap(),
            'categoryTypes' => $categories->mapWithKeys(
                fn (Category $c) => [$c->id => $c->category_type?->value]
            )->all(),
        ];
    }

    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'grade_id' => ['required', 'exists:grades,id'],
            'name' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'slug')->whereNull('deleted_at')->ignore($product?->id),
            ],
            'description' => ['nullable', 'string'],
            'variants' => ['required', 'array', 'min:1'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.pack_size' => ['required', 'numeric', 'min:0.01'],
            'variants.*.unit' => ['required', Rule::in(array_column(ProductUnit::cases(), 'value'))],
            'variants.*.price' => ['required', 'numeric', 'min:0'],
            'variants.*.stock_quantity' => ['required', 'integer', 'min:0'],
            'variants.*.weight_kg' => ['nullable', 'numeric', 'min:0.001'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'max:5120'],
            'image' => ['nullable', 'image', 'max:5120'],
            'remove_image_ids' => ['nullable', 'array'],
            'remove_image_ids.*' => ['integer'],
            'primary_image_id' => ['nullable', 'integer'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['is_featured'] = $request->boolean('is_featured');
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);

        $first = $data['variants'][0] ?? $data['variants'][array_key_first($data['variants'])];
        $data['price'] = $first['price'];
        $data['stock_quantity'] = collect($data['variants'])->sum('stock_quantity');
        $data['pack_size'] = $first['pack_size'];
        $data['unit'] = $first['unit'];
        $data['weight_kg'] = ($first['weight_kg'] ?? null) !== '' ? ($first['weight_kg'] ?? null) : null;

        unset($data['images'], $data['image'], $data['remove_image_ids'], $data['primary_image_id']);

        return $data;
    }
}
