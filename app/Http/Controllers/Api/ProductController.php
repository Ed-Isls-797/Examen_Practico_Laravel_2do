<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Image;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
{
    $products = Product::with('image')->get();

    return response()->json([
        'message' => 'Lista de productos',
        'data' => $products
    ], 200);
}

    public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'required|string',
        'price' => 'required|numeric|min:0',
        'stock' => 'required|integer|min:0',
        'image' => 'required|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
    ]);

    // Guarda la imagen
    $path = $request->file('image')->store('products', 'public');

    // Crea el producto
    $product = Product::create([
        'name' => $validated['name'],
        'description' => $validated['description'],
        'price' => $validated['price'],
        'stock' => $validated['stock'],
    ]);

    // Asocia la imagen
    $product->image()->create([
        'path' => $path,
    ]);

    // Carga la relación 
    $product->load('image');

    return response()->json([
        'message' => 'Producto creado correctamente',
        'data' => $product
    ], 201);
}

    public function show(string $id)
{
    $product = Product::with('image')->find($id);

    if (!$product) {
        return response()->json([
            'message' => 'Producto no encontrado'
        ], 404);
    }

    return response()->json([
        'message' => 'Detalle del producto',
        'data' => $product
    ], 200);
}

    public function update(Request $request, string $id)
{
    $product = Product::with('image')->find($id);

    if (!$product) {
        return response()->json([
            'message' => 'Producto no encontrado'
        ], 404);
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'required|string',
        'price' => 'required|numeric|min:0',
        'stock' => 'required|integer|min:0',
        'image' => 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
    ]);

    $product->update([
        'name' => $validated['name'],
        'description' => $validated['description'],
        'price' => $validated['price'],
        'stock' => $validated['stock'],
    ]);

    if ($request->hasFile('image')) {

        if ($product->image && Storage::disk('public')->exists($product->image->path)) {
            Storage::disk('public')->delete($product->image->path);
        }

        $path = $request->file('image')->store('products', 'public');

        if ($product->image) {
            $product->image->update([
                'path' => $path
            ]);
        } else {
            $product->image()->create([
                'path' => $path
            ]);
        }
    }

    $product->load('image');

    return response()->json([
        'message' => 'Producto actualizado correctamente',
        'data' => $product
    ], 200);
}

    public function destroy(string $id)
{
    $product = Product::with('image')->find($id);

    if (!$product) {
        return response()->json([
            'message' => 'Producto no encontrado'
        ], 404);
    }

    if ($product->image) {

        if (Storage::disk('public')->exists($product->image->path)) {
            Storage::disk('public')->delete($product->image->path);
        }

        $product->image->delete();
    }

    $product->delete();

    return response()->json([
        'message' => 'Producto eliminado correctamente'
    ], 200);
}
}