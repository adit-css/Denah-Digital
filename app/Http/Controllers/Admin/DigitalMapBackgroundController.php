<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DigitalMapBackgroundController extends Controller
{
    public function update(Request $request, Map $map): RedirectResponse
    {
        $validated = $request->validate([
            'digital_background_style' => ['required', 'in:soft-grid,plain,blueprint,paper,image'],
            'background_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'remove_background_image' => ['nullable', 'boolean'],
        ]);

        $oldImage = $map->digital_background_image;
        $newImage = $oldImage;
        $uploadedPath = null;

        if ($request->hasFile('background_image')) {
            $uploadedPath = $request->file('background_image')->store('maps/backgrounds', 'public');
            $newImage = $uploadedPath;
        } elseif (!empty($validated['remove_background_image'])) {
            $newImage = null;
        }

        $style = $validated['digital_background_style'];
        if ($style === 'image' && !$newImage) {
            if ($uploadedPath) Storage::disk('public')->delete($uploadedPath);
            return back()->withErrors([
                'background_image' => 'Unggah gambar latar terlebih dahulu atau pilih gaya latar lain.',
            ])->withInput();
        }

        $map->digital_background_style = $style;
        $map->digital_background_image = $newImage;
        $map->save();

        if ($oldImage && $oldImage !== $newImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return back()->with('success', 'Tampilan latar denah berhasil diperbarui.');
    }
}
