<?php

namespace App\AI\Data;

use App\AI\Knowledge\KnowledgeRecord;

/**
 * Sumber data statis yang dikonfigurasi langsung di config, misalnya identitas
 * sekolah, kontak, dan profil singkat. Tidak memerlukan query database.
 */
class StaticSource implements KnowledgeSource
{
    protected array $records = [];

    public function __construct(array $items = [])
    {
        $this->records = $items ?: self::defaults();
    }

    public static function defaults(): array
    {
        $identity = (array) config('ai.identity', []);

        return [
            KnowledgeRecord::make('school_identity', 'identity', 'Profil dan Alamat Lengkap SMK Amaliah', self::profileText($identity))
                ->withSourceUrl((string) ($identity['website'] ?? '/'))
                ->withKeywords([
                    'profil sekolah', 'tentang sekolah', 'sekolah', 'nama sekolah',
                    'lokasi', 'alamat sekolah', 'dimana sekolah', 'alamat',
                    'profil', 'sekolah amaliah', 'smk amaliah 1', 'smk amaliah 2',
                    'ciawi', 'bogor', 'kampus bertauhid',
                ])
                ->withMetadata(['kind' => 'identity']),

            KnowledgeRecord::make('contact', 'contact', 'Kontak Resmi dan Media Sosial SMK Amaliah', self::contactText($identity))
                ->withSourceUrl((string) ($identity['website'] ?? '/'))
                ->withKeywords([
                    'kontak', 'telepon', 'nomor telepon', 'wa', 'whatsapp',
                    'email', 'hubungi', 'alamat', 'lokasi', 'sosial media',
                    'instagram', 'youtube', 'website', 'call center',
                ])
                ->withMetadata(['kind' => 'contact']),

            KnowledgeRecord::make('school_vision_mission', 'about', 'Visi dan Misi SMK Amaliah 1 & 2', self::visionMissionText())
                ->withSourceUrl('/about/vision')
                ->withKeywords([
                    'visi', 'misi', 'visi misi', 'tujuan sekolah', 'cita-cita',
                    'semboyan', 'motto', 'filosofi', 'tauhid', 'menyatu dalam tauhid',
                ])
                ->withMetadata(['kind' => 'vision_mission']),

            KnowledgeRecord::make('school_history', 'about', 'Sejarah Berdirinya SMK Amaliah 1 & 2', self::historyText())
                ->withSourceUrl('/about/history')
                ->withKeywords([
                    'sejarah', 'sejarah sekolah', 'berdiri', 'tahun berdiri', 'pendirian',
                    'asal usul', 'latar belakang', 'sejak kapan', 'ypspiai', 'unida',
                ])
                ->withMetadata(['kind' => 'history']),

            KnowledgeRecord::make('school_foundation', 'about', 'Yayasan Pembina YPSPIAI dan Afiliasi UNIDA', self::foundationText())
                ->withSourceUrl('/about/foundation')
                ->withKeywords([
                    'yayasan', 'ypspiai', 'djuanda', 'unida', 'universitas djuanda',
                    'menaungi', 'pembina', 'naungan', 'kampus amaliah',
                ])
                ->withMetadata(['kind' => 'foundation']),

            KnowledgeRecord::make('school_majors_all', 'major', 'Daftar Semua Jurusan SMK Amaliah 1 & 2 Ciawi', self::majorsAllText())
                ->withSourceUrl('/majors')
                ->withKeywords([
                    'jurusan apa saja', 'jurusan apa aja', 'daftar jurusan', 'semua jurusan',
                    'pilihan jurusan', 'prodi', 'program studi', 'kompetensi keahlian',
                    'ada jurusan apa', 'jurusan yang tersedia', 'konsentrasi keahlian',
                ])
                ->withMetadata(['kind' => 'majors_summary']),

            KnowledgeRecord::make('school_extracurriculars_all', 'extracurricular', 'Daftar Ekstrakurikuler di SMK Amaliah', self::extracurricularsText())
                ->withSourceUrl('/extracurriculars')
                ->withKeywords([
                    'ekstrakurikuler', 'ekskul', 'kegiatan siswa', 'klub', 'organisasi siswa',
                    'pramuka', 'paskibra', 'pmr', 'rohis', 'futsal', 'basket', 'voli',
                    'silat', 'it club', 'english club', 'marawis', 'hadroh', 'apa saja ekskul',
                ])
                ->withMetadata(['kind' => 'extracurricular_summary']),

            KnowledgeRecord::make('school_fee_faq', 'spmb', 'Informasi Biaya Pendaftaran, SPP, dan Beasiswa', self::feeFaqText())
                ->withSourceUrl('/')
                ->withKeywords([
                    'biaya', 'biaya masuk', 'biaya pendaftaran', 'spp', 'uang spp', 'uang gedung',
                    'uang pangkal', 'biaya sekolah', 'biaya smk', 'beasiswa', 'harga', 'tarif',
                    'angsuran', 'keringanan biaya',
                ])
                ->withMetadata(['kind' => 'fee_faq']),
        ];
    }

