<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Validation\ValidationException;

class CatalogueSubmission
{
    public function submit(Product $product): void
    {
        $this->checkCombinations($product);
        abort_unless($product->status === 'draft' || $product->status === 'rejected', 409);

        $product->load('category.attributes', 'variants');
        abort_if($product->variants->where('is_active', true)->isEmpty(), 422, 'At least one active variant is required.');

        $requiredSlugs = $product->category->attributes
            ->filter(fn ($attribute) => (bool) $attribute->pivot->is_required)
            ->pluck('slug')->all();

        foreach ($product->variants->where('is_active', true) as $variant) {
            $values = $variant->attribute_values ?? [];
            foreach ($requiredSlugs as $slug) {
                abort_if(! array_key_exists($slug, $values) || $values[$slug] === null || $values[$slug] === '',
                    422, "Required category attribute [{$slug}] is missing from a variant.");
            }
        }

        $product->update(['status' => 'pending_review', 'submitted_at' => now(), 'moderation_note' => null]);

    }

    public function checkCombinations(Product $product): void
    {
        $seen = [];
        $variants = $product->variants()->get();
        abort_if($variants->count() > 100, 422, 'At most 100 variants per product.');
        $allowed = $product->category->attributes->pluck('slug')->all();
        $options = $product->category->attributes->pluck('allowed_values', 'slug');
        foreach ($variants->where('is_active', true) as $variant) {
            $values = [];
            foreach ($variant->attribute_values ?? [] as $key => $value) {
                $slug = mb_strtolower(trim((string) $key));
                if ($slug === '' || isset($values[$slug]) || ($allowed && ! in_array($key, $allowed, true)) || ! is_scalar($value) || trim((string) $value) === '') {
                    throw ValidationException::withMessages(['variants' => 'Use unique category attribute keys and nonempty values.']);
                }
                $values[$slug] = mb_strtolower(trim((string) $value));
                if ($options->get($key)) {
                    $choices = collect($options->get($key))->map(fn (string $choice): string => mb_strtolower($choice));
                    $selected = $product->category->attributes->firstWhere('slug', $key)->data_type === 'multiselect'
                        ? array_map('trim', explode(',', $values[$slug])) : [$values[$slug]];
                    if (array_diff($selected, $choices->all()) || count(array_unique($selected)) !== count($selected)) {
                        throw ValidationException::withMessages(['variants' => "Use configured choices for {$slug}."]);
                    }
                    sort($selected);
                    $values[$slug] = implode(',', $selected);
                }
            }
            ksort($values);
            $signature = json_encode($values ?: ['_name' => mb_strtolower(trim((string) $variant->name))], JSON_THROW_ON_ERROR);
            if (isset($seen[$signature])) {
                throw ValidationException::withMessages(['variants' => 'Each active variant needs a distinct combination.']);
            }
            $seen[$signature] = true;
        }
    }
}
