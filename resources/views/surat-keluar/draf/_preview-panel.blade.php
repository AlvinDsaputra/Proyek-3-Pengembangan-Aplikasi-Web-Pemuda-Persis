{{-- Panel pratinjau surat (reusable untuk form create/edit, detail draf, dan pemeriksaan Ketua PD). --}}
@php
    $live = $live ?? false;
    $initialHtml = $initialHtml ?? '';
@endphp

<div class="bg-white shadow-sm border border-stone-line/80 rounded-xl p-4 sm:p-5">
    <div class="flex items-center justify-between gap-2 mb-3">
        <div>
            <h3 class="text-sm font-semibold text-ink">Pratinjau Surat</h3>
            <p class="text-xs text-gray-500">
                {{ $live ? 'Diperbarui otomatis saat Anda mengetik.' : 'Tampilan surat sesuai template (mode DRAF, tanpa tanda tangan & cap).' }}
            </p>
        </div>
        @if ($live)
            <span id="preview-status" class="text-[11px] font-medium text-gray-400">Siap</span>
        @endif
    </div>

    <div id="letter-preview-container" class="transition-opacity duration-150">
        {!! $initialHtml !!}
    </div>
</div>

<script>
    (() => {
        const container = document.getElementById('letter-preview-container');
        if (!container) return;

        function hydratePdfPreview() {
            const frame = container.querySelector('[data-pdf-preview-frame]');
            const source = container.querySelector('[data-pdf-preview-base64]');
            if (!frame || !source || frame.dataset.hydrated === '1') return;

            const b64 = (source.value || source.textContent || '').trim();
            if (!b64) return;

            frame.dataset.hydrated = '1';

            try {
                const binaryStr = atob(b64);
                const bytes = new Uint8Array(binaryStr.length);
                for (let i = 0; i < binaryStr.length; i++) {
                    bytes[i] = binaryStr.charCodeAt(i);
                }

                const blob = new Blob([bytes], { type: 'application/pdf' });
                const blobUrl = URL.createObjectURL(blob);

                frame.style.opacity = '0';
                frame.addEventListener('load', () => {
                    setTimeout(() => { frame.style.opacity = '1'; }, 420);
                }, { once: true });
                setTimeout(() => { frame.style.opacity = '1'; }, 850);
                frame.src = blobUrl + '#toolbar=0&navpanes=0&view=FitH';
            } catch (e) {
                // fallback diam-diam bila browser gagal decode base64
            }
        }

        function renderPageGuides() {
            hydratePdfPreview();

            const paper = container.querySelector('[data-preview-paper]');
            if (!paper) return;

            paper.querySelectorAll('[data-page-break-guide]').forEach((el) => el.remove());

            const ratio = parseFloat(paper.getAttribute('data-page-ratio') || '1.4142');
            const width = paper.clientWidth;
            if (!width || !ratio) return;

            const pageHeight = Math.round(width * ratio);

            // Reset pergeseran penutup sebelumnya, lalu bila blok tanda tangan melewati batas halaman,
            // turunkan paragraf penutup + doa Arab + tanda tangan bersama-sama ke bawah garis batas halaman
            paper.querySelectorAll('[data-closing-pushed]').forEach((el) => {
                el.style.marginTop = el.dataset.origMarginTop || '';
                el.removeAttribute('data-closing-pushed');
            });

            const contentRoot = paper.querySelector('.relative.z-10 > div');
            if (contentRoot) {
                const children = Array.from(contentRoot.children);
                let sigIdx = -1;
                for (let i = children.length - 1; i >= 0; i--) {
                    const txt = (children[i].textContent || '');
                    if (/ketua/i.test(txt) && /sekretaris/i.test(txt)) {
                        sigIdx = i;
                        break;
                    }
                }
                if (sigIdx > 0) {
                    let startIdx = sigIdx;
                    let nonEmpty = 0;
                    for (let j = sigIdx - 1; j >= 0 && nonEmpty < 2; j--) {
                        const tag = children[j].tagName;
                        if (tag === 'TABLE' || children[j].querySelector('img')) break;
                        startIdx = j;
                        if ((children[j].textContent || '').replace(/\u00A0/g, '').trim() !== '') {
                            nonEmpty++;
                        }
                    }
                    const paperRect = paper.getBoundingClientRect();
                    const firstEl = children[startIdx];
                    const sigEl = children[sigIdx];
                    const firstTop = firstEl.getBoundingClientRect().top - paperRect.top;
                    const sigBottom = sigEl.getBoundingClientRect().bottom - paperRect.top;

                    const firstPage = Math.floor(firstTop / pageHeight);
                    const sigEndPage = Math.floor(Math.max(0, sigBottom - 16) / pageHeight);
                    if (sigEndPage > firstPage) {
                        const targetTop = (firstPage + 1) * pageHeight + 24;
                        const extra = Math.max(0, Math.ceil(targetTop - firstTop));
                        if (extra > 0) {
                            firstEl.dataset.origMarginTop = firstEl.style.marginTop || '';
                            firstEl.style.marginTop = extra + 'px';
                            firstEl.setAttribute('data-closing-pushed', '1');
                        }
                    }
                }
            }

            const totalPages = Math.max(1, Math.ceil((paper.scrollHeight - 16) / pageHeight));

            const badge = container.querySelector('[data-page-count-badge]');
            if (badge) {
                badge.textContent = totalPages + ' Halaman';
            }

            for (let p = 1; p < totalPages; p++) {
                const guide = document.createElement('div');
                guide.setAttribute('data-page-break-guide', String(p));
                guide.style.cssText = [
                    'position: absolute',
                    'left: 0',
                    'right: 0',
                    'top: ' + (p * pageHeight) + 'px',
                    'border-top: 2px dashed #9ca3af',
                    'background: rgba(243, 244, 246, 0.85)',
                    'text-align: center',
                    'pointer-events: none',
                    'z-index: 20',
                    'line-height: 1',
                ].join('; ');

                const pill = document.createElement('span');
                pill.textContent = 'Batas Halaman ' + p + ' · Lanjut ke Halaman ' + (p + 1);
                pill.style.cssText = [
                    'display: inline-block',
                    'transform: translateY(-50%)',
                    'background: #f3f4f6',
                    'border: 1px solid #d1d5db',
                    'border-radius: 9999px',
                    'padding: 2px 10px',
                    'font-family: sans-serif',
                    'font-size: 10px',
                    'font-weight: 600',
                    'color: #4b5563',
                ].join('; ');

                guide.appendChild(pill);
                paper.appendChild(guide);
            }
        }

        window.addEventListener('resize', renderPageGuides);
        requestAnimationFrame(renderPageGuides);

        @if ($live)
        const previewUrl = @json(route('surat-keluar.draf.preview-live'));
        const csrfToken  = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const form       = document.getElementById('form-surat');
        const statusEl   = document.getElementById('preview-status');
        const letterId   = @json($letterId ?? null);

        if (!form) return;

        let debounceTimer = null;
        let controller = null;

        function buildPayload() {
            const fd = new FormData(form);
            const payload = {
                letter_type_id:             fd.get('letter_type_id') || null,
                letter_template_id:         fd.get('letter_template_id') || null,
                letter_destination_code_id: fd.get('letter_destination_code_id') || null,
                letter_date:                fd.get('letter_date') || null,
                subject:                    fd.get('subject') || '',
                recipient_name:             fd.get('recipient_name') || '',
                attachment:                 fd.get('attachment') || '',
                body:                       fd.get('body') || '',
                variables_data:             {},
            };

            if (letterId) {
                payload.letter_id = letterId;
            }

            for (const [key, value] of fd.entries()) {
                const match = key.match(/^variables_data\[(.+)\]$/);
                if (match) {
                    payload.variables_data[match[1]] = value;
                }
            }

            return payload;
        }

        async function refreshPreview() {
            if (controller) controller.abort();
            controller = new AbortController();

            if (statusEl) statusEl.textContent = 'Memuat pratinjau…';
            container.classList.add('opacity-75');

            try {
                const res = await fetch(previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify(buildPayload()),
                    signal: controller.signal,
                });

                if (!res.ok) throw new Error('HTTP ' + res.status);
                const json = await res.json();
                container.innerHTML = json.html;
                requestAnimationFrame(renderPageGuides);
                if (statusEl) statusEl.textContent = 'Tersinkron';
            } catch (e) {
                if (e.name === 'AbortError') return;
                if (statusEl) statusEl.textContent = 'Gagal memuat pratinjau';
            } finally {
                container.classList.remove('opacity-75');
            }
        }

        function scheduleRefresh() {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(refreshPreview, 250);
        }

        form.addEventListener('input', scheduleRefresh);
        form.addEventListener('change', scheduleRefresh);
        document.addEventListener('template-fields-updated', scheduleRefresh);

        refreshPreview();
        @endif
    })();
</script>
