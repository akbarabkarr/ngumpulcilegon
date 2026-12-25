<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\UmkmCategory;
use Throwable;

/**
 * Manajemen kategori UMKM oleh admin.
 */
final class AdminUmkmCategoryController extends AdminController
{
    public function index(Request $request): Response
    {
        return $this->adminPage('admin.umkm-categories', 'umkm_categories', [
            'title' => 'Kategori UMKM',
            'categories' => UmkmCategory::allWithCounts(),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request, null);

        if (isset($data['errors'])) {
            $this->setErrors($data['errors']);
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/umkm/kategori', 302);
        }

        $slug = $this->uniqueSlug($data['name']);

        try {
            $id = UmkmCategory::create([
                'name' => $data['name'],
                'slug' => $slug,
                'icon' => $data['icon'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'sort_order' => $data['sort_order'],
                'status' => $data['status'],
            ]);
        } catch (Throwable) {
            $this->toast('error', 'Kategori UMKM gagal ditambahkan. Periksa kembali data.');

            return redirect('/admin/umkm/kategori', 302);
        }

        $this->audit($request, 'umkm_category.create', 'umkm_category', $id, 'Menambah kategori UMKM "' . $data['name'] . '".');
        $this->toast('success', 'Kategori UMKM "' . $data['name'] . '" berhasil ditambahkan.');

        return redirect('/admin/umkm/kategori', 302);
    }

    public function update(Request $request, string $id): Response
    {
        $categoryId = $this->idFromParam($id);
        $category = $categoryId > 0 ? UmkmCategory::find($categoryId) : null;

        if ($category === null) {
            $this->toast('error', 'Kategori UMKM tidak ditemukan.');

            return redirect('/admin/umkm/kategori', 302);
        }

        $data = $this->validated($request, $categoryId);

        if (isset($data['errors'])) {
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/umkm/kategori', 302);
        }

        UmkmCategory::update($categoryId, [
            'name' => $data['name'],
            'icon' => $data['icon'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'sort_order' => $data['sort_order'],
            'status' => $data['status'],
        ]);

        $this->audit($request, 'umkm_category.update', 'umkm_category', $categoryId, 'Memperbarui kategori UMKM "' . (string) $category['name'] . '" menjadi "' . $data['name'] . '".');
        $this->toast('success', 'Kategori UMKM berhasil diperbarui.');

        return redirect('/admin/umkm/kategori', 302);
    }

    public function destroy(Request $request, string $id): Response
    {
        $categoryId = $this->idFromParam($id);
        $category = $categoryId > 0 ? UmkmCategory::find($categoryId) : null;

        if ($category === null) {
            $this->toast('error', 'Kategori UMKM tidak ditemukan.');

            return redirect('/admin/umkm/kategori', 302);
        }

        $used = UmkmCategory::umkmCount($categoryId);

        if ($used > 0) {
            $this->toast('error', 'Kategori tidak dapat dihapus karena masih dipakai oleh ' . $used . ' UMKM. Nonaktifkan kategori ini sebagai gantinya.');

            return redirect('/admin/umkm/kategori', 302);
        }

        try {
            UmkmCategory::delete($categoryId);
        } catch (Throwable) {
            $this->toast('error', 'Kategori UMKM gagal dihapus.');

            return redirect('/admin/umkm/kategori', 302);
        }

        $this->audit($request, 'umkm_category.delete', 'umkm_category', $categoryId, 'Menghapus kategori UMKM "' . (string) $category['name'] . '".');
        $this->toast('success', 'Kategori UMKM berhasil dihapus.');

        return redirect('/admin/umkm/kategori', 302);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $ignoreId): array
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $request->input('name', '')) ?? '');
        $icon = strtolower(trim((string) $request->input('icon', 'store')));
        $description = trim((string) $request->input('description', ''));
        $sortRaw = trim((string) $request->input('sort_order', '0'));
        $status = trim((string) $request->input('status', 'active'));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama kategori wajib diisi.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama kategori harus 2 sampai 100 karakter.';
        } elseif (UmkmCategory::nameExists($name, $ignoreId ?? 0)) {
            $errors['name'] = 'Nama kategori sudah digunakan.';
        }

        if ($icon === '') {
            $icon = 'store';
        }

        if (!preg_match('/^[a-z0-9-]{2,40}$/', $icon)) {
            $errors['icon'] = 'Nama ikon hanya boleh huruf kecil, angka, dan tanda hubung.';
        }

        if (mb_strlen($description) > 255) {
            $errors['description'] = 'Deskripsi maksimal 255 karakter.';
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors['status'] = 'Status kategori tidak valid.';
        }

        $sortOrder = ctype_digit($sortRaw) ? (int) $sortRaw : (str_starts_with($sortRaw, '-') ? 0 : (int) $sortRaw);
        $sortOrder = max(0, min(999, $sortOrder));

        if ($errors !== []) {
            return ['errors' => $errors, 'message' => (string) reset($errors)];
        }

        return [
            'name' => $name,
            'icon' => $icon,
            'description' => $description,
            'sort_order' => $sortOrder,
            'status' => $status,
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = strtolower($name);
        $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
        $base = trim($base, '-');
        $base = $base !== '' ? $base : 'kategori-umkm';
        $base = substr($base, 0, 85);
        $slug = $base;
        $suffix = 2;

        while (UmkmCategory::slugExists($slug)) {
            $slug = substr($base, 0, 80) . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }
}
