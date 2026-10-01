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
            ->latest()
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

        $filename = 'denah-' . $request->year . '-' . time() . '.' . $file->getClientOriginalExtension();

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

        // Kalau user upload gambar baru
        if ($request->hasFile('image')) {
            $file = $request->file('image');

            $filename = 'denah-' . $request->year . '-' . time() . '.' .
                $file->getClientOriginalExtension();

            $file->move(
                public_path('maps'),
                $filename
            );

            $validated['image'] = 'maps/' . $filename;
        }

        $map->update($validated);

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
        // Denah aktif tidak boleh dihapus
        if ($map->is_active) {
            return redirect()
                ->route('admin.maps.index')
                ->with('error', 'Denah yang sedang aktif tidak dapat dihapus.');
        }

        $mapName = $map->name;

        // Hapus file gambar
        if ($map->image) {
            $imagePath = public_path($map->image);

            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }

        // Hapus denah
        // Room terkait ikut terhapus karena cascadeOnDelete()
        $map->delete();

        return redirect()
            ->route('admin.maps.index')
            ->with('success', "Denah {$mapName} berhasil dihapus.");
    }
}