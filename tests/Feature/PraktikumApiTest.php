<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PraktikumApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_posts_and_books_are_public_after_migration(): void
    {
        $this->getJson('/api/posts')->assertOk()->assertExactJson([]);
        $this->getJson('/api/books')->assertOk()->assertExactJson([]);
        $this->getJson('/api/loans')->assertUnauthorized();
    }

    public function test_registration_login_and_conflict_validation(): void
    {
        $data = ['name' => 'Pengguna Uji', 'email' => 'uji@example.com', 'password' => 'Testing123!'];
        $this->postJson('/api/auth/register', $data)->assertCreated();
        $this->postJson('/api/auth/register', $data)->assertStatus(409);
        $this->postJson('/api/auth/login', ['email' => $data['email'], 'password' => 'salah'])->assertUnauthorized();
        $this->postJson('/api/auth/login', ['email' => $data['email'], 'password' => $data['password']])
            ->assertOk()->assertJsonStructure(['access_token', 'user' => ['id', 'name', 'email']]);
        $this->postJson('/api/auth/register', ['email' => 'tidak-valid'])->assertUnprocessable();
    }

    public function test_authenticated_book_crud_with_cover(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Storage::fake('local');

        $fields = [
            'judul' => 'Flutter', 'penulis' => 'Penulis', 'penerbit' => 'Penerbit',
            'tahun_terbit' => 2026, 'stok' => 3,
        ];

        // Sampul PNG kecil, tidak memerlukan ekstensi GD.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+x9hoAAAAASUVORK5CYII=');
        $cover = UploadedFile::fake()->createWithContent('cover.png', $png);
        $response = $this->post('/api/books', $fields + ['cover' => $cover], ['Accept' => 'application/json']);
        $response->assertCreated()->assertJsonPath('judul', 'Flutter');
        $id = $response->json('id');

        $this->getJson("/api/books/{$id}")->assertOk()->assertJsonPath('id', $id);
        $this->get("/api/books/{$id}/cover")->assertOk();
        $this->post("/api/books/{$id}", ['_method' => 'PATCH', 'judul' => 'Flutter Baru'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('judul', 'Flutter Baru');

        $this->post('/api/books', $fields + ['cover' => UploadedFile::fake()->create('invalid.txt', 1, 'text/plain')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('cover');

        $this->deleteJson("/api/books/{$id}")->assertOk();
        $this->getJson("/api/books/{$id}")->assertNotFound();
    }

    public function test_loan_ownership_and_stock_changes(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $book = Book::create([
            'judul' => 'Pengujian', 'penulis' => 'Penulis', 'penerbit' => 'Penerbit',
            'tahun_terbit' => 2026, 'stok' => 1,
        ]);
        Sanctum::actingAs($owner);
        $loan = $this->postJson('/api/loans', ['book_id' => $book->id, 'tanggal_pinjam' => '2026-12-18'])
            ->assertCreated()->assertJsonPath('status', 'Dipinjam')->json('id');
        $this->assertSame(0, $book->fresh()->stok);
        $this->postJson('/api/loans', ['book_id' => $book->id, 'tanggal_pinjam' => '2026-12-18'])->assertStatus(409);

        Sanctum::actingAs($other);
        $this->getJson('/api/loans')->assertExactJson([]);
        $this->patchJson("/api/loans/{$loan}", ['status' => 'Dikembalikan', 'tanggal_kembali' => '2026-12-19'])->assertForbidden();
        $this->deleteJson("/api/loans/{$loan}")->assertForbidden();

        Sanctum::actingAs($owner);
        $payload = ['status' => 'Dikembalikan', 'tanggal_kembali' => '2026-12-19'];
        $this->patchJson("/api/loans/{$loan}", $payload)->assertOk()->assertJsonPath('status', 'Dikembalikan');
        $this->assertSame(1, $book->fresh()->stok);
        // Mengulang permintaan return tidak boleh menambah stok lagi.
        $this->patchJson("/api/loans/{$loan}", $payload)->assertOk();
        $this->assertSame(1, $book->fresh()->stok);

        $this->deleteJson("/api/loans/{$loan}")->assertOk();
        $this->assertDatabaseMissing('loans', ['id' => $loan]);
        $this->assertSame(1, $book->fresh()->stok);
    }
}
