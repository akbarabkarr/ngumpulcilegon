<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\SavedUmkm;
use App\Models\Umkm;
use App\Services\CilegonGeoService;
use App\Services\ProductCatalogService;
use App\Services\UmkmService;

/**
 * UMKM Discovery — direktori usaha lokal Kota Cilegon.
 */
final class UmkmController extends UserController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $service = new UmkmService();
        $directory = $service->directory([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
            'verification' => $request->query('verification', ''),
            'sort' => $request->query('sort', 'newest'),
        ], (int) $user['id']);
        $view = (string) $request->query('view', 'daftar') === 'peta' ? 'peta' : 'daftar';
        $geo = new CilegonGeoService();
        $filters = $directory['filters'];

        $mapConfig = [
            'umkmUrl' => url('/api/umkm'),
            'geojsonUrl' => url('geojson/cilegon-kecamatan.geojson'),
            'bounds' => $geo->leafletBounds(),
            'filters' => $filters,
            'view' => $view,
        ];

        return $this->page('user.umkm', 'umkm', [
            'title' => 'UMKM Cilegon — Temukan UMKM Lokal Cilegon — ' . config('app.name'),
            'metaDescription' => 'Jelajahi berbagai usaha lokal, temukan produk menarik, dan dukung pertumbuhan ekonomi masyarakat Cilegon.',
            'directory' => $directory,
            'view' => $view,
            'filters' => $filters,
            'useLeaflet' => true,
            'includeUmkmScript' => true,
            'includeUmkmMapScript' => true,
            'mapConfig' => $mapConfig,
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $umkm = (new UmkmService())->detailBySlug($slug, (int) $user['id']);

        if ($umkm === null) {
            abort(404, 'UMKM tidak ditemukan.');
        }

        $products = (new ProductCatalogService())->forUmkm((int) $umkm['id']);
        $rawUmkm = Umkm::find((int) $umkm['id']);
        $isOwner = $rawUmkm !== null && (int) ($rawUmkm['user_id'] ?? 0) === (int) $user['id'];

        return $this->page('user.umkm-detail', 'umkm', [
            'title' => (string) $umkm['name'] . ' — UMKM Cilegon — ' . config('app.name'),
            'metaDescription' => mb_strimwidth((string) $umkm['description'], 0, 155, '…', 'UTF-8'),
            'umkm' => $umkm,
            'products' => $products,
            'productCount' => count($products),
            'isOwner' => $isOwner,
            'useLeaflet' => true,
            'includeUmkmScript' => true,
            'includeUmkmMapScript' => true,
        ]);
    }

    /**
     * GET /api/umkm — data marker UMKM untuk peta (JSON).
     */
    public function discover(Request $request): Response
    {
        $user = Auth::user();
        $viewerId = $user !== null ? (int) $user['id'] : 0;

        return Response::json((new UmkmService())->mapData([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
            'verification' => $request->query('verification', ''),
        ], $viewerId))->withHeader('Cache-Control', 'no-store');
    }

    /**
     * POST /umkm/{slug}/simpan — simpan atau batalkan simpan UMKM.
     */
    public function toggleSave(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return Response::json([
                'ok' => false,
                'error' => ['message' => 'Silakan masuk terlebih dahulu untuk menyimpan UMKM.'],
            ], 401);
        }

        $row = Umkm::findActiveBySlug($slug);

        if ($row === null) {
            return Response::json([
                'ok' => false,
                'error' => ['message' => 'UMKM tidak ditemukan.'],
            ], 404);
        }

        $saved = SavedUmkm::toggle((int) $user['id'], (int) $row['id']);

        return Response::json([
            'ok' => true,
            'saved' => $saved,
            'message' => $saved ? 'UMKM disimpan.' : 'UMKM dihapus dari simpanan.',
        ])->withHeader('Cache-Control', 'no-store');
    }
}
