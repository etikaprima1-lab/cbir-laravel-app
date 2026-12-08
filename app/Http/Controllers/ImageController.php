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