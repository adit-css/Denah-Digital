<script>
(function () {
    function makeCustomFieldRow(label = '', value = '') {
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 gap-2 rounded-lg border border-slate-200 bg-white p-2 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]';
        row.dataset.roomCustomFieldRow = '1';
        const key = document.createElement('input');
        key.type = 'text'; key.maxLength = 80; key.value = label;
        key.placeholder = 'Nama identitas, misalnya Panjang (m)';
        key.className = 'min-w-0 rounded-md border border-slate-300 px-2.5 py-2 text-sm';
        key.dataset.roomCustomFieldLabel = '1';
        const val = document.createElement('input');
        val.type = 'text'; val.maxLength = 500; val.value = value;
        val.placeholder = 'Nilai';
        val.className = 'min-w-0 rounded-md border border-slate-300 px-2.5 py-2 text-sm';
        val.dataset.roomCustomFieldValue = '1';
        const remove = document.createElement('button');
        remove.type = 'button'; remove.textContent = 'Hapus';
        remove.className = 'rounded-md border border-red-200 px-3 py-2 text-xs font-semibold text-red-600 hover:bg-red-50';
        remove.dataset.roomCustomFieldRemove = '1';
        row.append(key, val, remove);
        return row;
    }

    window.initRoomCustomFieldsWidget = function (widget) {
        if (!widget || widget.dataset.customFieldsReady === '1') return;
        widget.dataset.customFieldsReady = '1';
        const list = widget.querySelector('[data-room-custom-fields-list]');
        const add = widget.querySelector('[data-room-custom-fields-add]');
        const json = widget.querySelector('[data-room-custom-fields-json]');
        if (!list || !json) return;
        if (!list.children.length && json.value) {
            try {
                const initial = JSON.parse(json.value);
                if (initial && typeof initial === 'object' && !Array.isArray(initial)) {
                    Object.entries(initial).forEach(([key, value]) => list.append(makeCustomFieldRow(key, String(value ?? ''))));
                }
            } catch (_) {}
        }
        if (add) add.addEventListener('click', () => {
            const row = makeCustomFieldRow(); list.append(row);
            row.querySelector('[data-room-custom-field-label]')?.focus();
        });
        list.addEventListener('click', event => {
            const button = event.target.closest('[data-room-custom-field-remove]');
            if (!button) return;
            button.closest('[data-room-custom-field-row]')?.remove();
            sync();
        });
        list.addEventListener('input', sync);
        function sync() {
            const fields = {};
            list.querySelectorAll('[data-room-custom-field-row]').forEach(row => {
                const key = String(row.querySelector('[data-room-custom-field-label]')?.value || '').trim();
                const value = String(row.querySelector('[data-room-custom-field-value]')?.value || '').trim();
                if (key) fields[key.slice(0, 80)] = value.slice(0, 500);
            });
            json.value = JSON.stringify(fields);
        }
        widget.getRoomCustomFields = () => {
            sync();
            return JSON.parse(json.value || '{}');
        };
        sync();
        const form = widget.closest('form');
        form?.addEventListener('submit', sync);
    };

    window.createRoomCustomFieldsWidget = function (initialFields = {}, extraDataset = null) {
        const widget = document.createElement('div');
        widget.className = 'room-custom-fields-editor min-w-64 rounded-lg border border-slate-200 bg-slate-50 p-2';
        widget.dataset.roomCustomFieldsEditor = '1';
        if (extraDataset && typeof extraDataset === 'object') Object.assign(widget.dataset, extraDataset);
        const heading = document.createElement('div');
        heading.className = 'mb-2 flex items-center justify-between gap-2';
        const title = document.createElement('strong'); title.className = 'text-[11px] text-slate-700'; title.textContent = 'Identitas tambahan';
        const add = document.createElement('button'); add.type = 'button'; add.dataset.roomCustomFieldsAdd = '1';
        add.className = 'rounded-md bg-blue-50 px-2 py-1 text-[10px] font-semibold text-blue-700'; add.textContent = '+ Tambah';
        heading.append(title, add);
        const list = document.createElement('div'); list.className = 'space-y-1.5'; list.dataset.roomCustomFieldsList = '1';
        const json = document.createElement('input'); json.type = 'hidden'; json.dataset.roomCustomFieldsJson = '1'; json.value = JSON.stringify(initialFields || {});
        widget.append(heading, list, json);
        const fields = initialFields && typeof initialFields === 'object' && !Array.isArray(initialFields) ? initialFields : {};
        Object.entries(fields).forEach(([key, value]) => list.append(makeCustomFieldRow(key, String(value ?? ''))));
        window.initRoomCustomFieldsWidget(widget);
        return widget;
    };

    window.setRoomCustomFieldsWidget = function (widget, fields = {}) {
        if (!widget) return;
        window.initRoomCustomFieldsWidget(widget);
        const list = widget.querySelector('[data-room-custom-fields-list]');
        const json = widget.querySelector('[data-room-custom-fields-json]');
        if (!list || !json) return;
        list.replaceChildren();
        const safeFields = fields && typeof fields === 'object' && !Array.isArray(fields) ? fields : {};
        Object.entries(safeFields).forEach(([key, value]) => list.append(makeCustomFieldRow(key, String(value ?? ''))));
        json.value = JSON.stringify(safeFields);
    };

    window.serializeRoomCustomFieldsWidget = function (widget) {
        if (!widget) return '{}';
        const root = widget.matches?.('[data-room-custom-fields-editor]') ? widget : widget.querySelector?.('[data-room-custom-fields-editor]');
        if (!root) return '{}';
        window.initRoomCustomFieldsWidget(root);
        try { return JSON.stringify(root.getRoomCustomFields ? root.getRoomCustomFields() : {}); }
        catch (_) { return '{}'; }
    };

    document.querySelectorAll('[data-room-custom-fields-editor]').forEach(window.initRoomCustomFieldsWidget);
})();
</script>
