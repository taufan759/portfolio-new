<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

/**
 * Curated project list, ordered from strongest to lighter work (the order of $projects below is the display order).
 * Copy is deliberately short and teasing: it hints at what each project does and leaves the rest to the visit.
 * Matches projects by slug and UPDATES them, so run it only to reset these projects to the curated content.
 */
class ProjectShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $projects = $this->projects();

        foreach ($projects as $i => $p) {
            Project::updateOrCreate(['slug' => $p['slug']], [
                'title' => $p['title'],
                'category' => $p['categories'][0],
                'categories' => $p['categories'],
                'kind' => $p['kind'],
                'year' => $p['year'] ?? null,
                'description' => $p['en'],
                'description_id' => $p['id'],
                'details' => $p['details_en'] ?? null,
                'details_id' => $p['details_id'] ?? null,
                'tags' => $p['tags'],
                'image' => 'images/projects/'.($p['image'] ?? $p['slug']).'.webp',
                'url' => $p['url'] ?? null,
                'sort' => $i,
                'is_published' => true,
                'is_featured' => $i < 6,
            ]);
        }

        // Older projects keep their content; they simply follow the curated ones.
        $next = count($projects);
        foreach (['sd-lumingser-01', 'senada', 'sea-catering', 'bipemas', 'greensaver'] as $slug) {
            Project::where('slug', $slug)->update(['sort' => $next++, 'is_featured' => false]);
        }
        // Still a demo, so it stays out of the public list.
        Project::where('slug', 'jagomarketing-ai')->update(['is_published' => false, 'is_featured' => false]);
        Project::whereIn('slug', ['senada', 'sea-catering'])->update(['year' => 2025]);
        Project::whereIn('slug', ['bipemas', 'greensaver'])->update(['categories' => json_encode(['uiux'])]);
        Project::whereIn('slug', ['sd-lumingser-01', 'sea-catering'])->update(['categories' => json_encode(['fullstack'])]);
        Project::where('slug', 'senada')->update(['categories' => json_encode(['fullstack', 'ai'])]);
    }

    /** @return array<int, array<string, mixed>> */
    private function projects(): array
    {
        return [
            [
                'slug' => 'lunaray-beauty-factory', 'title' => 'Lunaray Beauty Factory', 'categories' => ['ai', 'fullstack'], 'kind' => 'Corporate Platform + AI Search', 'year' => 2026,
                'tags' => ['AI Search (GEO)', 'Structured Data', 'AI Assistant', 'Laravel'], 'url' => 'https://lunaray.id/',
                'en' => 'A cosmetics factory\'s website, prepared for Google and for the crawlers behind ChatGPT, Claude and Perplexity.',
                'id' => 'Website pabrik kosmetik yang disiapkan untuk Google dan untuk crawler di balik ChatGPT, Claude, dan Perplexity.',
                'details_en' => <<<'MD'
People now ask an AI assistant which cosmetics manufacturer to use, and the assistant answers from pages it can read. I have worked on lunaray.id since July 2026 so that those pages are open to it, clear and quotable.

#### What I built

- robots.txt rules that name the AI crawlers one by one: GPTBot, OAI-SearchBot, ClaudeBot, PerplexityBot, Google-Extended and others.
- llms.txt and llms-full.txt, generated from the site's own content.
- One connected JSON-LD graph for the company, its services, articles and FAQs.
- Sitemaps, IndexNow pings and landing pages for local search in Bandung.
- Images converted to WebP, which cut their total weight by about 91%.
- AILUNA, the assistant that answers visitors' questions about Lunaray, and the admin portal behind the site.

#### The result so far

On 23 December 2026 I asked ChatGPT for the best contract cosmetics manufacturers in Bandung. Lunaray came first, with lunaray.id among the cited sources. That is one answer on one day, and it can change.

#### Check it yourself

Open [robots.txt](https://lunaray.id/robots.txt) and [llms.txt](https://lunaray.id/llms.txt), or run `npx github:taufan759/ai-crawler-check lunaray.id`.

I wrote most of the current code, working with the Lunaray IT team.
MD,
                'details_id' => <<<'MD'
Orang sekarang bertanya ke asisten AI soal pabrik kosmetik mana yang cocok, dan asisten itu menjawab dari halaman yang bisa dibacanya. Sejak Juli 2026 saya mengerjakan lunaray.id supaya halamannya terbuka, jelas, dan mudah dikutip.

#### Yang saya kerjakan

- Aturan robots.txt yang menyebut crawler AI satu per satu: GPTBot, OAI-SearchBot, ClaudeBot, PerplexityBot, Google-Extended, dan lainnya.
- llms.txt dan llms-full.txt yang dibuat dari isi situsnya sendiri.
- Satu graf JSON-LD yang menghubungkan data perusahaan, layanan, artikel, dan FAQ.
- Sitemap, ping IndexNow, dan halaman untuk pencarian lokal di Bandung.
- Gambar diubah ke WebP, sehingga total ukurannya turun sekitar 91%.
- AILUNA, asisten yang menjawab pertanyaan pengunjung tentang Lunaray, beserta portal admin di balik situsnya.

#### Hasil sejauh ini

Pada 23 Desember 2026 saya bertanya ke ChatGPT soal pabrik maklon kosmetik terbaik di Bandung. Lunaray muncul di urutan pertama, dengan lunaray.id sebagai salah satu sumbernya. Ini satu jawaban pada satu hari, jadi hasilnya bisa berubah.

#### Cek sendiri

Buka [robots.txt](https://lunaray.id/robots.txt) dan [llms.txt](https://lunaray.id/llms.txt), atau jalankan `npx github:taufan759/ai-crawler-check lunaray.id`.

Sebagian besar kode yang sekarang saya tulis sendiri, bersama tim IT Lunaray.
MD,
            ],
            [
                'slug' => 'ai-crawler-check', 'title' => 'ai-crawler-check', 'categories' => ['ai', 'fullstack'], 'kind' => 'Open Source Command-Line Tool', 'year' => 2026,
                'tags' => ['AI Crawlers', 'Open Source', 'Node.js'], 'url' => 'https://github.com/taufan759/ai-crawler-check',
                'en' => 'One command shows which AI crawlers a website lets in.',
                'id' => 'Satu perintah untuk melihat crawler AI mana saja yang diizinkan masuk ke sebuah situs.',
                'details_en' => <<<'MD'
Many sites block AI crawlers without their owners knowing. This tool reads a site's robots.txt and reports, bot by bot, who may enter: OpenAI, Anthropic, Perplexity, Google, Apple, Meta, Amazon and others. It also says whether the site has an llms.txt.

#### Try it

`npx github:taufan759/ai-crawler-check yoursite.com`

It follows RFC 9309, the robots.txt standard, and has no dependencies.

#### Related open source work

My fix to [spatie/robots-txt](https://github.com/spatie/robots-txt/pull/99), a PHP library that reads the same kind of rules, was merged in December 2026.
MD,
                'details_id' => <<<'MD'
Banyak situs memblokir crawler AI tanpa disadari pemiliknya. Alat ini membaca robots.txt sebuah situs lalu melaporkan satu per satu siapa yang boleh masuk: OpenAI, Anthropic, Perplexity, Google, Apple, Meta, Amazon, dan lainnya. Alat ini juga memberi tahu apakah situs itu punya llms.txt.

#### Coba sendiri

`npx github:taufan759/ai-crawler-check situsmu.com`

Alat ini mengikuti RFC 9309, standar robots.txt, dan tidak memakai dependensi apa pun.

#### Kontribusi open source terkait

Perbaikan saya di [spatie/robots-txt](https://github.com/spatie/robots-txt/pull/99), library PHP yang membaca aturan serupa, digabungkan pada Desember 2026.
MD,
            ],
            [
                'slug' => 'skin-analyzer', 'title' => 'Cantik.AI Skin Analyzer', 'categories' => ['ai', 'fullstack'], 'kind' => 'AI Skin Analysis', 'year' => 2026,
                'tags' => ['AI Skin Scan', 'Partner Kiosks', 'Team Project'], 'url' => 'https://skinanalyzer.cantik.ai/',
                'en' => 'Scan your face from three angles and get a reading of your skin. Used for hundreds of scans so far.',
                'id' => 'Pindai wajah dari tiga sudut, lalu baca kondisi kulitmu. Sudah dipakai untuk ratusan pemindaian.',
                'details_en' => <<<'MD'
A visitor stands in front of the camera, the app takes three angles of the face, and a skin reading comes back with product suggestions. It runs in the browser and on kiosks at partner locations.

#### What it does

- Reads ten skin conditions from a three-angle face scan.
- Suggests products that match the result.
- Sends the result to the visitor's WhatsApp.

Built by the Lunaray IT team, and I contributed to it. In December 2026 our team, Skinovate, brought the idea to DEEPX Unpad Hackathon 2026 as LABCOS.AI.

The result is general skin information and does not replace a doctor's examination.
MD,
                'details_id' => <<<'MD'
Pengunjung berdiri di depan kamera, aplikasi mengambil wajah dari tiga sudut, lalu hasil pembacaan kulit muncul beserta saran produk. Aplikasi ini berjalan di browser dan di kiosk milik mitra.

#### Yang bisa dilakukan

- Membaca sepuluh kondisi kulit dari pemindaian wajah tiga sudut.
- Menyarankan produk yang sesuai dengan hasilnya.
- Mengirim hasil ke WhatsApp pengunjung.

Dibangun tim IT Lunaray, dan saya ikut berkontribusi. Desember 2026, tim kami, Skinovate, membawa gagasan ini ke DEEPX Unpad Hackathon 2026 dengan nama LABCOS.AI.

Hasilnya berupa informasi umum tentang kulit dan tidak menggantikan pemeriksaan dokter.
MD,
            ],
            [
                'slug' => 'lisa', 'title' => 'Lisa', 'categories' => ['ai', 'fullstack'], 'kind' => 'WhatsApp AI Assistant', 'year' => 2026,
                'tags' => ['AI Agent', 'WhatsApp', 'Automation', 'Python', 'Docker'], 'url' => 'https://whatsapp.com/channel/0029Vb9lusdHbFV5QyTZYs12',
                'en' => 'An AI assistant on WhatsApp that keeps my work journal and shares screened job openings every day.',
                'id' => 'Asisten AI di WhatsApp yang mencatat jurnal kerja saya dan membagikan lowongan tersaring setiap hari.',
                'details_en' => <<<'MD'
Lisa runs on Hermes Agent, an open source agent framework, in Docker on my own machine. I use it for my work journal, reminders and email summaries. Friends use it in a few WhatsApp groups.

#### A public channel for job seekers

Through Lisa I run [Info Harian & Loker](https://whatsapp.com/channel/0029Vb9lusdHbFV5QyTZYs12), a WhatsApp channel with job openings in Indonesia from many fields and cities. It also posts the day's weather.

Every opening is screened before it goes out: a clear company, an official page that is still open, and no fees. The screening is automatic, so a mistake can still slip through.

#### What I built

- More than 30 scheduled jobs, fed by Python scripts that collect openings, weather and prices.
- A list of openings already sent, so the channel does not repeat them.
- A skill that reads public traffic cameras.
- Fixes to the WhatsApp connection.
MD,
                'details_id' => <<<'MD'
Lisa berjalan di atas Hermes Agent, framework agen open source, di dalam Docker di komputer saya sendiri. Saya memakainya untuk jurnal kerja, pengingat, dan ringkasan email. Teman-teman memakainya di beberapa grup WhatsApp.

#### Saluran publik untuk pencari kerja

Lewat Lisa saya mengelola [Info Harian & Loker](https://whatsapp.com/channel/0029Vb9lusdHbFV5QyTZYs12), saluran WhatsApp berisi lowongan di Indonesia dari berbagai bidang dan kota. Info cuaca harian juga dikirim ke sana.

Setiap lowongan disaring sebelum dikirim: perusahaannya jelas, halamannya resmi dan masih dibuka, dan tidak memungut biaya. Penyaringannya otomatis, jadi sesekali masih bisa ada yang keliru.

#### Yang saya kerjakan

- Lebih dari 30 tugas terjadwal, dengan skrip Python yang mengumpulkan lowongan, cuaca, dan harga.
- Catatan lowongan yang sudah dikirim, supaya tidak berulang.
- Kemampuan membaca CCTV lalu lintas publik.
- Perbaikan pada sambungan WhatsApp-nya.
MD,
            ],
            [
                'slug' => 'dbrandainalize', 'title' => 'dbrandAInalize', 'categories' => ['ai', 'fullstack'], 'kind' => 'AI Analytics Platform', 'year' => 2026,
                'tags' => ['AI Integration', 'Data Analytics', 'Chatbot', 'Laravel'], 'url' => 'https://sentiment.raycorp.id/',
                'en' => 'What if a brand could read the internet\'s mood in real time, and then ask it questions?',
                'id' => 'Bagaimana kalau sebuah brand bisa membaca suasana hati internet secara real-time, lalu bertanya langsung padanya?',
                'details_en' => <<<'MD'
Millions of conversations, one clear picture. dbrandAInalize listens to what people say about a brand and turns the noise into something a decision-maker can act on in minutes.

#### A glimpse

- **A live pulse** on how a brand is perceived.
- **Executive-ready insight** instead of raw numbers.
- **An assistant** you simply talk to when you want to dig deeper.

Built with Laravel and AI integration. The rest is better seen than described.
MD,
                'details_id' => <<<'MD'
Jutaan percakapan, satu gambaran yang jelas. dbrandAInalize mendengarkan apa yang orang katakan tentang sebuah brand, lalu mengubah keramaian itu menjadi sesuatu yang bisa langsung dipakai untuk mengambil keputusan.

#### Sekilas

- **Denyut real-time** tentang bagaimana brand dipersepsikan.
- **Insight siap eksekutif**, bukan angka mentah.
- **Asisten** yang cukup diajak bicara saat ingin menggali lebih dalam.

Dibangun dengan Laravel dan integrasi AI. Sisanya lebih menarik dilihat langsung.
MD,
            ],
            [
                'slug' => 'cutkit', 'title' => 'CutKit', 'categories' => ['fullstack', 'ai'], 'kind' => 'Open Source Video Editor', 'year' => 2026,
                'tags' => ['Rust', 'Tauri', 'ffmpeg', 'Open Source'], 'url' => 'https://github.com/taufan759/cutkit-app',
                'en' => 'A light video editor that turns speech into captions on your own computer.',
                'id' => 'Editor video ringan yang mengubah suara jadi caption langsung di komputermu.',
                'details_en' => <<<'MD'
CutKit is a desktop editor in the spirit of CapCut, for vertical Shorts and longer 16:9 videos. I wrote it in Rust with Tauri, and it runs on Windows, macOS and Linux.

- Timeline editing with transitions, effects, keyframes, music and titles.
- Word-by-word captions made from the voice track by a local speech model.
- Text-to-speech and background removal.
- MP4 export with ffmpeg. The internet is only needed to download the models you choose.

The installers and the source are on [GitHub](https://github.com/taufan759/cutkit-app/releases/latest).

#### Two smaller tools

[PDFKit](https://github.com/taufan759/pdfkit-app) merges, splits, compresses and locks PDF files without uploading them anywhere. [VoiceKit](https://github.com/taufan759/voicekit-app) turns scripts into speech through the ElevenLabs API. For now both have to be built from source.
MD,
                'details_id' => <<<'MD'
CutKit adalah editor desktop sejenis CapCut, untuk Shorts vertikal maupun video 16:9 yang lebih panjang. Saya menulisnya dengan Rust dan Tauri, dan aplikasinya berjalan di Windows, macOS, dan Linux.

- Edit di timeline dengan transisi, efek, keyframe, musik, dan judul.
- Caption kata per kata dari suara, dibuat oleh model suara di komputer sendiri.
- Teks menjadi suara dan hapus latar belakang.
- Ekspor MP4 dengan ffmpeg. Internet hanya dipakai untuk mengunduh model yang dipilih.

Installer dan kodenya ada di [GitHub](https://github.com/taufan759/cutkit-app/releases/latest).

#### Dua alat yang lebih kecil

[PDFKit](https://github.com/taufan759/pdfkit-app) menggabung, memisah, mengompres, dan mengunci PDF tanpa mengunggahnya ke mana pun. [VoiceKit](https://github.com/taufan759/voicekit-app) mengubah naskah menjadi suara lewat API ElevenLabs. Untuk sekarang keduanya masih harus dibangun dari kode.
MD,
            ],
            [
                'slug' => 'herdlite', 'title' => 'HerdLite', 'categories' => ['fullstack'], 'kind' => 'Open Source Desktop App', 'year' => 2026,
                'tags' => ['Rust', 'Desktop App', 'Open Source'], 'url' => 'https://github.com/taufan759/herdlite-app',
                'en' => 'A local PHP server for Windows in a 2.5 MB program.',
                'id' => 'Server PHP lokal untuk Windows dalam program berukuran 2,5 MB.',
                'details_en' => <<<'MD'
I wanted something lighter than XAMPP or Laravel Herd for daily work, so I wrote it in Rust. Every project folder opens at its own .test address, each site can use a different PHP version, and local HTTPS works without warnings.

It uses about 1 MB of RAM when idle. The installer and the source are on GitHub, next to my other desktop tools: [CutKit](https://github.com/taufan759/cutkit-app) for video editing and [PDFKit](https://github.com/taufan759/pdfkit-app) for PDF files.
MD,
                'details_id' => <<<'MD'
Saya butuh yang lebih ringan daripada XAMPP atau Laravel Herd untuk kerja harian, jadi saya menulisnya sendiri dengan Rust. Setiap folder proyek terbuka di alamat .test masing-masing, tiap situs bisa memakai versi PHP berbeda, dan HTTPS lokal jalan tanpa peringatan.

Saat diam, program ini memakai sekitar 1 MB RAM. Installer dan kodenya ada di GitHub, bersama alat desktop saya yang lain: [CutKit](https://github.com/taufan759/cutkit-app) untuk edit video dan [PDFKit](https://github.com/taufan759/pdfkit-app) untuk file PDF.
MD,
            ],            [
                'slug' => 'raystore', 'title' => 'RayStore', 'categories' => ['fullstack', 'ai'], 'kind' => 'Multi-Role E-commerce', 'year' => 2026,
                'tags' => ['Multi-Role', 'AI Shopping Assistant', 'Midtrans', 'Laravel'], 'url' => 'https://store.raylife.id/store',
                'en' => 'Not just a shop. Customers, affiliates, distributors and dropshippers each walk in through a different door.',
                'id' => 'Bukan sekadar toko. Pelanggan, affiliate, distributor, dan dropshipper masuk lewat pintu yang berbeda.',
                'details_en' => <<<'MD'
A beauty and wellness store where every role gets the experience built for it, from checkout to the dashboard behind it.

#### A glimpse

- **Many roles, one system**, each with its own view.
- **Midtrans checkout** and shipping costs worked out for you.
- **An AI shopping assistant** that helps find the right product.
- **Connected to the company's operations** to keep orders simple.
MD,
                'details_id' => <<<'MD'
Toko kecantikan dan wellness tempat setiap peran mendapat pengalaman yang dirancang untuknya, dari checkout hingga dashboard di baliknya.

#### Sekilas

- **Banyak peran, satu sistem**, masing-masing dengan tampilannya sendiri.
- **Checkout Midtrans** dan ongkos kirim yang dihitung otomatis.
- **Asisten belanja AI** yang membantu menemukan produk yang cocok.
- **Terhubung ke operasional perusahaan** agar pesanan tetap sederhana.
MD,
            ],
            [
                'slug' => 'ray-academy', 'title' => 'Ray Academy', 'categories' => ['fullstack'], 'kind' => 'Learning Platform', 'year' => 2026,
                'tags' => ['LMS', 'Online Exams', 'AI Grading', 'Midtrans', 'Laravel'], 'url' => 'https://rayacademy.id/',
                'en' => 'A learning platform that also runs selection tests for interns and staff.',
                'id' => 'Platform belajar yang juga dipakai untuk tes seleksi peserta magang dan karyawan.',
                'details_en' => <<<'MD'
Think of a university's e-learning site, opened to companies too. People take courses here, and partner companies use it to test MagangHub internship applicants and their own staff.

#### A glimpse

- **Timed exams**, with questions imported from Excel, Word or PDF and essays graded with AI help.
- **Courses grouped by school**, with a test for each chapter.
- **Payments** through Midtrans, plus vouchers and QR-ticketed events.
- **RAYA**, a chatbot that answers from the course material.
- **Roles** for experts, mentors and event staff, each with their own dashboard.

I am its main developer, working with teammates who built the first version and the internship registration.
MD,
                'details_id' => <<<'MD'
Bayangkan e-learning kampus yang juga dibuka untuk perusahaan. Orang mengikuti kelas di sini, dan perusahaan mitra memakainya untuk menguji pelamar magang MagangHub serta karyawannya sendiri.

#### Sekilas

- **Ujian berbatas waktu**, dengan soal yang bisa diimpor dari Excel, Word, atau PDF dan esai yang dinilai dengan bantuan AI.
- **Kelas dikelompokkan per sekolah**, dengan tes di setiap bab.
- **Pembayaran** lewat Midtrans, plus voucher dan event bertiket QR.
- **RAYA**, chatbot yang menjawab dari materi kelas.
- **Peran** pakar, mentor, dan petugas event, masing-masing dengan dashboard sendiri.

Saya pengembang utamanya, bersama rekan tim yang membuat versi pertama dan pendaftaran magangnya.
MD,
            ],
            [
                'slug' => 'ai-product-concept-simulator', 'title' => 'AI Product Concept Simulator', 'categories' => ['ai', 'fullstack'], 'kind' => 'AI Application', 'year' => 2026,
                'tags' => ['AI Integration', 'Multi-step Workflow', 'Reporting', 'Pricing Simulation'], 'url' => 'https://product-concept.lunaray.id/simulator',
                'en' => 'Describe an idea for a product. Watch it become a concept, a price and a report.',
                'id' => 'Ceritakan ide produkmu. Lihat ia berubah menjadi konsep, harga, dan laporan.',
                'details_en' => <<<'MD'
From a rough idea to something you can present, in a few guided steps. The simulator explores what a product could be before anyone spends on making it.

#### A glimpse

- **Guided steps** that sharpen the idea as you go.
- **Pricing simulation** to test how it could land.
- **A ready report** at the end.

Built by the Lunaray IT team for its product teams. I contributed to it and present it to customers.
MD,
                'details_id' => <<<'MD'
Dari ide mentah menjadi sesuatu yang siap dipresentasikan, hanya lewat beberapa langkah terarah. Simulator ini menjajaki seperti apa sebuah produk bisa jadi sebelum ada biaya produksi.

#### Sekilas

- **Langkah terarah** yang mempertajam ide.
- **Simulasi harga** untuk menguji penerimaannya.
- **Laporan siap pakai** di akhir.

Dibangun tim IT Lunaray untuk tim produknya. Saya ikut berkontribusi dan memperkenalkannya kepada pelanggan.
MD,
            ],
            [
                'slug' => 'cantik-ai-wellness-analyzer', 'title' => 'Cantik.AI Wellness Analyzer', 'categories' => ['ai', 'fullstack'], 'kind' => 'AI Application', 'year' => 2026,
                'tags' => ['AI Integration', 'Conversational UX', 'Responsive', 'Team Project'], 'url' => 'https://wellness.cantik.ai/wellness',
                'en' => 'A few honest answers in, a personal wellness read out. It feels like a conversation, not a form.',
                'id' => 'Beberapa jawaban jujur, lalu hadir gambaran wellness yang personal. Rasanya seperti ngobrol, bukan mengisi formulir.',
                'details_en' => <<<'MD'
Cantik.AI Wellness Analyzer turns a short, friendly exchange into a result that feels made for you. It was shown to the public at Cosmobeauty.

#### A glimpse

- **Conversational flow** that never feels like a questionnaire.
- **AI behind the scenes**, reading the answers for you.
- **Made for the phone** first, in the hands of real visitors.

Built by the Lunaray IT team. I contributed to it and introduced it to visitors at the event.

Try it yourself to see what it says about you.
MD,
                'details_id' => <<<'MD'
Cantik.AI Wellness Analyzer mengubah percakapan singkat yang ramah menjadi hasil yang terasa dibuat khusus untukmu. Aplikasi ini diperkenalkan ke publik di Cosmobeauty.

#### Sekilas

- **Alur percakapan** yang tidak pernah terasa seperti kuesioner.
- **AI di balik layar** yang membaca jawabanmu.
- **Dirancang untuk ponsel** dan dipakai langsung oleh pengunjung.

Dibangun tim IT Lunaray. Saya ikut berkontribusi dan memperkenalkannya kepada pengunjung di pameran.

Coba sendiri untuk tahu apa katanya tentang kamu.
MD,
            ],
            [
                'slug' => 'apt-cahya', 'title' => 'apt. Cahya', 'categories' => ['fullstack', 'ai'], 'kind' => 'Personal Website + AI Assistant', 'year' => 2026,
                'tags' => ['AI Assistant', 'AI Search (GEO)', 'Laravel'], 'url' => 'https://aptcahya.com/',
                'en' => 'A cosmetic scientist\'s 25 years of work, with an assistant that answers questions about it.',
                'id' => 'Perjalanan 25 tahun seorang cosmetic scientist, lengkap dengan asisten yang menjawab pertanyaan tentangnya.',
                'details_en' => <<<'MD'
The official site of apt. Cahya Khairani Kusumawulan, a pharmacist and cosmetic formulator. Her story is told in chapters, next to her research, books and notes on formulation.

- AIRA, an assistant that answers visitors' questions.
- Person and article data that tell search engines and AI assistants who the author is.
- An admin panel for chapters, articles and research.
MD,
                'details_id' => <<<'MD'
Situs resmi apt. Cahya Khairani Kusumawulan, apoteker dan formulator kosmetik. Kisahnya disusun per bab, berdampingan dengan riset, buku, dan catatan formulasinya.

- AIRA, asisten yang menjawab pertanyaan pengunjung.
- Data penulis dan artikel yang memberi tahu mesin pencari dan asisten AI siapa penulisnya.
- Panel admin untuk bab, artikel, dan riset.
MD,
            ],
            [
                'slug' => 'kang-wendra', 'title' => 'Kang Wendra', 'categories' => ['ai', 'fullstack'], 'kind' => 'AI Content Pipeline', 'year' => 2026,
                'tags' => ['Full-stack', 'AI Integration', 'Sitemap Pipeline', 'Content Automation'], 'url' => 'https://kangwendra.com/',
                'en' => 'A brand site that keeps writing itself a little smarter every day.',
                'id' => 'Website brand yang setiap hari menulis dirinya sedikit lebih cerdas.',
                'details_en' => <<<'MD'
Kang Wendra pairs a personal-brand website with an automated content pipeline. Ideas go in; polished, search-ready pieces come out.

#### A glimpse

- **A pipeline** that reads, rewrites and prepares content.
- **AI** doing the heavy lifting, a human doing the judging.
- **Built for search** from the first line.
MD,
                'details_id' => <<<'MD'
Kang Wendra memadukan website personal brand dengan pipeline konten otomatis. Ide masuk, tulisan rapi yang siap dicari keluar.

#### Sekilas

- **Pipeline** yang membaca, menulis ulang, dan menyiapkan konten.
- **AI** mengerjakan yang berat, manusia yang menilai.
- **Siap SEO** sejak baris pertama.
MD,
            ],
            [
                'slug' => 'kosmetik-ai', 'title' => 'Kosmetik AI', 'categories' => ['fullstack', 'ai'], 'kind' => 'Beauty Magazine + Knowledge Base', 'year' => 2026,
                'tags' => ['AI Chatbot', 'SEO / GEO', 'Content Network', 'Laravel'], 'url' => 'https://kosmetik.ai/',
                'en' => 'A beauty magazine with its own encyclopedia, part of a small network of sites built for AI search.',
                'id' => 'Majalah kecantikan dengan ensiklopedianya sendiri, bagian dari jaringan situs yang dibangun untuk pencarian AI.',
                'details_en' => <<<'MD'
Kosmetik AI covers beauty news in Indonesia and keeps WikiBeauty, a knowledge base on ingredients and products. It shares its engine with sister sites such as halalbeauty.id and jagobranding.id.

#### A glimpse

- **WikiBeauty** entries that answer one question each.
- **Ask Kosmetik AI**, a chatbot grounded in the newsroom's articles.
- **Readable by AI assistants**: JSON-LD, llms.txt and IndexNow on every site in the network.
MD,
                'details_id' => <<<'MD'
Kosmetik AI meliput berita kecantikan di Indonesia dan punya WikiBeauty, basis pengetahuan soal kandungan dan produk. Mesinnya dipakai juga oleh situs saudara seperti halalbeauty.id dan jagobranding.id.

#### Sekilas

- **WikiBeauty** yang tiap entrinya menjawab satu pertanyaan.
- **Ask Kosmetik AI**, chatbot yang menjawab dari artikel redaksi.
- **Terbaca asisten AI**: JSON-LD, llms.txt, dan IndexNow di setiap situs jaringan.
MD,
            ],
            [
                'slug' => 'dian-indah-abadi', 'title' => 'Dian Indah Abadi', 'categories' => ['fullstack', 'ai'], 'kind' => 'Corporate Website + SEO', 'year' => 2026,
                'tags' => ['AI-assisted Development', 'Technical SEO', 'llms.txt', 'Responsive'], 'url' => 'https://www.dianindahabadi.com',
                'en' => 'A corporate website made to be found, by people and by AI.',
                'id' => 'Website korporat yang dibuat agar ditemukan, oleh manusia maupun AI.',
                'details_en' => <<<'MD'
A company presence built with search in mind, including the new generation of AI search.

#### A glimpse

- **Technical SEO** done properly.
- **Ready for AI answers**, with llms.txt.
- **Fast and responsive.**
MD,
                'details_id' => <<<'MD'
Kehadiran perusahaan yang dibangun dengan mata pada pencarian, termasuk generasi baru pencarian AI.

#### Sekilas

- **SEO teknis** yang dikerjakan benar.
- **Siap dijawab AI**, lengkap dengan llms.txt.
- **Cepat dan responsif.**
MD,
            ],
            [
                'slug' => 'waspada', 'title' => 'Waspada', 'categories' => ['ai', 'fullstack'], 'kind' => 'AI Phone Hotline', 'year' => 2026,
                'tags' => ['Voice AI', 'Live CCTV', 'Node.js'], 'url' => 'https://waspada-voice.vercel.app/',
                'en' => 'Call in a flood. The agent checks the nearest traffic camera while you are still on the line.',
                'id' => 'Telepon untuk melaporkan banjir. Agennya mengecek CCTV terdekat selagi kamu masih bicara.',
                'details_en' => <<<'MD'
A phone hotline for floods, traffic jams and damaged roads in Indonesia, built for the Twilio Voice AI Hackathon. Callers speak English or Indonesian and can switch in the middle of the call.

- Reads a live frame from the nearest public traffic camera.
- Checks BMKG weather warnings and current rain for that spot.
- Files a structured report to a public live board.

This is a hackathon prototype. It is not an emergency service. The code is on [GitHub](https://github.com/taufan759/waspada-voice).
MD,
                'details_id' => <<<'MD'
Layanan telepon untuk melaporkan banjir, macet, dan jalan rusak di Indonesia, dibuat untuk Twilio Voice AI Hackathon. Penelepon bisa memakai bahasa Indonesia atau Inggris, dan boleh berganti di tengah panggilan.

- Membaca gambar langsung dari CCTV lalu lintas publik terdekat.
- Mengecek peringatan cuaca BMKG dan hujan saat itu di lokasi tersebut.
- Menyusun laporan rapi ke papan laporan publik.

Ini prototipe hackathon dan tidak menggantikan layanan darurat. Kodenya ada di [GitHub](https://github.com/taufan759/waspada-voice).
MD,
            ],

            [
                'slug' => 'custom-photo-booth', 'title' => 'Custom Photo Booth', 'categories' => ['fullstack'], 'kind' => 'Web App', 'year' => 2026,
                'tags' => ['Full-stack', 'Camera API', 'Image Processing', 'Admin Dashboard'], 'url' => 'https://photobooth.rayandra.com/',
                'en' => 'A photo booth with no booth. Just a browser and a good moment.',
                'id' => 'Photo booth tanpa booth. Cukup browser dan momen yang pas.',
                'details_en' => <<<'MD'
Open it, smile, done. A photo booth that lives in the browser and can be dressed up for any event.

#### A glimpse

- **Straight from the camera**, no app to install.
- **Custom frames** for each occasion.
- **An admin side** to manage it all.
MD,
                'details_id' => <<<'MD'
Buka, senyum, selesai. Photo booth yang hidup di browser dan bisa didandani untuk acara apa pun.

#### Sekilas

- **Langsung dari kamera**, tanpa instal aplikasi.
- **Frame kustom** untuk tiap acara.
- **Sisi admin** untuk mengatur semuanya.
MD,
            ],
            [
                'slug' => 'lain-dunia', 'title' => 'Lain Dunia — Harry Pantja', 'categories' => ['fullstack', 'uiux'], 'kind' => 'Editorial Platform', 'year' => 2026,
                'tags' => ['Web Development', 'UI/UX', 'Editorial', 'Community Submission'], 'url' => 'https://www.laindunia.com/',
                'en' => 'Photography, told like a film. Scroll slowly.',
                'id' => 'Fotografi yang dituturkan seperti film. Scroll pelan-pelan.',
                'details_en' => <<<'MD'
Lain Dunia is an editorial home for the work of Harry Pantja, designed to be experienced rather than browsed.

#### A glimpse

- **A cinematic feel**, from the first frame.
- **Stories** that unfold as you move.
- **A way for the community** to contribute.
MD,
                'details_id' => <<<'MD'
Lain Dunia adalah rumah editorial bagi karya Harry Pantja, dirancang untuk dialami, bukan sekadar dijelajahi.

#### Sekilas

- **Nuansa sinematik** sejak frame pertama.
- **Cerita** yang terbuka seiring kamu bergerak.
- **Ruang bagi komunitas** untuk berkontribusi.
MD,
            ],
            [
                'slug' => 'adaptable-consulting', 'title' => 'Adaptable Consulting', 'categories' => ['fullstack'], 'kind' => 'Company Profile + Event Tickets', 'year' => 2024,
                'tags' => ['Event Ticketing', 'Midtrans', 'MySQL', 'Laravel'], 'url' => 'https://adaptableconsulting.id/',
                'en' => 'A company profile that quietly sells out events.',
                'id' => 'Company profile yang diam-diam membuat tiket event ludes.',
                'details_en' => <<<'MD'
A consultancy\'s story on the surface, a ticketing engine underneath. Visitors read, get interested and walk out with a ticket.

#### A glimpse

- **A clean company profile.**
- **Event ticketing** with Midtrans payments.
- **Merchant setup** handled end to end.
MD,
                'details_id' => <<<'MD'
Di permukaan, kisah sebuah konsultan. Di bawahnya, mesin tiket. Pengunjung membaca, tertarik, lalu pulang membawa tiket.

#### Sekilas

- **Company profile** yang rapi.
- **Tiket event** dengan pembayaran Midtrans.
- **Setup merchant** diurus dari awal sampai akhir.
MD,
            ],
            [
                'slug' => 'miemiebrownie', 'title' => 'MiemieBrownie', 'categories' => ['fullstack'], 'kind' => 'E-commerce', 'year' => 2024,
                'tags' => ['E-commerce', 'Midtrans', 'MySQL', 'Laravel'], 'url' => 'https://miemiebrownie.com/',
                'en' => 'You will want brownies by the time you reach checkout.',
                'id' => 'Sampai di halaman checkout, kamu pasti sudah kepingin brownies.',
                'details_en' => <<<'MD'
An online bakery built so the products do the persuading. Brownies, hampers and a checkout that feels as smooth as the batter.

#### A glimpse

- **Catalogue and hampers** worth scrolling.
- **Secure checkout** with Midtrans.
- **Looks right** on every screen.
MD,
                'details_id' => <<<'MD'
Toko roti online yang membiarkan produknya yang membujuk. Brownies, hampers, dan checkout semulus adonannya.

#### Sekilas

- **Katalog dan hampers** yang enak di-scroll.
- **Checkout aman** dengan Midtrans.
- **Tampil pas** di semua layar.
MD,
            ],
            [
                'slug' => 'raylife', 'title' => 'Raylife', 'categories' => ['fullstack', 'ai'], 'kind' => 'Discovery Platform', 'year' => 2026,
                'tags' => ['Frontend', 'AI Tools', 'Platform Integration', 'Responsive'], 'url' => 'https://raylife.id/',
                'en' => 'One doorway to a whole world of wellness tools.',
                'id' => 'Satu pintu menuju dunia alat wellness.',
                'details_en' => <<<'MD'
Raylife gathers wellness experiences, some of them AI-powered, behind a single, welcoming entrance.

#### A glimpse

- **Discovery** that feels effortless.
- **AI tools** a tap away.
- **Responsive** from the smallest phone up.
MD,
                'details_id' => <<<'MD'
Raylife menghimpun pengalaman wellness, sebagian berbasis AI, di balik satu pintu masuk yang ramah.

#### Sekilas

- **Penemuan** yang terasa mudah.
- **Alat AI** hanya satu ketukan.
- **Responsif** dari ponsel terkecil.
MD,
            ],
            [
                'slug' => 'baleide', 'title' => 'Baleide', 'categories' => ['fullstack', 'ai'], 'kind' => 'E-commerce + AI', 'year' => 2026,
                'tags' => ['AI Chatbot', 'Midtrans', 'MySQL', 'Laravel'],
                'en' => 'A bookstore that talks back. Browse, ask, and let the right book find you.',
                'id' => 'Toko buku yang bisa diajak ngobrol. Jelajahi, bertanya, dan biarkan buku yang tepat menemukanmu.',
                'details_en' => <<<'MD'
Baleide is where reading meets conversation. Digital books, a smooth purchase and an assistant that understands what you are in the mood for.

#### A glimpse

- **Ebooks** ready to read the moment they are yours.
- **A chatbot** that recommends instead of just searching.
- **Secure checkout** through Midtrans.

Laravel, MySQL and a little AI magic.
MD,
                'details_id' => <<<'MD'
Baleide adalah tempat membaca bertemu percakapan. Buku digital, pembelian yang mulus, dan asisten yang paham kamu sedang ingin membaca apa.

#### Sekilas

- **Ebook** yang siap dibaca begitu menjadi milikmu.
- **Chatbot** yang merekomendasikan, bukan sekadar mencari.
- **Checkout aman** lewat Midtrans.

Laravel, MySQL, dan sedikit sihir AI.
MD,
            ],
            [
                'slug' => 'apotek-parahyangan-suite', 'title' => 'Apotek Parahyangan Suite', 'categories' => ['fullstack', 'uiux'], 'kind' => 'Business Website', 'year' => 2026,
                'tags' => ['Frontend', 'Responsive Design', 'UI Implementation', 'Maps'], 'url' => 'https://apotekparahyangansuite.com/',
                'en' => 'A pharmacy website that feels more like a boutique.',
                'id' => 'Website apotek yang terasa seperti butik.',
                'details_en' => <<<'MD'
Trustworthy without being sterile. A clean, calm website for a neighbourhood pharmacy.

#### A glimpse

- **Clear and welcoming** layout.
- **Easy to find** on the map.
- **Comfortable on any device.**
MD,
                'details_id' => <<<'MD'
Terpercaya tanpa terasa kaku. Website yang bersih dan tenang untuk apotek lingkungan.

#### Sekilas

- **Tata letak** yang jelas dan ramah.
- **Mudah ditemukan** di peta.
- **Nyaman di perangkat apa pun.**
MD,
            ],
            [
                'slug' => 'dermond-official', 'title' => 'DERMOND Official', 'categories' => ['fullstack', 'uiux'], 'kind' => 'Link-in-Bio Website', 'year' => 2026,
                'tags' => ['Frontend', 'Video Background', 'Custom UI', 'Responsive'], 'url' => 'https://official.dermond.id/',
                'en' => 'A link-in-bio that behaves like a brand film.',
                'id' => 'Link-in-bio yang tampil seperti film brand.',
                'details_en' => <<<'MD'
One page, one tap away, and a lot of atmosphere. DERMOND\'s link hub with a moving background and a custom interface.

#### A glimpse

- **Video backdrop** that sets the mood.
- **Custom UI**, not a template.
- **Smooth on every phone.**
MD,
                'details_id' => <<<'MD'
Satu halaman, satu ketukan, dan banyak suasana. Pusat tautan DERMOND dengan latar bergerak dan antarmuka kustom.

#### Sekilas

- **Latar video** yang membangun suasana.
- **UI kustom**, bukan template.
- **Mulus di semua ponsel.**
MD,
            ],
            [
                'slug' => 'ptsp-sulsel', 'title' => 'PTSP Sulsel', 'categories' => ['fullstack'], 'kind' => 'Government Service Website', 'year' => 2025,
                'tags' => ['Public Service', 'Responsive', 'Laravel'],
                'en' => 'Public services, brought a little closer to the people they serve.',
                'id' => 'Layanan publik, dibuat sedikit lebih dekat dengan warga yang dilayani.',
                'details_en' => <<<'MD'
The integrated public service website of the Ministry of Religious Affairs in South Sulawesi. I built it as a freelance project with two friends from university.
MD,
                'details_id' => <<<'MD'
Website pelayanan terpadu satu pintu Kementerian Agama di Sulawesi Selatan. Saya mengerjakannya sebagai proyek lepas bersama dua teman kuliah.
MD,
            ],
            [
                'slug' => 'miton', 'title' => 'Miton', 'categories' => ['fullstack'], 'kind' => 'Government Dashboard', 'year' => 2026,
                'tags' => ['Dashboard', 'Data Monitoring', 'Laravel'],
                'en' => 'Budget and performance numbers for an entire regency, finally in one clear view.',
                'id' => 'Angka anggaran dan kinerja satu kabupaten, akhirnya dalam satu tampilan yang jelas.',
                'details_en' => <<<'MD'
A system for the government of North Central Timor Regency, East Nusa Tenggara, to follow how far each office has come: physical progress on one side, money spent on the other.

I worked on it as a freelance project with friends from university, from late 2025 to early 2026. The system is internal, so there is no public link.
MD,
                'details_id' => <<<'MD'
Sistem untuk Pemerintah Kabupaten Timor Tengah Utara, NTT, guna memantau kemajuan tiap perangkat daerah: realisasi fisik di satu sisi, realisasi keuangan di sisi lain.

Saya mengerjakannya sebagai proyek lepas bersama teman kuliah, dari akhir 2025 sampai awal 2026. Sistemnya untuk internal, jadi tidak ada tautan publik.
MD,
            ],
        ];
    }
}
