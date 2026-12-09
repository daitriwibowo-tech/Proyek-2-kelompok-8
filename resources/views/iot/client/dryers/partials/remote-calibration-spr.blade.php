@php
    $idPrefix = $idPrefix ?? 'default';
    $devices = $devices ?? null;
    $required = $required ?? true;
    $stepNumber = $stepNumber ?? null;
    $title = $title ?? 'Kalibrasi Jarak Jauh';
    $gridClass = $gridClass ?? 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5';
@endphp

@pushOnce('styles')
    <style>
        @keyframes sprActiveScan {
            0% {
                transform: translateX(-100%);
            }
            100% {
                transform: translateX(250%);
            }
        }

        @keyframes sprPulseBorder {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(28, 107, 152, 0.28), 0 8px 20px -6px rgba(28, 107, 152, 0.2);
            }
            50% {
                box-shadow: 0 0 0 5px rgba(28, 107, 152, 0.08), 0 12px 24px -6px rgba(28, 107, 152, 0.28);
            }
        }

        .spr-card-active {
            animation: sprPulseBorder 2s ease-in-out infinite;
        }

        .spr-scan-bar {
            animation: sprActiveScan 1.8s ease-in-out infinite;
        }
    </style>
@endPushOnce

<div class="space-y-4" data-spr-calibration-prefix="{{ $idPrefix }}">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-gray-100">
        <div class="flex items-center gap-2">
            @if(!is_null($stepNumber))
                <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center font-bold text-xs">{{ $stepNumber }}</span>
            @else
                <span class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center">
                    <span class="material-symbols-outlined text-[16px]">sensors</span>
                </span>
            @endif
            <h3 class="font-bold text-gray-900 text-sm sm:text-base">{{ $title }}</h3>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span id="{{ $idPrefix }}_sprDeviceCountBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[11px] font-semibold bg-gray-100 text-gray-600">
                <span class="material-symbols-outlined text-[14px] text-gray-500">sensors</span>
                Default: 4 SPR
            </span>
            <span id="{{ $idPrefix }}_selectedSprStatusBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[11px] font-semibold bg-gray-50 text-gray-500 border border-gray-200 transition-all">
                <span class="w-2 h-2 rounded-full bg-gray-300"></span>
                Belum ada SPR dipilih
            </span>
        </div>
    </div>

    <p class="text-xs text-gray-500">
        Klik kartu <strong class="text-gray-700">SPR</strong> untuk memilih sensor, lalu isi nilai <strong class="text-gray-700">Kadar Air Bawah</strong> dan <strong class="text-gray-700">Kadar Air Atas</strong> pada sensor tersebut. Jumlah SPR otomatis menyesuaikan perangkat IoT terpasang pada Bed Dryer (default 4 SPR).
    </p>

    <input type="hidden" name="selected_spr" id="{{ $idPrefix }}_selectedSprInput" value="">

    <div id="{{ $idPrefix }}_sprCalibrationGrid"
         class="{{ $gridClass }}"
         data-initial-devices='@json($devices)'
         data-default-required="{{ $required ? '1' : '0' }}">
        <!-- Rendered dynamically by SprRemoteCalibration JS -->
    </div>
</div>

