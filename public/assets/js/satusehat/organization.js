(() => {
    const page = document.getElementById('organization-page');
    if (!page) return;
    const el = key => document.getElementById('organization-' + key);
    const modal = bootstrap.Modal.getOrCreateInstance(el('modal'));
    let busy = false;
    let records = [];
    let rootId = '';
    let editingId = '';
    const contactAddressDefaults = {
        phone: '5866999',
        email: 'info.rsudpasarminggu@jakarta.go.id',
        url: 'https://rsudpasarminggu.jakarta.go.id/',
        address: 'Jl. TB Simatupang No. 1 Ragunan, Pasar Minggu Jakarta Selatan, DKI Jakarta Indonesia 12550',
        city: 'Jakarta', postal_code: '12550',
        province: '31', city_code: '3174', district: '317404', village: '3174041001'
    };
    const tableOptions = {ordering: false, paging: false, columnDefs: [{targets: -1, searchable: false}]};
    function message(key, text, error = false) {
        el(key).hidden = !text;
        el(key).textContent = text;
        el(key).className = 'alert ' + (error ? 'alert-danger' : 'alert-success');
    }
    async function request(endpoint, body) {
        try {
            const result = await $.ajax({
                url: page.dataset.url + '/' + endpoint,
                method: body ? 'POST' : 'GET',
                data: body ? JSON.stringify(body) : {environment_id: el('environment').value},
                contentType: 'application/json', dataType: 'json', timeout: 220000,
                headers: {'X-CSRF-TOKEN': page.dataset.csrf}
            });
            if (result.csrfHash) page.dataset.csrf = result.csrfHash;
            if (!result.data) throw new Error('Respons tidak valid. Muat ulang halaman dan periksa sesi login.');
            return result.data;
        } catch (error) {
            if (error.responseJSON?.csrfHash) page.dataset.csrf = error.responseJSON.csrfHash;
            const failure = new Error(error.responseJSON?.error || error.message || 'Hasil belum pasti. Lakukan Sync sebelum mengulangi penambahan.');
            failure.exchange = error.responseJSON?.exchange;
            throw failure;
        }
    }
    async function refresh() {
        const table = el('table');
        if ($.fn.DataTable.isDataTable(table)) $(table).DataTable().destroy();
        table.tBodies[0].replaceChildren();
        records = [];
        rootId = '';
        if (el('environment').value) {
            const data = await request('data');
            records = data.records;
            rootId = data.rootId;
            const byId = new Map(records.map(record => [record.id, record]));
            const children = new Map();
            const parentId = record => (record.partOf?.reference || '').split('/').pop();
            for (const record of records) {
                const parent = parentId(record);
                if (!children.has(parent)) children.set(parent, []);
                children.get(parent).push(record);
            }
            const visited = new Set();
            const walk = (record, depth, path) => {
                if (visited.has(record.id)) return;
                visited.add(record.id);
                const row = table.tBodies[0].insertRow();
                const name = row.insertCell();
                const heading = document.createElement('div'); heading.className = 'd-flex align-items-center gap-2 fw-semibold';
                heading.style.paddingInlineStart = Math.min(depth, 10) * 20 + 'px';
                const icon = document.createElement('i'); icon.className = 'bi ' + (children.has(record.id) ? 'bi-diagram-3 text-primary' : 'bi-building text-muted'); icon.setAttribute('aria-hidden', 'true');
                const label = document.createElement('span'); label.textContent = record.name || record.id;
                heading.append(icon, label); name.append(heading);
                const lineage = document.createElement('div'); lineage.className = 'text-muted fs-9 mt-1'; lineage.textContent = path.join(' / '); name.append(lineage);
                const codes = (record.identifier || []).map(item => item.value).filter(Boolean).join(', ');
                const types = (record.type || []).flatMap(item => (item.coding || []).map(coding => coding.display || coding.code)).join(', ');
                for (const value of [record.id, codes, types, byId.get(parentId(record))?.name || parentId(record)]) {
                    const cell = row.insertCell(); cell.className = 'text-break'; cell.textContent = value || '—';
                }
                const status = document.createElement('span'); status.className = 'badge ' + (record.active === false ? 'badge-light-danger' : 'badge-light-success'); status.textContent = record.active === false ? 'Nonaktif' : record.active === true ? 'Aktif' : 'Tidak diketahui'; row.insertCell().append(status);
                const cell = row.insertCell(); cell.className = 'text-end';
                const group = document.createElement('div'); group.className = 'btn-group';
                const toggle = document.createElement('button'); toggle.type = 'button'; toggle.className = 'btn btn-sm btn-light-primary dropdown-toggle'; toggle.dataset.bsToggle = 'dropdown'; toggle.setAttribute('aria-expanded', 'false'); toggle.textContent = 'Actions';
                const menu = document.createElement('ul'); menu.className = 'dropdown-menu dropdown-menu-end';
                const item = document.createElement('li'); const update = document.createElement('button'); update.type = 'button'; update.className = 'dropdown-item'; update.textContent = 'Update'; update.disabled = record.id === rootId; update.onclick = () => openForm(record);
                item.append(update); menu.append(item); group.append(toggle, menu); cell.append(group);
                for (const child of children.get(record.id) || []) walk(child, depth + 1, [...path, record.name || record.id]);
            };
            for (const record of records) if (parentId(record) === rootId || !byId.has(parentId(record))) walk(record, 0, ['Organisasi induk · ' + rootId]);
            for (const record of records) if (!visited.has(record.id)) walk(record, 0, ['Relasi induk perlu diperiksa']);
        }
        initDataTable(table, '#organization-search', 10, tableOptions);
    }
    async function work(action, form = false) {
        if (busy) return;
        if (!el('environment').value) {
            message('message', 'Pilih environment terlebih dahulu.', true);
            return;
        }
        busy = true;
        page.setAttribute('aria-busy', 'true');
        const controls = [...page.querySelectorAll('button, input, select'), el('sync'), el('refresh'), el('new'), el('environment')].filter(Boolean);
        controls.forEach(node => node.disabled = true);
        if (action === refresh) showDataLoading('Memuat Organization', 'Menyiapkan daftar Organization SATUSEHAT.');
        else showActionLoading('Memproses Organization', 'Mohon tunggu hingga proses selesai.');
        message(form ? 'form-message' : 'message', '');
        try {
            await action();
        } catch (error) {
            message(form ? 'form-message' : 'message', error.message, true);
        } finally {
            busy = false;
            controls.forEach(node => node.disabled = false);
            page.removeAttribute('aria-busy');
        }
    }
    el('modal').addEventListener('hide.bs.modal', event => { if (busy) event.preventDefault(); });
    if (!$(el('environment')).hasClass('select2-hidden-accessible')) {
        $(el('environment')).select2({width: '100%', placeholder: 'Pilih environment', minimumResultsForSearch: Infinity});
    }
    $(el('part-of')).select2({width: '100%', dropdownParent: $(el('modal')), placeholder: 'Pilih induk Organization'});
    $(el('type')).select2({width: '100%', dropdownParent: $(el('modal')), placeholder: 'Pilih jenis'});
    $(el('environment')).on('change', () => {
        if (!el('environment').value) { refresh(); return; }
        work(refresh);
    });
    el('refresh').onclick = () => work(refresh);
    el('sync').onclick = () => work(async () => {
        const result = await request('sync', {environment_id: el('environment').value});
        await refresh();
        message('message', result.count + ' Organization berhasil disinkronkan.');
    });
    function openForm(record = null) {
        if (busy) return;
        if (!el('environment').value) { message('message', 'Pilih environment terlebih dahulu.', true); return; }
        editingId = record?.id || '';
        el('form').reset();
        el('title').textContent = record ? 'Update Organization' : 'Tambah Organization';
        el('form-environment').textContent = 'Environment: ' + el('environment').selectedOptions[0].textContent;
        el('part-of').replaceChildren(new Option('Pilih induk Organization', ''));
        const excluded = new Set(editingId ? [editingId] : []);
        let changed = true;
        while (changed) {
            changed = false;
            for (const item of records) if (excluded.has((item.partOf?.reference || '').split('/').pop()) && !excluded.has(item.id)) { excluded.add(item.id); changed = true; }
        }
        if (rootId) el('part-of').add(new Option('Organisasi induk · ' + rootId, rootId));
        for (const item of records) {
            if (item.id === rootId || excluded.has(item.id)) continue;
            el('part-of').add(new Option((item.name || item.id) + ' · ' + item.id, item.id));
        }
        if (record) {
            el('name').value = record.name || '';
            el('code').value = (record.identifier || []).find(item => item.system === 'http://sys-ids.kemkes.go.id/organization/' + rootId)?.value || '';
            const type = (record.type || []).flatMap(item => item.coding || [])[0];
            if (type?.code && !Array.from(el('type').options).some(option => option.value === type.code)) el('type').add(new Option(type.display || type.code, type.code));
            $(el('type')).val(type?.code || '').trigger('change.select2');
            el('active').value = record.active === false ? 'false' : 'true';
            for (const key of ['phone', 'email', 'url']) el(key).value = (record.telecom || []).find(item => item.system === key && item.use === 'work')?.value || '';
            const address = (record.address || []).find(item => item.use === 'work') || record.address?.[0] || {};
            el('address').value = (address.line || []).join(' '); el('city').value = address.city || ''; el('postal_code').value = address.postalCode || '';
            const admin = (address.extension || []).find(item => item.url === 'https://fhir.kemkes.go.id/r4/StructureDefinition/administrativeCode')?.extension || [];
            for (const key of ['province', 'city_code', 'district', 'village']) el(key).value = admin.find(item => item.url === (key === 'city_code' ? 'city' : key))?.valueCode || '';
        } else $(el('type')).val('').trigger('change.select2');
        $(el('part-of')).val(record?.partOf?.reference?.split('/').pop() || rootId).trigger('change.select2');
        for (const [key, value] of Object.entries(contactAddressDefaults)) {
            if (!el(key).value.trim()) el(key).value = value;
        }
        message('form-message', ''); modal.show();
    }
    el('new').onclick = () => openForm();
    el('form').onsubmit = async event => {
        event.preventDefault();
        if (busy || !el('form').reportValidity()) return;
        const body = Object.fromEntries(new FormData(el('form')));
        body.environment_id = el('environment').value;
        body.active = body.active === 'true';
        if (editingId) body.id = editingId;
        let saved = false;
        let exchange = null;
        let errorMessage = '';
        await work(async () => {
            try {
                const result = await request(editingId ? 'update' : 'create', body);
                exchange = result.exchange;
                saved = true;
            } catch (error) {
                exchange = error.exchange;
                errorMessage = error.message;
                throw error;
            }
        }, true);
        if (saved) {
            await work(async () => {
                await refresh();
                message('message', editingId ? 'Organization berhasil diperbarui dan disimpan.' : 'Organization berhasil ditambahkan dan disimpan.');
            });
        }
        if (exchange) {
            for (const key of ['request', 'response']) {
                const json = JSON.stringify(exchange[key + 'Body'] ?? null, null, 2);
                el(key + '-json').textContent = json;
                el(key + '-lines').textContent = json.split('\n').map((_, index) => index + 1).join('\n');
            }
            el('response-http').textContent = exchange.method + ' /' + exchange.path + ' · ' + (exchange.status ? 'HTTP ' + exchange.status : 'Respons belum diterima');
            message('response-message', errorMessage, true);
            bootstrap.Tab.getOrCreateInstance(el(errorMessage ? 'response-tab' : 'request-tab')).show();
            const responseModal = bootstrap.Modal.getOrCreateInstance(el('response-modal'));
            if (!saved) el('response-modal').addEventListener('hidden.bs.modal', () => modal.show(), {once: true});
            el('modal').addEventListener('hidden.bs.modal', () => responseModal.show(), {once: true});
            modal.hide();
        } else if (saved) modal.hide();
    };
    initDataTable(el('table'), '#organization-search', 10, tableOptions);
})();