    protected static function profileText(array $identity): string
    {
        $name = $identity['name'] ?? 'SMK Amaliah 1 & 2 Ciawi';
        $addr = $identity['address'] ?? 'Jl. Raya Tol Jagorawi No.1, Ciawi, Bogor, Jawa Barat 16720';
        $phone = $identity['phone'] ?? '0856-1922-827 / 0856-4901-1449';
        $email = $identity['email'] ?? 'smkamaliahciawi@gmail.com';

        return "{$name} terletak di {$addr}.\n"
            . "SMK Amaliah merupakan sekolah kejuruan terakreditasi A di bawah naungan Yayasan Pusat Studi Pengembangan Islam Amaliyah Indonesia (YPSPIAI) dan dibina oleh Universitas Djuanda (UNIDA) Bogor.\n"
            . "Telepon: {$phone} | Email: {$email} | Alamat: {$addr}.";
    }

    protected static function contactText(array $identity): string
    {
        $wa = (string) ($identity['whatsapp'] ?? '6285649011449');
        $phone = $identity['phone'] ?? '0856-1922-827 / 0856-4901-1449';
        $email = $identity['email'] ?? 'smkamaliahciawi@gmail.com';
        $ig = $identity['instagram'] ?? '@smkamaliah';
        $yt = $identity['youtube'] ?? 'SMK Amaliah Ciawi';
        $addr = $identity['address'] ?? 'Jl. Raya Tol Jagorawi No.1, Ciawi, Kec. Ciawi, Kabupaten Bogor, Jawa Barat 16720';

        return "Kontak dan Layanan Informasi Resmi SMK Amaliah 1 & 2 Ciawi:\n"
            . "- Alamat: {$addr}\n"
            . "- WhatsApp Resmi SPMB / Informasi: https://wa.me/{$wa} ({$phone})\n"
            . "- Telepon Sekolah: {$phone}\n"
            . "- Email: {$email}\n"
            . "- Instagram Resmi: {$ig}\n"
            . "- YouTube: {$yt}\n"
            . "- Website Resmi: https://www.smkamaliah.sch.id";
    }

    protected static function visionMissionText(): string
    {
        return "Visi SMK Amaliah 1 & 2:\n"
            . "\"Menjadi Sekolah Menengah Kejuruan Berkualitas Yang Menyatu Dalam Tauhid\"\n\n"
            . "Misi SMK Amaliah 1 & 2:\n"
            . "1. Integrasi Nilai Tauhid: Mengintegrasikan nilai-nilai Tauhid pada setiap mata pelajaran untuk membentuk karakter islami dan akhlak mulia.\n"
            . "2. Orientasi Praktik (70:30): Pembelajaran praktik dengan komposisi 70% praktik dan 30% teori untuk kesiapan kerja di industri.\n"
            . "3. Pembelajaran Menyenangkan & Aplikatif: Suasana belajar yang aktif, kreatif, inovatif, dan aplikatif.\n"
            . "4. Penilaian Berbasis Kompetensi: Penilaian ketuntasan kompetensi secara berkelanjutan untuk menjaga mutu lulusan.\n"
            . "5. Lulusan Terampil & Berdaya Saing: Membekali siswa dengan keahlian profesional dan sertifikasi kompetensi industri.\n"
            . "6. Kerja Sama Industri (DUDI): Kemitraan strategis dunia usaha/dunia industri untuk magang PKL dan penyerapan kerja.";
    }

    protected static function historyText(): string
    {
        return "Sejarah SMK Amaliah 1 & 2 Ciawi:\n"
            . "SMK Amaliah didirikan secara resmi pada tahun 2008 oleh Yayasan Pusat Studi Pengembangan Islam Amaliyah Indonesia (YPSPIAI) di bawah pembinaan Universitas Djuanda (UNIDA) Ciawi Bogor.\n"
            . "Sekolah ini hadir dengan komitmen Kualitas, Profesionalitas, dan Pelayanan Prima berlandaskan nilai-nilai Tauhid.\n"
            . "Kini SMK Amaliah terbagi menjadi dua unit terpadu (SMK Amaliah 1 dan SMK Amaliah 2) dengan 9 program keahlian unggulan berstandar nasional dan industri.";
    }

