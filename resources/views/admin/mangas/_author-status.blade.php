<div class="mb-4 grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block font-semibold mb-1" for="author">Tác giả (tuỳ chọn)</label>
        <input type="text" id="author" name="author" class="w-full border rounded p-2" value="{{ old('author', $manga?->author) }}" maxlength="255">
        @error('author')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="block font-semibold mb-1" for="status">Trạng thái</label>
        <select id="status" name="status" class="w-full border rounded p-2" required>
            @foreach (\App\Models\Manga::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $manga?->status ?? 'ongoing') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')<p class="text-red-600 text-sm">{{ $message }}</p>@enderror
    </div>
</div>
