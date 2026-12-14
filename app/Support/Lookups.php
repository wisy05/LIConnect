<?php

namespace App\Support;

/**
 * Fixed option lists shared by forms, filters and validation.
 * Labels are stored as-is in the database (e.g. COMPANY.industry).
 */
class Lookups
{
    /**
     * UTeM faculties offering bachelor's programmes: code => [English name, Malay name].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const FACULTIES = [
        'FTKE' => ['Faculty of Electrical Technology and Engineering', 'Fakulti Teknologi dan Kejuruteraan Elektrik'],
        'FTKEK' => ['Faculty of Electronics and Computer Technology and Engineering', 'Fakulti Teknologi dan Kejuruteraan Elektronik dan Komputer'],
        'FTKM' => ['Faculty of Mechanical Technology and Engineering', 'Fakulti Teknologi dan Kejuruteraan Mekanikal'],
        'FTKIP' => ['Faculty of Industrial and Manufacturing Technology and Engineering', 'Fakulti Teknologi dan Kejuruteraan Industri dan Pembuatan'],
        'FTMK' => ['Faculty of Information and Communication Technology', 'Fakulti Teknologi Maklumat dan Komunikasi'],
        'FAIX' => ['Faculty of Artificial Intelligence and Cyber Security', 'Fakulti Kecerdasan Buatan dan Keselamatan Siber'],
        'FPTT' => ['Faculty of Technology Management and Technopreneurship', 'Fakulti Pengurusan Teknologi dan Teknousahawanan'],
    ];

    /**
     * Every UTeM bachelor's programme (session 2026/2027 UPU and BTech entry
     * requirements): UTeM programme code => [faculty, English name, Malay name].
     * STUDENT.programme stores the code.
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    public const PROGRAMME_CATALOGUE = [
        // FTKE
        'BELG' => ['FTKE', 'Bachelor of Electrical Engineering with Honours', 'Ijazah Sarjana Muda Kejuruteraan Elektrik dengan Kepujian'],
        'BELM' => ['FTKE', 'Bachelor of Mechatronics Engineering with Honours', 'Ijazah Sarjana Muda Kejuruteraan Mekatronik dengan Kepujian'],
        'BELT' => ['FTKE', 'Bachelor of Electrical Engineering Technology with Honours', 'Sarjana Muda Teknologi Kejuruteraan Elektrik dengan Kepujian'],
        'BELK' => ['FTKE', 'Bachelor of Electrical Engineering Technology (Industrial Power) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Elektrik (Kuasa Industri) dengan Kepujian'],
        'BELR' => ['FTKE', 'Bachelor of Electrical Engineering Technology (Industrial Automation and Robotics) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Elektrik (Automasi Industri & Robotik) dengan Kepujian'],
        'BELS' => ['FTKE', 'Bachelor of Technology in Electrical Maintenance System with Honours', 'Sarjana Muda Teknologi Penyelenggaraan Sistem Elektrik dengan Kepujian'],
        // FTKEK
        'BERG' => ['FTKEK', 'Bachelor of Electronic Engineering with Honours', 'Ijazah Sarjana Muda Kejuruteraan Elektronik dengan Kepujian'],
        'BERR' => ['FTKEK', 'Bachelor of Computer Engineering with Honours', 'Sarjana Muda Kejuruteraan Komputer dengan Kepujian'],
        'BERT' => ['FTKEK', 'Bachelor of Electronics Engineering Technology (Telecommunications) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Elektronik (Telekomunikasi) dengan Kepujian'],
        'BERE' => ['FTKEK', 'Bachelor of Electronics Engineering Technology (Industrial Electronics) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Elektronik (Elektronik Industri) dengan Kepujian'],
        'BERZ' => ['FTKEK', 'Bachelor of Electronics Engineering Technology with Honours', 'Sarjana Muda Teknologi Kejuruteraan Elektronik dengan Kepujian'],
        'BERC' => ['FTKEK', 'Bachelor of Computer Engineering Technology (Computer Systems) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Komputer (Sistem Komputer) dengan Kepujian'],
        'BERL' => ['FTKEK', 'Bachelor of Technology in Industrial Electronic Automation with Honours', 'Sarjana Muda Teknologi Automasi Elektronik Industri dengan Kepujian'],
        'BERW' => ['FTKEK', 'Bachelor of Technology in Telecommunications with Honours', 'Sarjana Muda Teknologi Telekomunikasi dengan Kepujian'],
        'BERV' => ['FTKEK', 'Bachelor of Technology in Internet of Things (IoT) with Honours', 'Sarjana Muda Teknologi Internet of Things (IoT) dengan Kepujian'],
        // FTKM
        'BMKU' => ['FTKM', 'Bachelor of Mechanical Engineering with Honours', 'Ijazah Sarjana Muda Kejuruteraan Mekanikal dengan Kepujian'],
        'BMKK' => ['FTKM', 'Bachelor of Automotive Engineering with Honours', 'Sarjana Muda Kejuruteraan Automotif dengan Kepujian'],
        'BMKA' => ['FTKM', 'Bachelor of Mechanical Engineering Technology (Automotive Technology) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Mekanikal (Teknologi Automotif) dengan Kepujian'],
        'BMKH' => ['FTKM', 'Bachelor of Mechanical Engineering Technology (Refrigeration and Air Conditioning Systems) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Mekanikal (Sistem Penyejukan dan Penyaman Udara) dengan Kepujian'],
        'BMKM' => ['FTKM', 'Bachelor of Mechanical Engineering Technology (Maintenance Technology) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Mekanikal (Teknologi Penyelenggaraan) dengan Kepujian'],
        'BMKV' => ['FTKM', 'Bachelor of Mechanical Engineering Technology with Honours', 'Sarjana Muda Teknologi Kejuruteraan Mekanikal dengan Kepujian'],
        'BMKF' => ['FTKM', 'Bachelor of Technology in Automotive with Honours', 'Sarjana Muda Teknologi Automotif dengan Kepujian'],
        'BMKS' => ['FTKM', 'Bachelor of Technology in Air Conditioning and Refrigeration with Honours', 'Sarjana Muda Teknologi Penyejukan dan Penyaman Udara dengan Kepujian'],
        // FTKIP
        'BMIG' => ['FTKIP', 'Bachelor of Manufacturing Engineering with Honours', 'Ijazah Sarjana Muda Kejuruteraan Pembuatan dengan Kepujian'],
        'BMIF' => ['FTKIP', 'Bachelor of Industrial Engineering with Honours', 'Sarjana Muda Kejuruteraan Industri dengan Kepujian'],
        'BMIW' => ['FTKIP', 'Bachelor of Manufacturing Engineering Technology with Honours', 'Sarjana Muda Teknologi Kejuruteraan Pembuatan dengan Kepujian'],
        'BMIP' => ['FTKIP', 'Bachelor of Manufacturing Engineering Technology (Process and Technology) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Pembuatan (Proses dan Teknologi) dengan Kepujian'],
        'BMID' => ['FTKIP', 'Bachelor of Manufacturing Engineering Technology (Product Design) with Honours', 'Ijazah Sarjana Muda Teknologi Kejuruteraan Pembuatan (Reka Bentuk Produk) dengan Kepujian'],
        'BMIM' => ['FTKIP', 'Bachelor of Technology in Industrial Machining with Honours', 'Sarjana Muda Teknologi Pemesinan Industri dengan Kepujian'],
        'BMIK' => ['FTKIP', 'Bachelor of Technology in Welding with Honours', 'Sarjana Muda Teknologi Kimpalan dengan Kepujian'],
        // FTMK
        'BITS' => ['FTMK', 'Bachelor of Computer Science (Software Development) with Honours', 'Ijazah Sarjana Muda Sains Komputer (Pembangunan Perisian) dengan Kepujian'],
        'BITC' => ['FTMK', 'Bachelor of Computer Science (Computer Networking) with Honours', 'Ijazah Sarjana Muda Sains Komputer (Rangkaian Komputer) dengan Kepujian'],
        'BITM' => ['FTMK', 'Bachelor of Computer Science (Interactive Media) with Honours', 'Ijazah Sarjana Muda Sains Komputer (Media Interaktif) dengan Kepujian'],
        'BITD' => ['FTMK', 'Bachelor of Computer Science (Database Management) with Honours', 'Ijazah Sarjana Muda Sains Komputer (Pengurusan Pangkalan Data) dengan Kepujian'],
        'BITE' => ['FTMK', 'Bachelor of Information Technology (Games Technology) with Honours', 'Ijazah Sarjana Muda Teknologi Maklumat (Teknologi Permainan) dengan Kepujian'],
        'BITA' => ['FTMK', 'Bachelor of Technology in Cloud Computing and Application with Honours', 'Sarjana Muda Teknologi Pengkomputeran Awan dan Aplikasi dengan Kepujian'],
        // FAIX
        'BAXI' => ['FAIX', 'Bachelor of Computer Science (Artificial Intelligence) with Honours', 'Ijazah Sarjana Muda Sains Komputer (Kepintaran Buatan) dengan Kepujian'],
        'BAXZ' => ['FAIX', 'Bachelor of Computer Science (Computer Security) with Honours', 'Ijazah Sarjana Muda Sains Komputer (Keselamatan Komputer) dengan Kepujian'],
        // FPTT
        'BTMS' => ['FPTT', 'Bachelor of Technology Management (Supply Chain Management and Logistics) with Honours', 'Sarjana Muda Pengurusan Teknologi (Pengurusan Rantaian Bekalan dan Logistik) dengan Kepujian'],
        'BTEC' => ['FPTT', 'Bachelor of Technopreneurship with Honours', 'Ijazah Sarjana Muda Teknousahawanan dengan Kepujian'],
        'BTMI' => ['FPTT', 'Bachelor of Technology Management (Technology Innovation) with Honours', 'Ijazah Sarjana Muda Pengurusan Teknologi dengan Kepujian (Inovasi Teknologi)'],
        'BTMM' => ['FPTT', 'Bachelor of Technology Management (High Technology Marketing) with Honours', 'Ijazah Sarjana Muda Pengurusan Teknologi dengan Kepujian (Pemasaran Teknologi Tinggi)'],
    ];

    /**
     * @var array<string, string>
     */
    public const SESSIONS = [
        '2026/2027-1' => 'Session 2026/2027 · Semester 1',
        '2026/2027-2' => 'Session 2026/2027 · Semester 2',
    ];

