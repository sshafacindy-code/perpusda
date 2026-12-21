<x-layout>
    <main class="min-h-[calc(100vh-4.5rem)] bg-slate-50">
        <div class="mx-auto max-w-7xl px-5 py-12 sm:px-8 sm:py-16 lg:px-12">
            <header class="mb-10 max-w-2xl">
                <h1 class="text-3xl font-semibold tracking-tight text-slate-900 sm:text-4xl">Ini adalah buku</h1>
                <p class="mt-3 text-base leading-7 text-slate-600">Jelajahi koleksi buku pilihan kami di Perpusda Sleman</p>
                <div aria-hidden="true" class="mt-6 h-1 w-16 rounded-full bg-gradient-to-r from-sky-600 to-sky-300"></div>
            </header>

            <div class="flex justify-end mb-5">
                <a href="{{ route('buku.create') }}" class="bg-sky-600 px-3 py-2 rounded-2xl text-white font-bold">Tambah
                    buku</a>
            </div>

            {{-- Form pencarian dan filter --}}
            <form method="GET" action="{{ route('buku') }}"
                class="mb-6 grid grid-cols-1 gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4">

                <div class="sm:col-span-2 lg:col-span-4">
                    <label for="q" class="mb-1 block text-sm font-medium text-slate-700">Cari buku</label>
                    <input type="text" id="q" name="q" value="{{ $filterAktif['q'] }}" maxlength="100"
                        placeholder="Cari judul atau deskripsi..."
                        class="w-full rounded-xl border px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-300 {{ $filterErrors->has('q') ? 'border-red-500' : 'border-slate-300' }}">
                    @if ($filterErrors->has('q'))
                        <p class="mt-1 text-sm text-red-600">{{ $filterErrors->first('q') }}</p>
                    @endif
                </div>

                <div>
                    <label for="genre_id" class="mb-1 block text-sm font-medium text-slate-700">Genre</label>
                    <select id="genre_id" name="genre_id"
                        class="w-full rounded-xl border px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-300 {{ $filterErrors->has('genre_id') ? 'border-red-500' : 'border-slate-300' }}">
                        <option value="">Semua Genre</option>
                        @foreach ($genreList as $genre)
                            <option value="{{ $genre->id }}" @selected((string) $filterAktif['genre_id'] === (string) $genre->id)>
                                {{ $genre->name }}
                            </option>
                        @endforeach
                    </select>
                    @if ($filterErrors->has('genre_id'))
                        <p class="mt-1 text-sm text-red-600">{{ $filterErrors->first('genre_id') }}</p>
                    @endif
                </div>

                <div>
                    <label for="harga_min" class="mb-1 block text-sm font-medium text-slate-700">Harga minimum</label>
                    <input type="number" id="harga_min" name="harga_min" value="{{ $filterAktif['harga_min'] }}"
                        min="0" step="1" placeholder="0"
                        class="w-full rounded-xl border px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-300 {{ $filterErrors->has('harga_min') ? 'border-red-500' : 'border-slate-300' }}">
                    @if ($filterErrors->has('harga_min'))
                        <p class="mt-1 text-sm text-red-600">{{ $filterErrors->first('harga_min') }}</p>
                    @endif
                </div>

                <div>
                    <label for="harga_max" class="mb-1 block text-sm font-medium text-slate-700">Harga maksimum</label>
                    <input type="number" id="harga_max" name="harga_max" value="{{ $filterAktif['harga_max'] }}"
                        min="0" step="1" placeholder="Tanpa batas"
                        class="w-full rounded-xl border px-3 py-2 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-300 {{ $filterErrors->has('harga_max') ? 'border-red-500' : 'border-slate-300' }}">
                    @if ($filterErrors->has('harga_max'))
                        <p class="mt-1 text-sm text-red-600">{{ $filterErrors->first('harga_max') }}</p>
                    @endif
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="bg-sky-600 px-4 py-2 rounded-2xl text-sm text-white font-bold">
                        Cari
                    </button>
                    <a href="{{ route('buku') }}"
                        class="rounded-2xl border border-slate-300 px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-100">
                        Reset
                    </a>
                </div>
            </form>

            {{-- Ringkasan jumlah hasil --}}
            @if ($bukuList->total() > 0)
                <p class="mb-4 text-sm text-slate-600">
                    Menampilkan {{ $bukuList->firstItem() }}–{{ $bukuList->lastItem() }}
                    dari {{ $bukuList->total() }} buku
                </p>
            @endif

            @if ($bukuList->isEmpty())
                {{-- Tampilan kosong --}}
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <p class="text-base text-slate-700">
                        {{ $adaFilterAktif ? 'Tidak ada buku yang cocok dengan pencarian atau filter Anda.' : 'Belum ada buku.' }}
                    </p>
                    @if ($adaFilterAktif || $filterErrors->any())
                        <a href="{{ route('buku') }}"
                            class="mt-4 inline-block bg-sky-600 px-3 py-2 rounded-2xl text-sm text-white font-bold">
                            Hapus semua filter
                        </a>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($bukuList as $buku)
                        <x-card :buku="$buku" />
                    @endforeach
                </div>

                {{-- Navigasi halaman, hanya muncul jika lebih dari satu halaman --}}
                @if ($bukuList->hasPages())
                    <div class="mt-8">
                        {{ $bukuList->links() }}
                    </div>
                @endif
            @endif
        </div>
    </main>
</x-layout>