    protected static function foundationText(): string
    {
        return "Yayasan Penyelenggara:\n"
            . "SMK Amaliah 1 & 2 berada di bawah naungan Yayasan Pusat Studi Pengembangan Islam Amaliyah Indonesia (YPSPIAI) dan berafiliasi erat dengan Universitas Djuanda (UNIDA) Ciawi Bogor.\n"
            . "YPSPIAI mengusung filosofi 'Menyatu dalam Tauhid' dan 'Kampus Bertauhid', memadukan sains, teknologi, kejuruan, dan nilai-nilai spiritual Islam.";
    }

    protected static function majorsAllText(): string
    {
        return "SMK Amaliah memiliki 9 program keahlian (jurusan) berakreditasi unggul yang terbagi dalam dua sekolah:\n\n"
            . "A. SMK Amaliah 1 (Fokus Teknologi Informasi & Industri Kreatif):\n"
            . "1. PPLG - Pemrograman Perangkat Lunak dan Gim (Software Engineering & Game Development)\n"
            . "2. TJKT - Teknik Jaringan Komputer dan Telekomunikasi (Network, Server & Cyber Security)\n"
            . "3. DKV - Desain Komunikasi Visual (Graphic Design, Video Editing & Creative Media)\n"
            . "4. ANIMASI - Seni Animasi 2D/3D (2D/3D Animation, Character Design & Motion Graphics)\n\n"
            . "B. SMK Amaliah 2 (Fokus Bisnis, Manajemen, Keuangan & Pariwisata/Kreatif):\n"
            . "5. AKL - Akuntansi dan Keuangan Lembaga (Financial Accounting, Tax & Auditing)\n"
            . "6. MP - Manajemen Perkantoran dan Layanan Bisnis (Office Management & Administration)\n"
            . "7. BR - Bisnis Retail (Digital Marketing, Store Operations & Merchandising)\n"
            . "8. LPS - Layanan Perbankan Syariah (Islamic Banking & Financial Operations)\n"
            . "9. DPB - Desain dan Produksi Busana / Tata Busana (Fashion Design & Garment Production)";
    }

    protected static function extracurricularsText(): string
    {
        return "Ekstrakurikuler di SMK Amaliah 1 & 2 Ciawi meliputi:\n"
            . "1. Pramuka (Gudep SMK Amaliah - Ekstrakurikuler Wajib Kepanduan & Kepemimpinan)\n"
            . "2. Paskibra (Pasukan Pengibar Bendera - Kedisiplinan & Baris Berbaris)\n"
            . "3. PMR (Palang Merah Remaja - Kesehatan & Pertolongan Pertama P3K)\n"
            . "4. Rohis / IRMA (Ikatan Remaja Masjid - Pembinaan Rohani Islam, Kajian & Tahfidz)\n"
            . "5. Futsal & Sepak Bola (Olahraga & Turnamen Kompetisi)\n"
            . "6. Bola Basket & Bola Voli (Olahraga Beregu Putra/Putri)\n"
            . "7. Pencak Silat & Bela Diri (Seni Bela Diri Tradisional Nusantara)\n"
            . "8. IT & Coding Club (Komunitas Pemrograman Web, Mobile, Game & Jaringan)\n"
            . "9. English Club (Public Speaking, Debat & Percakapan Bahasa Inggris)\n"
            . "10. Seni Musik, Hadroh & Marawis (Musik Akustik, Rebana Hadroh & Seni Islam)\n"
            . "11. Desain Grafis & Fotografi (Klub Kreatif Visual & Multimedia DKV)";
    }

    protected static function feeFaqText(): string
    {
        return "Informasi Biaya Pendaftaran, SPP, dan Uang Sekolah SMK Amaliah 1 & 2:\n"
            . "- Biaya pendaftaran dan rincian biaya pendidikan (SPP bulanan, uang pangkal/gedung, seragam, dan praktikum) disesuaikan setiap tahun ajaran baru sesuai gelombang SPMB yang berlaku.\n"
            . "- Tersedia potongan biaya (early bird) untuk pendaftar gelombang awal, serta program beasiswa (Beasiswa Prestasi Akademik, Beasiswa Non-Akademik/Olahraga/Seni, Beasiswa Tahfidz Al-Qur'an, dan Keringanan Yayasan).\n"
            . "- Untuk mendapatkan brosur rincian biaya resmi dan simulasi pembayaran terupdate, calon peserta didik atau orang tua dapat langsung menghubungi Panitia SPMB via WhatsApp di 0856-4901-1449 / 0856-1922-827 atau datang langsung ke Ruang SPMB Kampus SMK Amaliah Ciawi Bogor.";
    }

    public function fetch(): array
    {
        return $this->records;
    }
}