    /**
     * @var list<string>
     */
    public const INDUSTRIES = [
        'Software & Cloud Services',
        'Banking & FinTech',
        'HealthTech',
        'Manufacturing 4.0',
        'IoT & Agritech',
        'Oil & Gas Digital',
        'Robotics & Automation',
        'E-commerce',
        'GIS & Mapping',
        'Other',
    ];

    /**
     * @var list<string>
     */
    public const STATES = [
        'Kuala Lumpur', 'Selangor', 'Putrajaya', 'Johor', 'Melaka', 'Negeri Sembilan', 'Pahang', 'Perak',
        'Penang', 'Kedah', 'Perlis', 'Kelantan', 'Terengganu', 'Sabah', 'Sarawak', 'Labuan',
    ];

    /**
     * Minimum monthly allowance filter (RM).
     *
     * @var array<string, string>
     */
    public const ALLOWANCE_FILTERS = ['500' => 'RM 500+', '800' => 'RM 800+', '1000' => 'RM 1,000+'];

    /**
     * @return array<string, string> label => label
     */
    public static function industries(): array
    {
        return array_combine(self::INDUSTRIES, self::INDUSTRIES);
    }

    /**
     * @return array<string, string> label => label
     */
    public static function states(): array
    {
        return array_combine(self::STATES, self::STATES);
    }

