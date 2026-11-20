<?php

namespace App\Http\Controllers\Iot\Admin;

use App\Http\Controllers\Controller;
use App\Models\ComponentCategory;
use Illuminate\Http\Request;

class ComponentCategoryController extends Controller
{
    public function index()
    {
        $categories = ComponentCategory::with(['iotTypes'])->paginate(10);
        return view('iot.admin.component_categories.index', compact('categories'));
    }

    public function create()
    {
        return view('iot.admin.component_categories.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:component_categories,name'
        ]);

        $category = ComponentCategory::create($request->only('name'));
        return redirect()->route('iot.admin.component_categories.index')->with('success', "Kategori Komponen {$category->name} berhasil ditambahkan");
    }

    public function edit(ComponentCategory $componentCategory)
    {
        if (in_array($componentCategory->id, [1, 2])) {
            return redirect()->route('iot.admin.component_categories.index')->with('error', "Kategori bawaan sistem tidak dapat diubah.");
        }

        return view('iot.admin.component_categories.edit', compact('componentCategory'));
    }

    public function update(Request $request, ComponentCategory $componentCategory)
    {
        if (in_array($componentCategory->id, [1, 2])) {
            return redirect()->route('iot.admin.component_categories.index')->with('error', "Kategori bawaan sistem tidak dapat diubah.");
        }

        $request->validate([
            'name' => 'required|string|max:255|unique:component_categories,name,' . $componentCategory->id
        ]);

        $componentCategory->update($request->only('name'));
        return redirect()->route('iot.admin.component_categories.index')->with('success', "Kategori Komponen {$componentCategory->name} berhasil diupdate");
    }

    public function destroy(ComponentCategory $componentCategory)
    {
        if (in_array($componentCategory->id, [1, 2])) {
            return redirect()->route('iot.admin.component_categories.index')->with('error', "Kategori bawaan sistem tidak dapat dihapus.");
        }

        if ($componentCategory->iotTypes()->exists()) {
            return redirect()->route('iot.admin.component_categories.index')->with('error', "Kategori Komponen {$componentCategory->name} tidak dapat dihapus karena digunakan oleh Tipe IoT.");
        }

        $componentCategory->delete();
        return redirect()->route('iot.admin.component_categories.index')->with('success', "Kategori Komponen {$componentCategory->name} berhasil dihapus");
    }
}
