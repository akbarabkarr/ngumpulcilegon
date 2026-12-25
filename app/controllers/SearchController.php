<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\SearchHistory;
use App\Services\GlobalSearchService;

/**
 * Global Search: halaman hasil, autocomplete, dan riwayat pencarian pengguna.
 */
final class SearchController extends UserController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $service = (new GlobalSearchService())->withViewer((int) $user['id']);
        $result = $service->search([
            'q' => $request->query('q', ''),
            'type' => $request->query('type', 'semua'),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
            'date' => $request->query('date', ''),
        ]);

        $userId = (int) $user['id'];

        if ($result['q'] !== '') {
            SearchHistory::add($userId, $result['q']);
        }

        return $this->page('user.cari', 'cari', [
            'title' => ($result['q'] !== '' ? 'Hasil "cari ' . $result['q'] . '"' : 'Cari di Cilegon') . ' - ' . config('app.name'),
            'metaDescription' => 'Cari event, komunitas, tempat, UMKM, dan pengguna di Kota Cilegon dalam satu kolom pencarian.',
            'search' => $result,
            'history' => SearchHistory::recent($userId, 8),
            'includeSearchScript' => true,
        ]);
    }

    /**
     * GET /api/search/suggest?q= — rekomendasi autocomplete terkelompok.
     */
    public function suggest(Request $request): Response
    {
        $q = (string) $request->query('q', '');
        $viewer = Auth::user();
        $service = (new GlobalSearchService())->withViewer($viewer !== null ? (int) $viewer['id'] : 0);
        $payload = $service->suggest($q);

        return Response::json($payload)->withHeader('Cache-Control', 'no-store');
    }

    /**
     * GET /api/search/history — riwayat pencarian pengguna saat ini.
     */
    public function history(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return Response::json(['error' => ['message' => 'Silakan masuk terlebih dahulu.']], 401);
        }

        return Response::json([
            'items' => $this->historyItems((int) $user['id']),
        ])->withHeader('Cache-Control', 'no-store');
    }

    /**
     * POST /cari/riwayat/hapus — hapus satu kata kunci riwayat.
     */
    public function destroyHistory(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            if ($request->wantsJson()) {
                return Response::json(['error' => ['message' => 'Silakan masuk terlebih dahulu.']], 401);
            }

            return redirect('/', 302);
        }

        $userId = (int) $user['id'];
        $keyword = SearchHistory::normalize((string) $request->input('keyword', ''));
        SearchHistory::remove($userId, $keyword);

        if ($request->wantsJson()) {
            return Response::json([
                'ok' => true,
                'message' => 'Riwayat pencarian dihapus.',
                'items' => $this->historyItems($userId),
            ]);
        }

        return redirect('/cari', 302);
    }

    /**
     * POST /cari/riwayat/hapus-semua — hapus seluruh riwayat pengguna.
     */
    public function clearHistory(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            if ($request->wantsJson()) {
                return Response::json(['error' => ['message' => 'Silakan masuk terlebih dahulu.']], 401);
            }

            return redirect('/', 302);
        }

        $userId = (int) $user['id'];
        SearchHistory::clear($userId);

        if ($request->wantsJson()) {
            return Response::json([
                'ok' => true,
                'message' => 'Semua riwayat pencarian dihapus.',
                'items' => [],
            ]);
        }

        return redirect('/cari', 302);
    }

    /**
     * @return array<int, array{keyword: string, label: string}>
     */
    private function historyItems(int $userId): array
    {
        return array_map(
            static fn (array $row): array => [
                'keyword' => (string) ($row['keyword'] ?? ''),
                'label' => tanggal_indonesia((string) ($row['updated_at'] ?? ''), true),
            ],
            SearchHistory::recent($userId, 8),
        );
    }
}
