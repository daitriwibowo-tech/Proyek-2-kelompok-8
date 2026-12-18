@extends('iot.client.layouts.app')

@section('title', 'Detail Perangkat Sensor')
@section('header', 'Detail Perangkat Sensor')

@push('styles')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
@endpush

@section('content')
    <div class="space-y-6">
        <!-- Back Button and Header Info -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <a href="{{ route('iot.client.dryers.show', $dryer->id) }}"
                        class="inline-flex items-center text-xs sm:text-sm font-semibold text-primary hover:text-primary-dark transition-colors gap-1.5 mb-2">
                        <span class="material-symbols-outlined text-base">arrow_back</span>
                        Kembali ke Monitoring Pengeringan
                    </a>
                    <div class="mt-1 space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="material-symbols-outlined text-primary text-2xl">developer_board</span>
                            <h2 class="text-xl font-bold text-gray-900 tracking-tight" id="device_name">{{ $deviceName }}</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500">
                            <span class="inline-flex items-center gap-1 bg-gray-100 text-gray-700 px-2.5 py-1 rounded-lg font-medium">
                                <span class="material-symbols-outlined text-xs text-gray-500">sell</span>
                                Tipe IoT: <strong id="iot_type_name" class="ml-1 text-gray-900">{{ $iotTypeName }}</strong>
                            </span>
                            <span class="inline-flex items-center gap-1 text-gray-500" id="drying_period">
                                <span class="material-symbols-outlined text-xs">calendar_today</span>
                                Periode Pengeringan: Memuat...
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards - Latest Data -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" id="statistics_cards">
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 text-center col-span-full">
                <div class="inline-block animate-spin rounded-full h-7 w-7 border-b-2 border-primary mb-2"></div>
                <p class="text-xs text-gray-500 font-medium">Memuat data sensor terbaru...</p>
            </div>
        </div>

        <!-- Chart Section with Metric View Tabs -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 lg:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-gray-100 pb-4">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-base">show_chart</span>
                    </div>
                    <h3 class="font-bold text-gray-800 text-sm sm:text-base" id="chart_title_text">Grafik Pemantauan Sensor</h3>
                </div>
                <div class="flex flex-wrap gap-1.5 bg-gray-50 p-1 rounded-xl border border-gray-200/60" id="chart_toggle_buttons">
                    <!-- Dynamic toggle buttons rendered by JS based on device type -->
                </div>
            </div>
            <div class="relative w-full h-72 sm:h-80">
                <canvas id="sensorChart"></canvas>
            </div>
        </div>

        <!-- Data Table with Pagination -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 bg-gradient-to-r from-gray-50/50 to-white">
                <h3 class="font-bold text-gray-900 text-sm sm:text-base flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">table_chart</span>
                    Riwayat Sensor Per 5 Detik
                </h3>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-gray-400 font-mono" id="last_update_time">Update Terakhir: --</span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50/80 border-b border-gray-100 text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                        <tr id="table_headers">
                            <th class="px-4 py-3.5">Waktu (Tanggal & Jam)</th>
                            <th class="px-4 py-3.5">Memuat...</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs sm:text-sm" id="sensor_data_table_body">
                        <tr>
                            <td colspan="10" class="px-4 py-8 text-center text-gray-500">
                                <span class="material-symbols-outlined text-2xl animate-spin text-primary mb-1 block">sync</span>
                                Memuat data riwayat...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="px-6 py-3.5 border-t border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                <span class="text-xs text-gray-500 font-medium" id="pagination_info">Menampilkan 0 dari 0 data</span>
                <div class="flex items-center gap-1.5" id="pagination_buttons"></div>
            </div>
        </div>

        <!-- Sensor Downtime / Gap History Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 bg-gradient-to-r from-rose-50/30 via-amber-50/20 to-white">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center shrink-0 border border-rose-100">
                        <span class="material-symbols-outlined text-base">signal_cellular_off</span>
                    </div>
                    <div>
                        <h3 class="font-bold text-gray-900 text-sm sm:text-base flex items-center gap-2">
                            Riwayat Sensor Tidak Mengirim Data / Mati
                        </h3>
                        <p class="text-[11px] text-gray-500">Mencatat jeda pengiriman data sensor (&ge; 6 detik) secara real-time saat pengeringan</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-200" id="downtime_summary_badge">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span> 0 Kejadian
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-gray-50/80 border-b border-gray-100 text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                        <tr>
                            <th class="px-4 py-3.5 w-12 text-center">No</th>
                            <th class="px-4 py-3.5">Waktu Mulai (Kapan)</th>
                            <th class="px-4 py-3.5">Waktu Selesai (Sampai Kapan)</th>
                            <th class="px-4 py-3.5">Durasi (Selama Berapa Lama)</th>
                            <th class="px-4 py-3.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs sm:text-sm" id="sensor_gaps_table_body">
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                                <span class="material-symbols-outlined text-2xl animate-spin text-primary mb-1 block">sync</span>
                                Memuat data riwayat sensor terputus...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination for Sensor Downtime / Gap History -->
            <div class="px-6 py-3.5 border-t border-gray-100 bg-gray-50/50 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                <span class="text-xs text-gray-500 font-medium" id="gaps_pagination_info">Menampilkan 0 dari 0 data</span>
                <div class="flex items-center gap-1.5" id="gaps_pagination_buttons"></div>
            </div>
        </div>

        <!-- Info Note Banner -->
        <div class="bg-[#EBF5FA]/80 border border-[#1C6B98]/20 p-4 sm:p-5 rounded-2xl flex items-start gap-3.5 shadow-sm">
            <div class="w-10 h-10 rounded-xl bg-[#1C6B98] text-[#F6C430] flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-xl">info</span>
            </div>
            <div class="space-y-1">
                <h4 class="text-xs sm:text-sm font-bold text-[#1A2421]">Informasi Pembacaan Data Sensor</h4>
                <p class="text-xs text-[#60706B] leading-relaxed">
                    Kartu statistik di atas menampilkan <strong>data TERAKHIR</strong> langsung dari sensor.
                    Tabel riwayat menampilkan history telemetry per 5 detik selama proses pengeringan yang diperbarui secara <strong>otomatis via WebSocket</strong>.
                </p>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/mqtt@5.10.1/dist/mqtt.min.js"></script>

    <script>
        // Configuration
        let sensorChart = null;
        let currentPage = 1;
        let totalPages = 1;
        let perPage = 100;
        let iotTypeName = '{{ $iotTypeName }}';
        let devicePairingId = '{{ $devicePairing->id }}';
        let iotPartnerId = '{{ $devicePairing->iot_partner_id }}';
        let iotDeviceId = '{{ $devicePairing->iotPartner->iot_device_id ?? "" }}';
        let dryerId = '{{ $dryer->id }}';
        let deviceName = '{{ $deviceName }}';

        // Chart view state & data store
        let currentChartView = (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') ? 'moisture' : 'inlet_temp';
        let chartDataStore = {
            labels: [],
            moisture: [],
            grain_temp: [],
            room_temp: [],
            room_humidity: [],
            inlet_temp: [],
            agitator_val: [],
            blower_val: [],
            air_flow: []
        };

        // WebSocket & Polling
        let pusherClient = null;
        let mqttClient = null;
        const mqttBrokerHost = '{{ env('MQTT_BROKER', 'broker.hivemq.com') }}';
        let hasMqttLiveCards = false;
        let channel = null;
        let wsConnected = false;
        let autoPollingInterval = null;

        // Store for latest data
        let latestDataStore = {
            moisture: null,
            grain_temperature: null,
            room_temperature: null,
            room_humidity: null,
            inlet_temperature: null,
            agitator_value: null,
            agitator_status: null,
            blower_value: null,
            blower_status: null,
            air_flow_value: null,
            last_date: null,
            last_time: null,
            total_records: 0
        };

        // Table data cache
        let tableDataCache = [];

        // Sensor Downtime / Gap Data Store
        let sensorGapsStore = @json($sensorGaps ?? []);
        let gapsCurrentPage = 1;
        let gapsPerPage = 10;
        let lastReceivedPacketTime = null;
        let liveTickerInterval = null;
        let dryerStatus = '{{ $dryer->status }}';

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', () => {
            initChart();
            initWebSocket();
            initMqttDirect();
            renderSensorGapsTable();
            loadInitialData();
            startAutoRefreshPolling();
            startLiveDowntimeTicker();

            // Cleanup on page unload
            window.addEventListener('beforeunload', cleanup);
        });

        function cleanup() {
            if (autoPollingInterval) {
                clearInterval(autoPollingInterval);
                autoPollingInterval = null;
            }
            if (liveTickerInterval) {
                clearInterval(liveTickerInterval);
                liveTickerInterval = null;
            }
            if (pusherClient) {
                try { pusherClient.disconnect(); } catch(e) {}
                pusherClient = null;
            }
            if (mqttClient) {
                try { mqttClient.end(true); } catch(e) {}
                mqttClient = null;
            }
            if (window.Echo && dryerId) {
                try {
                    window.Echo.leaveChannel(`dryer.${dryerId}`);
                } catch(e) {}
            }
            if (sensorChart) {
                sensorChart.destroy();
                sensorChart = null;
            }
        }

        function startAutoRefreshPolling() {
            if (autoPollingInterval) clearInterval(autoPollingInterval);
            autoPollingInterval = setInterval(() => {
                loadInitialData();
            }, 5000);
        }

        function renderToggleButtons() {
            const container = document.getElementById('chart_toggle_buttons');
            if (!container) return;

            const isSpr = (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One');

            if (isSpr) {
                container.innerHTML = `
                    <button onclick="switchChartView('moisture')" id="btn_chart_moisture" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-blue-600 text-white transition-all shadow-2xs">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">water_drop</span> Kadar Air
                    </button>
                    <button onclick="switchChartView('grain_temp')" id="btn_chart_grain_temp" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">thermostat</span> Suhu Gabah
                    </button>
                    <button onclick="switchChartView('room_temp')" id="btn_chart_room_temp" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">device_thermostat</span> Suhu Ruang
                    </button>
                    <button onclick="switchChartView('room_humidity')" id="btn_chart_room_humidity" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">humidity_percentage</span> Kelembapan
                    </button>
                    <button onclick="switchChartView('all')" id="btn_chart_all" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">stacked_line_chart</span> Semua Sensor
                    </button>
                `;
            } else {
                container.innerHTML = `
                    <button onclick="switchChartView('inlet_temp')" id="btn_chart_inlet_temp" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-rose-600 text-white transition-all shadow-2xs">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">local_fire_department</span> Suhu Inlet
                    </button>
                    <button onclick="switchChartView('agitator_val')" id="btn_chart_agitator_val" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">autorenew</span> Nilai Agitator
                    </button>
                    <button onclick="switchChartView('blower_val')" id="btn_chart_blower_val" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">mode_fan</span> Nilai Blower
                    </button>
                    <button onclick="switchChartView('air_flow')" id="btn_chart_air_flow" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">air</span> Kecepatan Udara
                    </button>
                    <button onclick="switchChartView('all')" id="btn_chart_all" class="px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all">
                        <span class="material-symbols-outlined text-xs mr-1 align-sub">stacked_line_chart</span> Semua Sensor
                    </button>
                `;
            }
        }

        function switchChartView(view) {
            currentChartView = view;
            const container = document.getElementById('chart_toggle_buttons');
            if (container) {
                const buttons = container.querySelectorAll('button');
                const isSpr = (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One');
                const activeBg = isSpr ? 'bg-blue-600' : 'bg-rose-600';
                buttons.forEach(btn => {
                    if (btn.id === `btn_chart_${view}`) {
                        btn.className = `px-3 py-1.5 text-xs font-semibold rounded-lg ${activeBg} text-white transition-all shadow-2xs`;
                    } else {
                        btn.className = 'px-3 py-1.5 text-xs font-medium rounded-lg text-gray-600 hover:text-gray-900 hover:bg-white transition-all';
                    }
                });
            }
            renderChartView();
        }

        function initChart() {
            const canvas = document.getElementById('sensorChart');
            if (!canvas) return;
            const ctx = canvas.getContext('2d');

            renderToggleButtons();

            sensorChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: []
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 300,
                        easing: 'easeOutQuad'
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Nilai Sensor',
                                color: '#475569',
                                font: { family: 'Inter, system-ui, sans-serif', size: 11, weight: 'bold' }
                            },
                            min: 0,
                            grid: { color: 'rgba(0, 0, 0, 0.04)', drawBorder: false },
                            ticks: { color: '#64748b', font: { family: 'Inter, system-ui, sans-serif', size: 10 } }
                        },
                        y1: {
                            type: 'linear',
                            display: false,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Suhu (°C)',
                                color: '#475569',
                                font: { family: 'Inter, system-ui, sans-serif', size: 11, weight: 'bold' }
                            },
                            min: 0,
                            grid: { drawOnChartArea: false },
                            ticks: { color: '#64748b', font: { family: 'Inter, system-ui, sans-serif', size: 10 } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: {
                                maxRotation: 0,
                                minRotation: 0,
                                autoSkip: true,
                                maxTicksLimit: 15,
                                color: '#64748b',
                                font: { family: 'Inter, system-ui, sans-serif', size: 10 }
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: true,
                            labels: {
                                boxWidth: 10,
                                padding: 12,
                                usePointStyle: true,
                                font: { family: 'Inter, system-ui, sans-serif', size: 11 }
                            }
                        }
                    }
                }
            });

            renderChartView();
        }

        function renderChartView() {
            if (!sensorChart) return;

            const isSpr = (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One');
            sensorChart.data.labels = chartDataStore.labels;

            if (currentChartView === 'all') {
                if (isSpr) {
                    sensorChart.data.datasets = [
                        {
                            label: 'Kadar Air (%)',
                            data: chartDataStore.moisture,
                            borderColor: 'rgb(59, 130, 246)',
                            backgroundColor: 'rgba(59, 130, 246, 0.05)',
                            tension: 0.35, fill: true, pointRadius: 1.5, borderWidth: 2, yAxisID: 'y'
                        },
                        {
                            label: 'Suhu Gabah (°C)',
                            data: chartDataStore.grain_temp,
                            borderColor: 'rgb(245, 158, 11)',
                            backgroundColor: 'rgba(245, 158, 11, 0.05)',
                            tension: 0.35, fill: false, pointRadius: 1.5, borderWidth: 2, yAxisID: 'y1'
                        },
                        {
                            label: 'Suhu Ruangan (°C)',
                            data: chartDataStore.room_temp,
                            borderColor: 'rgb(6, 182, 212)',
                            backgroundColor: 'rgba(6, 182, 212, 0.05)',
                            tension: 0.35, fill: false, pointRadius: 1.5, borderWidth: 2, yAxisID: 'y1'
                        },
                        {
                            label: 'Kelembapan Ruangan (%)',
                            data: chartDataStore.room_humidity,
                            borderColor: 'rgb(20, 184, 166)',
                            backgroundColor: 'rgba(20, 184, 166, 0.05)',
                            tension: 0.35, fill: false, pointRadius: 1.5, borderWidth: 2, yAxisID: 'y'
                        }
                    ];
                    sensorChart.options.scales.y1.display = true;
                    sensorChart.options.scales.y.title.text = 'Persentase (%)';
                } else {
                    sensorChart.data.datasets = [
                        {
                            label: 'Suhu Inlet (°C)',
                            data: chartDataStore.inlet_temp,
                            borderColor: 'rgb(244, 63, 94)',
                            backgroundColor: 'rgba(244, 63, 94, 0.05)',
                            tension: 0.35, fill: true, pointRadius: 1.5, borderWidth: 2, yAxisID: 'y'
                        },
                        {
                            label: 'Nilai Agitator',
                            data: chartDataStore.agitator_val,
                            borderColor: 'rgb(99, 102, 241)',
                            backgroundColor: 'rgba(99, 102, 241, 0.05)',
                            tension: 0.35, fill: false, pointRadius: 1.5, borderWidth: 2, yAxisID: 'y1'
                        },
                        {
                            label: 'Nilai Blower',
                            data: chartDataStore.blower_val,
                            borderColor: 'rgb(59, 130, 246)',
                            backgroundColor: 'rgba(59, 130, 246, 0.05)',
                            tension: 0.35, fill: false, pointRadius: 1.5, borderWidth: 2, yAxisID: 'y1'
                        },
                        {
                            label: 'Kecepatan Udara (m/s)',
                            data: chartDataStore.air_flow,
                            borderColor: 'rgb(20, 184, 166)',
                            backgroundColor: 'rgba(20, 184, 166, 0.05)',
                            tension: 0.35, fill: false, pointRadius: 1.5, borderWidth: 2, yAxisID: 'y1'
                        }
                    ];
                    sensorChart.options.scales.y1.display = true;
                    sensorChart.options.scales.y.title.text = 'Suhu Inlet (°C)';
                }
                sensorChart.options.scales.y.min = 0;
                delete sensorChart.options.scales.y.max;
            } else {
                let datasetConfig = getSingleDatasetConfig(currentChartView);
                sensorChart.data.datasets = [datasetConfig];
                sensorChart.options.scales.y1.display = false;
                sensorChart.options.scales.y.title.text = datasetConfig.label;
                sensorChart.options.scales.y.min = datasetConfig.min ?? 0;
                if (datasetConfig.max !== undefined && datasetConfig.max !== null) {
                    sensorChart.options.scales.y.max = datasetConfig.max;
                } else {
                    delete sensorChart.options.scales.y.max;
                }
            }

            sensorChart.update('none');
        }

        function getSingleDatasetConfig(view) {
            switch(view) {
                case 'moisture':
                    return {
                        label: 'Kadar Air (%)',
                        data: chartDataStore.moisture,
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.35, fill: true, pointRadius: 2, borderWidth: 2, yAxisID: 'y',
                        min: 0, max: 35
                    };
                case 'grain_temp':
                    return {
                        label: 'Suhu Gabah (°C)',
                        data: chartDataStore.grain_temp,
                        borderColor: 'rgb(245, 158, 11)',
                        backgroundColor: 'rgba(245, 158, 11, 0.1)',
                        tension: 0.35, fill: true, pointRadius: 2, borderWidth: 2, yAxisID: 'y',
                        min: 0, max: 100
                    };
                case 'room_temp':
                    return {
                        label: 'Suhu Ruangan (°C)',
                        data: chartDataStore.room_temp,
                        borderColor: 'rgb(6, 182, 212)',
                        backgroundColor: 'rgba(6, 182, 212, 0.1)',
                        tension: 0.35, fill: true, pointRadius: 2, borderWidth: 2, yAxisID: 'y',
                        min: 0, max: 100
                    };
                case 'room_humidity':
                    return {
                        label: 'Kelembapan Ruangan (%)',
                        data: chartDataStore.room_humidity,
                        borderColor: 'rgb(20, 184, 166)',
                        backgroundColor: 'rgba(20, 184, 166, 0.1)',
                        tension: 0.35, fill: true, pointRadius: 2, borderWidth: 2, yAxisID: 'y',
                        min: 0, max: 100
                    };
                case 'inlet_temp':
                    return {
                        label: 'Suhu Inlet (°C)',
                        data: chartDataStore.inlet_temp,
                        borderColor: 'rgb(244, 63, 94)',
                        backgroundColor: 'rgba(244, 63, 94, 0.1)',
                        tension: 0.35, fill: true, pointRadius: 2, borderWidth: 2, yAxisID: 'y',
                        min: 0, max: 150
                    };
                case 'agitator_val':
                    return {
                        label: 'Nilai Agitator',
                        data: chartDataStore.agitator_val,
                        borderColor: 'rgb(99, 102, 241)',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        tension: 0.35, fill: true, pointRadius: 2, borderWidth: 2, yAxisID: 'y',
                        min: 0
                    };
                case 'blower_val':
                    return {
                        label: 'Nilai Blower',
                        data: chartDataStore.blower_val,
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.35, fill: true, pointRadius: 2, borderWidth: 2, yAxisID: 'y',
                        min: 0
                    };
                case 'air_flow':
                default:
                    return {
                        label: 'Kecepatan Udara (m/s)',
                        data: chartDataStore.air_flow,
                        borderColor: 'rgb(20, 184, 166)',
                        backgroundColor: 'rgba(20, 184, 166, 0.1)',
                        tension: 0.35, fill: true, pointRadius: 2, borderWidth: 2, yAxisID: 'y',
                        min: 0, max: 30
                    };
            }
        }

        function initWebSocket() {
            const pusherKey = '{{ config('reverb.apps.apps.0.key') ?: env('REVERB_APP_KEY') ?: env('PUSHER_APP_KEY') }}';
            const handleEvent = (event) => {
                let payload = event;
                if (typeof payload === 'string') {
                    try { payload = JSON.parse(payload); } catch(e) {}
                }
                if (payload && payload.type === 'device_sensors' && payload.data) {
                    handleDeviceSensors(payload.data);
                } else if (payload && payload.sensors) {
                    handleDeviceSensors(payload.sensors);
                }
            };

            if (typeof Pusher !== 'undefined' && pusherKey && pusherKey !== 'your-app-key' && pusherKey !== 'your-reverb-key-here') {
                try {
                    pusherClient = new Pusher(pusherKey, {
                        cluster: '{{ env('PUSHER_APP_CLUSTER', 'mt1') }}',
                        wsHost: '{{ env('REVERB_HOST', '127.0.0.1') }}',
                        wsPort: {{ env('REVERB_PORT', 8080) }},
                        wssPort: {{ env('REVERB_PORT', 8080) }},
                        forceTLS: false,
                        enabledTransports: ['ws', 'wss'],
                        disabledTransports: []
                    });

                    const pusherChannel = pusherClient.subscribe(`dryer.${dryerId}`);
                    pusherChannel.bind('dryer.data', handleEvent);
                    pusherChannel.bind('.dryer.data', handleEvent);
                    pusherChannel.bind('App\\Events\\DryerDataEvent', handleEvent);

                    pusherClient.connection.bind('state_change', (states) => {
                        if (states.current === 'connected') {
                            wsConnected = true;
                            updateWSStatus(true);
                        } else if (states.current === 'disconnected' || states.current === 'failed') {
                            wsConnected = false;
                            updateWSStatus(false);
                        }
                    });

                    wsConnected = true;
                    updateWSStatus(true);
                    return;
                } catch (e) {
                    console.error('Pusher client setup error:', e);
                }
            }

            if (window.Echo) {
                try {
                    const channelName = `dryer.${dryerId}`;
                    channel = window.Echo.channel(channelName);
                    channel.listen('.dryer.data', handleEvent);
                    channel.listen('dryer.data', handleEvent);

                    updateWSStatus(true);
                    wsConnected = true;
                    return;
                } catch (error) {
                    console.error('Echo setup error:', error);
                }
            }

            updateWSStatus(true);
        }

        function initMqttDirect() {
            if (typeof mqtt === 'undefined') return;
            if (!['on going', 'ongoing', 'pending'].includes(dryerStatus)) return;
            if (!iotDeviceId || !iotPartnerId || !devicePairingId) return;

            const typeLower = String(iotTypeName).toLowerCase().trim();
            const topicType = ['spr', 'sensor all-in-one'].includes(typeLower) ? 'spr' : (['spha', 'burner'].includes(typeLower) ? 'spha' : typeLower);
            const topic = `proyek-dua/iot/sensor/${topicType}/${iotDeviceId}/${iotPartnerId}/${devicePairingId}`;

            try {
                const wsUrl = window.location.protocol === 'https:'
                    ? `wss://${mqttBrokerHost}:8884/mqtt`
                    : `ws://${mqttBrokerHost}:8000/mqtt`;
                mqttClient = mqtt.connect(wsUrl, {
                    clientId: `web_dev_${devicePairingId}_${Math.random().toString(16).slice(2, 10)}`,
                    clean: true,
                    reconnectPeriod: 3000,
                    connectTimeout: 10000
                });

                mqttClient.on('connect', () => {
                    updateWSStatus(true);
                    mqttClient.subscribe(topic, { qos: 0 });
                });

                mqttClient.on('message', (msgTopic, message) => {
                    if (msgTopic !== topic) return;
                    let payload = null;
                    try {
                        payload = JSON.parse(message.toString());
                    } catch (e) {
                        return;
                    }
                    if (!payload || typeof payload !== 'object') return;

                    hasMqttLiveCards = true;

                    if (topicType === 'spr') {
                        if (payload.moisture !== undefined) latestDataStore.moisture = payload.moisture;
                        if (payload.grain_temperature !== undefined) latestDataStore.grain_temperature = payload.grain_temperature;
                        if (payload.room_temperature !== undefined) latestDataStore.room_temperature = payload.room_temperature;
                        if (payload.room_humidity !== undefined) latestDataStore.room_humidity = payload.room_humidity;
                    } else {
                        if (payload.inlet_temperature !== undefined) latestDataStore.inlet_temperature = payload.inlet_temperature;
                        if (payload.inlet_humidity !== undefined) latestDataStore.inlet_humidity = payload.inlet_humidity;
                        if (payload.agitator_value !== undefined) latestDataStore.agitator_value = payload.agitator_value;
                        if (payload.agitator_status !== undefined) latestDataStore.agitator_status = payload.agitator_status;
                        if (payload.blower_value !== undefined) latestDataStore.blower_value = payload.blower_value;
                        if (payload.blower_status !== undefined) latestDataStore.blower_status = payload.blower_status;
                        if (payload.air_flow_value !== undefined) latestDataStore.air_flow_value = payload.air_flow_value;
                    }

                    const now = new Date();
                    latestDataStore.last_date = payload.date || now.toISOString().slice(0, 10);
                    latestDataStore.last_time = formatTime(payload.time || now.toTimeString().slice(0, 8));
                    lastReceivedPacketTime = now;

                    // Hanya update kartu nilai live dari MQTT; grafik & tabel riwayat tetap mengikuti database
                    updateStatisticsCards();
                });

                mqttClient.on('error', (err) => {
                    console.warn('[MQTT Direct] Error:', err?.message || err);
                });
            } catch (e) {
                console.warn('[MQTT Direct] Setup failed:', e);
            }
        }

        function updateWSStatus(connected) {
            const wsStatus = document.getElementById('ws_status');
            if (wsStatus) {
                if (connected) {
                    wsStatus.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500"></span> Terkoneksi';
                    wsStatus.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
                } else {
                    wsStatus.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500"></span> Menghubungkan...';
                    wsStatus.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200';
                }
            }
        }

        function formatTime(timeStr) {
            if (!timeStr) return '--';
            if (typeof timeStr === 'string') {
                if (timeStr.includes('T')) {
                    try {
                        const parts = timeStr.split('T');
                        if (parts.length > 1) {
                            return parts[1].split('.')[0].substring(0, 8);
                        }
                    } catch(e) {}
                }
                if (timeStr.includes(' ')) {
                    const parts = timeStr.split(' ');
                    timeStr = parts[parts.length - 1];
                }
                return timeStr.substring(0, 8);
            }
            return timeStr;
        }

        function formatCardVal(val, unit = '') {
            if (val === null || val === undefined || val === '' || val === 'undefined') return '--';
            return val + unit;
        }

        function handleDeviceSensors(sensorsData) {
            if (!sensorsData || hasMqttLiveCards) return;

            let sensorData = sensorsData[devicePairingId] ||
                             sensorsData[String(devicePairingId)] ||
                             sensorsData[Number(devicePairingId)];

            if (!sensorData && iotPartnerId) {
                sensorData = sensorsData[iotPartnerId] ||
                             sensorsData[String(iotPartnerId)] ||
                             sensorsData[Number(iotPartnerId)];
            }

            if (!sensorData && iotDeviceId) {
                sensorData = sensorsData[iotDeviceId] ||
                             sensorsData[String(iotDeviceId)] ||
                             sensorsData[Number(iotDeviceId)];
            }

            if (!sensorData) {
                const keys = Object.keys(sensorsData);
                if (keys.length === 1) {
                    sensorData = sensorsData[keys[0]];
                } else {
                    for (const key of keys) {
                        const obj = sensorsData[key];
                        if (obj && typeof obj === 'object') {
                            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                                if (obj.moisture !== undefined || obj.grain_temperature !== undefined) {
                                    sensorData = obj;
                                    break;
                                }
                            } else {
                                if (obj.inlet_temperature !== undefined || obj.agitator_value !== undefined || obj.blower_value !== undefined || obj.air_flow_value !== undefined) {
                                    sensorData = obj;
                                    break;
                                }
                            }
                        }
                    }
                }
            }

            if (!sensorData) return;

            // Update latest data store safely without overwriting valid data with undefined
            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                if (sensorData.moisture !== undefined && sensorData.moisture !== null) latestDataStore.moisture = sensorData.moisture;
                if (sensorData.grain_temperature !== undefined && sensorData.grain_temperature !== null) latestDataStore.grain_temperature = sensorData.grain_temperature;
                if (sensorData.room_temperature !== undefined && sensorData.room_temperature !== null) latestDataStore.room_temperature = sensorData.room_temperature;
                if (sensorData.room_humidity !== undefined && sensorData.room_humidity !== null) latestDataStore.room_humidity = sensorData.room_humidity;
            } else {
                if (sensorData.inlet_temperature !== undefined && sensorData.inlet_temperature !== null) latestDataStore.inlet_temperature = sensorData.inlet_temperature;
                if (sensorData.inlet_humidity !== undefined && sensorData.inlet_humidity !== null) latestDataStore.inlet_humidity = sensorData.inlet_humidity;
                if (sensorData.agitator_value !== undefined && sensorData.agitator_value !== null) latestDataStore.agitator_value = sensorData.agitator_value;
                if (sensorData.agitator_status !== undefined && sensorData.agitator_status !== null) latestDataStore.agitator_status = sensorData.agitator_status;
                if (sensorData.blower_value !== undefined && sensorData.blower_value !== null) latestDataStore.blower_value = sensorData.blower_value;
                if (sensorData.blower_status !== undefined && sensorData.blower_status !== null) latestDataStore.blower_status = sensorData.blower_status;
                if (sensorData.air_flow_value !== undefined && sensorData.air_flow_value !== null) latestDataStore.air_flow_value = sensorData.air_flow_value;
            }

            // Update timestamp
            const now = new Date();
            const nowStrDate = now.toISOString().slice(0, 10);
            const nowStrTime = now.toTimeString().slice(0, 8);

            latestDataStore.last_date = nowStrDate;
            latestDataStore.last_time = nowStrTime;

            // Manage downtime gaps on new packet arrival
            if (lastReceivedPacketTime) {
                const gapSeconds = Math.floor((now - lastReceivedPacketTime) / 1000);

                if (sensorGapsStore.length > 0 && sensorGapsStore[0].is_active) {
                    sensorGapsStore[0].is_active = false;
                    sensorGapsStore[0].end_datetime = `${nowStrDate} ${nowStrTime}`;
                    sensorGapsStore[0].end_time = nowStrTime;
                    sensorGapsStore[0].end_date = nowStrDate;
                    sensorGapsStore[0].duration_seconds = gapSeconds;
                    sensorGapsStore[0].duration_formatted = formatDurationJS(gapSeconds);
                    sensorGapsStore[0].status = 'Normal Kembali';
                    renderSensorGapsTable();
                } else if (gapSeconds >= 6) {
                    const prevDate = lastReceivedPacketTime.toISOString().slice(0, 10);
                    const prevTime = lastReceivedPacketTime.toTimeString().slice(0, 8);
                    sensorGapsStore.unshift({
                        start_datetime: `${prevDate} ${prevTime}`,
                        end_datetime: `${nowStrDate} ${nowStrTime}`,
                        start_time: prevTime,
                        end_time: nowStrTime,
                        start_date: prevDate,
                        end_date: nowStrDate,
                        duration_seconds: gapSeconds,
                        duration_formatted: formatDurationJS(gapSeconds),
                        status: 'Normal Kembali',
                        is_active: false
                    });
                    renderSensorGapsTable();
                }
            }

            lastReceivedPacketTime = now;

            // Update cards immediately
            updateStatisticsCards();

            // Create data point for chart and table
            const dataPoint = {
                date: latestDataStore.last_date,
                time: latestDataStore.last_time,
                moisture: latestDataStore.moisture,
                grain_temperature: latestDataStore.grain_temperature,
                room_temperature: latestDataStore.room_temperature,
                room_humidity: latestDataStore.room_humidity,
                inlet_temperature: latestDataStore.inlet_temperature,
                inlet_humidity: latestDataStore.inlet_humidity,
                agitator_value: latestDataStore.agitator_value,
                agitator_status: latestDataStore.agitator_status,
                blower_value: latestDataStore.blower_value,
                blower_status: latestDataStore.blower_status,
                air_flow_value: latestDataStore.air_flow_value
            };

            displayDataPoint(dataPoint);
        }

        function displayDataPoint(dataPoint) {
            let chartValue = null;
            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                chartValue = dataPoint.moisture;
            } else {
                chartValue = dataPoint.inlet_temperature ?? dataPoint.agitator_value ?? dataPoint.blower_value ?? dataPoint.air_flow_value ?? dataPoint.inlet_humidity;
            }

            if (chartValue !== null && chartValue !== undefined) {
                addToChart(dataPoint.time, chartValue);
            }

            if (hasValidData(dataPoint)) {
                addToTable(dataPoint);
            }

            document.getElementById('last_update_time').innerHTML = 'Update Terakhir: ' + new Date().toLocaleTimeString();
        }

        function updateStatisticsCards() {
            const cardsContainer = document.getElementById('statistics_cards');
            if (!cardsContainer) return;

            const formattedTime = formatTime(latestDataStore.last_time);

            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                cardsContainer.innerHTML = `
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all relative overflow-hidden group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Kadar Air (Terakhir)</span>
                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">water_drop</span>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-gray-900">${formatCardVal(latestDataStore.moisture, '%')}</div>
                    <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1 font-mono">
                        <span class="material-symbols-outlined text-xs">schedule</span> ${formattedTime}
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all relative overflow-hidden group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Suhu Gabah</span>
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">thermostat</span>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-gray-900">${formatCardVal(latestDataStore.grain_temperature, '°C')}</div>
                    <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1 font-mono">
                        <span class="material-symbols-outlined text-xs">schedule</span> ${formattedTime}
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all relative overflow-hidden group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Suhu Ruangan</span>
                        <div class="w-8 h-8 rounded-xl bg-cyan-50 text-cyan-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">device_thermostat</span>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-gray-900">${formatCardVal(latestDataStore.room_temperature, '°C')}</div>
                    <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1 font-mono">
                        <span class="material-symbols-outlined text-xs">schedule</span> ${formattedTime}
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all relative overflow-hidden group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Kelembapan Ruangan</span>
                        <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">humidity_mid</span>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-gray-900">${formatCardVal(latestDataStore.room_humidity, '%')}</div>
                    <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1 font-mono">
                        <span class="material-symbols-outlined text-xs">schedule</span> ${formattedTime}
                    </p>
                </div>
            `;
            } else {
                cardsContainer.innerHTML = `
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all relative overflow-hidden group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Suhu Inlet</span>
                        <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">local_fire_department</span>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-gray-900">${formatCardVal(latestDataStore.inlet_temperature, '°C')}</div>
                    <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1 font-mono">
                        <span class="material-symbols-outlined text-xs">schedule</span> ${formattedTime}
                    </p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all relative overflow-hidden group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Nilai Agitator</span>
                        <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">speed</span>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-gray-900">${formatCardVal(latestDataStore.agitator_value)}</div>
                    <p class="text-xs font-medium mt-1">Status: <span class="${latestDataStore.agitator_status === true ? 'text-emerald-600 font-bold' : (latestDataStore.agitator_status === false ? 'text-rose-600 font-bold' : 'text-gray-500')}">${latestDataStore.agitator_status === true ? 'RUNNING' : (latestDataStore.agitator_status === false ? 'STOPPED' : '--')}</span></p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all relative overflow-hidden group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Nilai Blower</span>
                        <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">mode_fan</span>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-gray-900">${formatCardVal(latestDataStore.blower_value)}</div>
                    <p class="text-xs font-medium mt-1">Status: <span class="${latestDataStore.blower_status === true ? 'text-emerald-600 font-bold' : (latestDataStore.blower_status === false ? 'text-rose-600 font-bold' : 'text-gray-500')}">${latestDataStore.blower_status === true ? 'RUNNING' : (latestDataStore.blower_status === false ? 'STOPPED' : '--')}</span></p>
                </div>
                <div class="bg-white rounded-2xl p-4 border border-gray-100 shadow-sm hover:shadow-md transition-all relative overflow-hidden group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-[10px] sm:text-xs font-semibold uppercase tracking-wider text-gray-400">Kecepatan Udara</span>
                        <div class="w-8 h-8 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-lg">air</span>
                        </div>
                    </div>
                    <div class="text-2xl font-extrabold text-gray-900">${formatCardVal(latestDataStore.air_flow_value, ' m/s')}</div>
                    <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1 font-mono">
                        <span class="material-symbols-outlined text-xs">schedule</span> ${formattedTime}
                    </p>
                </div>
            `;
            }
        }

        function hasValidData(dataPoint) {
            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                return dataPoint.moisture !== null ||
                    dataPoint.grain_temperature !== null ||
                    dataPoint.room_temperature !== null ||
                    dataPoint.room_humidity !== null;
            } else {
                return dataPoint.inlet_temperature !== null ||
                    dataPoint.agitator_value !== null ||
                    dataPoint.agitator_status !== null ||
                    dataPoint.blower_value !== null ||
                    dataPoint.blower_status !== null ||
                    dataPoint.air_flow_value !== null;
            }
        }

        function addToChart(dataPoint) {
            if (!dataPoint) return;

            const timeLabel = formatTime(dataPoint.time);
            chartDataStore.labels.push(timeLabel);

            chartDataStore.moisture.push(dataPoint.moisture !== null && dataPoint.moisture !== undefined ? parseFloat(dataPoint.moisture) : null);
            chartDataStore.grain_temp.push(dataPoint.grain_temperature !== null && dataPoint.grain_temperature !== undefined ? parseFloat(dataPoint.grain_temperature) : null);
            chartDataStore.room_temp.push(dataPoint.room_temperature !== null && dataPoint.room_temperature !== undefined ? parseFloat(dataPoint.room_temperature) : null);
            chartDataStore.room_humidity.push(dataPoint.room_humidity !== null && dataPoint.room_humidity !== undefined ? parseFloat(dataPoint.room_humidity) : null);

            chartDataStore.inlet_temp.push(dataPoint.inlet_temperature !== null && dataPoint.inlet_temperature !== undefined ? parseFloat(dataPoint.inlet_temperature) : null);
            chartDataStore.agitator_val.push(dataPoint.agitator_value !== null && dataPoint.agitator_value !== undefined ? parseFloat(dataPoint.agitator_value) : null);
            chartDataStore.blower_val.push(dataPoint.blower_value !== null && dataPoint.blower_value !== undefined ? parseFloat(dataPoint.blower_value) : null);
            chartDataStore.air_flow.push(dataPoint.air_flow_value !== null && dataPoint.air_flow_value !== undefined ? parseFloat(dataPoint.air_flow_value) : null);

            if (chartDataStore.labels.length > 3000) {
                chartDataStore.labels.shift();
                chartDataStore.moisture.shift();
                chartDataStore.grain_temp.shift();
                chartDataStore.room_temp.shift();
                chartDataStore.room_humidity.shift();
                chartDataStore.inlet_temp.shift();
                chartDataStore.agitator_val.shift();
                chartDataStore.blower_val.shift();
                chartDataStore.air_flow.shift();
            }

            renderChartView();
        }

        function addToTable(dataPoint) {
            if (currentPage !== 1) return;
            const tbody = document.getElementById('sensor_data_table_body');
            if (!tbody) return;

            const timestamp = `${dataPoint.date} ${dataPoint.time}`;
            let existingRow = null;

            for (let i = 0; i < tbody.children.length; i++) {
                const row = tbody.children[i];
                const firstCell = row.cells[0];
                if (firstCell && firstCell.innerText === timestamp) {
                    existingRow = row;
                    break;
                }
            }

            if (existingRow) {
                updateRowData(existingRow, dataPoint);
            } else {
                const newRow = createTableRow(dataPoint);
                if (tbody.firstChild) {
                    tbody.insertBefore(newRow, tbody.firstChild);
                } else {
                    tbody.appendChild(newRow);
                }

                while (tbody.children.length > perPage) {
                    tbody.removeChild(tbody.lastChild);
                }
            }

            if (existingRow) {
                existingRow.classList.add('animate-pulse');
                setTimeout(() => existingRow.classList.remove('animate-pulse'), 300);
            }
        }

        function updateRowData(row, data) {
            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                if (row.cells[1]) {
                    const moistureClass = (data.moisture && data.moisture <= 5) ? 'text-emerald-600 font-bold' : '';
                    row.cells[1].innerHTML =
                        `<span class="${moistureClass}">${data.moisture !== null ? data.moisture + '%' : '-'}</span>`;
                }
                if (row.cells[2]) row.cells[2].innerHTML = data.grain_temperature !== null ? data.grain_temperature + '°C' : '-';
                if (row.cells[3]) row.cells[3].innerHTML = data.room_temperature !== null ? data.room_temperature + '°C' : '-';
                if (row.cells[4]) row.cells[4].innerHTML = data.room_humidity !== null ? data.room_humidity + '%' : '-';
            } else {
                if (row.cells[1]) row.cells[1].innerHTML = data.inlet_temperature !== null ? data.inlet_temperature + '°C' : '-';
                if (row.cells[2]) row.cells[2].innerHTML = data.agitator_value !== null ? data.agitator_value : '-';
                if (row.cells[3]) {
                    if (data.agitator_status === true) {
                        row.cells[3].innerHTML =
                            '<span class="px-2.5 py-1 text-[11px] rounded-full bg-emerald-100 text-emerald-700 font-bold border border-emerald-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">check_circle</span> ON</span>';
                    } else if (data.agitator_status === false) {
                        row.cells[3].innerHTML =
                            '<span class="px-2.5 py-1 text-[11px] rounded-full bg-rose-100 text-rose-700 font-bold border border-rose-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">cancel</span> OFF</span>';
                    } else {
                        row.cells[3].innerHTML = '<span class="text-gray-400">-</span>';
                    }
                }
                if (row.cells[4]) row.cells[4].innerHTML = data.blower_value !== null ? data.blower_value : '-';
                if (row.cells[5]) {
                    if (data.blower_status === true) {
                        row.cells[5].innerHTML =
                            '<span class="px-2.5 py-1 text-[11px] rounded-full bg-emerald-100 text-emerald-700 font-bold border border-emerald-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">check_circle</span> ON</span>';
                    } else if (data.blower_status === false) {
                        row.cells[5].innerHTML =
                            '<span class="px-2.5 py-1 text-[11px] rounded-full bg-rose-100 text-rose-700 font-bold border border-rose-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">cancel</span> OFF</span>';
                    } else {
                        row.cells[5].innerHTML = '<span class="text-gray-400">-</span>';
                    }
                }
                if (row.cells[6]) row.cells[6].innerHTML = data.air_flow_value !== null ? data.air_flow_value + ' m/s' : '-';
            }
        }

        function createTableRow(data) {
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50/70 transition-colors fade-in';

            const dateTimeCell = document.createElement('td');
            dateTimeCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap font-mono text-gray-800 font-medium';
            dateTimeCell.innerText = data.date + ' ' + data.time;
            row.appendChild(dateTimeCell);

            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                const moistureCell = document.createElement('td');
                moistureCell.className = 'px-4 py-3.5 text-xs font-bold whitespace-nowrap text-gray-900';
                const moistureClass = (data.moisture && data.moisture <= 5) ? 'text-emerald-600 font-bold' : '';
                moistureCell.innerHTML =
                    `<span class="${moistureClass}">${data.moisture !== null ? data.moisture + '%' : '-'}</span>`;
                row.appendChild(moistureCell);

                const grainCell = document.createElement('td');
                grainCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                grainCell.innerText = data.grain_temperature !== null ? data.grain_temperature + '°C' : '-';
                row.appendChild(grainCell);

                const roomCell = document.createElement('td');
                roomCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                roomCell.innerText = data.room_temperature !== null ? data.room_temperature + '°C' : '-';
                row.appendChild(roomCell);

                const roomHumidityCell = document.createElement('td');
                roomHumidityCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                roomHumidityCell.innerText = data.room_humidity !== null ? data.room_humidity + '%' : '-';
                row.appendChild(roomHumidityCell);
            } else {
                const burnerCell = document.createElement('td');
                burnerCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap font-semibold text-gray-900';
                const tempVal = data.inlet_temperature;
                burnerCell.innerText = tempVal !== null ? tempVal + '°C' : '-';
                row.appendChild(burnerCell);

                const agitatorValCell = document.createElement('td');
                agitatorValCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                agitatorValCell.innerText = data.agitator_value !== null ? data.agitator_value : '-';
                row.appendChild(agitatorValCell);

                const agitatorCell = document.createElement('td');
                agitatorCell.className = 'px-4 py-3.5 whitespace-nowrap';
                if (data.agitator_status === true) {
                    agitatorCell.innerHTML =
                        '<span class="px-2.5 py-1 text-[11px] rounded-full bg-emerald-100 text-emerald-700 font-bold border border-emerald-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">check_circle</span> ON</span>';
                } else if (data.agitator_status === false) {
                    agitatorCell.innerHTML =
                        '<span class="px-2.5 py-1 text-[11px] rounded-full bg-rose-100 text-rose-700 font-bold border border-rose-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">cancel</span> OFF</span>';
                } else {
                    agitatorCell.innerHTML = '<span class="text-gray-400">-</span>';
                }
                row.appendChild(agitatorCell);

                const blowerValCell = document.createElement('td');
                blowerValCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                blowerValCell.innerText = data.blower_value !== null ? data.blower_value : '-';
                row.appendChild(blowerValCell);

                const blowerCell = document.createElement('td');
                blowerCell.className = 'px-4 py-3.5 whitespace-nowrap';
                if (data.blower_status === true) {
                    blowerCell.innerHTML =
                        '<span class="px-2.5 py-1 text-[11px] rounded-full bg-emerald-100 text-emerald-700 font-bold border border-emerald-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">check_circle</span> ON</span>';
                } else if (data.blower_status === false) {
                    blowerCell.innerHTML =
                        '<span class="px-2.5 py-1 text-[11px] rounded-full bg-rose-100 text-rose-700 font-bold border border-rose-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">cancel</span> OFF</span>';
                } else {
                    blowerCell.innerHTML = '<span class="text-gray-400">-</span>';
                }
                row.appendChild(blowerCell);

                const airFlowCell = document.createElement('td');
                airFlowCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                airFlowCell.innerText = data.air_flow_value !== null ? data.air_flow_value + ' m/s' : '-';
                row.appendChild(airFlowCell);
            }

            return row;
        }

        async function loadInitialData(targetPage = null) {
            try {
                const pageToLoad = targetPage || currentPage || 1;
                const response = await fetch(`/client/dryers/${dryerId}/device/${devicePairingId}/websocket-data?page=${pageToLoad}`);
                const data = await response.json();

                if (data.success) {
                    // Update header
                    document.getElementById('device_name').textContent = data.device.name;
                    document.getElementById('drying_period').innerHTML = `
                    <span class="material-symbols-outlined text-xs text-gray-400">calendar_today</span>
                    Periode Pengeringan:
                    <strong class="text-gray-800 ml-1 font-mono">${data.device.start_date} ${data.device.start_time} - ${data.device.end_date} ${data.device.end_time}</strong>
                `;

                    if (data.statistics) {
                        latestDataStore.total_records = data.statistics.total_records ?? 0;

                        if (!hasMqttLiveCards) {
                            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                                latestDataStore.moisture = data.statistics.moisture ?? null;
                                latestDataStore.grain_temperature = data.statistics.grain_temperature ?? null;
                                latestDataStore.room_temperature = data.statistics.room_temperature ?? null;
                                latestDataStore.room_humidity = data.statistics.room_humidity ?? null;
                                latestDataStore.last_date = data.statistics.last_date ?? null;
                                latestDataStore.last_time = formatTime(data.statistics.last_time);
                            } else {
                                latestDataStore.inlet_temperature = data.statistics.inlet_temperature ?? null;
                                latestDataStore.inlet_humidity = data.statistics.inlet_humidity ?? null;
                                latestDataStore.agitator_value = data.statistics.agitator_value ?? null;
                                latestDataStore.agitator_status = data.statistics.agitator_status ?? null;
                                latestDataStore.blower_value = data.statistics.blower_value ?? null;
                                latestDataStore.blower_status = data.statistics.blower_status ?? null;
                                latestDataStore.air_flow_value = data.statistics.air_flow_value ?? null;
                                latestDataStore.last_date = data.statistics.last_date ?? null;
                                latestDataStore.last_time = formatTime(data.statistics.last_time);
                            }
                            updateStatisticsCards();
                        }
                    }

                    if (data.chart_data && data.chart_data.length > 0) {
                        chartDataStore.labels = data.chart_data.map(d => formatTime(d.time));
                        chartDataStore.moisture = data.chart_data.map(d => (d.moisture ?? d.value) !== null ? parseFloat(d.moisture ?? d.value) : null);
                        chartDataStore.grain_temp = data.chart_data.map(d => d.grain_temperature !== null ? parseFloat(d.grain_temperature) : null);
                        chartDataStore.room_temp = data.chart_data.map(d => d.room_temperature !== null ? parseFloat(d.room_temperature) : null);
                        chartDataStore.room_humidity = data.chart_data.map(d => d.room_humidity !== null ? parseFloat(d.room_humidity) : null);

                        chartDataStore.inlet_temp = data.chart_data.map(d => (d.inlet_temperature ?? d.value) !== null ? parseFloat(d.inlet_temperature ?? d.value) : null);
                        chartDataStore.agitator_val = data.chart_data.map(d => d.agitator_value !== null ? parseFloat(d.agitator_value) : null);
                        chartDataStore.blower_val = data.chart_data.map(d => d.blower_value !== null ? parseFloat(d.blower_value) : null);
                        chartDataStore.air_flow = data.chart_data.map(d => d.air_flow_value !== null ? parseFloat(d.air_flow_value) : null);

                        renderChartView();
                    }

                    if (data.history) {
                        updateHistoryTable(data.history);
                        updatePagination(data.history);
                        perPage = data.history.per_page;
                        currentPage = data.history.current_page;
                        totalPages = data.history.last_page;
                    }

                    if (data.sensor_gaps) {
                        sensorGapsStore = data.sensor_gaps;
                        renderSensorGapsTable();
                    }

                    updateTableHeaders();
                }
            } catch (error) {
                console.error('Error loading initial data:', error);
            }
        }

        function updateTableHeaders() {
            const thead = document.querySelector('#sensor_data_table_body')?.closest('table')?.querySelector('thead');
            if (!thead) return;

            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                thead.innerHTML = `
                <tr>
                    <th class="px-4 py-3.5">Waktu (Tanggal & Jam)</th>
                    <th class="px-4 py-3.5">Kadar Air (%)</th>
                    <th class="px-4 py-3.5">Suhu Gabah (°C)</th>
                    <th class="px-4 py-3.5">Suhu Ruangan (°C)</th>
                    <th class="px-4 py-3.5">Kelembapan Ruangan (%)</th>
                </tr>
            `;
            } else {
                thead.innerHTML = `
                <tr>
                    <th class="px-4 py-3.5">Waktu (Tanggal & Jam)</th>
                    <th class="px-4 py-3.5">Suhu Inlet (°C)</th>
                    <th class="px-4 py-3.5">Nilai Agitator</th>
                    <th class="px-4 py-3.5">Status Agitator</th>
                    <th class="px-4 py-3.5">Nilai Blower</th>
                    <th class="px-4 py-3.5">Status Blower</th>
                    <th class="px-4 py-3.5">Kecepatan Udara (m/s)</th>
                </tr>
            `;
            }
        }

        function updateHistoryTable(history) {
            const tbody = document.getElementById('sensor_data_table_body');
            if (!tbody) return;

            if (!history.data || history.data.length === 0) {
                tbody.innerHTML =
                    '<tr><td colspan="10" class="px-4 py-8 text-center text-gray-400 font-medium">Tidak ada data riwayat tersedia</td></tr>';
                return;
            }

            tbody.innerHTML = '';
            history.data.forEach(item => {
                if (item.has_data !== false) {
                    tbody.appendChild(createTableRowFromData(item));
                }
            });
        }

        function createTableRowFromData(data) {
            const row = document.createElement('tr');
            row.className = 'hover:bg-gray-50/70 transition-colors';

            const dateTimeCell = document.createElement('td');
            dateTimeCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap font-mono text-gray-800 font-medium';
            dateTimeCell.innerText = data.date + ' ' + data.time;
            row.appendChild(dateTimeCell);

            if (iotTypeName === 'spr' || iotTypeName === 'Spr' || iotTypeName === 'Sensor All-in-One') {
                const moistureCell = document.createElement('td');
                moistureCell.className = 'px-4 py-3.5 text-xs font-bold whitespace-nowrap text-gray-900';
                const moistureClass = (data.moisture && data.moisture <= 5) ? 'text-emerald-600 font-bold' : '';
                moistureCell.innerHTML =
                    `<span class="${moistureClass}">${data.moisture !== null ? data.moisture + '%' : '-'}</span>`;
                row.appendChild(moistureCell);

                const grainCell = document.createElement('td');
                grainCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                grainCell.innerText = data.grain_temperature !== null ? data.grain_temperature + '°C' : '-';
                row.appendChild(grainCell);

                const roomCell = document.createElement('td');
                roomCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                roomCell.innerText = data.room_temperature !== null ? data.room_temperature + '°C' : '-';
                row.appendChild(roomCell);

                const roomHumidityCell = document.createElement('td');
                roomHumidityCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                roomHumidityCell.innerText = data.room_humidity !== null ? data.room_humidity + '%' : '-';
                row.appendChild(roomHumidityCell);
            } else {
                const burnerCell = document.createElement('td');
                burnerCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap font-semibold text-gray-900';
                const tempVal = data.inlet_temperature;
                burnerCell.innerText = tempVal !== null ? tempVal + '°C' : '-';
                row.appendChild(burnerCell);

                const agitatorValCell = document.createElement('td');
                agitatorValCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                agitatorValCell.innerText = data.agitator_value !== null ? data.agitator_value : '-';
                row.appendChild(agitatorValCell);

                const agitatorCell = document.createElement('td');
                agitatorCell.className = 'px-4 py-3.5 whitespace-nowrap';
                if (data.agitator_status === true) {
                    agitatorCell.innerHTML =
                        '<span class="px-2.5 py-1 text-[11px] rounded-full bg-emerald-100 text-emerald-700 font-bold border border-emerald-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">check_circle</span> ON</span>';
                } else if (data.agitator_status === false) {
                    agitatorCell.innerHTML =
                        '<span class="px-2.5 py-1 text-[11px] rounded-full bg-rose-100 text-rose-700 font-bold border border-rose-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">cancel</span> OFF</span>';
                } else {
                    agitatorCell.innerHTML = '<span class="text-gray-400">-</span>';
                }
                row.appendChild(agitatorCell);

                const blowerValCell = document.createElement('td');
                blowerValCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                blowerValCell.innerText = data.blower_value !== null ? data.blower_value : '-';
                row.appendChild(blowerValCell);

                const blowerCell = document.createElement('td');
                blowerCell.className = 'px-4 py-3.5 whitespace-nowrap';
                if (data.blower_status === true) {
                    blowerCell.innerHTML =
                        '<span class="px-2.5 py-1 text-[11px] rounded-full bg-emerald-100 text-emerald-700 font-bold border border-emerald-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">check_circle</span> ON</span>';
                } else if (data.blower_status === false) {
                    blowerCell.innerHTML =
                        '<span class="px-2.5 py-1 text-[11px] rounded-full bg-rose-100 text-rose-700 font-bold border border-rose-300 inline-flex items-center gap-1"><span class="material-symbols-outlined text-xs">cancel</span> OFF</span>';
                } else {
                    blowerCell.innerHTML = '<span class="text-gray-400">-</span>';
                }
                row.appendChild(blowerCell);

                const airFlowCell = document.createElement('td');
                airFlowCell.className = 'px-4 py-3.5 text-xs whitespace-nowrap text-gray-700';
                airFlowCell.innerText = data.air_flow_value !== null ? data.air_flow_value + ' m/s' : '-';
                row.appendChild(airFlowCell);
            }

            return row;
        }

        function updatePagination(history) {
            currentPage = history.current_page;
            totalPages = history.last_page;

            let buttonsHtml = '';
            buttonsHtml += `<button onclick="changePage(${currentPage - 1})" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold ${currentPage <= 1 ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-gray-100 text-gray-700 hover:bg-primary hover:text-white'} transition-all" ${currentPage <= 1 ? 'disabled' : ''}><span class="material-symbols-outlined text-base">chevron_left</span></button>`;

            let startPage = Math.max(1, currentPage - 2);
            let endPage = Math.min(totalPages, currentPage + 2);

            if (startPage > 1) {
                buttonsHtml +=
                    `<button onclick="changePage(1)" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-primary hover:text-white transition-all">1</button>`;
                if (startPage > 2) buttonsHtml += `<span class="px-1 text-gray-400 text-xs">...</span>`;
            }

            for (let i = startPage; i <= endPage; i++) {
                buttonsHtml +=
                    `<button onclick="changePage(${i})" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold ${i === currentPage ? 'bg-primary text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-primary hover:text-white'} transition-all">${i}</button>`;
            }

            if (endPage < totalPages) {
                if (endPage < totalPages - 1) buttonsHtml += `<span class="px-1 text-gray-400 text-xs">...</span>`;
                buttonsHtml +=
                    `<button onclick="changePage(${totalPages})" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-primary hover:text-white transition-all">${totalPages}</button>`;
            }

            buttonsHtml += `<button onclick="changePage(${currentPage + 1})" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold ${currentPage >= totalPages ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-gray-100 text-gray-700 hover:bg-primary hover:text-white'} transition-all" ${currentPage >= totalPages ? 'disabled' : ''}><span class="material-symbols-outlined text-base">chevron_right</span></button>`;

            document.getElementById('pagination_buttons').innerHTML = buttonsHtml;
            document.getElementById('pagination_info').innerHTML =
                `Menampilkan ${((currentPage - 1) * perPage) + 1} sampai ${Math.min(currentPage * perPage, latestDataStore.total_records)} dari ${latestDataStore.total_records} data`;
        }

        function renderSensorGapsTable() {
            const tbody = document.getElementById('sensor_gaps_table_body');
            const summaryBadge = document.getElementById('downtime_summary_badge');
            const paginationInfo = document.getElementById('gaps_pagination_info');
            const paginationButtons = document.getElementById('gaps_pagination_buttons');
            if (!tbody) return;

            if (!sensorGapsStore || sensorGapsStore.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500 font-medium">
                            <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-emerald-50 text-emerald-600 mb-2 border border-emerald-100">
                                <span class="material-symbols-outlined text-xl">check_circle</span>
                            </div>
                            <p class="text-xs text-gray-700 font-semibold">Tidak Ada Catatan Sensor Terputus / Mati</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Pengiriman data sensor berjalan normal selama proses pengeringan</p>
                        </td>
                    </tr>
                `;
                if (summaryBadge) {
                    summaryBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500"></span> 0 Kejadian';
                    summaryBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
                }
                if (paginationInfo) paginationInfo.innerText = 'Menampilkan 0 dari 0 data';
                if (paginationButtons) paginationButtons.innerHTML = '';
                return;
            }

            let activeCount = 0;
            sensorGapsStore.forEach(gap => {
                if (gap.is_active || gap.end_time === 'Masih Terputus') {
                    activeCount++;
                }
            });

            const totalRecords = sensorGapsStore.length;
            const totalGapsPages = Math.ceil(totalRecords / gapsPerPage) || 1;
            if (gapsCurrentPage > totalGapsPages) gapsCurrentPage = totalGapsPages;
            if (gapsCurrentPage < 1) gapsCurrentPage = 1;

            const startIndex = (gapsCurrentPage - 1) * gapsPerPage;
            const endIndex = Math.min(startIndex + gapsPerPage, totalRecords);
            const pageItems = sensorGapsStore.slice(startIndex, endIndex);

            let rowsHtml = '';
            pageItems.forEach((gap, pageIndex) => {
                const globalIndex = startIndex + pageIndex;
                const rowNum = globalIndex + 1;
                const startTimeStr = gap.start_date && gap.start_date !== '-' ? `${gap.start_date} ${gap.start_time}` : gap.start_time;

                let endTimeHtml = '';
                if (gap.is_active || gap.end_time === 'Masih Terputus') {
                    endTimeHtml = `
                        <span class="inline-flex items-center gap-1.5 text-rose-600 font-bold font-mono">
                            <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span> Masih Terputus
                        </span>
                    `;
                } else {
                    endTimeHtml = gap.end_date && gap.end_date !== '-' ? `${gap.end_date} ${gap.end_time}` : gap.end_time;
                }

                let statusBadgeHtml = '';
                if (gap.is_active || gap.end_time === 'Masih Terputus') {
                    statusBadgeHtml = `
                        <span class="px-2.5 py-1 text-[11px] rounded-full bg-rose-100 text-rose-700 font-bold border border-rose-200 inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">error</span> Terputus / Mati
                        </span>
                    `;
                } else {
                    statusBadgeHtml = `
                        <span class="px-2.5 py-1 text-[11px] rounded-full bg-emerald-100 text-emerald-700 font-medium border border-emerald-200 inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-xs">check_circle</span> Normal Kembali
                        </span>
                    `;
                }

                rowsHtml += `
                    <tr class="hover:bg-gray-50/70 transition-colors ${gap.is_active ? 'bg-rose-50/30' : ''}" id="gap_row_${globalIndex}">
                        <td class="px-4 py-3.5 text-xs text-center text-gray-500 font-medium">${rowNum}</td>
                        <td class="px-4 py-3.5 text-xs font-mono text-gray-800 font-medium">${startTimeStr}</td>
                        <td class="px-4 py-3.5 text-xs font-mono text-gray-700">${endTimeHtml}</td>
                        <td class="px-4 py-3.5 text-xs font-bold text-gray-900 gap-duration-cell">${gap.duration_formatted}</td>
                        <td class="px-4 py-3.5 text-xs whitespace-nowrap">${statusBadgeHtml}</td>
                    </tr>
                `;
            });

            tbody.innerHTML = rowsHtml;

            if (summaryBadge) {
                if (activeCount > 0) {
                    summaryBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span> ${totalRecords} Kejadian (${activeCount} Sedang Terputus)`;
                    summaryBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200';
                } else {
                    summaryBadge.innerHTML = `<span class="w-2 h-2 rounded-full bg-amber-500"></span> ${totalRecords} Kejadian (Selesai)`;
                    summaryBadge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200';
                }
            }

            renderGapsPagination(totalRecords, totalGapsPages);
        }

        function renderGapsPagination(totalRecords, totalPages) {
            const infoSpan = document.getElementById('gaps_pagination_info');
            const buttonsDiv = document.getElementById('gaps_pagination_buttons');

            if (infoSpan) {
                const startItem = totalRecords > 0 ? ((gapsCurrentPage - 1) * gapsPerPage) + 1 : 0;
                const endItem = Math.min(gapsCurrentPage * gapsPerPage, totalRecords);
                infoSpan.innerText = `Menampilkan ${startItem} sampai ${endItem} dari ${totalRecords} data`;
            }

            if (!buttonsDiv) return;

            if (totalPages <= 1) {
                buttonsDiv.innerHTML = '';
                return;
            }

            let buttonsHtml = '';
            buttonsHtml += `<button onclick="changeGapsPage(${gapsCurrentPage - 1})" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold ${gapsCurrentPage <= 1 ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-gray-100 text-gray-700 hover:bg-primary hover:text-white'} transition-all" ${gapsCurrentPage <= 1 ? 'disabled' : ''}><span class="material-symbols-outlined text-base">chevron_left</span></button>`;

            let startPage = Math.max(1, gapsCurrentPage - 2);
            let endPage = Math.min(totalPages, gapsCurrentPage + 2);

            if (startPage > 1) {
                buttonsHtml += `<button onclick="changeGapsPage(1)" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-primary hover:text-white transition-all">1</button>`;
                if (startPage > 2) buttonsHtml += `<span class="px-1 text-gray-400 text-xs">...</span>`;
            }

            for (let i = startPage; i <= endPage; i++) {
                buttonsHtml += `<button onclick="changeGapsPage(${i})" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold ${i === gapsCurrentPage ? 'bg-primary text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-primary hover:text-white'} transition-all">${i}</button>`;
            }

            if (endPage < totalPages) {
                if (endPage < totalPages - 1) buttonsHtml += `<span class="px-1 text-gray-400 text-xs">...</span>`;
                buttonsHtml += `<button onclick="changeGapsPage(${totalPages})" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-primary hover:text-white transition-all">${totalPages}</button>`;
            }

            buttonsHtml += `<button onclick="changeGapsPage(${gapsCurrentPage + 1})" class="w-8 h-8 inline-flex items-center justify-center rounded-xl text-xs font-semibold ${gapsCurrentPage >= totalPages ? 'bg-gray-100 text-gray-400 cursor-not-allowed' : 'bg-gray-100 text-gray-700 hover:bg-primary hover:text-white'} transition-all" ${gapsCurrentPage >= totalPages ? 'disabled' : ''}><span class="material-symbols-outlined text-base">chevron_right</span></button>`;

            buttonsDiv.innerHTML = buttonsHtml;
        }

        function changeGapsPage(page) {
            const totalGapsPages = Math.ceil(sensorGapsStore.length / gapsPerPage) || 1;
            if (page < 1 || page > totalGapsPages || page === gapsCurrentPage) return;
            gapsCurrentPage = page;
            renderSensorGapsTable();
        }

        function formatDurationJS(seconds) {
            if (seconds < 60) {
                return seconds + ' Detik';
            }
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            const secs = seconds % 60;

            const parts = [];
            if (hours > 0) parts.push(hours + ' Jam');
            if (minutes > 0) parts.push(minutes + ' Menit');
            if (secs > 0) parts.push(secs + ' Detik');

            return parts.join(' ');
        }

        function startLiveDowntimeTicker() {
            if (liveTickerInterval) clearInterval(liveTickerInterval);

            liveTickerInterval = setInterval(() => {
                if (dryerStatus !== 'on going' && dryerStatus !== 'ongoing' && dryerStatus !== 'pending') return;

                const now = new Date();

                if (!lastReceivedPacketTime) {
                    if (latestDataStore.last_date && latestDataStore.last_time) {
                        try {
                            const timeClean = latestDataStore.last_time.split('.')[0];
                            lastReceivedPacketTime = new Date(`${latestDataStore.last_date}T${timeClean}`);
                        } catch(e) {
                            lastReceivedPacketTime = now;
                        }
                    } else {
                        lastReceivedPacketTime = now;
                    }
                }

                const diffSeconds = Math.floor((now - lastReceivedPacketTime) / 1000);

                if (diffSeconds >= 6) {
                    if (sensorGapsStore.length > 0 && sensorGapsStore[0].is_active) {
                        sensorGapsStore[0].duration_seconds = diffSeconds;
                        sensorGapsStore[0].duration_formatted = formatDurationJS(diffSeconds);

                        const firstRow = document.getElementById('gap_row_0');
                        if (firstRow) {
                            const durationCell = firstRow.querySelector('.gap-duration-cell');
                            if (durationCell) durationCell.textContent = sensorGapsStore[0].duration_formatted;
                        } else {
                            renderSensorGapsTable();
                        }
                    } else {
                        const nowStrDate = now.toISOString().slice(0, 10);
                        const nowStrTime = now.toTimeString().slice(0, 8);
                        const packetStrDate = lastReceivedPacketTime ? lastReceivedPacketTime.toISOString().slice(0, 10) : nowStrDate;
                        const packetStrTime = lastReceivedPacketTime ? lastReceivedPacketTime.toTimeString().slice(0, 8) : nowStrTime;

                        sensorGapsStore.unshift({
                            start_datetime: `${packetStrDate} ${packetStrTime}`,
                            end_datetime: null,
                            start_time: packetStrTime,
                            end_time: 'Masih Terputus',
                            start_date: packetStrDate,
                            end_date: '-',
                            duration_seconds: diffSeconds,
                            duration_formatted: formatDurationJS(diffSeconds),
                            status: 'Terputus / Mati',
                            is_active: true
                        });
                        renderSensorGapsTable();
                    }
                }
            }, 1000);
        }

        function changePage(page) {
            if (page < 1 || page > totalPages || page === currentPage) return;
            currentPage = page;
            loadInitialData(page);
        }
    </script>
    <style>
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-5px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.3s ease-out;
        }

        .animate-pulse {
            animation: pulse 0.3s ease-out;
        }

        @keyframes pulse {

            0%,
            100% {
                background-color: transparent;
            }

            50% {
                background-color: #f3f4f6;
            }
        }
    </style>
@endpush
