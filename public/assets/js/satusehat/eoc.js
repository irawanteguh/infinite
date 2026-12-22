(() => {
    const page = document.getElementById('eoc-page');
    if (!page) return;
    const el = id => document.getElementById('eoc-' + id);
    let busy = false;
    const modal = bootstrap.Modal.getOrCreateInstance(el('add-modal'));
    let startPicker = null;
    if (typeof flatpickr === 'function') {
        el('start').type = 'text';
        startPicker = flatpickr(el('start'), {
            enableTime: true, time_24hr: true, enableSeconds: true,
            dateFormat: 'Y-m-d H:i:S', altInput: true, altFormat: 'd/m/Y H:i',
            disableMobile: true, static: true,
            onReady: (_, __, instance) => {
                instance.calendarContainer.classList.add('app-date-calendar');
                instance.altInput.classList.add('app-date-input');
                instance.altInput.id = 'eoc-start-display';
                document.querySelector('label[for="eoc-start"]').htmlFor = 'eoc-start-display';
            }
        });
    }
    function newNumber() {
        const bytes = new Uint8Array(10);
        crypto.getRandomValues(bytes);
        return 'EOC' + Array.from(bytes, byte => byte.toString(16).padStart(2, '0')).join('').toUpperCase();
    }

    async function request(action, input) {
        return new Promise((resolve, reject) => $.ajax({
            url: page.dataset.url + '/' + action, method: 'POST', contentType: 'application/json', dataType: 'json', timeout: 110000,
            headers: {'X-CSRF-TOKEN': page.dataset.csrf}, data: JSON.stringify(input),
            beforeSend: xhr => {
                if (action === 'create') showActionLoading('Membuat episode', 'Mohon tunggu hingga proses selesai.', xhr);
                else showDataLoading('Menyiapkan EpisodeOfCare', 'Memuat data pada lingkungan terpilih.', xhr);
            }
        }).done(result => { page.dataset.csrf = result.csrfHash || page.dataset.csrf; resolve(result.data); })
            .fail(xhr => { page.dataset.csrf = xhr.responseJSON?.csrfHash || page.dataset.csrf; reject(new Error(xhr.responseJSON?.error || 'Koneksi terputus. Cari episode pasien sebelum mengirim ulang.')); }));
    }
    function context() {
        if (!el('environment').value || !el('patient').value) throw new Error('Pilih environment dan pasien terlebih dahulu.');
        return {environment_id: el('environment').value, patient_id: el('patient').value};
    }
    async function work(operation) {
        if (busy) return;
        busy = true;
        document.querySelectorAll('#eoc-page button, #eoc-environment, #eoc-add, #eoc-form button, #eoc-form input, #eoc-form select').forEach(control => control.disabled = true);
        el('save').disabled = true;
        el('message').hidden = true; el('form-message').hidden = true;
        try { await operation(); }
        catch (error) {
            const target = el('add-modal').classList.contains('show') ? el('form-message') : el('message');
            target.textContent = error.message; target.hidden = false;
        } finally {
            busy = false;
            document.querySelectorAll('#eoc-page button, #eoc-environment, #eoc-add, #eoc-form button, #eoc-form input, #eoc-form select').forEach(control => control.disabled = false);
            el('save').disabled = false;
        }
    }
    function render(resources) {
        const table = el('table');
        if ($.fn.DataTable.isDataTable(table)) $(table).DataTable().destroy();
        table.tBodies[0].replaceChildren();
        resources.filter(item => item.resourceType === 'EpisodeOfCare').forEach(episode => {
            const row = table.tBodies[0].insertRow();
            const type = (episode.type || []).flatMap(item => item.coding || []).map(item => item.display || item.code).join(', ');
            [episode.id, episode.identifier?.[0]?.value, episode.patient?.display || episode.patient?.reference, type, episode.status, episode.period?.start, episode.period?.end].forEach(value => {
                const cell = row.insertCell(); cell.className = 'text-break'; cell.textContent = value || '—';
            });
        });
        initDataTable(table, null, 10);
    }
    async function search() {
        if (!el('environment').value) return;
        const data = await request('search', {environment_id: el('environment').value});
        render(data.resources || []);
        if (data.warning) { el('message').textContent = data.warning; el('message').hidden = false; }
    }
    el('environment').onchange = () => work(async () => {
        el('patient').replaceChildren(new Option('Pilih pasien', ''));
        render([]);
        if (!el('environment').value) return;
        const data = await request('patients', {environment_id: el('environment').value});
        (data.patients || []).forEach(patient => el('patient').add(new Option(
            (patient.name?.[0]?.text || '') + ' · ' + patient.id, patient.id)));
        if ($.fn.select2 && !$(el('patient')).hasClass('select2-hidden-accessible')) {
            $(el('patient')).select2({dropdownParent: $(el('add-modal')), width: '100%', placeholder: 'Pilih pasien'});
        }
        await search();
        if (!data.patients?.length) {
            el('message').textContent = 'Master pasien aktif belum tersedia. Tambahkan pasien ke master untuk membuat episode.';
            el('message').hidden = false;
        }
    });
    el('add').onclick = () => {
        if (busy) return;
        if (!el('environment').value) {
            el('message').textContent = 'Pilih environment di toolbar terlebih dahulu.';
            el('message').hidden = false;
            el('environment').focus();
            return;
        }
        el('context').textContent = 'Environment: ' + el('environment').selectedOptions[0].textContent + '. Pilih pasien dan lengkapi episode.';
        el('form-message').hidden = true;
        if (!el('number').value) el('number').value = newNumber();
        modal.show();
    };
    el('form').onsubmit = event => {
        event.preventDefault();
        if (!el('form').reportValidity()) return;
        work(async () => {
            const start = startPicker ? startPicker.selectedDates[0] : new Date(el('start').value);
            if (!start || Number.isNaN(start.getTime())) throw new Error('Isi waktu mulai yang valid.');
            const data = await request('create', {...context(), number: el('number').value.trim(), type: el('type').value, start: start.toISOString()});
            if (data.status >= 200 && data.status < 300 && data.responseBody?.resourceType === 'EpisodeOfCare' && data.responseBody.id) {
                el('number').value = '';
                if (startPicker) startPicker.clear(); else el('start').value = '';
                el('message').textContent = 'Episode berhasil dibuat di SATUSEHAT.'; el('message').hidden = false;
                await search();
            }
            if (data.warning) { el('message').textContent = data.warning; el('message').hidden = false; }
            el('http').textContent = 'HTTP ' + data.status;
            const responseJson = JSON.stringify(data.responseBody ?? null, null, 2);
            el('json').textContent = responseJson;
            el('json-lines').textContent = responseJson.split('\n').map((line, index) => index + 1).join('\n');
            const resultModal = () => bootstrap.Modal.getOrCreateInstance(el('json-modal')).show();
            if (el('add-modal').classList.contains('show')) el('add-modal').addEventListener('hidden.bs.modal', resultModal, {once: true});
            else resultModal();
            modal.hide();
        });
    };
    render([]);
})();
