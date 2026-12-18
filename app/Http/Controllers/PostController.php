<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePostRequest;
use App\Http\Requests\UpdatePostRequest;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Post::latest('id')->get());
    }

    public function show(Post $post): JsonResponse
    {
        return response()->json($post);
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $data = $request->safe()->only(['title', 'content']);
        $file = $this->upload($request);
        try {
            $post = $request->user()->posts()->create($data + $file);
        } catch (\Throwable $error) {
            $this->remove($file['file_path'] ?? null);
            throw $error;
        }

        return response()->json($post, 201);
    }

    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        $this->ensureOwner($request, $post);
        $data = $request->safe()->only(['title', 'content']);
        $file = $this->upload($request);
        $oldPath = $post->file_path;

        if ($request->boolean('remove_file') && !$file) {
            $file = ['file_path' => null, 'file_name' => null];
        }

        try {
            $post->update($data + $file);
        } catch (\Throwable $error) {
            $this->remove($file['file_path'] ?? null);
            throw $error;
        }
        if ($file) {
            $this->remove($oldPath);
        }

        return response()->json($post);
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        $this->ensureOwner($request, $post);
        $path = $post->file_path;
        $post->delete();
        $this->remove($path);

        return response()->json(['message' => 'Artikel dihapus']);
    }

    public function file(Post $post): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($post->file_path && $disk->exists($post->file_path), 404, 'Lampiran tidak ditemukan');

        return $disk->response($post->file_path, $post->file_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    private function ensureOwner(Request $request, Post $post): void
    {
        abort_unless((int) $post->user_id === (int) $request->user()->id, 403, 'Anda bukan pemilik artikel');
    }

    private function upload(Request $request): array
    {
        if (!$request->hasFile('file')) {
            return [];
        }

        $file = $request->file('file');
        $path = $file->store('posts', 'local');
        abort_unless($path, 500, 'Lampiran gagal disimpan');

        return ['file_path' => $path, 'file_name' => $file->getClientOriginalName()];
    }

    private function remove(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('local')->delete($path);
        }
    }
}
