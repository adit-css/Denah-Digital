@php
    $roomCustomFields = $customFields ?? [];
    if (is_string($roomCustomFields)) {
        $decodedCustomFields = json_decode($roomCustomFields, true);
        $roomCustomFields = is_array($decodedCustomFields) ? $decodedCustomFields : [];
    }
    $roomCustomFields = is_array($roomCustomFields) ? $roomCustomFields : [];
    $roomCustomFieldsJson = json_encode($roomCustomFields, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG);
@endphp
<div class="room-custom-fields-editor rounded-xl border border-slate-200 bg-slate-50 p-3" data-room-custom-fields-editor>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p class="text-sm font-semibold text-slate-800">Identitas tambahan Room</p>
            <p class="mt-0.5 text-xs text-slate-500">Nama identitas yang baru ditambahkan akan menjadi kolom bersama semua Room. Nilainya tetap berbeda tiap ruangan. Untuk menghapus kolom bersama, gunakan Kelola identitas di samping Edit banyak pada halaman Digital Map.</p>
        </div>
        <button type="button" data-room-custom-fields-add class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-700 hover:bg-blue-100">+ Tambah identitas</button>
    </div>
    <div class="mt-3 space-y-2" data-room-custom-fields-list>
        @foreach ($roomCustomFields as $fieldLabel => $fieldValue)
            <div class="grid grid-cols-1 gap-2 rounded-lg border border-slate-200 bg-white p-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]" data-room-custom-field-row>
                <input type="text" maxlength="80" value="{{ $fieldLabel }}" data-room-custom-field-label placeholder="Nama identitas, misalnya Panjang (m)" class="min-w-0 rounded-md border border-slate-300 px-2.5 py-2 text-sm">
                <input type="text" maxlength="500" value="{{ $fieldValue }}" data-room-custom-field-value placeholder="Nilai" class="min-w-0 rounded-md border border-slate-300 px-2.5 py-2 text-sm">
                <button type="button" data-room-custom-field-remove class="rounded-md border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
            </div>
        @endforeach
    </div>
    <input type="hidden" name="custom_fields" data-room-custom-fields-json value="{{ $roomCustomFieldsJson }}">
</div>
