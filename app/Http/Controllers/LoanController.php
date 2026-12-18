<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Loan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(Loan::with('book')
            ->where('user_id', $request->user()->id)
            ->latest('id')->get());
    }

    public function show(Request $request, Loan $loan): JsonResponse
    {
        $this->ensureOwner($request, $loan);

        return response()->json($loan->load('book'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'tanggal_pinjam' => ['required', 'date_format:Y-m-d'],
        ]);

        $loan = DB::transaction(function () use ($request, $data) {
            $book = Book::query()->lockForUpdate()->findOrFail($data['book_id']);
            abort_if($book->stok < 1, 409, 'Stok buku habis');
            $book->decrement('stok');

            return Loan::create([
                'book_id' => $book->id,
                'user_id' => $request->user()->id,
                'tanggal_pinjam' => $data['tanggal_pinjam'],
                'status' => Loan::BORROWED,
            ])->load('book');
        });

        return response()->json($loan, 201);
    }

    public function update(Request $request, Loan $loan): JsonResponse
    {
        $this->ensureOwner($request, $loan);
        // Input Flutter dapat memakai huruf besar atau kecil.
        if (is_string($request->input('status'))) {
            $request->merge(['status' => strtolower($request->input('status'))]);
        }

        $data = $request->validate([
            'status' => ['required', 'in:dikembalikan'],
            'tanggal_kembali' => ['required', 'date_format:Y-m-d'],
        ]);

        $updated = DB::transaction(function () use ($request, $loan, $data) {
            // Urutan penguncian sama dengan operasi buku untuk mengurangi risiko deadlock.
            $book = Book::query()->lockForUpdate()->findOrFail($loan->book_id);
            $locked = Loan::query()->lockForUpdate()->findOrFail($loan->id);
            $this->ensureOwner($request, $locked);

            if ($data['tanggal_kembali'] < $locked->tanggal_pinjam->format('Y-m-d')) {
                throw ValidationException::withMessages([
                    'tanggal_kembali' => ['Tanggal kembali tidak boleh sebelum tanggal pinjam.'],
                ]);
            }

            if ($locked->status !== Loan::RETURNED) {
                $locked->update([
                    'status' => Loan::RETURNED,
                    'tanggal_kembali' => $data['tanggal_kembali'],
                ]);
                $book->increment('stok');
            }

            return $locked->load('book');
        });

        return response()->json($updated);
    }

    public function destroy(Request $request, Loan $loan): JsonResponse
    {
        $this->ensureOwner($request, $loan);
        DB::transaction(function () use ($request, $loan) {
            $book = Book::query()->lockForUpdate()->findOrFail($loan->book_id);
            $locked = Loan::query()->lockForUpdate()->findOrFail($loan->id);
            $this->ensureOwner($request, $locked);
            if ($locked->status === Loan::BORROWED) {
                $book->increment('stok');
            }
            $locked->delete();
        });

        return response()->json(['message' => 'Peminjaman berhasil dihapus']);
    }

    private function ensureOwner(Request $request, Loan $loan): void
    {
        abort_unless((int) $loan->user_id === (int) $request->user()->id, 403, 'Anda bukan pemilik peminjaman');
    }
}
