<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Models\Category;
use Throwable;

/**
 * Manajemen kategori event oleh admin.
 */
final class AdminCategoryController extends AdminController
{
    public function index(Request $request): Response
    {
        return $this->adminPage('admin.categories', 'categories', [
            'title' => 'Manajemen Kategori',
            'categories' => Category::allWithCounts(),
        ]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request, null);

        if (isset($data['errors'])) {
            $this->setErrors($data['errors']);
            $this->setOld(['name' => (string) $request->input('name', ''), 'icon' => (string) $request->input('icon', ''), 'status' => (string) $request->input('status', 'active')]);
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/kategori', 302);
        }

        $slug = $this->uniqueSlug($data['name']);

        try {
            $category = Category::create([
                'name' => $data['name'],
                'slug' => $slug,
                'icon' => $data['icon'],
                'status' => $data['status'],
            ]);
        } catch (Throwable) {
            $this->toast('error', 'Kategori gagal ditambahkan. Periksa kembali data.');
            $this->setOld(['name' => $data['name'], 'icon' => $data['icon'], 'status' => $data['status']]);

            return redirect('/admin/kategori', 302);
        }

        $this->audit($request, 'category.create', 'category', (int) $category['id'], 'Menambah kategori "' . $data['name'] . '" (slug ' . $slug . ').');
        $this->toast('success', 'Kategori "' . $data['name'] . '" berhasil ditambahkan.');

        return redirect('/admin/kategori', 302);
    }

    public function update(Request $request, string $id): Response
    {
        $categoryId = $this->idFromParam($id);
        $category = $categoryId > 0 ? Category::find($categoryId) : null;

        if ($category === null) {
            $this->toast('error', 'Kategori tidak ditemukan.');

            return redirect('/admin/kategori', 302);
        }

        $data = $this->validated($request, $categoryId);

        if (isset($data['errors'])) {
            $this->toast('error', (string) $data['message']);

            return redirect('/admin/kategori', 302);
        }

        Category::update($categoryId, [
            'name' => $data['name'],
            'icon' => $data['icon'],
            'status' => $data['status'],
        ]);

        $this->audit(
            $request,
            'category.update',
            'category',
            $categoryId,
            'Memperbarui kategori #' . $categoryId . ' "' . (string) $category['name'] . '" menjadi "' . $data['name'] . '" (status ' . $data['status'] . ', ikon ' . $data['icon'] . ').',
        );
        $this->toast('success', 'Kategori berhasil diperbarui.');

        return redirect('/admin/kategori', 302);
    }

    public function destroy(Request $request, string $id): Response
    {
        $categoryId = $this->idFromParam($id);
        $category = $categoryId > 0 ? Category::find($categoryId) : null;

        if ($category === null) {
            $this->toast('error', 'Kategori tidak ditemukan.');

            return redirect('/admin/kategori', 302);
        }

        $used = Category::eventCount($categoryId);

        if ($used > 0) {
            $this->toast('error', 'Kategori tidak dapat dihapus karena masih dipakai oleh ' . $used . ' event. Nonaktifkan kategori ini sebagai gantinya.');

            return redirect('/admin/kategori', 302);
        }

        try {
            Category::delete($categoryId);
        } catch (Throwable) {
            $this->toast('error', 'Kategori gagal dihapus.');

            return redirect('/admin/kategori', 302);
        }

        $this->audit($request, 'category.delete', 'category', $categoryId, 'Menghapus kategori "' . (string) $category['name'] . '" (slug ' . (string) $category['slug'] . ').');
        $this->toast('success', 'Kategori berhasil dihapus.');

        return redirect('/admin/kategori', 302);
    }

    /**
     * @return array{name?: string, icon?: string, status?: string, errors?: array<string, string>, message?: string}
     */
    private function validated(Request $request, ?int $ignoreId): array
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $request->input('name', '')) ?? '');
        $icon = strtolower(trim((string) $request->input('icon', 'shapes')));
        $status = trim((string) $request->input('status', 'active'));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama kategori wajib diisi.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            $errors['name'] = 'Nama kategori harus 2 sampai 80 karakter.';
        } elseif (Category::nameExists($name, $ignoreId ?? 0)) {
            $errors['name'] = 'Nama kategori sudah digunakan.';
        }

        if ($icon === '') {
            $icon = 'shapes';
        }

        if (!preg_match('/^[a-z0-9-]{2,40}$/', $icon)) {
            $errors['icon'] = 'Nama ikon hanya boleh huruf kecil, angka, dan tanda hubung.';
        }

        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors['status'] = 'Status kategori tidak valid.';
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'message' => (string) reset($errors)];
        }

        return ['name' => $name, 'icon' => $icon, 'status' => $status];
    }

    private function uniqueSlug(string $name): string
    {
        $base = strtolower($name);
        $base = preg_replace('/[^a-z0-9]+/', '-', $base) ?? '';
        $base = trim($base, '-');
        $base = $base !== '' ? $base : 'kategori';
        $base = substr($base, 0, 80);
        $slug = $base;
        $suffix = 2;

        while (Category::slugExists($slug)) {
            $slug = substr($base, 0, 75) . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }
}