@pushOnce('scripts')
<script>
    (function () {
        if (window.SprRemoteCalibration) return;

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        const instances = {};

        function init(idPrefix, options = {}) {
            const grid = document.getElementById(`${idPrefix}_sprCalibrationGrid`);
            const countBadge = document.getElementById(`${idPrefix}_sprDeviceCountBadge`);
            const statusBadge = document.getElementById(`${idPrefix}_selectedSprStatusBadge`);
            const selectedInput = document.getElementById(`${idPrefix}_selectedSprInput`);

            if (!grid || !countBadge || !statusBadge || !selectedInput) {
                return null;
            }

            if (instances[idPrefix]) {
                if (typeof options.onChange === 'function') {
                    instances[idPrefix].setOnChange(options.onChange);
                }
                if (options.devices !== undefined) {
                    instances[idPrefix].render(options.devices);
                }
                return instances[idPrefix];
            }

            let selectedSprIndex = null;
            let isRequired = options.required !== undefined
                ? Boolean(options.required)
                : grid.dataset.defaultRequired !== '0';
            let onChangeCallback = typeof options.onChange === 'function' ? options.onChange : null;

            function updateSelectedSprUI() {
                const cards = grid.querySelectorAll('.spr-card');

                cards.forEach(card => {
                    const idx = parseInt(card.dataset.sprIndex, 10);
                    const isSelected = selectedSprIndex === idx;
                    const scanBarWrapper = card.querySelector('.spr-scan-bar-wrapper');
                    const iconBox = card.querySelector('.spr-icon-box');
                    const iconPing = card.querySelector('.spr-icon-ping');
                    const statusChip = card.querySelector('.spr-card-status-chip');
                    const titleEl = card.querySelector('.spr-card-title');

                    if (isSelected) {
                        card.classList.remove('border-gray-200', 'bg-gray-50/60', 'hover:border-primary/40');
                        card.classList.add('border-primary', 'bg-primary/[0.04]', 'ring-2', 'ring-primary/20', '-translate-y-0.5', 'spr-card-active');
                        if (scanBarWrapper) scanBarWrapper.classList.remove('hidden');
                        if (iconBox) {
                            iconBox.classList.remove('bg-gray-100', 'text-gray-500');
                            iconBox.classList.add('bg-primary', 'text-white', 'shadow-sm');
                        }
                        if (iconPing) iconPing.classList.remove('hidden');
                        if (titleEl) {
                            titleEl.classList.remove('text-gray-800');
                            titleEl.classList.add('text-primary');
                        }
                        if (statusChip) {
                            statusChip.innerHTML = `
                                <span class="relative flex h-2 w-2">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                </span>
                                <span>Sedang Dipilih</span>
                            `;
                            statusChip.className = 'spr-card-status-chip inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-primary/10 text-primary border border-primary/20 transition-all shrink-0';
                        }
                    } else {
                        card.classList.add('border-gray-200', 'bg-gray-50/60', 'hover:border-primary/40');
                        card.classList.remove('border-primary', 'bg-primary/[0.04]', 'ring-2', 'ring-primary/20', '-translate-y-0.5', 'spr-card-active');
                        if (scanBarWrapper) scanBarWrapper.classList.add('hidden');
                        if (iconBox) {
                            iconBox.classList.add('bg-gray-100', 'text-gray-500');
                            iconBox.classList.remove('bg-primary', 'text-white', 'shadow-sm');
                        }
                        if (iconPing) iconPing.classList.add('hidden');
                        if (titleEl) {
                            titleEl.classList.add('text-gray-800');
                            titleEl.classList.remove('text-primary');
                        }
                        if (statusChip) {
                            statusChip.innerHTML = `<span class="w-2 h-2 rounded-full border border-gray-300 bg-white"></span><span>Pilih</span>`;
                            statusChip.className = 'spr-card-status-chip inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white text-gray-500 border border-gray-200 transition-all shrink-0';
                        }
                    }
                });

                if (selectedSprIndex !== null) {
                    selectedInput.value = String(selectedSprIndex);
                    statusBadge.innerHTML = `
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span>Sedang di SPR ${selectedSprIndex}</span>
                    `;
                    statusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[11px] font-bold bg-primary/10 text-primary border border-primary/25 transition-all';
                } else {
                    selectedInput.value = '';
                    statusBadge.innerHTML = `
                        <span class="w-2 h-2 rounded-full bg-gray-300"></span>
                        <span>Belum ada SPR dipilih</span>
                    `;
                    statusBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[11px] font-semibold bg-gray-50 text-gray-500 border border-gray-200 transition-all';
                }
            }

            function render(devices = null) {
                selectedSprIndex = null;
                selectedInput.value = '';

                let sprItems = [];
                let isDefaultMode = false;

                if (!Array.isArray(devices) || devices.length === 0) {
                    isDefaultMode = true;
                    sprItems = [1, 2, 3, 4].map(num => ({
                        sprNumber: num,
                        iot_partner_id: '',
                        subtitle: 'Default Sensor'
                    }));
                } else {
                    const sprOnly = devices.filter(dev => {
                        const typeName = String(dev.iot_type || dev.iot_type_name || '').toLowerCase();
                        return dev.is_spr === true
                            || Number(dev.iot_type_id) === 1
                            || Number(dev.iot_type_id) === 4
                            || ['spr', 'sensor all-in-one', 'spr & spha', 'tombak'].includes(typeName);
                    });

                    const sourceDevices = sprOnly.length > 0 ? sprOnly : devices;
                    sprItems = sourceDevices.map((dev, idx) => ({
                        sprNumber: idx + 1,
                        iot_partner_id: dev.iot_partner_id ?? '',
                        subtitle: dev.device_name || `Perangkat IoT ${idx + 1}`
                    }));
                }

                countBadge.innerHTML = isDefaultMode
                    ? `<span class="material-symbols-outlined text-[14px] text-gray-500">sensors</span> Default: 4 SPR`
                    : `<span class="material-symbols-outlined text-[14px] text-primary">sensors</span> ${sprItems.length} SPR Terpasang`;
                countBadge.className = isDefaultMode
                    ? 'inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[11px] font-semibold bg-gray-100 text-gray-600'
                    : 'inline-flex items-center gap-1.5 px-3 py-1 rounded-xl text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';

                const requiredAttr = isRequired ? 'required' : '';

                grid.innerHTML = sprItems.map(item => `
                    <div class="spr-card relative overflow-hidden rounded-2xl border border-gray-200 bg-gray-50/60 hover:border-primary/40 p-4 space-y-3 cursor-pointer transition-all duration-300"
                         data-spr-index="${item.sprNumber}">
                        <div class="spr-scan-bar-wrapper hidden absolute top-0 left-0 right-0 h-1 bg-primary/15 overflow-hidden">
                            <div class="spr-scan-bar h-full w-2/5 bg-gradient-to-r from-primary/20 via-primary to-emerald-400 rounded-full"></div>
                        </div>

                        <input type="hidden" name="kalibrasi_jarak_jauh[iot_partner_id][]" value="${escapeHtml(item.iot_partner_id)}">

                        <div class="spr-card-header flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="relative shrink-0">
                                    <span class="spr-icon-ping hidden absolute inset-0 rounded-xl bg-primary/30 animate-ping"></span>
                                    <div class="spr-icon-box relative w-8 h-8 rounded-xl bg-gray-100 text-gray-500 flex items-center justify-center transition-all">
                                        <span class="material-symbols-outlined text-[18px]">sensors</span>
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <h4 class="spr-card-title text-xs font-extrabold text-gray-800 tracking-tight">SPR ${item.sprNumber}</h4>
                                    <p class="text-[10px] text-gray-400 truncate" title="${escapeHtml(item.subtitle)}">${escapeHtml(item.subtitle)}</p>
                                </div>
                            </div>
                            <span class="spr-card-status-chip inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-white text-gray-500 border border-gray-200 transition-all shrink-0">
                                <span class="w-2 h-2 rounded-full border border-gray-300 bg-white"></span>
                                <span>Pilih</span>
                            </span>
                        </div>

                        <div class="space-y-2.5 pt-1 border-t border-gray-200/60">
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">
                                    Kadar Air Bawah <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="number" step="0.1" min="0" max="100"
                                           name="kalibrasi_jarak_jauh[lower][]"
                                           class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-white transition-all"
                                           placeholder="0.0" ${requiredAttr}>
                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-gray-600 mb-1">
                                    Kadar Air Atas <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <input type="number" step="0.1" min="0" max="100"
                                           name="kalibrasi_jarak_jauh[upper][]"
                                           class="calibration-input w-full py-2 px-3 pr-8 rounded-xl border border-gray-200 focus:border-primary focus:ring-primary text-xs font-bold text-gray-800 bg-white transition-all"
                                           placeholder="0.0" ${requiredAttr}>
                                    <span class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[10px] font-bold text-gray-400">%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');

                grid.querySelectorAll('.spr-card').forEach(card => {
                    const idx = parseInt(card.dataset.sprIndex, 10);

                    card.addEventListener('click', (e) => {
                        const clickedInput = e.target.closest('input');
                        if (clickedInput) {
                            selectedSprIndex = idx;
                        } else if (e.target.closest('.spr-card-status-chip') && selectedSprIndex === idx) {
                            selectedSprIndex = null;
                        } else {
                            selectedSprIndex = idx;
                        }
                        updateSelectedSprUI();
                    });

                    card.querySelectorAll('.calibration-input').forEach(inp => {
                        inp.addEventListener('focus', () => {
                            if (selectedSprIndex !== idx) {
                                selectedSprIndex = idx;
                                updateSelectedSprUI();
                            }
                        });
                        inp.addEventListener('input', () => {
                            if (onChangeCallback) onChangeCallback();
                        });
                    });
                });

                updateSelectedSprUI();
                if (onChangeCallback) onChangeCallback();
            }

            function setRequired(flag) {
                isRequired = Boolean(flag);
                grid.querySelectorAll('.calibration-input').forEach(inp => {
                    inp.required = isRequired;
                });
            }

            function isValid() {
                const inputs = Array.from(grid.querySelectorAll('.calibration-input'));
                return inputs.length > 0 && inputs.every(inp => {
                    if (inp.value === '' || inp.value === null) return false;
                    const val = parseFloat(inp.value);
                    return !Number.isNaN(val) && val >= 0 && val <= 100;
                });
            }

            let initialDevices = options.devices;
            if (initialDevices === undefined) {
                try {
                    initialDevices = JSON.parse(grid.dataset.initialDevices || 'null');
                } catch (err) {
                    initialDevices = null;
                }
            }

            const api = {
                render,
                setRequired,
                isValid,
                setOnChange(cb) {
                    onChangeCallback = typeof cb === 'function' ? cb : null;
                },
                getSelectedIndex() {
                    return selectedSprIndex;
                }
            };

            instances[idPrefix] = api;
            render(initialDevices);
            return api;
        }

        window.SprRemoteCalibration = {
            instances,
            init
        };

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-spr-calibration-prefix]').forEach(el => {
                const prefix = el.dataset.sprCalibrationPrefix;
                if (prefix && !instances[prefix]) {
                    init(prefix);
                }
            });
        });
    })();
</script>
@endPushOnce
