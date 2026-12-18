<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveBookRequest;
use App\Models\Book;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Book::latest('id')->get());
    }

    public function show(Book $book): JsonResponse
    {
        return response()->json($book);
    }

    public function store(SaveBookRequest $request): JsonResponse
    {
        $data = $request->safe()->except('cover');
        $cover = $this->upload($request);

        try {
            if ($cover !== null) {
                $data['cover_path'] = $cover;
            }

            $book = Book::create($data);
        } catch (\Throwable $error) {
            $this->remove($cover);
            throw $error;
        }

        return response()->json($book, 201);
    }

    public function update(SaveBookRequest $request, Book $book): JsonResponse
    {
        $data = $request->safe()->except('cover');
        $cover = $this->upload($request);
        $old = null;

        try {
            $updated = DB::transaction(function () use ($book, $data, $cover, &$old) {
                $locked = Book::query()->lockForUpdate()->findOrFail($book->id);
                $old = $locked->cover_path;

                if ($cover !== null) {
                    $data['cover_path'] = $cover;
                }
                $locked->update($data);

                return $locked;
            });
        } catch (\Throwable $error) {
            $this->remove($cover);
            throw $error;
        }

        if ($cover !== null) {
            $this->remove($old);
        }

        return response()->json($updated);
    }

    public function destroy(Book $book): JsonResponse
    {
        $path = DB::transaction(function () use ($book) {
            $locked = Book::query()->lockForUpdate()->findOrFail($book->id);

            // Menjaga riwayat peminjaman agar tidak hilang.
            abort_if($locked->loans()->exists(), 409, 'Buku masih memiliki riwayat peminjaman');
            $path = $locked->cover_path;
            $locked->delete();

            return $path;
        });

        $this->remove($path);

        return response()->json(['message' => 'Buku berhasil dihapus']);
    }

    public function cover(Book $book): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($book->cover_path && $disk->exists($book->cover_path), 404, 'Sampul tidak ditemukan');

        return $disk->response($book->cover_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-cache',
        ]);
    }

    private function upload(SaveBookRequest $request): ?string
    {
        if (!$request->hasFile('cover')) {
            return null;
        }

        $path = $request->file('cover')->store('covers', 'local');
        abort_unless($path, 500, 'Sampul gagal disimpan');

        return $path;
    }

    private function remove(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
