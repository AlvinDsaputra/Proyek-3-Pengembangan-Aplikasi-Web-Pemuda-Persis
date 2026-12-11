{{-- Dipakai oleh create & edit. Butuh: $initialTemplateId, $initialValues --}}
<script>
    (() => {
        const apiUrl    = @json(route('surat-keluar.api.templates.by-type', ['letter_type' => '__ID__']));
        const errors    = @json($errors->getMessages());
        const values    = @json((object) ($initialValues ?? []));

        const typeSel     = document.getElementById('letter_type_id');
        const tplSel      = document.getElementById('letter_template_id');
        const section     = document.getElementById('variables-section');
        const fieldsBox   = document.getElementById('variables-fields');
        const bodySection = document.getElementById('body-section');
        const bodyEl      = document.getElementById('body');
        const subjectEl   = document.getElementById('subject');

        const inputClass = 'w-full rounded-lg border-stone-line text-sm text-ink shadow-sm focus:border-pine focus:ring-pine';
        let templates = {};

        function setBodyVisible(visible) {
            bodySection.classList.toggle('hidden', !visible);
            bodyEl.required = visible;
        }

        function clearFields() {
            section.classList.add('hidden');
            fieldsBox.replaceChildren();
        }

        async function loadTemplates(typeId, selectId = null) {
            tplSel.replaceChildren(new Option('-- Pilih Template (opsional) --', ''));
            templates = {};
            clearFields();
            setBodyVisible(!selectId);
            if (!typeId) return;

            try {
                let url = apiUrl.replace('__ID__', encodeURIComponent(typeId));
                if (selectId) url += '?current=' + encodeURIComponent(selectId);

                const res = await fetch(url, {
                    headers: { Accept: 'application/json' },
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const json = await res.json();

                json.templates.forEach(t => {
                    templates[t.id] = t;
                    tplSel.add(new Option(t.is_general ? t.name + ' (Template Umum)' : t.name, t.id));
                });
            } catch (e) {
                console.error('Gagal memuat template', e);
                setBodyVisible(true);
                return;
            }

            if (selectId && templates[selectId]) {
                tplSel.value = String(selectId);
                renderTemplate(false);
            } else {
                setBodyVisible(true);
            }
        }

        function renderTemplate(prefillSubject = true) {
            clearFields();
            const tpl = templates[tplSel.value];
            setBodyVisible(!tpl);
            if (!tpl) return;

            if (prefillSubject && tpl.default_subject && !subjectEl.value) {
                subjectEl.value = tpl.default_subject;
            }
            if (!tpl.fields.length) return;

            tpl.fields.forEach(field => fieldsBox.appendChild(buildField(field)));
            section.classList.remove('hidden');
        }

        function buildField(field) {
            const id      = 'var_' + field.key;
            const wrapper = document.createElement('div');
            if (field.input_type === 'textarea') wrapper.className = 'md:col-span-2';

            const label = document.createElement('label');
            label.htmlFor   = id;
            label.className = 'block text-xs font-medium text-gray-600 mb-1';
            label.textContent = field.label;
            if (field.is_required) {
                const star = document.createElement('span');
                star.className   = 'text-red-600';
                star.textContent = ' *';
                label.appendChild(star);
            }

            let input;
            if (field.input_type === 'textarea') {
                input = document.createElement('textarea');
                // Isian panjang (mis. isi surat) diberi ruang lebih lega
                input.rows = field.max_length > 500 ? 12 : 3;
            } else {
                input = document.createElement('input');
                input.type = field.input_type === 'date' ? 'date' : 'text';
            }
            input.id        = id;
            input.name      = 'variables_data[' + field.key + ']';
            input.className = inputClass;
            input.required  = field.is_required;
            input.value     = values[field.key] ?? '';
            if (field.placeholder) input.placeholder = field.placeholder;
            if (field.max_length)  input.maxLength   = field.max_length;
            // Simpan isian agar tidak hilang saat berpindah template
            input.addEventListener('input', () => { values[field.key] = input.value; });

            wrapper.append(label, input);

            if (field.max_length && field.input_type !== 'date') {
                const counter = document.createElement('p');
                counter.className = 'mt-0.5 text-right text-[11px] text-gray-400';
                const update = () => { counter.textContent = input.value.length + '/' + field.max_length; };
                input.addEventListener('input', update);
                update();
                wrapper.appendChild(counter);
            }

            (errors['variables_data.' + field.key] || []).forEach(message => {
                const p = document.createElement('p');
                p.className   = 'mt-1 text-xs text-red-600';
                p.textContent = message;
                wrapper.appendChild(p);
            });

            return wrapper;
        }

        typeSel.addEventListener('change', () => loadTemplates(typeSel.value));
        tplSel.addEventListener('change', () => renderTemplate());

        if (typeSel.value) loadTemplates(typeSel.value, @json($initialTemplateId ?? null));
    })();
</script>
