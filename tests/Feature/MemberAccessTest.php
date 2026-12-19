<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MemberAccessTest extends TestCase
{
    public function test_member_endpoints_need_a_token(): void
    {
        foreach ([
            ['GET', '/api/member/materi-list'],
            ['POST', '/api/member/level-up'],
            ['GET', '/api/member/hasil-tes'],
            ['GET', '/api/kuis/1-salam'],
            ['POST', '/api/kuis/1/submit'],
            ['GET', '/api/sertifikasi/soal'],
            ['POST', '/api/sertifikasi/1/submit'],
        ] as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }
    }

    public function test_quiz_hides_the_answer_key_and_saves_for_the_token_owner(): void
    {
        $this->seedCourse();
        $this->loginAs(7);

        $response = $this->getJson('/api/kuis/1-salam')->assertOk()->assertJsonCount(1, 'data.soal');
        $this->assertStringNotContainsString('jawaban_bnr', $response->getContent());

        $this->postJson('/api/kuis/1/submit', [
            'id_member' => 8,
            'answers' => [['id_soal_kuis' => 1, 'jawaban' => 'B']],
        ])->assertCreated()->assertJsonPath('data.skor', 100);

        $this->assertSame([7], DB::table('hasil_tes')->pluck('id_member')->all());
    }

    public function test_exam_hides_the_answer_key_and_saves_for_the_token_owner(): void
    {
        $this->seedCourse();
        $this->loginAs(7);

        $response = $this->getJson('/api/sertifikasi/soal?id_member=8')->assertOk()->assertJsonCount(1, 'data.soal');
        $this->assertStringNotContainsString('jawaban_benar', $response->getContent());

        $this->postJson('/api/sertifikasi/1/submit', [
            'id_member' => 8,
            'answers' => [['id_soal' => 1, 'jawaban' => 'C']],
        ])->assertCreated()->assertJsonPath('data.skor', 100);

        $this->assertSame([7], DB::table('hasil_sertifikasi')->pluck('id_member')->all());
    }

    private function loginAs(int $id): void
    {
        Sanctum::actingAs((new User(['role' => 'member']))->forceFill(['id' => $id]));
    }

    // Migrasi memakai SQL khusus PostgreSQL, jadi tabel uji dibuat di sini.
    private function seedCourse(): void
    {
        $tables = [
            'paket' => ['id', 'nama_paket'],
            'bahasa' => ['id', 'nama_bahasa'],
            'kursus' => ['id_course', 'id_paket', 'id_bahasa'],
            'materi' => ['id_materi', 'id_course', 'level', 'judul', 'video_path'],
            'registrasi_kursus' => ['id_registrasi', 'id_member', 'id_course', 'progress', 'last_unlocked_level'],
            'kuis' => ['id_kuis', 'id_materi', 'id_course'],
            'soal_kuis' => ['id_soal_kuis', 'id_kuis', 'pertanyaan', 'jawaban_bnr'],
            'hasil_tes' => ['id_hasil', 'id_kuis', 'id_member', 'id_admin', 'id_course', 'skor', 'tanggal', 'desc'],
            'riwayat_materis' => ['id', 'id_member', 'id_materi', 'has_passed_quiz', 'is_completed'],
            'uji_sertifikasi' => ['kode_tes', 'id_course', 'kkm'],
            'soal_sertifikasi' => ['id_soal', 'kode_tes', 'pertanyaan', 'jawaban_benar'],
            'hasil_sertifikasi' => ['id_hasil', 'kode_tes', 'id_member', 'id_course', 'skor', 'tanggal', 'status'],
        ];

        foreach ($tables as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id(array_shift($columns));
                foreach ($columns as $column) {
                    str_starts_with($column, 'id_') || $column === 'kode_tes'
                        ? $table->integer($column)->nullable()
                        : $table->string($column)->nullable();
                }
                $table->timestamps();
            });
        }

        DB::table('paket')->insert(['nama_paket' => 'Basic']);
        DB::table('bahasa')->insert(['nama_bahasa' => 'Inggris']);
        DB::table('kursus')->insert(['id_paket' => 1, 'id_bahasa' => 1]);
        DB::table('materi')->insert(['id_course' => 1, 'level' => 1, 'judul' => 'Salam']);
        DB::table('registrasi_kursus')->insert(['id_member' => 7, 'id_course' => 1]);
        DB::table('kuis')->insert(['id_materi' => 1, 'id_course' => 1]);
        DB::table('soal_kuis')->insert(['id_kuis' => 1, 'pertanyaan' => 'Soal', 'jawaban_bnr' => 'B']);
        DB::table('uji_sertifikasi')->insert(['id_course' => 1, 'kkm' => 70]);
        DB::table('soal_sertifikasi')->insert(['kode_tes' => 1, 'pertanyaan' => 'Soal', 'jawaban_benar' => 'C']);
    }
}
