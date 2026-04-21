@php $product = $product ?? null; @endphp

<div class="space-y-5">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Product Name <span class="text-red-500">*</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $product?->name) }}" required maxlength="255"
               class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent {{ $errors->has('name') ? 'border-red-400' : 'border-gray-300' }}">
        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="category_id" class="block text-sm font-medium text-gray-700 mb-1">Category <span class="text-red-500">*</span></label>
        <select id="category_id" name="category_id" required
                class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent {{ $errors->has('category_id') ? 'border-red-400' : 'border-gray-300' }}">
            <option value="">— Select category —</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" {{ (int) old('category_id', $product?->category_id) === $cat->id ? 'selected' : '' }}>
                    {{ $cat->name }}
                </option>
            @endforeach
        </select>
        @error('category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="description" class="block text-sm font-medium text-gray-700 mb-1">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="5000"
                  class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent resize-none {{ $errors->has('description') ? 'border-red-400' : 'border-gray-300' }}">{{ old('description', $product?->description) }}</textarea>
        @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-2 gap-4">
        <div>
            <label for="price" class="block text-sm font-medium text-gray-700 mb-1">Price (RM) <span class="text-red-500">*</span></label>
            <input type="number" id="price" name="price" value="{{ old('price', $product?->price) }}"
                   min="0" max="9999999.99" step="0.01" required
                   class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent {{ $errors->has('price') ? 'border-red-400' : 'border-gray-300' }}">
            @error('price') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="stock" class="block text-sm font-medium text-gray-700 mb-1">Stock <span class="text-red-500">*</span></label>
            <input type="number" id="stock" name="stock" value="{{ old('stock', $product?->stock) }}"
                   min="0" max="1000000" required
                   class="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent {{ $errors->has('stock') ? 'border-red-400' : 'border-gray-300' }}">
            @error('stock') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-2">Status <span class="text-red-500">*</span></label>
        <div class="flex gap-4">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="enabled" value="1"
                       {{ old('enabled', $product?->enabled ?? '1') == '1' ? 'checked' : '' }}
                       class="text-indigo-600">
                <span class="text-sm text-gray-700">Enabled</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="radio" name="enabled" value="0"
                       {{ old('enabled', $product?->enabled ?? '1') == '0' ? 'checked' : '' }}
                       class="text-indigo-600">
                <span class="text-sm text-gray-700">Disabled</span>
            </label>
        </div>
        @error('enabled') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
