<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Map;
use App\Support\DigitalMapCanvasSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DigitalMapBackgroundController extends Controller
{
    /** Persist the editable SVG work-surface dimensions without altering any geometry. */
    public function updateCanvasSize(Request $request, Map $map): JsonResponse
    {
        $validated = $request->validate([
            'width' => ['required', 'integer', 'min:' . DigitalMapCanvasSettings::MIN_WIDTH, 'max:' . DigitalMapCanvasSettings::MAX_WIDTH],
            'height' => ['required', 'integer', 'min:' . DigitalMapCanvasSettings::MIN_HEIGHT, 'max:' . DigitalMapCanvasSettings::MAX_HEIGHT],
        ]);

        if (((int) $validated['width'] % 100) !== 0 || ((int) $validated['height'] % 100) !== 0) {
            return response()->json([
                'success' => false,
                'message' => 'Ruang tambahan canvas harus diubah dalam kelipatan 100 px; area gambar utama 1200 × 700 px tetap dipertahankan.',
            ], 422);
        }

        $settings = is_array($map->digital_design_settings) ? $map->digital_design_settings : [];
        $settings['canvas'] = [
            'width' => (int) $validated['width'],
            'height' => (int) $validated['height'],
        ];

        $map->digital_design_settings = $settings;
        $map->save();

        return response()->json([
            'success' => true,
            'message' => 'Ukuran bidang denah berhasil disimpan.',
            'canvas' => $settings['canvas'],
        ]);
    }

    public function update(Request $request, Map $map): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unggah gambar latar terlebih dahulu atau pilih gaya latar lain.',
                    'errors' => ['background_image' => ['Unggah gambar latar terlebih dahulu atau pilih gaya latar lain.']],
                ], 422);
            }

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

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tampilan latar denah berhasil diperbarui.',
                'background' => [
                    'style' => $style,
                    'image_url' => $newImage ? Storage::disk('public')->url($newImage) : null,
                ],
            ]);
        }

        return back()->with('success', 'Tampilan latar denah berhasil diperbarui.');
    }
}
