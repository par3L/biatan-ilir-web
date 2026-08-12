<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\OfficialPosition;
use App\Models\LetterType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * the starting service catalogue (srs lampiran a).
 *
 * each entry defines its own form fields and required attachments, which is
 * what allows a new service to be added without touching code (nf-21).
 */
class LetterTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->catalogue() as $order => $data) {
            $fields = $data['fields'];
            $requirements = $data['requirements'];
            unset($data['fields'], $data['requirements']);

            $type = LetterType::updateOrCreate(
                ['code' => $data['code']],
                [...$data, 'slug' => Str::slug($data['name']), 'sort_order' => $order, 'active' => true],
            );

            $type->fields()->delete();
            foreach ($fields as $i => $field) {
                $type->fields()->create([...$field, 'sort_order' => $i]);
            }

            $type->requirements()->delete();
            foreach ($requirements as $i => $requirement) {
                $type->requirements()->create([...$requirement, 'sort_order' => $i]);
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalogue(): array
    {
        return [
            [
                'code' => 'SK-DOM',
                'name' => 'Surat Keterangan Domisili',
                'description' => 'Menerangkan bahwa Anda benar berdomisili di Kampung Biatan Ilir. Biasanya diminta untuk keperluan sekolah, bank, atau pendaftaran bantuan.',
                'legal_basis' => 'Permendagri No. 47 Tahun 2016 tentang Administrasi Pemerintahan Desa',
                'classification_code' => '470',
                /*
                 * the office's own template (SURAT KETERANGAN DOMISILI.docx) is
                 * signed by the Kepala Kampung, so the routing follows the paper
                 * document rather than delegating to the secretary.
                 */
                'signer_position' => OfficialPosition::VillageHead,
                'estimated_days' => 1,
                'fee' => 0,
                'responsible_unit' => 'Kaur Pelayanan',
                'icon' => 'house',
                /*
                 * wording and field order taken from the office's docx template
                 * so the issued e-surat reads exactly like the paper one.
                 * every value is a placeholder resolved from the resident
                 * register — the applicant is never asked to retype their own
                 * identity, only what the office cannot already know.
                 */
                'body_template' => "Yang bertanda tangan di bawah ini Kepala Kampung {village} Kecamatan {district} Kabupaten {regency} Provinsi {province} dengan ini menerangkan bahwa:\n\nNama\t\t\t: {name}\nTempat/Tanggal Lahir\t: {birth_place_date}\nNIK\t\t\t: {nik}\nAgama\t\t\t: {religion}\nJenis Kelamin\t\t: {gender}\nStatus Perkawinan\t: {marital_status}\nPekerjaan\t\t: {occupation}\nAlamat\t\t\t: {address}\n\nNama yang bersangkutan adalah benar warga Kampung {village} dan benar bahwa yang bersangkutan berdomisili di {rt}.\n\nSurat keterangan ini dibuat untuk keperluan {purpose}.\n\nDemikian surat keterangan domisili ini dibuat dengan sebenarnya dan untuk dapat dipergunakan sebagaimana mestinya.",
                // no extra questions: everything the domicile letter states is
                // already held in the resident register.
                'fields' => [],
                'requirements' => [
                    ['name' => 'Fotokopi KTP', 'note' => 'Foto KTP yang masih berlaku dan terbaca jelas', 'required' => true],
                    ['name' => 'Fotokopi Kartu Keluarga', 'note' => 'Halaman yang memuat nama Anda', 'required' => true],
                    ['name' => 'Surat Pengantar RT', 'note' => 'Ditandatangani Ketua RT setempat', 'required' => true],
                ],
            ],
            [
                'code' => 'SK-USA',
                'name' => 'Surat Keterangan Usaha',
                'description' => 'Menerangkan bahwa Anda memiliki usaha di Kampung Biatan Ilir. Umumnya menjadi syarat pengajuan kredit usaha atau perizinan.',
                'legal_basis' => 'Permendagri No. 47 Tahun 2016 tentang Administrasi Pemerintahan Desa',
                'classification_code' => '503',
                'signer_position' => OfficialPosition::VillageHead,
                'estimated_days' => 2,
                'fee' => 0,
                'responsible_unit' => 'Kasi Kesejahteraan',
                'icon' => 'store',
                'body_template' => "Yang bertanda tangan di bawah ini Kepala Kampung {village}, Kecamatan {district}, Kabupaten {regency}, dengan ini menerangkan bahwa:\n\nNama\t\t\t: {name}\nNIK\t\t\t: {nik}\nTempat/Tanggal Lahir\t: {birth_place_date}\nPekerjaan\t\t: {occupation}\nAlamat\t\t\t: {address}, {rt}\n\nadalah benar memiliki dan menjalankan usaha dengan data sebagai berikut:\n\nNama Usaha\t\t: {business_name}\nJenis Usaha\t\t: {business_type}\nAlamat Usaha\t\t: {business_address}\nMulai Berdiri\t\t: {established_year}\n\nUsaha tersebut sepanjang pengetahuan kami tidak bertentangan dengan ketentuan yang berlaku dan tidak mengganggu ketertiban umum.\n\nSurat keterangan ini dibuat untuk keperluan {purpose}.",
                'fields' => [
                    ['key' => 'business_name', 'label' => 'Nama usaha', 'type' => 'text', 'required' => true],
                    ['key' => 'business_type', 'label' => 'Jenis usaha', 'type' => 'select', 'required' => true, 'options' => ['Perdagangan', 'Pertanian/Perkebunan', 'Perikanan', 'Jasa', 'Industri Rumah Tangga', 'Lainnya']],
                    ['key' => 'business_address', 'label' => 'Alamat usaha', 'type' => 'textarea', 'required' => true],
                    ['key' => 'established_year', 'label' => 'Tahun usaha mulai berjalan', 'type' => 'number', 'required' => true, 'validation_rules' => 'min:1900|max:2100'],
                ],
                'requirements' => [
                    ['name' => 'Fotokopi KTP', 'required' => true],
                    ['name' => 'Fotokopi Kartu Keluarga', 'required' => true],
                    ['name' => 'Foto tempat usaha', 'note' => 'Tampak depan, terlihat jelas', 'required' => true],
                    ['name' => 'Surat Pengantar RT', 'required' => true],
                ],
            ],
            [
                'code' => 'SK-TM',
                'name' => 'Surat Keterangan Tidak Mampu',
                'description' => 'Menerangkan kondisi ekonomi keluarga untuk keperluan keringanan biaya pendidikan, kesehatan, atau bantuan sosial.',
                'legal_basis' => 'Permendagri No. 47 Tahun 2016 tentang Administrasi Pemerintahan Desa',
                'classification_code' => '460',
                'signer_position' => OfficialPosition::VillageHead,
                'estimated_days' => 2,
                'fee' => 0,
                'responsible_unit' => 'Kasi Kesejahteraan',
                'icon' => 'hand-heart',
                'body_template' => "Yang bertanda tangan di bawah ini Kepala Kampung {village}, Kecamatan {district}, Kabupaten {regency}, dengan ini menerangkan bahwa:\n\nNama\t\t\t: {name}\nNIK\t\t\t: {nik}\nTempat/Tanggal Lahir\t: {birth_place_date}\nPekerjaan\t\t: {occupation}\nAlamat\t\t\t: {address}, {rt}\n\nadalah benar warga Kampung {village} yang menurut pengamatan dan keterangan aparat kampung termasuk keluarga kurang mampu secara ekonomi, dengan jumlah tanggungan {dependents} orang.\n\nSurat keterangan ini dibuat untuk keperluan {purpose}.",
                'fields' => [
                    ['key' => 'dependents', 'label' => 'Jumlah tanggungan keluarga', 'type' => 'number', 'required' => true, 'validation_rules' => 'min:0|max:30'],
                    ['key' => 'income', 'label' => 'Perkiraan penghasilan per bulan', 'type' => 'select', 'required' => true, 'options' => ['Di bawah Rp 1.000.000', 'Rp 1.000.000 – Rp 2.500.000', 'Rp 2.500.000 – Rp 5.000.000', 'Tidak menentu']],
                ],
                'requirements' => [
                    ['name' => 'Fotokopi KTP', 'required' => true],
                    ['name' => 'Fotokopi Kartu Keluarga', 'required' => true],
                    ['name' => 'Surat Pengantar RT', 'required' => true],
                ],
            ],
            [
                'code' => 'SP-KTP',
                'name' => 'Surat Pengantar KTP dan Kartu Keluarga',
                'description' => 'Pengantar dari kampung untuk mengurus pembuatan atau perubahan KTP dan Kartu Keluarga di Dinas Kependudukan dan Pencatatan Sipil.',
                'legal_basis' => 'UU No. 24 Tahun 2013 tentang Administrasi Kependudukan',
                'classification_code' => '474',
                'signer_position' => OfficialPosition::VillageSecretary,
                'estimated_days' => 1,
                'fee' => 0,
                'responsible_unit' => 'Kaur Pelayanan',
                'icon' => 'id-card',
                'body_template' => "Yang bertanda tangan di bawah ini Kepala Kampung {village}, Kecamatan {district}, Kabupaten {regency}, menerangkan bahwa:\n\nNama\t\t\t: {name}\nNIK\t\t\t: {nik}\nNomor Kartu Keluarga\t: {family_card_no}\nTempat/Tanggal Lahir\t: {birth_place_date}\nAlamat\t\t\t: {address}, {rt}\n\nadalah benar penduduk Kampung {village} dan bermaksud mengurus {request_type} dengan alasan {request_reason}.\n\nBersama ini kami mohon kepada instansi yang berwenang untuk dapat memberikan pelayanan sebagaimana mestinya.",
                'fields' => [
                    ['key' => 'request_type', 'label' => 'Jenis permohonan', 'type' => 'select', 'required' => true, 'options' => ['KTP baru', 'Perpanjangan/penggantian KTP', 'Kartu Keluarga baru', 'Perubahan data Kartu Keluarga']],
                    ['key' => 'request_reason', 'label' => 'Alasan permohonan', 'type' => 'textarea', 'required' => true, 'hint' => 'Contoh: KTP hilang, pindah alamat, penambahan anggota keluarga'],
                ],
                'requirements' => [
                    ['name' => 'Fotokopi Kartu Keluarga', 'required' => true],
                    ['name' => 'Dokumen pendukung perubahan', 'note' => 'Misalnya surat nikah, akta kelahiran, atau surat kehilangan dari kepolisian', 'required' => false],
                ],
            ],
            [
                'code' => 'SK-LHR',
                'name' => 'Surat Keterangan Kelahiran',
                'description' => 'Keterangan kelahiran dari kampung sebagai dasar pengurusan akta kelahiran.',
                'legal_basis' => 'UU No. 24 Tahun 2013 tentang Administrasi Kependudukan',
                'classification_code' => '474.1',
                'signer_position' => OfficialPosition::VillageSecretary,
                'estimated_days' => 1,
                'fee' => 0,
                'responsible_unit' => 'Kaur Pelayanan',
                'icon' => 'baby',
                'body_template' => "Yang bertanda tangan di bawah ini Kepala Kampung {village}, Kecamatan {district}, Kabupaten {regency}, menerangkan bahwa telah lahir seorang anak dengan data berikut:\n\nNama Anak\t\t: {child_name}\nJenis Kelamin\t\t: {child_gender}\nTempat Lahir\t\t: {child_birth_place}\nTanggal Lahir\t\t: {child_birth_date}\nAnak Ke-\t\t: {child_order}\nNama Ayah\t\t: {father_name}\nNama Ibu\t\t: {mother_name}\nAlamat\t\t\t: {address}, {rt}\n\nSurat keterangan ini dibuat untuk keperluan {purpose}.",
                'fields' => [
                    ['key' => 'child_name', 'label' => 'Nama anak', 'type' => 'text', 'required' => true],
                    ['key' => 'child_gender', 'label' => 'Jenis kelamin anak', 'type' => 'select', 'required' => true, 'options' => ['Laki-laki', 'Perempuan']],
                    ['key' => 'child_birth_place', 'label' => 'Tempat lahir', 'type' => 'text', 'required' => true],
                    ['key' => 'child_birth_date', 'label' => 'Tanggal lahir', 'type' => 'date', 'required' => true, 'validation_rules' => 'before_or_equal:today'],
                    ['key' => 'child_order', 'label' => 'Anak ke-', 'type' => 'number', 'required' => true, 'validation_rules' => 'min:1|max:20'],
                    ['key' => 'father_name', 'label' => 'Nama ayah', 'type' => 'text', 'required' => true],
                    ['key' => 'mother_name', 'label' => 'Nama ibu', 'type' => 'text', 'required' => true],
                ],
                'requirements' => [
                    ['name' => 'Surat keterangan lahir dari bidan/rumah sakit', 'required' => true],
                    ['name' => 'Fotokopi Kartu Keluarga', 'required' => true],
                    ['name' => 'Fotokopi KTP kedua orang tua', 'required' => true],
                ],
            ],
            [
                'code' => 'SK-MTI',
                'name' => 'Surat Keterangan Kematian',
                'description' => 'Keterangan kematian dari kampung sebagai dasar pengurusan akta kematian dan pengurusan hak waris.',
                'legal_basis' => 'UU No. 24 Tahun 2013 tentang Administrasi Kependudukan',
                'classification_code' => '474.3',
                'signer_position' => OfficialPosition::VillageHead,
                'estimated_days' => 1,
                'fee' => 0,
                'responsible_unit' => 'Kaur Pelayanan',
                'icon' => 'file-heart',
                'body_template' => "Yang bertanda tangan di bawah ini Kepala Kampung {village}, Kecamatan {district}, Kabupaten {regency}, menerangkan bahwa:\n\nNama\t\t\t: {deceased_name}\nNIK\t\t\t: {deceased_nik}\nTempat/Tanggal Lahir\t: {deceased_birth}\nAlamat\t\t\t: {address}, {rt}\n\ntelah meninggal dunia pada:\n\nHari/Tanggal\t\t: {death_date}\nTempat\t\t\t: {death_place}\nPenyebab\t\t: {death_cause}\n\nYang bersangkutan mempunyai hubungan {reporter_relationship} dengan pelapor, yaitu {name}.\n\nSurat keterangan ini dibuat untuk keperluan {purpose}.",
                'fields' => [
                    ['key' => 'deceased_name', 'label' => 'Nama almarhum/almarhumah', 'type' => 'text', 'required' => true],
                    ['key' => 'deceased_nik', 'label' => 'NIK almarhum/almarhumah', 'type' => 'text', 'required' => true, 'validation_rules' => 'digits:16'],
                    ['key' => 'deceased_birth', 'label' => 'Tempat, tanggal lahir', 'type' => 'text', 'required' => true],
                    ['key' => 'death_date', 'label' => 'Tanggal meninggal', 'type' => 'date', 'required' => true, 'validation_rules' => 'before_or_equal:today'],
                    ['key' => 'death_place', 'label' => 'Tempat meninggal', 'type' => 'text', 'required' => true],
                    ['key' => 'death_cause', 'label' => 'Penyebab kematian', 'type' => 'text', 'required' => true],
                    ['key' => 'reporter_relationship', 'label' => 'Hubungan Anda dengan almarhum', 'type' => 'select', 'required' => true, 'options' => ['Suami/Istri', 'Anak', 'Orang Tua', 'Saudara', 'Lainnya']],
                ],
                'requirements' => [
                    ['name' => 'Fotokopi KTP almarhum', 'required' => true],
                    ['name' => 'Fotokopi Kartu Keluarga', 'required' => true],
                    ['name' => 'Surat keterangan medis', 'note' => 'Dari rumah sakit, puskesmas, atau tenaga kesehatan', 'required' => false],
                ],
            ],
            [
                'code' => 'SP-SKCK',
                'name' => 'Surat Pengantar SKCK',
                'description' => 'Pengantar dari kampung untuk mengurus Surat Keterangan Catatan Kepolisian di kepolisian setempat.',
                'legal_basis' => 'Peraturan Kapolri tentang Penerbitan SKCK',
                'classification_code' => '331',
                'signer_position' => OfficialPosition::VillageSecretary,
                'estimated_days' => 1,
                'fee' => 0,
                'responsible_unit' => 'Kaur Pelayanan',
                'icon' => 'shield-check',
                'body_template' => "Yang bertanda tangan di bawah ini Kepala Kampung {village}, Kecamatan {district}, Kabupaten {regency}, menerangkan bahwa:\n\nNama\t\t\t: {name}\nNIK\t\t\t: {nik}\nTempat/Tanggal Lahir\t: {birth_place_date}\nJenis Kelamin\t\t: {gender}\nAgama\t\t\t: {religion}\nPekerjaan\t\t: {occupation}\nAlamat\t\t\t: {address}, {rt}\n\nadalah benar penduduk Kampung {village} dan sepanjang pengetahuan kami berkelakuan baik serta belum pernah tersangkut perkara pidana.\n\nSurat pengantar ini dibuat untuk keperluan pengurusan SKCK guna {purpose}.",
                'fields' => [],
                'requirements' => [
                    ['name' => 'Fotokopi KTP', 'required' => true],
                    ['name' => 'Fotokopi Kartu Keluarga', 'required' => true],
                    ['name' => 'Pas foto latar merah', 'note' => 'Ukuran 4x6, foto terbaru', 'required' => true],
                ],
            ],
            [
                'code' => 'SP-PDH',
                'name' => 'Surat Pengantar Pindah',
                'description' => 'Pengantar perpindahan penduduk keluar dari Kampung Biatan Ilir.',
                'legal_basis' => 'UU No. 24 Tahun 2013 tentang Administrasi Kependudukan',
                'classification_code' => '475',
                'signer_position' => OfficialPosition::VillageHead,
                'estimated_days' => 2,
                'fee' => 0,
                'responsible_unit' => 'Kaur Pelayanan',
                'icon' => 'truck',
                'body_template' => "Yang bertanda tangan di bawah ini Kepala Kampung {village}, Kecamatan {district}, Kabupaten {regency}, menerangkan bahwa:\n\nNama\t\t\t: {name}\nNIK\t\t\t: {nik}\nNomor Kartu Keluarga\t: {family_card_no}\nAlamat Asal\t\t: {address}, {rt}\n\nbermaksud pindah ke alamat berikut:\n\nAlamat Tujuan\t\t: {destination_address}\nAlasan Pindah\t\t: {move_reason}\nJumlah Anggota Pindah\t: {move_count} orang\nRencana Pindah\t\t: {move_date}\n\nDemikian surat pengantar ini dibuat untuk dipergunakan sebagaimana mestinya.",
                'fields' => [
                    ['key' => 'destination_address', 'label' => 'Alamat tujuan pindah', 'type' => 'textarea', 'required' => true],
                    ['key' => 'move_reason', 'label' => 'Alasan pindah', 'type' => 'select', 'required' => true, 'options' => ['Pekerjaan', 'Pendidikan', 'Keluarga', 'Kesehatan', 'Lainnya']],
                    ['key' => 'move_count', 'label' => 'Jumlah anggota keluarga yang ikut pindah', 'type' => 'number', 'required' => true, 'validation_rules' => 'min:1|max:20'],
                    ['key' => 'move_date', 'label' => 'Rencana tanggal pindah', 'type' => 'date', 'required' => true],
                ],
                'requirements' => [
                    ['name' => 'Fotokopi KTP', 'required' => true],
                    ['name' => 'Kartu Keluarga asli', 'note' => 'Foto halaman depan dan belakang', 'required' => true],
                ],
            ],
        ];
    }
}
