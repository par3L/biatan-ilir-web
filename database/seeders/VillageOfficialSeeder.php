<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\VillageOfficial;
use Illuminate\Database\Seeder;

/**
 * village leadership structure (srs f-02.1, f-02.2).
 *
 * contact details are the office's service number and address only — never a
 * personal number (br-03).
 */
class VillageOfficialSeeder extends Seeder
{
    public function run(): void
    {
        $head = VillageOfficial::updateOrCreate(
            ['position' => 'Kepala Kampung'],
            [
                'name' => 'Sudirman',
                'main_duties' => 'Memimpin penyelenggaraan pemerintahan kampung, pelaksanaan pembangunan, pembinaan kemasyarakatan, dan pemberdayaan masyarakat.',
                'term' => '2022 – 2028',
                'office_contact' => '(0554) 000-1234',
                'office_email' => 'kepaladesa@biatanilir.desa.id',
                'sort_order' => 0,
            ],
        );

        $secretary = $this->make($head->id, 'Sekretaris Kampung', 'Rusmiati', 'Membantu Kepala Kampung dalam bidang administrasi pemerintahan, ketatausahaan, umum, keuangan, serta perencanaan.', 1, 'sekretaris@biatanilir.desa.id');

        $structure = [
            ['position' => 'Kaur Tata Usaha dan Umum', 'name' => 'Hendra Gunawan', 'supervisor' => $secretary->id, 'duties' => 'Melaksanakan urusan ketatausahaan, arsip, ekspedisi, dan penyiapan rapat.'],
            ['position' => 'Kaur Keuangan', 'name' => 'Siti Aminah', 'supervisor' => $secretary->id, 'duties' => 'Melaksanakan pengurusan administrasi keuangan dan penyusunan laporan pertanggungjawaban APBDes.'],
            ['position' => 'Kaur Perencanaan', 'name' => 'Bayu Saputra', 'supervisor' => $secretary->id, 'duties' => 'Menyusun rencana anggaran pendapatan dan belanja kampung serta melakukan monitoring dan evaluasi program.'],
            ['position' => 'Kasi Pemerintahan', 'name' => 'Abdul Rahman', 'supervisor' => $head->id, 'duties' => 'Melaksanakan manajemen tata praja pemerintahan, kependudukan, pertanahan, dan ketentraman.'],
            ['position' => 'Kasi Kesejahteraan', 'name' => 'Nurhayati', 'supervisor' => $head->id, 'duties' => 'Melaksanakan pembangunan sarana prasarana kampung, bidang pendidikan, kesehatan, dan sosial budaya.'],
            ['position' => 'Kasi Pelayanan', 'name' => 'Yusuf Maulana', 'supervisor' => $head->id, 'duties' => 'Melaksanakan penyuluhan dan motivasi terhadap pelaksanaan hak dan kewajiban masyarakat serta pelayanan administrasi surat.'],
            ['position' => 'Kepala Dusun Ilir Jaya', 'name' => 'Marzuki', 'supervisor' => $head->id, 'duties' => 'Membantu Kepala Kampung dalam pelaksanaan tugas di wilayah Dusun Ilir Jaya.'],
            ['position' => 'Kepala Dusun Sido Mulyo', 'name' => 'Sukirman', 'supervisor' => $head->id, 'duties' => 'Membantu Kepala Kampung dalam pelaksanaan tugas di wilayah Dusun Sido Mulyo.'],
            ['position' => 'Kepala Dusun Muara Baru', 'name' => 'Darmawan', 'supervisor' => $head->id, 'duties' => 'Membantu Kepala Kampung dalam pelaksanaan tugas di wilayah Dusun Muara Baru.'],
        ];

        foreach ($structure as $order => $data) {
            $this->make($data['supervisor'], $data['position'], $data['name'], $data['duties'], $order + 2);
        }
    }

    private function make(?int $supervisorId, string $position, string $name, string $duties, int $order, ?string $email = null): VillageOfficial
    {
        return VillageOfficial::updateOrCreate(
            ['position' => $position],
            [
                'name' => $name,
                'supervisor_id' => $supervisorId,
                'main_duties' => $duties,
                'term' => '2022 – 2028',
                'office_contact' => '(0554) 000-1234',
                'office_email' => $email,
                'sort_order' => $order,
            ],
        );
    }
}
