<?php
// Pemasang Pertemuan 13. Jalankan di folder Laravel: php pasang13.php
function berhenti($p) { echo "GAGAL: $p\n"; exit(1); }
function tulis($f, $isi) {
    if (file_exists($f) && !file_exists("$f.bak") && !copy($f, "$f.bak")) berhenti("tidak bisa membuat cadangan $f");
    if (file_put_contents($f, $isi) !== strlen($isi)) berhenti("tidak bisa menulis $f (cek ruang disk)");
    echo "OK  $f\n";
}
if (!file_exists('artisan')) berhenti('file artisan tidak ada. Pindah dulu ke folder Laravel.');
if (!file_exists('app/Services/CbirService.php')) berhenti('CbirService.php belum ada.');
$web = file_get_contents('routes/web.php');
if (!str_contains($web, 'images.reindex')) {
    $baris = "Route::post('/images/reindex', [\\App\\Http\\Controllers\\ImageController::class, 'reindex'])->name('images.reindex');\n";
    $web = preg_replace_callback('/^[ \t]*Route::resource\(\s*[\'"]\/?images[\'"]/m', fn($m) => $baris . $m[0], $web, 1, $n);
    if (!$n) berhenti("Route::resource('images', ...) tidak ditemukan di routes/web.php. Belum ada file yang diubah.");
}
$f0 = <<<'ISI'
<?php

namespace App\Http\Controllers;

use App\Models\Image;
use App\Services\CbirService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ImageController extends Controller
{
    public function index()
    {
        $images = Image::latest()->get();

        return view('images.index', compact('images'));
    }

    public function create()
    {
        return view('images.create');
    }

    public function store(Request $request, CbirService $cbir)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'image'       => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $file = $request->file('image');

        try {
            $features = $cbir->extractFeatures($file->getRealPath(), $file->getClientOriginalName());
        } catch (Exception $e) {
            return back()->withInput()
                ->with('error', 'Gagal mengekstrak fitur. Pastikan server Python sudah berjalan. (' . $e->getMessage() . ')');
        }

        $path = $file->store('images', 'public');

        Image::create([
            'name'        => $request->name,
            'description' => $request->description,
            'image_path'  => $path,
            'features'    => $features,
        ]);

        return redirect()->route('images.index')->with('success', 'Gambar dan fiturnya berhasil disimpan.');
    }

    public function show(Image $image)
    {
        return view('images.show', compact('image'));
    }

    public function edit(Image $image)
    {
        return view('images.edit', compact('image'));
    }

    public function update(Request $request, Image $image, CbirService $cbir)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $data = ['name' => $request->name, 'description' => $request->description];

        if ($request->hasFile('image')) {
            $file = $request->file('image');

            try {
                $data['features'] = $cbir->extractFeatures($file->getRealPath(), $file->getClientOriginalName());
            } catch (Exception $e) {
                return back()->withInput()
                    ->with('error', 'Gagal mengekstrak fitur. Data lama tidak diubah. (' . $e->getMessage() . ')');
            }

            Storage::disk('public')->delete($image->image_path);
            $data['image_path'] = $file->store('images', 'public');
        }

        $image->update($data);

        return redirect()->route('images.index')->with('success', 'Gambar berhasil diperbarui.');
    }

    public function destroy(Image $image)
    {
        Storage::disk('public')->delete($image->image_path);
        $image->delete();

        return redirect()->route('images.index')->with('success', 'Gambar berhasil dihapus.');
    }

    public function reindex(CbirService $cbir)
    {
        $images = Image::whereNull('features')->get();
        $berhasil = 0;

        foreach ($images as $image) {
            try {
                $path = Storage::disk('public')->path($image->image_path);
                $image->update(['features' => $cbir->extractFeatures($path, basename($path))]);
                $berhasil++;
            } catch (Exception $e) {
                continue;
            }
        }

        return redirect()->route('images.index')
            ->with('success', "Reindex selesai: {$berhasil} dari {$images->count()} gambar berhasil diproses.");
    }
}
ISI;
$f1 = <<<'ISI'
@extends('layouts.app')

@section('title', 'Daftar Gambar')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Daftar Gambar</h3>
        <div>
            <form action="{{ route('images.reindex') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-secondary">Reindex Fitur</button>
            </form>
            <a href="{{ route('images.create') }}" class="btn btn-primary">+ Tambah Gambar</a>
        </div>
    </div>

    <table class="table table-bordered table-striped bg-white align-middle">
        <thead class="table-primary">
            <tr><th>No</th><th>Gambar</th><th>Nama</th><th>Deskripsi</th><th>Status Fitur</th><th>Aksi</th></tr>
        </thead>
        <tbody>
            @forelse ($images as $image)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td><img src="{{ asset('storage/' . $image->image_path) }}" width="100" class="rounded"></td>
                    <td>{{ $image->name }}</td>
                    <td>{{ $image->description }}</td>
                    <td>
                        @if ($image->features)
                            <span class="badge bg-success">{{ count($image->features) }} fitur</span>
                        @else
                            <span class="badge bg-secondary">Belum ada</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('images.show', $image) }}" class="btn btn-info btn-sm">Detail</a>
                        <a href="{{ route('images.edit', $image) }}" class="btn btn-warning btn-sm">Edit</a>
                        <form action="{{ route('images.destroy', $image) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Yakin ingin menghapus gambar ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">Belum ada gambar.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection
ISI;
$f2 = <<<'ISI'
@extends('layouts.app')

@section('title', 'Detail Gambar')

@section('content')
    <div class="card col-md-8">
        <img src="{{ asset('storage/' . $image->image_path) }}" class="card-img-top">
        <div class="card-body">
            <h4 class="card-title">{{ $image->name }}</h4>
            <p class="card-text">{{ $image->description }}</p>
            <p class="text-muted small">Lokasi file: storage/{{ $image->image_path }}</p>

            @if ($image->features)
                <p><strong>Jumlah fitur:</strong> {{ count($image->features) }}</p>
                <p><strong>10 fitur pertama:</strong></p>
                <code>{{ implode(', ', array_slice($image->features, 0, 10)) }} ...</code>
            @else
                <p class="text-danger">Fitur belum diekstrak. Klik "Reindex Fitur" di halaman daftar.</p>
            @endif

            <div class="mt-3">
                <a href="{{ route('images.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </div>
    </div>
@endsection
ISI;
tulis('app/Http/Controllers/ImageController.php', $f0);
tulis('resources/views/images/index.blade.php', $f1);
tulis('resources/views/images/show.blade.php', $f2);
tulis('routes/web.php', $web);
$l = 'resources/views/layouts/app.blade.php';
if (file_exists($l)) {
    $t = file_get_contents($l);
    if (!str_contains($t, "session('error')") && str_contains($t, "@yield('content')")) {
        $e = "@if (session('error'))\n    <div class=\"alert alert-danger\">{{ session('error') }}</div>\n@endif\n";
        tulis($l, str_replace("@yield('content')", $e . "@yield('content')", $t));
    }
}
echo "SELESAI\n";
