<?php
// Pemasang Pertemuan 14. Jalankan di folder Laravel: php pasang14.php
function berhenti($p) { echo "GAGAL: $p\n"; exit(1); }
function tulis($f, $isi) {
    if (file_exists($f) && !file_exists("$f.bak14") && !copy($f, "$f.bak14")) berhenti("tidak bisa membuat cadangan $f");
    if (file_put_contents($f, $isi) !== strlen($isi)) berhenti("tidak bisa menulis $f (cek ruang disk)");
    echo "OK  $f\n";
}
if (!file_exists('artisan')) berhenti('file artisan tidak ada. Pindah dulu ke folder Laravel.');
if (!is_dir('app/Services')) berhenti('folder app/Services tidak ada.');
$web = file_get_contents('routes/web.php');
if (!str_contains($web, 'images.search.form')) {
    $baris = "Route::get('/images/search', [\\App\\Http\\Controllers\\ImageController::class, 'searchForm'])->name('images.search.form');\nRoute::post('/images/search', [\\App\\Http\\Controllers\\ImageController::class, 'search'])->name('images.search');\n";
    $web = preg_replace_callback('/^[ \t]*Route::(post\(\s*[\'"]\/images\/reindex|resource\(\s*[\'"]\/?images[\'"])/m', fn($m) => $baris . $m[0], $web, 1, $n);
    if (!$n) berhenti("route images tidak ditemukan di routes/web.php. Belum ada file yang diubah.");
}
$l = 'resources/views/layouts/app.blade.php';
if (!file_exists($l)) berhenti('layouts/app.blade.php tidak ada.');
$lay = file_get_contents($l);
if (!str_contains($lay, 'images.search.form')) {
    $lay = preg_replace('/^([ \t]*)(<a [^>]*route\(\'images\.create\'\)[^>]*>.*?<\/a>)/m', "$1$2\n$1<a class=\"nav-link\" href=\"{{ route('images.search.form') }}\">Cari Gambar</a>", $lay, 1, $m);
    if (!$m) echo "PERINGATAN: menu Cari Gambar belum ditambahkan otomatis ke layout. Tambahkan manual.\n";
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

    public function searchForm()
    {
        return view('images.search');
    }

    public function search(Request $request, CbirService $cbir)
    {
        $request->validate([
            'query_image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $file = $request->file('query_image');

        try {
            $queryFeatures = $cbir->extractFeatures($file->getRealPath(), $file->getClientOriginalName());
        } catch (Exception $e) {
            return back()->with('error', 'Gagal mengekstrak fitur gambar query. (' . $e->getMessage() . ')');
        }

        $results = [];

        foreach (Image::whereNotNull('features')->get() as $image) {
            $score = $cbir->cosineSimilarity($queryFeatures, $image->features);

            $results[] = [
                'image' => $image,
                'score' => $score,
                'label' => $this->labelKemiripan($score),
            ];
        }

        usort($results, fn ($a, $b) => $b['score'] <=> $a['score']);
        $results = array_slice($results, 0, 10);

        $queryPreview = 'data:' . $file->getMimeType() . ';base64,'
            . base64_encode(file_get_contents($file->getRealPath()));

        return view('images.results', compact('results', 'queryPreview'));
    }

    private function labelKemiripan(float $score): string
    {
        if ($score >= 0.95) {
            return 'Hampir identik';
        } elseif ($score >= 0.80) {
            return 'Sangat mirip';
        } elseif ($score >= 0.50) {
            return 'Cukup mirip';
        }

        return 'Kurang mirip';
    }
}
ISI;
$f1 = <<<'ISI'
<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Http;

class CbirService
{
    public function extractFeatures(string $filePath, string $fileName): array
    {
        $url = config('services.cbir.url') . '/extract';

        $response = Http::timeout(30)
            ->attach('image', file_get_contents($filePath), $fileName)
            ->post($url);

        if ($response->failed()) {
            throw new Exception('Server Python menolak gambar: ' . $response->json('message'));
        }

        $features = $response->json('features');

        if (! is_array($features) || count($features) !== 512) {
            throw new Exception('Jumlah fitur dari Python tidak sama dengan 512.');
        }

        return $features;
    }

    /**
     * Menghitung Cosine Similarity antara dua vektor fitur.
     * Hasil 0 s.d. 1, semakin mendekati 1 semakin mirip.
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        $dotProduct = 0;
        $normA = 0;
        $normB = 0;

        foreach ($a as $i => $nilaiA) {
            $nilaiB = $b[$i] ?? 0;

            $dotProduct += $nilaiA * $nilaiB;
            $normA      += $nilaiA * $nilaiA;
            $normB      += $nilaiB * $nilaiB;
        }

        if ($normA == 0 || $normB == 0) {
            return 0;
        }

        return $dotProduct / (sqrt($normA) * sqrt($normB));
    }
}
ISI;
$f2 = <<<'ISI'
@extends('layouts.app')

@section('title', 'Cari Gambar')

@section('content')
    <h3>Cari Gambar Berdasarkan Gambar</h3>
    <p class="text-muted">Unggah sebuah gambar, sistem akan mencari gambar yang warnanya paling mirip di database.</p>

    <form action="{{ route('images.search') }}" method="POST" enctype="multipart/form-data"
          class="card card-body col-md-8">
        @csrf

        <div class="mb-3">
            <label class="form-label">Gambar Query</label>
            <input type="file" name="query_image" class="form-control" accept="image/*">
        </div>

        <div>
            <button type="submit" class="btn btn-success">Cari Gambar Mirip</button>
        </div>
    </form>
@endsection
ISI;
$f3 = <<<'ISI'
@extends('layouts.app')

@section('title', 'Hasil Pencarian')

@section('content')
    <h3>Hasil Pencarian</h3>

    <div class="card card-body mb-4 col-md-4">
        <p class="mb-2"><strong>Gambar query:</strong></p>
        <img src="{{ $queryPreview }}" class="img-fluid rounded">
    </div>

    <a href="{{ route('images.search.form') }}" class="btn btn-success mb-3">Cari Lagi</a>

    <div class="row">
        @forelse ($results as $result)
            <div class="col-md-3 mb-4">
                <div class="card h-100">
                    <img src="{{ asset('storage/' . $result['image']->image_path) }}" class="card-img-top">
                    <div class="card-body">
                        <h6>#{{ $loop->iteration }} - {{ $result['image']->name }}</h6>
                        <p class="mb-1">Skor: <strong>{{ number_format($result['score'] * 100, 2) }}%</strong></p>
                        <span class="badge bg-primary">{{ $result['label'] }}</span>
                    </div>
                </div>
            </div>
        @empty
            <p>Tidak ada gambar di database yang sudah memiliki fitur. Tambahkan gambar terlebih dahulu.</p>
        @endforelse
    </div>
@endsection
ISI;
tulis('app/Http/Controllers/ImageController.php', $f0);
tulis('app/Services/CbirService.php', $f1);
tulis('resources/views/images/search.blade.php', $f2);
tulis('resources/views/images/results.blade.php', $f3);
tulis('routes/web.php', $web);
tulis($l, $lay);
echo "SELESAI\n";
