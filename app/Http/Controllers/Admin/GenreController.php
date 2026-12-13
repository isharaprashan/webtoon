<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GenreController extends Controller
{
    public function index(): View
    {
        return view('admin.genres', ['genres' => Category::withCount('stories')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        Category::create($data + ['slug' => $this->slug($data['name']), 'sort_order' => (int) Category::max('sort_order') + 1]);

        return back()->with('success', "Added the genre “{$data['name']}”.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $this->validated($request, $category);
        $category->update($data);
        // Keep the denormalised genre name on stories in step.
        $category->stories()->update(['genre' => $category->name]);

        return back()->with('success', "Updated “{$category->name}”.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->stories()->exists()) {
            return back()->with('error', "“{$category->name}” still has stories. Move them to another genre first.");
        }
        $category->delete();

        return back()->with('success', 'Genre deleted.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('categories', 'name')->ignore($category)],
            'name_si' => ['nullable', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]) + ($category ? [] : []);
    }

    private function slug(string $name): string
    {
        $base = Str::slug($name) ?: 'genre';
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
