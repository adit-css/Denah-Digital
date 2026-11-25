<?php

namespace App\Console\Commands;

use App\Http\Controllers\MapController;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ExportPublicMapCommand extends Command
{
    protected $signature = 'map:export-public
        {mapId=3 : ID denah yang sedang aktif dan ingin dipublikasikan}
        {--output=public-map-export : Folder hasil ekspor relatif dari root proyek}';

    protected $description = 'Ekspor halaman pengunjung Digital School Map menjadi website statis untuk Cloudflare Pages.';

    public function handle(): int
    {
        $mapId = (int) $this->argument('mapId');
        $outputOption = trim((string) $this->option('output'));

        if ($mapId < 1) {
            $this->error('ID denah tidak valid.');
            return self::FAILURE;
        }

        if ($outputOption === '' || Str::contains(str_replace('\\', '/', $outputOption), ['../', '/..', '..\\'])) {
            $this->error('Folder output tidak valid. Gunakan folder relatif seperti public-map-export.');
            return self::FAILURE;
        }

        $destination = base_path(trim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $outputOption), DIRECTORY_SEPARATOR));
        if ($destination === base_path() || Str::startsWith($destination, public_path().DIRECTORY_SEPARATOR)) {
            $this->error('Folder output tidak boleh berupa root proyek atau berada di dalam public/.');
            return self::FAILURE;
        }

        $manifestPath = public_path('build/manifest.json');
        if (!File::exists($manifestPath)) {
            $this->error('Manifest Vite belum tersedia. Jalankan "npm run build" terlebih dahulu.');
            return self::FAILURE;
        }

        try {
            $manifest = json_decode(File::get($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $exception) {
            $this->error('Manifest Vite tidak dapat dibaca: '.$exception->getMessage());
            return self::FAILURE;
        }

        $cssEntry = $manifest['resources/css/app.css'] ?? null;
        $jsEntry = $manifest['resources/js/app.js'] ?? null;
        if (!is_array($cssEntry) || empty($cssEntry['file']) || !is_array($jsEntry) || empty($jsEntry['file'])) {
            $this->error('Entry CSS/JavaScript Vite tidak lengkap. Pastikan npm run build menggunakan package.json proyek ini.');
            return self::FAILURE;
        }

        $this->components->info('Membaca halaman pengunjung dari Laravel...');

        try {
            // Reuse controller publik yang sama agar filter, sinkronisasi geometri,
            // desain, dan data yang diekspor identik dengan halaman welcome.
            $pageView = app(MapController::class)->index();
            if (!$pageView instanceof View) {
                $this->error('Controller halaman pengunjung tidak menghasilkan View Laravel.');
                return self::FAILURE;
            }

            $data = $pageView->getData();
            $map = $data['map'] ?? null;
            if (!$map || (int) $map->id !== $mapId) {
                $activeId = $map?->id ?? 'tidak diketahui';
                $this->error("Map ID {$mapId} bukan denah yang sedang ditampilkan di halaman utama (Map aktif: {$activeId}). Aktifkan denah yang benar dahulu.");
                return self::FAILURE;
            }

            $rooms = $data['rooms'] ?? collect();
            $elements = $data['elements'] ?? collect();
            $openings = $data['openings'] ?? collect();
            $doors = $data['doors'] ?? collect();
            $digitalDesigns = $data['digitalDesigns'] ?? collect();

            $assetPlan = $this->buildAssetPlan($map, $rooms, $elements, $openings, $doors, $digitalDesigns);
            $missingRequired = collect($assetPlan['required'])->filter(fn (array $asset) => !File::isFile($asset['source']));
            if ($missingRequired->isNotEmpty()) {
                $this->error('Ekspor dihentikan karena ada aset desain yang dipakai denah tetapi filenya tidak ditemukan di storage/app/public:');
                foreach ($missingRequired as $asset) {
                    $this->line(' - '.$asset['path'].' ('.$asset['label'].')');
                }
                $this->warn('Pastikan folder storage/app/public dari instalasi Laragon tetap tersedia. ZIP source GitHub biasanya tidak menyertakan file upload tersebut.');
                return self::FAILURE;
            }

            $staticStyles = collect([$cssEntry['file']])
                ->merge($jsEntry['css'] ?? [])
                ->filter(fn ($file) => is_string($file) && $file !== '')
                ->unique()
                ->values()
                ->all();
            $staticScripts = [$jsEntry['file']];

            $renderData = array_merge($data, [
                'staticExport' => true,
                'staticStyles' => $staticStyles,
                'staticScripts' => $staticScripts,
            ]);

            $html = view($pageView->getName(), $renderData)->render();
            $html = $this->makeAssetUrlsPortable($html);

            // Folder output ini dibuat ulang setiap ekspor agar tidak membawa
            // file usang atau aset dari denah lain.
            if (File::exists($destination)) {
                File::deleteDirectory($destination);
            }
            File::ensureDirectoryExists($destination);

            File::put($destination.DIRECTORY_SEPARATOR.'index.html', $html);
            File::copyDirectory(public_path('build'), $destination.DIRECTORY_SEPARATOR.'build');

            if (File::isDirectory(public_path('css'))) {
                File::copyDirectory(public_path('css'), $destination.DIRECTORY_SEPARATOR.'css');
            }

            if (File::isFile(public_path('favicon.ico'))) {
                File::copy(public_path('favicon.ico'), $destination.DIRECTORY_SEPARATOR.'favicon.ico');
            }

            if (File::isFile(public_path('robots.txt'))) {
                File::copy(public_path('robots.txt'), $destination.DIRECTORY_SEPARATOR.'robots.txt');
            }

            $this->copyReferencedStorageAssets($assetPlan, $destination);
            $this->copyMapImage($map, $destination);
            $this->writePublicDataJson($destination, $map, $rooms, $elements, $openings, $doors, $digitalDesigns, $assetPlan);
            $this->writeCloudflareHeaders($destination);
            $this->writeExportInfo($destination, $map, $assetPlan);

            $this->newLine();
            $this->components->info('Ekspor denah publik berhasil dibuat.');
            $this->line('Map ID      : '.$map->id);
            $this->line('Nama        : '.$map->name);
            $this->line('Ruangan     : '.$rooms->count());
            $this->line('Elemen SVG  : '.$elements->count());
            $this->line('Pintu       : '.$doors->count());
            $this->line('Opening     : '.$openings->count());
            $this->line('Aset desain : '.count($assetPlan['required']));
            $this->line('Folder      : '.$destination);

            if (!empty($assetPlan['optional_missing'])) {
                $this->newLine();
                $this->warn('Beberapa foto ruangan/background opsional tidak ditemukan dan tidak disertakan:');
                foreach ($assetPlan['optional_missing'] as $missing) {
                    $this->line(' - '.$missing);
                }
            }

            $this->newLine();
            $this->comment('Periksa public-map-export/index.html secara lokal sebelum menjalankan PUBLISH-MAP.bat.');

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Ekspor gagal: '.$exception->getMessage());
            return self::FAILURE;
        }
    }

    /**
     * Prepare only the storage files referenced by the public map.
     * A public export must not copy every file from storage/app/public.
     */
    private function buildAssetPlan($map, Collection $rooms, Collection $elements, Collection $openings, Collection $doors, Collection $digitalDesigns): array
    {
        $required = [];
        $optional = [];
        $usedDesignIds = collect();

        foreach ($elements as $element) {
            $id = data_get($element->metadata, 'design_asset_id');
            if ($id) {
                $usedDesignIds->push((int) $id);
            }
        }
        foreach ($openings->concat($doors) as $item) {
            if ($item->design_asset_id) {
                $usedDesignIds->push((int) $item->design_asset_id);
            }
        }

        $designsById = $digitalDesigns->keyBy('id');
        foreach ($usedDesignIds->unique() as $designId) {
            $design = $designsById->get($designId);
            if ($design && $design->path) {
                $required[] = $this->storageAssetDescriptor($design->path, 'Desain: '.$design->name);
            }
        }

        if ($map->digital_background_image) {
            $required[] = $this->storageAssetDescriptor($map->digital_background_image, 'Background digital map');
        }

        foreach ($rooms as $room) {
            if ($room->photo_path) {
                $optional[] = $this->storageAssetDescriptor($room->photo_path, 'Foto ruangan: '.$room->name);
            }
        }

        return [
            'required' => collect($required)->unique('path')->values()->all(),
            'optional' => collect($optional)->unique('path')->values()->all(),
            'optional_missing' => [],
        ];
    }

    private function storageAssetDescriptor(string $path, string $label): array
    {
        $relative = str_replace('\\', '/', trim($path));
        $relative = preg_replace('#^/?storage/#i', '', $relative) ?? $relative;
        $relative = ltrim($relative, '/');

        if ($relative === '' || preg_match('#(^|/)\.\.(/|$)#', $relative)) {
            throw new \RuntimeException('Path aset tidak aman pada database: '.$path);
        }

        return [
            'path' => $relative,
            'label' => $label,
            'source' => Storage::disk('public')->path($relative),
        ];
    }

    private function copyReferencedStorageAssets(array &$assetPlan, string $destination): void
    {
        foreach ($assetPlan['required'] as $asset) {
            $this->copyFileToExport($asset['source'], $destination.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $asset['path']));
        }

        foreach ($assetPlan['optional'] as $asset) {
            if (!File::isFile($asset['source'])) {
                $assetPlan['optional_missing'][] = $asset['path'].' ('.$asset['label'].')';
                continue;
            }
            $this->copyFileToExport($asset['source'], $destination.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $asset['path']));
        }
    }

    private function copyFileToExport(string $source, string $target): void
    {
        File::ensureDirectoryExists(dirname($target));
        if (!File::copy($source, $target)) {
            throw new \RuntimeException('Gagal menyalin aset: '.$source);
        }
    }

    private function copyMapImage($map, string $destination): void
    {
        if (!$map->image) {
            return;
        }

        $relative = str_replace('\\', '/', trim((string) $map->image));
        $relative = ltrim($relative, '/');
        if ($relative === '' || preg_match('#(^|/)\.\.(/|$)#', $relative)) {
            return;
        }

        $source = public_path(str_replace('/', DIRECTORY_SEPARATOR, $relative));
        if (File::isFile($source)) {
            $this->copyFileToExport($source, $destination.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative));
        }
    }

    private function makeAssetUrlsPortable(string $html): string
    {
        $origins = array_unique(array_filter([
            config('app.url'),
            config('app.asset_url'),
            url('/'),
        ], fn ($value) => is_string($value) && preg_match('#^https?://#i', $value)));

        foreach ($origins as $origin) {
            $origin = rtrim($origin, '/');
            $html = str_replace($origin.'/', '/', $html);
        }

        return $html;
    }

    private function writePublicDataJson(string $destination, $map, Collection $rooms, Collection $elements, Collection $openings, Collection $doors, Collection $digitalDesigns, array $assetPlan): void
    {
        $usedPaths = collect($assetPlan['required'])->keyBy('path');
        $usedIds = collect();
        foreach ($elements as $element) {
            $id = data_get($element->metadata, 'design_asset_id');
            if ($id) $usedIds->push((int) $id);
        }
        foreach ($openings->concat($doors) as $item) {
            if ($item->design_asset_id) $usedIds->push((int) $item->design_asset_id);
        }

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'map' => [
                'id' => (int) $map->id,
                'name' => (string) $map->name,
                'year' => $map->year,
                'description' => $map->description,
                'canvas_width' => (int) ($map->digital_design_settings['canvas']['width'] ?? 1200),
                'canvas_height' => (int) ($map->digital_design_settings['canvas']['height'] ?? 700),
                'background_style' => $map->digital_background_style,
                'background_image' => $map->digital_background_image ? '/storage/'.ltrim(str_replace('\\', '/', $map->digital_background_image), '/') : null,
            ],
            'rooms' => $rooms->map(fn ($room) => [
                'id' => (int) $room->id,
                'name' => $room->name,
                'code' => $room->code,
                'floor' => $room->floor,
                'function' => $room->function,
                'capacity' => $room->capacity,
                'description' => $room->description,
                'facilities' => $room->facilities,
                'photo' => $room->photo_path ? '/storage/'.ltrim(str_replace('\\', '/', $room->photo_path), '/') : null,
                'label_visible' => (bool) $room->label_visible,
            ])->values(),
            'elements' => $elements->map(fn ($element) => [
                'id' => (int) $element->id,
                'room_id' => $element->room_id ? (int) $element->room_id : null,
                'floor' => $element->room?->floor ?? $element->floor,
                'type' => $element->type,
                'name' => $element->name,
                'x' => $element->x,
                'y' => $element->y,
                'width' => $element->width,
                'height' => $element->height,
                'points' => $element->points,
                'rotation' => $element->rotation,
                'fill' => $element->fill,
                'stroke' => $element->stroke,
                'stroke_width' => $element->stroke_width,
                'z_index' => $element->z_index,
                'metadata' => $this->publicMetadata($element->metadata),
            ])->values(),
            'doors' => $doors->map(fn ($door) => [
                'id' => (int) $door->id,
                'room_id' => $door->room_id ? (int) $door->room_id : null,
                'x1' => $door->x1, 'y1' => $door->y1,
                'x2' => $door->x2, 'y2' => $door->y2,
                'type' => $door->type,
                'side' => $door->side,
                'design' => $door->design,
                'design_asset_id' => $door->design_asset_id ? (int) $door->design_asset_id : null,
            ])->values(),
            'openings' => $openings->map(fn ($opening) => [
                'id' => (int) $opening->id,
                'room_id' => $opening->room_id ? (int) $opening->room_id : null,
                'wall_id' => $opening->wall_id ? (int) $opening->wall_id : null,
                'x1' => $opening->x1, 'y1' => $opening->y1,
                'x2' => $opening->x2, 'y2' => $opening->y2,
                'x' => $opening->x, 'y' => $opening->y,
                'width' => $opening->width, 'height' => $opening->height,
                'type' => $opening->type,
                'side' => $opening->side,
                'swing' => $opening->swing,
                'design' => $opening->design,
                'design_asset_id' => $opening->design_asset_id ? (int) $opening->design_asset_id : null,
            ])->values(),
            'designs' => $digitalDesigns->whereIn('id', $usedIds->unique())->map(fn ($design) => [
                'id' => (int) $design->id,
                'name' => $design->name,
                'category' => $design->category,
                'mime_type' => $design->mime_type,
                'url' => '/storage/'.ltrim(str_replace('\\', '/', $design->path), '/'),
                'settings' => $design->settings,
            ])->values(),
        ];

        File::put(
            $destination.DIRECTORY_SEPARATOR.'map-data.json',
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
        );
    }

    private function publicMetadata($metadata): array
    {
        $allowed = [
            'design', 'design_asset_id', 'design_rotation', 'design_scale',
            'design_offset_x', 'design_offset_y', 'design_opacity', 'design_fit',
            'show_label', 'label', 'description', 'semantic_type', 'geometry',
            'box_mode', 'coordinate_system',
        ];

        $output = [];
        foreach ($allowed as $key) {
            $value = data_get($metadata, $key);
            if ($value !== null) {
                $output[$key] = $value;
            }
        }

        return $output;
    }

    private function writeCloudflareHeaders(string $destination): void
    {
        $headers = <<<'HEADERS'
/*
  X-Content-Type-Options: nosniff
  Referrer-Policy: strict-origin-when-cross-origin
  Permissions-Policy: camera=(), microphone=(), geolocation=()

/map-data.json
  Cache-Control: no-cache
HEADERS;

        File::put($destination.DIRECTORY_SEPARATOR.'_headers', $headers."\n");
    }

    private function writeExportInfo(string $destination, $map, array $assetPlan): void
    {
        $info = [
            'map_id' => (int) $map->id,
            'map_name' => (string) $map->name,
            'exported_at' => now()->toIso8601String(),
            'required_assets' => count($assetPlan['required']),
        ];

        File::put(
            $destination.DIRECTORY_SEPARATOR.'export-info.json',
            json_encode($info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)
        );
    }
}
