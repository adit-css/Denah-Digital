<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function index()
    {
        $maps = Map::withCount('rooms')
            // Force the active version to the top before applying recency.
            // The explicit CASE also handles legacy MySQL tinyint/string values consistently.
            ->orderByRaw('CASE WHEN COALESCE(is_active, 0) = 1 THEN 0 ELSE 1 END ASC')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return view('admin.maps.index', compact('maps'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'year' => 'required|string|max:10',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
            'description' => 'nullable|string',
        ]);

        $file = $request->file('image');

        $filename = 'denah-' . $request->year . '-' . uniqid() . '.' .
            $file->getClientOriginalExtension();

        $file->move(
            public_path('maps'),
            $filename
        );

        Map::create([
            'name' => $request->name,
            'year' => $request->year,
            'image' => 'maps/' . $filename,
            'is_active' => false,
            'description' => $request->description,
        ]);

        return redirect()
            ->route('admin.maps.index')
            ->with('success', 'Denah berhasil ditambahkan.');
    }

    public function update(Request $request, Map $map)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'year' => 'required|string|max:10',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:10240',
            'description' => 'nullable|string',
        ]);

        $oldImage = $map->image;
        $newImagePath = null;

        // Simpan gambar baru terlebih dahulu jika admin mengunggahnya.
        if ($request->hasFile('image')) {
            $file = $request->file('image');

            $filename = 'denah-' . $request->year . '-' . uniqid() . '.' .
                $file->getClientOriginalExtension();

            $file->move(
                public_path('maps'),
                $filename
            );

            $newImagePath = 'maps/' . $filename;
            $validated['image'] = $newImagePath;
        }

        $map->update($validated);

        // Hapus gambar lama hanya setelah gambar baru tersimpan dan data berhasil diperbarui.
        // Penghapusan dibatasi ke folder public/maps.
        if (
            $newImagePath &&
            $oldImage &&
            $oldImage !== $newImagePath &&
            str_starts_with($oldImage, 'maps/')
        ) {
            $oldImagePath = public_path($oldImage);

            if (is_file($oldImagePath)) {
                @unlink($oldImagePath);
            }
        }

        return redirect()
            ->route('admin.maps.index')
            ->with('success', 'Denah berhasil diperbarui.');
    }

    public function activate(Map $map)
    {
        Map::query()->update([
            'is_active' => false,
        ]);

        $map->update([
            'is_active' => true,
        ]);

        return redirect()
            ->route('admin.maps.index')
            ->with('success', 'Denah berhasil diaktifkan.');
    }

    public function destroy(Map $map)
    {
        // Denah aktif tidak boleh dihapus.
        if ($map->is_active) {
            return redirect()
                ->route('admin.maps.index')
                ->with('error', 'Denah yang sedang aktif tidak dapat dihapus.');
        }

        $mapName = $map->name;
        $image = $map->image;

        // Hapus data denah terlebih dahulu.
        // Room terkait ikut terhapus karena cascadeOnDelete().
        $map->delete();

        // Hapus file gambar hanya dari folder public/maps.
        if ($image && str_starts_with($image, 'maps/')) {
            $imagePath = public_path($image);

            if (is_file($imagePath)) {
                @unlink($imagePath);
            }
        }

        return redirect()
            ->route('admin.maps.index')
            ->with('success', "Denah {$mapName} berhasil dihapus.");
    }
}
