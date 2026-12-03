@props(['label', 'selectName', 'uploadName', 'uploadFolderName', 'current' => null, 'folders', 'defaultFolderId' => null])
<div style="display:flex; flex-direction:column; gap:10px;">
    <label style="font-size:12px; color:var(--gray-600);">{{ $label }}</label>

    @if ($current)
        <div style="width:140px;">
            <img src="{{ $current->url() }}" alt="" style="width:100%; aspect-ratio:4/3; object-fit:cover; border:1px solid var(--line);">
        </div>
    @endif

    @error($selectName)<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
    <select name="{{ $selectName }}" class="field">
        <option value="">— Aucune image —</option>
        @foreach ($folders as $folder)
            <optgroup label="{{ $folder->name }}">
                @foreach ($folder->items as $item)
                    <option value="{{ $item->id }}" @selected(old($selectName, $current?->id) == $item->id)>{{ $item->original_filename }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>

    <div style="font-size:11px; color:var(--gray-500);">ou importer une nouvelle image dans la bibliothèque :</div>
    <div style="display:flex; gap:8px;">
        @error($uploadName)<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input type="file" name="{{ $uploadName }}" accept="image/*" class="field">
        <select name="{{ $uploadFolderName }}" class="field" style="max-width:160px;">
            @foreach ($folders as $folder)
                <option value="{{ $folder->id }}" @selected(old($uploadFolderName, $defaultFolderId) == $folder->id)>{{ $folder->name }}</option>
            @endforeach
        </select>
    </div>
</div>
