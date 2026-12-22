<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Models\EventModerationLog;
use App\Models\ForbiddenWord;
use App\Services\ContentModerationService;
use Throwable;

/**
 * Pengelolaan moderasi konten otomatis oleh admin:
 * daftar kata/frasa terlarang dan riwayat event yang ditolak otomatis.
 */
final class AdminModerationController extends AdminController
{
    public function index(Request $request): Response
    {
        $wordSearch = trim((string) $request->query('kata', ''));
        $historySearch = trim((string) $request->query('q', ''));

        return $this->adminPage('admin.moderation', 'moderation', [
            'title' => 'Moderasi Konten',
            'words' => ForbiddenWord::listAll($wordSearch),
            'wordSearch' => $wordSearch,
            'history' => EventModerationLog::rejectedHistory($historySearch, 100),
            'historySearch' => $historySearch,
            'categories' => ForbiddenWord::CATEGORIES,
            'fieldLabels' => ContentModerationService::fieldLabels(),
            'stats' => [
                'words' => ForbiddenWord::countAll(),
                'rejected' => EventModerationLog::countRejected(),
            ],
        ]);
    }

    public function storeWord(Request $request): Response
    {
        $data = $this->validatedWord($request, 0);

        if (isset($data['errors'])) {
            $this->setErrors($data['errors']);
            $this->setOld([
                'phrase' => (string) $request->input('phrase', ''),
                'category' => (string) $request->input('category', 'umum'),
            ]);
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/moderasi', 302);
        }

        try {
            $id = ForbiddenWord::create([
                'phrase' => $data['phrase'],
                'normalized' => $data['normalized'],
                'category' => $data['category'],
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);
        } catch (Throwable) {
            $this->toast('error', 'Kata atau frasa terlarang gagal ditambahkan. Periksa kembali data.');

            return redirect('/admin/moderasi', 302);
        }

        $this->audit(
            $request,
            'moderation.word_create',
            'forbidden_word',
            $id,
            'Menambahkan kata/frasa terlarang "' . $data['phrase'] . '" (kategori ' . $data['category'] . ').',
        );
        $this->toast('success', 'Kata atau frasa terlarang berhasil ditambahkan.');

        return redirect('/admin/moderasi', 302);
    }

    public function updateWord(Request $request, string $id): Response
    {
        $wordId = $this->idFromParam($id);
        $word = $wordId > 0 ? ForbiddenWord::find($wordId) : null;

        if ($word === null) {
            $this->toast('error', 'Kata atau frasa terlarang tidak ditemukan.');

            return redirect('/admin/moderasi', 302);
        }

        $data = $this->validatedWord($request, $wordId);

        if (isset($data['errors'])) {
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/moderasi', 302);
        }

        ForbiddenWord::update($wordId, [
            'phrase' => $data['phrase'],
            'normalized' => $data['normalized'],
            'category' => $data['category'],
            'updated_by' => Auth::id(),
        ]);

        $this->audit(
            $request,
            'moderation.word_update',
            'forbidden_word',
            $wordId,
            'Mengubah kata/frasa terlarang #' . $wordId . ' dari "' . (string) $word['phrase']
                . '" menjadi "' . $data['phrase'] . '" (kategori ' . $data['category'] . ').',
        );
        $this->toast('success', 'Kata atau frasa terlarang berhasil diperbarui.');

        return redirect('/admin/moderasi', 302);
    }

    public function destroyWord(Request $request, string $id): Response
    {
        $wordId = $this->idFromParam($id);
        $word = $wordId > 0 ? ForbiddenWord::find($wordId) : null;

        if ($word === null) {
            $this->toast('error', 'Kata atau frasa terlarang tidak ditemukan.');

            return redirect('/admin/moderasi', 302);
        }

        ForbiddenWord::delete($wordId);

        $this->audit(
            $request,
            'moderation.word_delete',
            'forbidden_word',
            $wordId,
            'Menghapus kata/frasa terlarang "' . (string) $word['phrase'] . '" (kategori ' . (string) ($word['category'] ?? 'umum') . ').',
        );
        $this->toast('success', 'Kata atau frasa terlarang berhasil dihapus.');

        return redirect('/admin/moderasi', 302);
    }

    /**
     * @return array{phrase?: string, normalized?: string, category?: string, errors?: array<string, string>, message?: string}
     */
    private function validatedWord(Request $request, int $ignoreId): array
    {
        $phraseRaw = (string) $request->input('phrase', '');
        $phrase = trim(preg_replace('/\s+/u', ' ', $phraseRaw) ?? $phraseRaw);
        $category = trim((string) $request->input('category', 'umum'));
        $errors = [];

        if (!isset(ForbiddenWord::CATEGORIES[$category])) {
            $category = 'umum';
        }

        if ($phrase === '') {
            $errors['phrase'] = 'Kata atau frasa terlarang wajib diisi.';
        } elseif (mb_strlen($phrase) < 2 || mb_strlen($phrase) > 190) {
            $errors['phrase'] = 'Kata atau frasa terlarang harus 2 sampai 190 karakter.';
        } else {
            $normalized = ContentModerationService::normalizePhrase($phrase);

            if ($normalized === '' || mb_strlen(str_replace(' ', '', $normalized)) < 2) {
                $errors['phrase'] = 'Kata atau frasa terlarang minimal berisi 2 huruf atau angka.';
            } elseif (ForbiddenWord::normalizedExists($normalized, $ignoreId)) {
                $errors['phrase'] = 'Kata atau frasa tersebut sudah ada dalam daftar.';
            }
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'message' => (string) reset($errors)];
        }

        return [
            'phrase' => $phrase,
            'normalized' => ContentModerationService::normalizePhrase($phrase),
            'category' => $category,
        ];
    }
}