    /**
     * @return list<string> every programme code
     */
    public static function programmeCodes(): array
    {
        return array_keys(self::PROGRAMME_CATALOGUE);
    }

    /**
     * Flat option list: code => "BITS – Bachelor of Computer Science (…) with Honours".
     *
     * @return array<string, string>
     */
    public static function programmes(): array
    {
        $options = [];

        foreach (self::PROGRAMME_CATALOGUE as $code => [, $english]) {
            $options[$code] = "{$code} – {$english}";
        }

        return $options;
    }

    /**
     * Option groups for a <select>: "FTMK – Faculty of …" => [code => label].
     *
     * @return array<string, array<string, string>>
     */
    public static function programmesByFaculty(): array
    {
        $groups = [];

        foreach (self::PROGRAMME_CATALOGUE as $code => [$faculty, $english]) {
            $groups[$faculty.' – '.self::FACULTIES[$faculty][0]][$code] = "{$code} – {$english}";
        }

        return $groups;
    }

    /**
     * Full programme name in English ("en") or Malay ("ms"); unknown codes are returned as-is.
     */
    public static function programmeName(?string $code, string $language = 'en'): string
    {
        $programme = self::PROGRAMME_CATALOGUE[$code] ?? null;

        return $programme ? $programme[$language === 'ms' ? 2 : 1] : (string) $code;
    }

    /**
     * The faculty code of a programme, e.g. BAXI → FAIX.
     */
    public static function facultyOf(?string $programmeCode): ?string
    {
        return self::PROGRAMME_CATALOGUE[$programmeCode][0] ?? null;
    }

    /**
     * Full faculty name in English ("en") or Malay ("ms"); unknown codes are returned as-is.
     */
    public static function facultyName(?string $code, string $language = 'en'): string
    {
        $faculty = self::FACULTIES[$code] ?? null;

        return $faculty ? $faculty[$language === 'ms' ? 1 : 0] : (string) $code;
    }
}
