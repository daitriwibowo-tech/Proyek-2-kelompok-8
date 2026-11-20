<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LandingPageSetting;

class LandingPageSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $settings = [
            [
                'key' => 'meta',
                'value' => [
                    'title' => 'SRI PINTAR - Solusi Digital Pengeringan Gabah',
                    'description' => 'Solusi IoT untuk pengeringan gabah yang efisien dengan pemantauan real-time dan prediksi akurat',
                    'keywords' => 'IoT, gabah, pengeringan, pertanian, sensor, prediksi, smart farming, SRI PINTAR',
                ],
                'description' => 'Meta tag SEO untuk Landing Page',
            ],
            [
                'key' => 'hero',
                'value' => [
                    'tagline' => 'Sistem Pintar Pengeringan',
                    'title' => 'Revolusi Digital untuk <br><span style="color: var(--primary);">Pengeringan Gabah</span>',
                    'subtitle' => 'Tingkatkan efisiensi dan kualitas panen dengan teknologi IoT. Pantau suhu, kelembaban, dan proses pengeringan secara real-time.',
                    'download_text' => 'Download di',
                    'download_store' => 'Google Play',
                    'download_link' => '#',
                    'download_badge_url' => 'https://upload.wikimedia.org/wikipedia/commons/7/78/Google_Play_Store_badge_EN.svg',
                    'image_url' => 'assets_landingpage2/img/gambar_mobile.png',
                ],
                'description' => 'Hero Banner Section',
            ],
            [
                'key' => 'about',
                'value' => [
                    'tagline' => 'Tentang Kami',
                    'title' => 'Tentang <span style="color: var(--primary);">SRI PINTAR</span>',
                    'subtitle' => 'Kami hadir untuk merevolusi sektor pertanian Indonesia melalui integrasi teknologi IoT terkini.',
                    'story_title' => 'Cerita Kami, Berawal dari Indramayu',
                    'story_content' => '<p>SRI PINTAR lahir dari pengamatan langsung terhadap tantangan yang dihadapi petani padi di Indramayu, salah satu lumbung padi nasional. Proses pengeringan gabah yang masih sangat bergantung pada cuaca seringkali mengakibatkan penurunan kualitas dan kerugian finansial.</p><p>Melihat potensi teknologi Internet of Things (IoT) untuk memberikan solusi presisi, tim kami mengembangkan sistem cerdas yang tidak hanya memantau suhu dan kelembaban, tetapi juga memprediksi waktu pengeringan optimal.</p><p>Kini, kami berkomitmen untuk memperluas jangkauan teknologi ini, memberdayakan lebih banyak petani untuk mencapai kemandirian dan kesejahteraan melalui inovasi.</p>',
                    'story_image' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS0qxunA2AfiJnHwGCrYAXCOym1a07w-wby0hTvQwkevTixbtVzaRXZrjqO&s=10',
                ],
                'description' => 'Tentang Kami Section',
            ],
            [
                'key' => 'vision_mission',
                'value' => [
                    'title' => 'Visi & Misi Kami',
                    'vision' => 'Menjadi pelopor transformasi digital dalam agrikultur Indonesia, mewujudkan ekosistem pertanian yang cerdas, presisi, dan berkelanjutan untuk ketahanan pangan nasional.',
                    'mission' => [
                        'Menyediakan solusi IoT yang mudah diakses dan diandalkan oleh petani.',
                        'Meningkatkan kualitas pasca-panen melalui monitoring dan analitik presisi.',
                        'Mendorong kolaborasi lintas sektor untuk memajukan teknologi pertanian.',
                    ],
                ],
                'description' => 'Visi & Misi Section',
            ],
            [
                'key' => 'core_values',
                'value' => [
                    'title' => 'Nilai Inti Kami',
                    'subtitle' => 'Prinsip yang memandu setiap inovasi yang kami bangun.',
                    'values' => [
                        ['icon' => 'hub', 'title' => 'Integrasi', 'desc' => 'Menghubungkan perangkat, data, dan pengguna secara mulus.'],
                        ['icon' => 'lightbulb', 'title' => 'Inovasi', 'desc' => 'Terus mengeksplorasi teknologi baru untuk solusi yang lebih baik.'],
                        ['icon' => 'eco', 'title' => 'Keberlanjutan', 'desc' => 'Fokus pada efisiensi energi dan praktik ramah lingkungan.'],
                        ['icon' => 'group', 'title' => 'Dampak Sosial', 'desc' => 'Memberikan manfaat nyata bagi kesejahteraan komunitas petani.'],
                    ],
                ],
                'description' => 'Core Values Section',
            ],
            [
                'key' => 'why_choose_us',
                'value' => [
                    'tagline' => 'Fitur Unggulan',
                    'title' => 'Kenapa Memilih <span style="color: var(--primary);">SRI PINTAR</span>?',
                    'subtitle' => 'Solusi terintegrasi untuk hasil pertanian yang lebih optimal dan terprediksi.',
                    'items' => [
                        ['icon' => 'monitoring', 'title' => 'Real-Time Monitoring', 'desc' => 'Pantau kondisi gabah 24/7 dari mana saja. Dapatkan notifikasi instan untuk setiap perubahan kritis.'],
                        ['icon' => 'psychology', 'title' => 'Akurasi AI', 'desc' => 'Algoritma cerdas memprediksi waktu pengeringan optimal berdasarkan cuaca dan data historis.'],
                        ['icon' => 'verified', 'title' => 'Kualitas Terjaga', 'desc' => 'Hindari over-drying atau under-drying. Pertahankan kualitas premium gabah untuk nilai jual lebih tinggi.'],
                    ],
                ],
                'description' => 'Why Choose Us Section',
            ],
            [
                'key' => 'keunggulan',
                'value' => [
                    'tagline' => 'Keunggulan',
                    'title' => 'Teknologi <span style="color: var(--primary);">Presisi & Andal</span>',
                    'subtitle' => 'SRI PINTAR mendukung pertanian presisi dengan teknologi terdepan.',
                    'items' => [
                        ['icon' => 'precision_manufacturing', 'title' => 'Presisi Pertanian Tinggi', 'desc' => 'Akurasi tinggi untuk hasil panen yang optimal dan konsisten.'],
                        ['icon' => 'devices', 'title' => 'Multi Alat IoT', 'desc' => 'Dukung beberapa alat IoT dalam 1 proses pengeringan.'],
                        ['icon' => 'wifi_off', 'title' => 'Dukung Offline', 'desc' => 'Tetap berfungsi saat koneksi internet terputus.'],
                        ['icon' => 'tune', 'title' => 'Kalibrasi Lebih Mudah', 'desc' => 'Kalibrasi sensor yang mudah dan akurat untuk hasil terbaik.'],
                    ],
                ],
                'description' => 'Keunggulan Section',
            ],
            [
                'key' => 'manfaat',
                'value' => [
                    'tagline' => 'Manfaat Produk',
                    'title' => 'Bed Dryer <span style="color: var(--primary);">Dengan vs Tanpa</span> SRI PINTAR',
                    'subtitle' => 'Lihat perbandingan langsung antara bed dryer konvensional dan bed dryer dengan teknologi IoT SRI PINTAR.',
                    'tanpa_tag' => 'Tanpa SRI PINTAR',
                    'tanpa_title' => 'Bed Dryer Konvensional',
                    'tanpa_items' => [
                        'Resiko over-drying atau under-drying tinggi',
                        'Operator terpapar asap dan polusi',
                        'Produksi loss akibat kesalahan manusia',
                        'Tidak ada notifikasi status pengeringan',
                        'Pemantauan harus di lokasi',
                        'Tidak ada riwayat pengeringan',
                        'Kalibrasi manual dan sulit',
                    ],
                    'dengan_tag' => 'Dengan SRI PINTAR',
                    'dengan_title' => 'Bed Dryer Smart IoT',
                    'dengan_items' => [
                        'Hindari over-drying & under-drying dengan sensor presisi',
                        'K3 operator terjaga dengan pemantauan jarak jauh',
                        'Cegah production loss dengan notifikasi real-time',
                        'Notifikasi pemberitahuan gabah secara real-time',
                        'Pemantauan status pengeringan jarak jauh',
                        'Riwayat & laporan pengeringan data lengkap',
                        'Kalibrasi lebih mudah & akurat',
                    ],
                ],
                'description' => 'Manfaat Produk Section',
            ],
            [
                'key' => 'services',
                'value' => [
                    'tagline' => 'Layanan',
                    'title' => 'Layanan <span style="color: var(--primary);">SRI PINTAR</span>',
                    'subtitle' => 'Solusi lengkap untuk kebutuhan pengeringan gabah Anda.',
                    'items' => [
                        ['icon' => 'wifi', 'title' => 'Sensor IoT Cerdas', 'desc' => 'Monitoring real-time suhu dan kelembaban dengan akurasi tinggi menggunakan sensor BME280 & NTC kelas industri.'],
                        ['icon' => 'phone_iphone', 'title' => 'Aplikasi Web & Mobile', 'desc' => 'Akses data kapan saja, di mana saja melalui dashboard intuitif yang dirancang untuk kemudahan pemantauan.'],
                        ['icon' => 'cloud_sync', 'title' => 'Analisis Data', 'desc' => 'Analisis data historis mendalam untuk perencanaan strategis dan optimasi proses pengeringan jangka panjang.'],
                        ['icon' => 'support_agent', 'title' => 'Dukungan CS', 'desc' => 'Tim support teknis berdedikasi siap membantu Anda kapanpun dibutuhkan dengan respon cepat dan solusi tepat.'],
                    ],
                ],
                'description' => 'Layanan Section',
            ],
            [
                'key' => 'features_utama',
                'value' => [
                    'tagline' => 'Fitur Unggulan',
                    'title' => 'Solusi Lengkap untuk <span style="color: var(--primary);">Pengeringan Gabah</span>',
                    'subtitle' => 'Dapatkan kemudahan dan efisiensi dengan fitur-fitur canggih SRI PINTAR.',
                    'items' => [
                        ['icon' => 'compare_arrows', 'title' => 'Perbandingan Bed Dryer', 'desc' => 'Lihat perbedaan signifikan antara bed dryer dengan dan tanpa produk SRI PINTAR. Tingkatkan efisiensi pengeringan Anda.'],
                        ['icon' => 'masks', 'title' => 'K3 Operator', 'desc' => 'Kurangi paparan polusi asap gabah saat pengeringan dengan pemantauan jarak jauh. Lindungi kesehatan operator.'],
                        ['icon' => 'check_circle', 'title' => 'Hindari Over/Under Drying', 'desc' => 'Pantau kadar air secara real-time untuk menghindari pengeringan berlebih atau kurang. Jaga kualitas gabah tetap optimal.'],
                        ['icon' => 'trending_up', 'title' => 'Efisiensi Operasi', 'desc' => 'Optimalkan proses pengeringan dengan data akurat dan rekomendasi cerdas. Hemat waktu, tenaga, dan biaya operasional.'],
                        ['icon' => 'notifications', 'title' => 'Notifikasi Realtime', 'desc' => 'Dapatkan pemberitahuan instan tentang status pengeringan gabah. Pantau setiap perubahan kritis dari jarak jauh.'],
                        ['icon' => 'wifi', 'title' => 'Pemantauan Jarak Jauh', 'desc' => 'Pantau status pengeringan dari mana saja, kapan saja. Akses data real-time melalui web dan mobile.'],
                    ],
                ],
                'description' => 'Fitur Utama Section',
            ],
            [
                'key' => 'features_lengkap',
                'value' => [
                    'tagline' => 'Semua Fitur',
                    'title' => 'Fitur Lengkap <span style="color: var(--primary);">SRI PINTAR</span>',
                    'subtitle' => 'Dapatkan semua fitur canggih dalam satu platform terintegrasi.',
                    'items' => [
                        ['icon' => 'history', 'title' => 'Riwayat Pengeringan', 'desc' => 'Data lengkap setiap sesi pengeringan tersimpan rapi.'],
                        ['icon' => 'assignment', 'title' => 'Laporan Pengeringan', 'desc' => 'Laporan lengkap dengan data detail untuk analisis.'],
                        ['icon' => 'warehouse', 'title' => 'Pengelolaan RMU Terpusat', 'desc' => 'Kelola alamat, gudang, dan bed dryer dalam satu tempat.'],
                        ['icon' => 'assignment_ind', 'title' => 'Sistem Penugasan Operator', 'desc' => 'Kelola dan tugaskan operator dengan mudah dan terstruktur.'],
                        ['icon' => 'verified', 'title' => 'Garansi 12 Bulan', 'desc' => 'Garansi penuh 12 bulan untuk setiap produk SRI PINTAR.'],
                        ['icon' => 'pin_drop', 'title' => 'Pemasangan Khusus Indramayu', 'desc' => 'Dukungan pemasangan khusus untuk wilayah Kabupaten Indramayu.'],
                        ['icon' => 'star', 'title' => 'Testimoni Pengguna', 'desc' => 'Lihat manfaat nyata dari para pengguna SRI PINTAR.'],
                        ['icon' => 'schedule', 'title' => 'Estimasi Durasi Pengeringan', 'desc' => 'Dapatkan prediksi waktu pengeringan yang akurat.'],
                        ['icon' => 'download', 'title' => 'Free Download', 'desc' => 'Aplikasi gratis untuk monitoring di mana saja.'],
                    ],
                ],
                'description' => 'Fitur Lengkap Section',
            ],
            [
                'key' => 'work_process',
                'value' => [
                    'tagline' => 'Cara Kerja',
                    'title' => 'Mulai dalam <span style="color: var(--primary);">3 Langkah</span> Mudah',
                    'subtitle' => 'Proses sederhana untuk mendapatkan sistem IoT canggih.',
                    'items' => [
                        [
                            'step_number' => '1',
                            'title' => 'Pesan & Bayar',
                            'desc' => 'Pilih paket atau perangkat IoT sesuai kebutuhan. Lakukan pembayaran dengan mudah.',
                            'image' => 'https://www.pymnts.com/wp-content/uploads/2023/07/A2A-payments.jpg',
                            'details' => ['Pilihan fleksibel', 'Pembayaran aman'],
                        ],
                        [
                            'step_number' => '2',
                            'title' => 'Instalasi Profesional',
                            'desc' => 'Tim ahli memasang perangkat IoT di bed dryer Anda dengan cepat dan akurat.',
                            'image' => 'https://blues.com/wp-content/uploads/2022/07/use-case_dashboard-scaled.jpg',
                            'details' => ['Teknisi berpengalaman', 'Training penggunaan'],
                        ],
                        [
                            'step_number' => '3',
                            'title' => 'Monitor & Optimasi',
                            'desc' => 'Pantau proses pengeringan secara real-time melalui aplikasi web dan mobile.',
                            'image' => 'https://images.unsplash.com/photo-1556155092-490a1ba16284?auto=format&fit=crop&w=600&q=80',
                            'details' => ['Dashboard real-time', 'Notifikasi otomatis'],
                        ]
                    ]
                ],
                'description' => 'Work Process Section',
            ],
            [
                'key' => 'testimonials',
                'value' => [
                    'tagline' => 'Testimoni',
                    'title' => 'Apa Kata <span style="color: var(--primary);">Pengguna</span>',
                    'items' => [
                        [
                            'rating' => 5,
                            'content' => 'SRI PINTAR sangat membantu saya memantau pengeringan gabah tanpa harus berada di lokasi. Efisiensi meningkat drastis!',
                            'author' => 'Pak Udin',
                            'role' => 'Petani Indramayu',
                        ],
                        [
                            'rating' => 5,
                            'content' => 'Dengan SRI PINTAR, saya bisa menghindari over-drying dan under-drying. Kualitas gabah saya meningkat pesat!',
                            'author' => 'Ibu Siti',
                            'role' => 'Pemilik RMU',
                        ]
                    ]
                ],
                'description' => 'Testimonials Section',
            ],
            [
                'key' => 'cta',
                'value' => [
                    'title' => 'Siap Tingkatkan Produktivitas Anda?',
                    'subtitle' => 'Bergabung dengan petani yang telah merasakan manfaat SRI PINTAR',
                ],
                'description' => 'CTA Section',
            ],
            [
                'key' => 'contact',
                'value' => [
                    'email' => 'sripintarofficial@gmail.com',
                    'phone' => '+62 895-7103-63200',
                    'address' => 'Jl. Raya Lohbener Lama No.08, Legok, Kec. Lohbener, Kabupaten Indramayu, Jawa Barat 45252',
                    'footer_desc' => 'Solusi teknologi IoT untuk pengeringan gabah yang efisien dan modern.',
                ],
                'description' => 'Contact and Footer Info',
            ],
        ];

        foreach ($settings as $setting) {
            LandingPageSetting::updateOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'description' => $setting['description'],
                ]
            );
        }
    }
}
