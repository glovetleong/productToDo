@extends('layouts.admin')
@section('title', $product->name)
@section('page-title', 'Product Detail')

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
        <div class="flex items-start justify-between">
            <h2 class="text-xl font-semibold text-gray-900">{{ $product->name }}</h2>
            @if ($product->enabled)
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">Enabled</span>
            @else
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">Disabled</span>
            @endif
        </div>
        <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm">
            <div>
                <dt class="text-gray-500">Category</dt>
                <dd class="font-medium text-gray-900">{{ $product->category->name }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Price</dt>
                <dd class="font-medium text-gray-900">RM {{ number_format($product->price, 2) }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Stock</dt>
                <dd class="font-medium text-gray-900">{{ number_format($product->stock) }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Created</dt>
                <dd class="font-medium text-gray-900">{{ $product->created_at->format('M d, Y') }}</dd>
            </div>
            @if ($product->description)
            <div class="col-span-2">
                <dt class="text-gray-500">Description</dt>
                <dd class="font-medium text-gray-900 mt-1">{{ $product->description }}</dd>
            </div>
            @endif
        </dl>
        <div class="flex gap-3 pt-4 border-t border-gray-100">
            <a href="{{ route('admin.products.edit', $product) }}"
               class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
                <i class="fas fa-pencil mr-1"></i> Edit
            </a>
            <a href="{{ route('admin.products.index') }}"
               class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm hover:bg-gray-200">
                Back to List
            </a>
            <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                  onsubmit="return confirm('Delete this product?')" class="ml-auto">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700">
                    <i class="fas fa-trash mr-1"></i> Delete
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
