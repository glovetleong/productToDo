@extends('layouts.admin')
@section('title', 'Products')
@section('page-title', 'Products')

@section('content')
<div x-data="productManager()" class="space-y-4">

    {{-- Toolbar --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="flex flex-wrap gap-3 items-end justify-between">
            {{-- Filter form --}}
            <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap gap-2 items-end">
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="Product name…"
                           class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent w-48">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                    <select name="status" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                        <option value="">All</option>
                        <option value="enabled"  {{ request('status') === 'enabled'  ? 'selected' : '' }}>Enabled</option>
                        <option value="disabled" {{ request('status') === 'disabled' ? 'selected' : '' }}>Disabled</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Category</label>
                    <select name="category_id" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500">
                        <option value="">All</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" {{ (int) request('category_id') === $cat->id ? 'selected' : '' }}>
                                {{ $cat->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="submit"
                        class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
                    <i class="fas fa-search mr-1"></i> Filter
                </button>
                <a href="{{ route('admin.products.index') }}"
                   class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg text-sm hover:bg-gray-200">
                    Reset
                </a>
            </form>

            {{-- Actions --}}
            <div class="flex gap-2">
                <button @click="bulkDelete()"
                        x-show="selected.length > 0"
                        class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm hover:bg-red-700 flex items-center gap-2">
                    <i class="fas fa-trash"></i> Delete (<span x-text="selected.length"></span>)
                </button>
                <a href="{{ route('admin.products.export', request()->only('status','category_id')) }}"
                   class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm hover:bg-green-700 flex items-center gap-2">
                    <i class="fas fa-file-excel"></i> Export
                </a>
                <a href="{{ route('admin.products.create') }}"
                   class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700 flex items-center gap-2">
                    <i class="fas fa-plus"></i> New Product
                </a>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="w-10 px-4 py-3">
                            <input type="checkbox" @change="toggleAll($event)" class="rounded">
                        </th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Stock</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse ($products as $product)
                        <tr class="hover:bg-gray-50" x-data>
                            <td class="px-4 py-3">
                                <input type="checkbox" :value="{{ $product->id }}"
                                       @change="toggleOne({{ $product->id }}, $event)" class="rounded">
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-gray-900 text-sm">{{ $product->name }}</div>
                                @if ($product->description)
                                    <div class="text-xs text-gray-400 truncate max-w-xs">{{ Str::limit($product->description, 60) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $product->category->name }}</td>
                            <td class="px-4 py-3 text-right text-sm font-medium text-gray-900">
                                RM {{ number_format($product->price, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right text-sm text-gray-600">{{ number_format($product->stock) }}</td>
                            <td class="px-4 py-3 text-center">
                                @if ($product->enabled)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Enabled</span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Disabled</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.products.show', $product) }}"
                                       class="text-gray-400 hover:text-indigo-600 transition-colors" title="View">
                                        <i class="fas fa-eye text-sm"></i>
                                    </a>
                                    <a href="{{ route('admin.products.edit', $product) }}"
                                       class="text-gray-400 hover:text-indigo-600 transition-colors" title="Edit">
                                        <i class="fas fa-pencil text-sm"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                                          onsubmit="return confirm('Delete this product?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-gray-400 hover:text-red-600 transition-colors" title="Delete">
                                            <i class="fas fa-trash text-sm"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center text-gray-400">
                                <i class="fas fa-box-open text-4xl mb-3 block"></i>
                                No products found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <div class="px-4 py-3 border-t border-gray-100 bg-gray-50">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>

@push('scripts')
<script>
function productManager() {
    return {
        selected: [],
        toggleAll(event) {
            if (event.target.checked) {
                this.selected = [
                    @foreach($products as $product)
                        {{ $product->id }},
                    @endforeach
                ];
            } else {
                this.selected = [];
            }
            document.querySelectorAll('input[type=checkbox][value]').forEach(cb => {
                cb.checked = event.target.checked;
            });
        },
        toggleOne(id, event) {
            if (event.target.checked) {
                this.selected.push(id);
            } else {
                this.selected = this.selected.filter(s => s !== id);
            }
        },
        async bulkDelete() {
            if (!confirm(`Delete ${this.selected.length} product(s)? This cannot be undone.`)) return;

            const response = await fetch('{{ route('admin.products.bulk-delete') }}', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({ ids: this.selected }),
            });

            const data = await response.json();
            if (response.ok) {
                window.location.reload();
            } else {
                alert(data.message || 'An error occurred.');
            }
        },
    };
}
</script>
@endpush
@endsection
