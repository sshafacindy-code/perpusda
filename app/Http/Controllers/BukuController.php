<?php

namespace App\Http\Controllers;

use Illuminate\Filesystem\FilesystemAdapter;
use App\Models\Buku;
use App\Models\Genre;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class BukuController extends Controller
{
    private const DISK_COVER = 'public';

    private const FOLDER_COVER = 'buku/cover';

    public function index(Request $request): View
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'genre_id' => ['nullable', 'integer', Rule::exists('genres', 'id')],
            'harga_min' => ['nullable', 'integer', 'min:0'],
            'harga_max' => array_merge(
                ['nullable', 'integer', 'min:0'],
                filled($request->query('harga_min')) ? ['gte:harga_min'] : []
            ),
        ], [
            'q.max' => 'Kata kunci maksimal :max karakter.',
            'genre_id.integer' => 'Genre tidak valid.',
            'genre_id.exists' => 'Genre yang dipilih tidak ditemukan.',
            'harga_min.integer' => 'Harga minimum harus berupa bilangan bulat.',
            'harga_min.min' => 'Harga minimum tidak boleh negatif.',
            'harga_max.integer' => 'Harga maksimum harus berupa bilangan bulat.',
            'harga_max.min' => 'Harga maksimum tidak boleh negatif.',
            'harga_max.gte' => 'Harga maksimum tidak boleh lebih kecil daripada harga minimum.',
        ]);

        $filter = $validator->fails() ? [] : $validator->validated();

        $kataKunci = trim((string) ($filter['q'] ?? ''));
        $genreId = $filter['genre_id'] ?? null;
        $hargaMin = $filter['harga_min'] ?? null;
        $hargaMax = $filter['harga_max'] ?? null;

        $bukuList = Buku::with('genre')
            ->when($kataKunci !== '', function ($query) use ($kataKunci) {
                $like = '%'.addcslashes($kataKunci, '\\%_').'%';

                $query->where(function ($query) use ($like) {
                    $query->where('judul', 'like', $like)
                        ->orWhere('deskripsi', 'like', $like);
                });
            })
            ->when(filled($genreId), fn ($query) => $query->where('genre_id', $genreId))
            ->when(filled($hargaMin), fn ($query) => $query->where('harga', '>=', $hargaMin))
            ->when(filled($hargaMax), fn ($query) => $query->where('harga', '<=', $hargaMax))
            ->latest()
            ->orderByDesc('id')
            ->paginate(9)
            ->withQueryString();

        return view('buku.index', [
            'bukuList' => $bukuList,
            'genreList' => Genre::orderBy('name')->get(),
            'filterAktif' => [
                'q' => $request->query('q', ''),
                'genre_id' => $request->query('genre_id', ''),
                'harga_min' => $request->query('harga_min', ''),
                'harga_max' => $request->query('harga_max', ''),
            ],
            'filterErrors' => $validator->errors(),
            'adaFilterAktif' => $kataKunci !== ''
                || filled($genreId)
                || filled($hargaMin)
                || filled($hargaMax),
        ]);
    }

    public function create(): View
    {
        return view('buku.create', [
            'genreList' => Genre::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(
            $this->rules(coverWajib: true),
            $this->messages(),
            $this->attributes(),
        );

        $pathCover = $request->file('gambar_cover')->store(self::FOLDER_COVER, self::DISK_COVER);

        try {
            Buku::create([...$data, 'gambar_cover' => $pathCover]);
        } catch (Throwable $e) {
            Storage::disk(self::DISK_COVER)->delete($pathCover);
            report($e);

            return back()
                ->withInput()
                ->with('pesan-gagal', 'Buku gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->route('buku');
    }

    public function edit(Buku $buku): View
    {
        return view('buku.edit', [
            'buku' => $buku,
            'genreList' => Genre::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Buku $buku): RedirectResponse
    {
        $data = $request->validate(
            $this->rules(coverWajib: false),
            $this->messages(),
            $this->attributes(),
        );

        $pathCoverLama = $buku->gambar_cover;
        $pathCoverBaru = null;

        // Tanpa file baru, gambar_cover tidak ikut diperbarui, jadi cover lama tetap.
        unset($data['gambar_cover']);

        try {
            if ($request->hasFile('gambar_cover')) {
                $pathCoverBaru = $request->file('gambar_cover')->store(self::FOLDER_COVER, self::DISK_COVER);
                $data['gambar_cover'] = $pathCoverBaru;
            }

            $buku->update($data);
        } catch (Throwable $e) {
            if ($pathCoverBaru !== null) {
                Storage::disk(self::DISK_COVER)->delete($pathCoverBaru);
            }
            report($e);

            return back()
                ->withInput()
                ->with('pesan-gagal', 'Perubahan buku gagal disimpan. Silakan coba lagi.');
        }

        // File lama baru dihapus setelah data baru berhasil tersimpan.
        if ($pathCoverBaru !== null && filled($pathCoverLama)) {
            Storage::disk(self::DISK_COVER)->delete($pathCoverLama);
        }

        return redirect()->route('buku');
    }

    public function downloadCover(Buku $buku): StreamedResponse
    {
        $path = $buku->gambar_cover;

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::DISK_COVER);

        abort_if(blank($path) || ! $disk->exists($path), 404);

        $ekstensi = pathinfo($path, PATHINFO_EXTENSION);
        $namaFile = (Str::slug($buku->judul) ?: 'buku').'-cover'.($ekstensi !== '' ? '.'.$ekstensi : '');

        return $disk->download($path, $namaFile);
    }

    public function buku(Request $request): View
    {
        return $this->index($request);
    }

    private function rules(bool $coverWajib): array
    {
        return [
            'judul' => ['required', 'max:255'],
            'harga' => ['required', 'integer', 'min:0'],
            'deskripsi' => ['required', 'max:255'],
            'genre_id' => ['required', 'integer', 'exists:genres,id'],
            'gambar_cover' => [
                $coverWajib ? 'required' : 'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ];
    }

    private function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa bilangan bulat.',
            'min' => ':attribute minimal :min.',
            'judul.max' => ':attribute maksimal :max karakter.',
            'deskripsi.max' => ':attribute maksimal :max karakter.',
            'genre_id.required' => 'Genre wajib dipilih.',
            'genre_id.exists' => 'Genre yang dipilih tidak valid.',
            'gambar_cover.required' => 'Gambar cover wajib diunggah.',
            'gambar_cover.file' => 'Cover harus berupa file.',
            'gambar_cover.mimes' => 'Cover harus berformat JPG, JPEG, PNG, atau WebP.',
            'gambar_cover.max' => 'Ukuran cover maksimal 2 MB.',
            'gambar_cover.uploaded' => 'Cover gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ];
    }

    private function attributes(): array
    {
        return [
            'judul' => 'Judul buku',
            'harga' => 'Harga buku',
            'deskripsi' => 'Deskripsi buku',
            'genre_id' => 'Genre',
            'gambar_cover' => 'Gambar cover',
        ];
    }
}