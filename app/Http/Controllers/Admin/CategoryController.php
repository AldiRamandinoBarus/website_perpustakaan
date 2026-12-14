<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::withCount('books')
            ->orderBy('shelf_code')
            ->get();

        return view('admin.categories', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'shelf_code' => ['required', 'string', 'max:32'],
        ], [
            'name.required' => 'Nama kategori / genre wajib diisi.',
            'shelf_code.required' => 'Kode rak wajib diisi (contoh: RAK-E1).',
        ]);

        $category = Category::create([
            'name' => trim($validated['name']),
            'shelf_code' => strtoupper(trim($validated['shelf_code'])),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori \"{$category->name}\" ({$category->shelf_code}) berhasil ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'shelf_code' => ['required', 'string', 'max:32'],
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'shelf_code' => strtoupper(trim($validated['shelf_code'])),
        ]);

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->books()->withTrashed()->exists()) {
            return back()->with('error', "Kategori \"{$category->name}\" tidak dapat dihapus karena masih memiliki buku terdaftar.");
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('admin.categories.index')
            ->with('success', "Kategori \"{$name}\" berhasil dihapus.");
    }
}
