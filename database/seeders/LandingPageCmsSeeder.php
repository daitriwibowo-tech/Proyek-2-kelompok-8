<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LandingSetting;
use App\Models\LandingContent;
use App\Models\Testimonial;
use App\Models\Faq;

class LandingPageCmsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Seed landing_settings
        $settings = [
            [
                'key' => 'meta',
                'value' => [
                    'title' => 'SRI PINTAR - Solusi Digital Pengeringan Gabah',
                    'description' => 'Solusi IoT untuk pengeringan gabah yang efisien dengan pemantauan real-time dan prediksi akurat',
                    'keywords' => 'IoT, gabah, pengeringan, pertanian, sensor, prediksi, smart farming, SRI PINTAR',
                ]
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
                ]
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
                ]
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
                ]
            ],
            [
                'key' => 'cta',
                'value' => [
                    'title' => 'Siap Tingkatkan Produktivitas Anda?',
                    'subtitle' => 'Bergabung dengan petani yang telah merasakan manfaat SRI PINTAR',
                ]
            ],
            [
                'key' => 'contact',
                'value' => [
                    'email' => 'sripintarofficial@gmail.com',
                    'phone' => '+62 895-7103-63200',
                    'address' => 'Jl. Raya Lohbener Lama No.08, Legok, Kec. Lohbener, Kabupaten Indramayu, Jawa Barat 45252',
                    'footer_desc' => 'Solusi teknologi IoT untuk pengeringan gabah yang efisien dan modern.',
                ]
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
                        'Kalibrasi manual dan sulit'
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
                        'Kalibrasi lebih mudah & akurat'
                    ]
                ]
            ],
            [
                'key' => 'header_logo',
                'value' => 'assets_landingpage2/img/Logo_SriPintar1.png'
            ],
            [
                'key' => 'header_brand',
                'value' => 'SRI PINTAR'
            ],
            [
                'key' => 'header_subtitle',
                'value' => 'Smart Rice Indicator & Predictive AI Realtime'
            ],
            [
                'key' => 'footer_logo',
                'value' => 'assets_landingpage2/img/Logo_SriPintar1.png'
            ],
            [
                'key' => 'footer_brand',
                'value' => 'SRI PINTAR'
            ],
            [
                'key' => 'header_menu',
                'value' => [
                    ['label' => 'Beranda', 'link' => '#hero'],
                    ['label' => 'Tentang Kami', 'link' => '#about'],
                    ['label' => 'Manfaat', 'link' => '#benefits'],
                    ['label' => 'Layanan', 'link' => '#services'],
                    ['label' => 'Fitur', 'link' => '#features'],
                    ['label' => 'Proses', 'link' => '#work-process'],
                    ['label' => 'Harga', 'link' => '#pricing'],
                ]
            ],
            [
                'key' => 'footer_menu',
                'value' => [
                    ['label' => 'Beranda', 'link' => '#hero'],
                    ['label' => 'Tentang Kami', 'link' => '#about'],
                    ['label' => 'Manfaat', 'link' => '#benefits'],
                    ['label' => 'Layanan', 'link' => '#services'],
                    ['label' => 'Fitur', 'link' => '#features'],
                    ['label' => 'Proses', 'link' => '#work-process'],
                    ['label' => 'Harga', 'link' => '#pricing'],
                ]
            ],
        ];

        foreach ($settings as $setting) {
            LandingSetting::updateOrCreate(
                ['key' => $setting['key']],
                ['value' => $setting['value']]
            );
        }

        // 2. Seed landing_contents (Repeating)
        $contents = [
            // Nilai Inti Kami
            [
                'section_name' => 'core_values',
                'title' => 'Integrasi',
                'description' => 'Menghubungkan perangkat, data, dan pengguna secara mulus.',
                'icon_or_image' => 'hub',
                'order' => 1
            ],
            [
                'section_name' => 'core_values',
                'title' => 'Inovasi',
                'description' => 'Terus mengeksplorasi teknologi baru untuk solusi yang lebih baik.',
                'icon_or_image' => 'lightbulb',
                'order' => 2
            ],
            [
                'section_name' => 'core_values',
                'title' => 'Keberlanjutan',
                'description' => 'Fokus pada efisiensi energi dan praktik ramah lingkungan.',
                'icon_or_image' => 'eco',
                'order' => 3
            ],
            [
                'section_name' => 'core_values',
                'title' => 'Dampak Sosial',
                'description' => 'Memberikan manfaat nyata bagi kesejahteraan komunitas petani.',
                'icon_or_image' => 'group',
                'order' => 4
            ],

            // Kenapa Memilih Kami (why_choose_us)
            [
                'section_name' => 'why_choose_us',
                'title' => 'Real-Time Monitoring',
                'description' => 'Pantau kondisi gabah 24/7 dari mana saja. Dapatkan notifikasi instan untuk setiap perubahan kritis.',
                'icon_or_image' => 'monitoring',
                'order' => 1
            ],
            [
                'section_name' => 'why_choose_us',
                'title' => 'Akurasi AI',
                'description' => 'Algoritma cerdas memprediksi waktu pengeringan optimal berdasarkan cuaca dan data historis.',
                'icon_or_image' => 'psychology',
                'order' => 2
            ],
            [
                'section_name' => 'why_choose_us',
                'title' => 'Kualitas Terjaga',
                'description' => 'Hindari over-drying atau under-drying. Pertahankan kualitas premium gabah untuk nilai jual lebih tinggi.',
                'icon_or_image' => 'verified',
                'order' => 3
            ],

            // Keunggulan Teknologi (keunggulan)
            [
                'section_name' => 'keunggulan',
                'title' => 'Presisi Pertanian Tinggi',
                'description' => 'Akurasi tinggi untuk hasil panen yang optimal dan konsisten.',
                'icon_or_image' => 'precision_manufacturing',
                'order' => 1
            ],
            [
                'section_name' => 'keunggulan',
                'title' => 'Multi Alat IoT',
                'description' => 'Dukung beberapa alat IoT dalam 1 proses pengeringan.',
                'icon_or_image' => 'devices',
                'order' => 2
            ],
            [
                'section_name' => 'keunggulan',
                'title' => 'Dukung Offline',
                'description' => 'Tetap berfungsi saat koneksi internet terputus.',
                'icon_or_image' => 'wifi_off',
                'order' => 3
            ],
            [
                'section_name' => 'keunggulan',
                'title' => 'Kalibrasi Lebih Mudah',
                'description' => 'Kalibrasi sensor yang mudah dan akurat untuk hasil terbaik.',
                'icon_or_image' => 'tune',
                'order' => 4
            ],

            // Layanan Kami (services)
            [
                'section_name' => 'services',
                'title' => 'Sensor IoT Cerdas',
                'description' => 'Monitoring real-time suhu dan kelembaban dengan akurasi tinggi menggunakan sensor BME280 & NTC kelas industri.',
                'icon_or_image' => 'wifi',
                'order' => 1
            ],
            [
                'section_name' => 'services',
                'title' => 'Aplikasi Web & Mobile',
                'description' => 'Akses data kapan saja, di mana saja melalui dashboard intuitif yang dirancang untuk kemudahan pemantauan.',
                'icon_or_image' => 'phone_iphone',
                'order' => 2
            ],
            [
                'section_name' => 'services',
                'title' => 'Analisis Data',
                'description' => 'Analisis data historis mendalam untuk perencanaan strategis dan optimasi proses pengeringan jangka panjang.',
                'icon_or_image' => 'cloud_sync',
                'order' => 3
            ],
            [
                'section_name' => 'services',
                'title' => 'Dukungan CS',
                'description' => 'Tim support teknis berdedikasi siap membantu Anda kapanpun dibutuhkan dengan respon cepat dan solusi tepat.',
                'icon_or_image' => 'support_agent',
                'order' => 4
            ],

            // Fitur Utama (features_utama)
            [
                'section_name' => 'features_utama',
                'title' => 'Perbandingan Bed Dryer',
                'description' => 'Lihat perbedaan signifikan antara bed dryer dengan dan tanpa produk SRI PINTAR. Tingkatkan efisiensi pengeringan Anda.',
                'icon_or_image' => 'compare_arrows',
                'order' => 1
            ],
            [
                'section_name' => 'features_utama',
                'title' => 'K3 Operator',
                'description' => 'Kurangi paparan polusi asap gabah saat pengeringan dengan pemantauan jarak jauh. Lindungi kesehatan operator.',
                'icon_or_image' => 'masks',
                'order' => 2
            ],
            [
                'section_name' => 'features_utama',
                'title' => 'Hindari Over/Under Drying',
                'description' => 'Pantau kadar air secara real-time untuk menghindari pengeringan berlebih atau kurang. Jaga kualitas gabah tetap optimal.',
                'icon_or_image' => 'check_circle',
                'order' => 3
            ],
            [
                'section_name' => 'features_utama',
                'title' => 'Efisiensi Operasi',
                'description' => 'Optimalkan proses pengeringan dengan data akurat dan rekomendasi cerdas. Hemat waktu, tenaga, dan biaya operasional.',
                'icon_or_image' => 'trending_up',
                'order' => 4
            ],
            [
                'section_name' => 'features_utama',
                'title' => 'Notifikasi Realtime',
                'description' => 'Dapatkan pemberitahuan instan tentang status pengeringan gabah. Pantau setiap perubahan kritis dari jarak jauh.',
                'icon_or_image' => 'notifications',
                'order' => 5
            ],
            [
                'section_name' => 'features_utama',
                'title' => 'Pemantauan Jarak Jauh',
                'description' => 'Pantau status pengeringan dari mana saja, kapan saja. Akses data real-time melalui web dan mobile.',
                'icon_or_image' => 'wifi',
                'order' => 6
            ],

            // Fitur Lengkap Lainnya (features_lengkap)
            [
                'section_name' => 'features_lengkap',
                'title' => 'Riwayat Pengeringan',
                'description' => 'Data lengkap setiap sesi pengeringan tersimpan rapi.',
                'icon_or_image' => 'history',
                'order' => 1
            ],
            [
                'section_name' => 'features_lengkap',
                'title' => 'Laporan Pengeringan',
                'description' => 'Laporan lengkap dengan data detail untuk analisis.',
                'icon_or_image' => 'assignment',
                'order' => 2
            ],
            [
                'section_name' => 'features_lengkap',
                'title' => 'Pengelolaan RMU Terpusat',
                'description' => 'Kelola alamat, gudang, dan bed dryer dalam satu tempat.',
                'icon_or_image' => 'warehouse',
                'order' => 3
            ],
            [
                'section_name' => 'features_lengkap',
                'title' => 'Sistem Penugasan Operator',
                'description' => 'Kelola dan tugaskan operator dengan mudah dan terstruktur.',
                'icon_or_image' => 'assignment_ind',
                'order' => 4
            ],
            [
                'section_name' => 'features_lengkap',
                'title' => 'Garansi 12 Bulan',
                'description' => 'Garansi penuh 12 bulan untuk setiap produk SRI PINTAR.',
                'icon_or_image' => 'verified',
                'order' => 5
            ],
            [
                'section_name' => 'features_lengkap',
                'title' => 'Pemasangan Khusus Indramayu',
                'description' => 'Dukungan pemasangan khusus untuk wilayah Kabupaten Indramayu.',
                'icon_or_image' => 'pin_drop',
                'order' => 6
            ],
            [
                'section_name' => 'features_lengkap',
                'title' => 'Testimoni Pengguna',
                'description' => 'Lihat manfaat nyata dari para pengguna SRI PINTAR.',
                'icon_or_image' => 'star',
                'order' => 7
            ],
            [
                'section_name' => 'features_lengkap',
                'title' => 'Estimasi Durasi Pengeringan',
                'description' => 'Dapatkan prediksi waktu pengeringan yang akurat.',
                'icon_or_image' => 'schedule',
                'order' => 8
            ],
            [
                'section_name' => 'features_lengkap',
                'title' => 'Free Download',
                'description' => 'Aplikasi gratis untuk monitoring di mana saja.',
                'icon_or_image' => 'download',
                'order' => 9
            ],

            // Proses Kerja (work_process)
            [
                'section_name' => 'work_process',
                'title' => 'Pesan & Bayar',
                'description' => json_encode([
                    'text' => 'Pilih paket atau perangkat IoT sesuai kebutuhan. Lakukan pembayaran dengan mudah.',
                    'details' => ['Pilihan fleksibel', 'Pembayaran aman']
                ]),
                'icon_or_image' => 'https://www.pymnts.com/wp-content/uploads/2023/07/A2A-payments.jpg',
                'order' => 1
            ],
            [
                'section_name' => 'work_process',
                'title' => 'Instalasi Profesional',
                'description' => json_encode([
                    'text' => 'Tim ahli memasang perangkat IoT di bed dryer Anda dengan cepat dan akurat.',
                    'details' => ['Teknisi berpengalaman', 'Training penggunaan']
                ]),
                'icon_or_image' => 'https://blues.com/wp-content/uploads/2022/07/use-case_dashboard-scaled.jpg',
                'order' => 2
            ],
            [
                'section_name' => 'work_process',
                'title' => 'Monitor & Optimasi',
                'description' => json_encode([
                    'text' => 'Pantau proses pengeringan secara real-time melalui aplikasi web dan mobile.',
                    'details' => ['Dashboard real-time', 'Notifikasi otomatis']
                ]),
                'icon_or_image' => 'https://images.unsplash.com/photo-1556155092-490a1ba16284?auto=format&fit=crop&w=600&q=80',
                'order' => 3
            ],
        ];

        foreach ($contents as $content) {
            LandingContent::create($content);
        }

        // 3. Seed testimonials
        $testimonials = [
            [
                'name' => 'Pak Udin',
                'profession' => 'Petani Indramayu',
                'content' => 'SRI PINTAR sangat membantu saya memantau pengeringan gabah tanpa harus berada di lokasi. Efisiensi meningkat drastis!',
                'photo' => null,
                'rating' => 5
            ],
            [
                'name' => 'Ibu Siti',
                'profession' => 'Pemilik RMU',
                'content' => 'Dengan SRI PINTAR, saya bisa menghindari over-drying dan under-drying. Kualitas gabah saya meningkat pesat!',
                'photo' => null,
                'rating' => 5
            ],
        ];

        foreach ($testimonials as $testi) {
            Testimonial::create($testi);
        }

        // 4. Seed FAQs
        $faqs = [
            [
                'question' => 'Apa itu SRI PINTAR?',
                'answer' => 'SRI PINTAR adalah sistem pengeringan gabah cerdas berbasis Internet of Things (IoT) yang dilengkapi sensor pemantauan suhu, kelembaban udara, dan kelembaban gabah secara real-time untuk meningkatkan efisiensi serta kualitas pasca-panen.',
                'order' => 1,
                'is_active' => true
            ],
            [
                'question' => 'Bagaimana cara kerja sensor IoT pada Bed Dryer?',
                'answer' => 'Sensor dipasang pada area bed dryer untuk membaca parameter suhu dan kelembaban secara kontinyu. Data dikirimkan ke server cloud dan dianalisis oleh algoritma pintar untuk memprediksi kadar air gabah serta mengabarkan kapan pengeringan selesai.',
                'order' => 2,
                'is_active' => true
            ],
            [
                'question' => 'Apakah SRI PINTAR bisa dipasang pada Bed Dryer yang sudah ada?',
                'answer' => 'Ya! Perangkat IoT SRI PINTAR dirancang secara modular dan sangat kompatibel dengan berbagai jenis serta kapasitas mesin Bed Dryer konvensional maupun modern.',
                'order' => 3,
                'is_active' => true
            ],
            [
                'question' => 'Bagaimana cara memantau proses pengeringan dari jarak jauh?',
                'answer' => 'Pengguna dapat memantau status pengeringan, grafik suhu, kadar air gabah, serta menerima notifikasi pengeringan selesai secara langsung melalui aplikasi web dan mobile SRI PINTAR kapan saja dan di mana saja.',
                'order' => 4,
                'is_active' => true
            ],
            [
                'question' => 'Bagaimana sistem lisensi token atau paket perangkat di SRI PINTAR?',
                'answer' => 'SRI PINTAR menyediakan pilihan pembelian perangkat IoT lengkap beserta lisensi kuota token pengeringan yang dapat disesuaikan dengan kebutuhan kapasitas dan operasional penggilingan padi Anda.',
                'order' => 5,
                'is_active' => true
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::create($faq);
        }
    }
}
