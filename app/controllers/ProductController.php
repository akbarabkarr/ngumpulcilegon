<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Umkm;
use App\Models\UmkmCategory;
use App\Models\UmkmProduct;
use App\Services\ProductCatalogService;
use App\Services\ProductImageUploadService;
use Throwable;

/**
 * Product Catalog — etalase produk UMKM Kota Cilegon.
 *
 * Pengunjung dapat melihat katalog, detail, mencari, dan memfilter produk.
 * Pemilik UMKM (umkm_profiles.user_id = pengguna login) mengelola produk miliknya.
 */
final class ProductController extends UserController
{
    public function index(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $service = new ProductCatalogService();
        $catalog = $service->catalog([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'umkm' => $request->query('umkm', ''),
            'availability' => $request->query('availability', ''),
            'sort' => $request->query('sort', 'newest'),
        ]);

        return $this->page('user.produk', 'produk', [
            'title' => 'Katalog Produk UMKM Cilegon — ' . config('app.name'),
            'metaDescription' => 'Temukan produk dari UMKM lokal Kota Cilegon. Cari, filter kategori, dan hubungi pemilik UMKM secara langsung.',
            'catalog' => $catalog,
            'ownerUmkm' => Umkm::findByOwnerUserId((int) $user['id']),
        ]);
    }

    public function show(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $productId = ctype_digit($id) ? (int) $id : 0;
        $row = $productId > 0 ? UmkmProduct::findDetailed($productId) : null;

        $isOwnerViewer = $row !== null && (int) ($row['umkm_user_id'] ?? 0) === (int) $user['id'];

        if ($row === null
            || (!$isOwnerViewer && ((string) ($row['umkm_status'] ?? '') !== 'active'
                || (string) ($row['umkm_verification_status'] ?? '') !== 'approved'))) {
            abort(404, 'Produk tidak ditemukan.');
        }

        $product = (new ProductCatalogService())->present($row);

        return $this->page('user.produk-detail', 'produk', [
            'title' => $product['name'] . ' — ' . $product['umkm']['name'] . ' — ' . config('app.name'),
            'metaDescription' => mb_strimwidth($product['description'] !== '' ? $product['description'] : $product['name'], 0, 155, '…', 'UTF-8'),
            'product' => $product,
            'isOwner' => (int) $user['id'] === (int) $product['owner_user_id'],
        ]);
    }

    public function mine(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $umkm = Umkm::findByOwnerUserId((int) $user['id']);
        $products = [];

        if ($umkm !== null) {
            $rows = UmkmProduct::byUmkm((int) $umkm['id']);
            $service = new ProductCatalogService();
            $products = array_map(static fn (array $row): array => $service->present($row), $rows);
        }

        return $this->page('user.produk-saya', 'produk', [
            'title' => 'Produk UMKM Saya — ' . config('app.name'),
            'umkm' => $umkm,
            'products' => $products,
            'productCount' => count($products),
        ]);
    }

    public function create(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $umkm = Umkm::findByOwnerUserId((int) $user['id']);

        if ($umkm === null) {
            Session::flashSet('toast', [
                'type' => 'warning',
                'message' => 'Akun Anda belum terhubung ke profil UMKM. Hubungi admin untuk menautkan profil UMKM Anda.',
            ]);

            return redirect('/produk/saya', 302);
        }

        return $this->renderForm(null, $umkm);
    }

    public function store(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $umkm = Umkm::findByOwnerUserId((int) $user['id']);

        if ($umkm === null) {
            Session::flashSet('toast', [
                'type' => 'warning',
                'message' => 'Akun Anda belum terhubung ke profil UMKM.',
            ]);

            return redirect('/produk/saya', 302);
        }

        $data = $this->validated($request);
        $imageService = new ProductImageUploadService();
        $photoPath = null;

        if (!isset($data['errors'])) {
            $file = $this->uploadedFile($request, 'photo');

            if ($file !== null) {
                $upload = $imageService->store($file);

                if (!$upload['ok']) {
                    $data = ['errors' => ['photo' => (string) $upload['error']], 'message' => (string) $upload['error']];
                } elseif ($upload['path'] !== null) {
                    $photoPath = $upload['path'];
                }
            }
        }

        if (isset($data['errors'])) {
            if ($photoPath !== null) {
                $imageService->delete($photoPath);
            }

            $this->setErrors($data['errors']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', (string) $data['message']);

            return redirect('/produk/buat', 302);
        }

        try {
            UmkmProduct::create([
                'umkm_id' => (int) $umkm['id'],
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'photo' => $photoPath,
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'price' => $data['price'],
                'availability' => $data['availability'],
            ]);
        } catch (Throwable) {
            $imageService->delete($photoPath);
            $this->setErrors(['general' => 'Produk gagal disimpan. Coba lagi.']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', 'Produk gagal disimpan.');

            return redirect('/produk/buat', 302);
        }

        $this->toast('success', 'Produk "' . $data['name'] . '" berhasil ditambahkan.');

        return redirect('/produk/saya', 302);
    }

    public function edit(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $product = $this->ownedProduct($user, $id);

        if ($product === null) {
            abort(404, 'Produk tidak ditemukan.');
        }

        $umkm = Umkm::find((int) $product['umkm_id']);

        if ($umkm === null) {
            abort(404, 'Produk tidak ditemukan.');
        }

        return $this->renderForm($product, $umkm);
    }

    public function update(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $product = $this->ownedProduct($user, $id);

        if ($product === null) {
            abort(404, 'Produk tidak ditemukan.');
        }

        $productId = (int) $product['id'];
        $data = $this->validated($request);
        $imageService = new ProductImageUploadService();
        $oldPhoto = trim((string) ($product['photo'] ?? ''));
        $newPhoto = null;
        $removePhoto = false;

        if (!isset($data['errors'])) {
            $file = $this->uploadedFile($request, 'photo');

            if ($file !== null) {
                $upload = $imageService->store($file);

                if (!$upload['ok']) {
                    $data = ['errors' => ['photo' => (string) $upload['error']], 'message' => (string) $upload['error']];
                } elseif ($upload['path'] !== null) {
                    $newPhoto = $upload['path'];
                }
            } elseif ((string) $request->input('remove_photo', '') === '1') {
                $removePhoto = true;
            }
        }

        if (isset($data['errors'])) {
            if ($newPhoto !== null) {
                $imageService->delete($newPhoto);
            }

            $this->setErrors($data['errors']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', (string) $data['message']);

            return redirect('/produk/' . $productId . '/edit', 302);
        }

        $photoValue = $oldPhoto !== '' ? $oldPhoto : null;

        if ($newPhoto !== null) {
            $photoValue = $newPhoto;
        } elseif ($removePhoto) {
            $photoValue = null;
        }

        try {
            UmkmProduct::update($productId, [
                'category_id' => $data['category_id'],
                'name' => $data['name'],
                'photo' => $photoValue,
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'price' => $data['price'],
                'availability' => $data['availability'],
            ]);
        } catch (Throwable) {
            if ($newPhoto !== null) {
                $imageService->delete($newPhoto);
            }

            $this->setErrors(['general' => 'Perubahan produk gagal disimpan. Coba lagi.']);
            $this->setOld($this->oldInput($request));
            $this->toast('error', 'Perubahan produk gagal disimpan.');

            return redirect('/produk/' . $productId . '/edit', 302);
        }

        if ($oldPhoto !== '' && ($newPhoto !== null || $removePhoto)) {
            $imageService->delete($oldPhoto);
        }

        $this->toast('success', 'Produk "' . $data['name'] . '" berhasil diperbarui.');

        return redirect('/produk/saya', 302);
    }

    public function destroy(Request $request, string $id): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $product = $this->ownedProduct($user, $id);

        if ($product === null) {
            abort(404, 'Produk tidak ditemukan.');
        }

        $productId = (int) $product['id'];

        try {
            UmkmProduct::delete($productId);
        } catch (Throwable) {
            $this->toast('error', 'Produk gagal dihapus. Coba lagi.');

            return redirect('/produk/saya', 302);
        }

        (new ProductImageUploadService())->delete((string) ($product['photo'] ?? ''));
        $this->toast('success', 'Produk "' . (string) $product['name'] . '" berhasil dihapus.');

        return redirect('/produk/saya', 302);
    }

    /**
     * Pastikan produk ada dan dimiliki UMKM milik pengguna yang login.
     *
     * @param array<string, mixed> $user
     * @return array<string, mixed>|null
     */
    private function ownedProduct(array $user, string $id): ?array
    {
        $productId = ctype_digit($id) ? (int) $id : 0;
        $product = $productId > 0 ? UmkmProduct::findDetailed($productId) : null;

        if ($product === null) {
            return null;
        }

        if ((int) ($product['umkm_user_id'] ?? 0) !== (int) ($user['id'] ?? 0)) {
            abort(403, 'Anda tidak berhak mengelola produk UMKM ini.');
        }

        return $product;
    }

    /**
     * @param array<string, mixed>|null $product
     * @param array<string, mixed> $umkm
     */
    private function renderForm(?array $product, array $umkm): Response
    {
        $old = flash('_old', []);
        $errors = flash('errors', []);
        $old = is_array($old) ? $old : [];
        $errors = is_array($errors) ? $errors : [];
        $isEdit = $product !== null;

        $values = [
            'name' => (string) ($old['name'] ?? ($product['name'] ?? '')),
            'description' => (string) ($old['description'] ?? ($product['description'] ?? '')),
            'price' => (string) ($old['price'] ?? ($product !== null ? $this->priceInput((string) ($product['price'] ?? '0')) : '')),
            'category_id' => (string) ($old['category_id'] ?? ($product['category_id'] ?? '')),
            'availability' => (string) ($old['availability'] ?? ($product['availability'] ?? 'available')),
        ];

        return $this->page('user.produk-form', 'produk', [
            'title' => ($isEdit ? 'Edit Produk' : 'Tambah Produk') . ' — ' . config('app.name'),
            'product' => $product,
            'umkm' => $umkm,
            'values' => $values,
            'errors' => $errors,
            'categories' => UmkmCategory::active(),
            'includeProdukScript' => true,
        ]);
    }

    private function priceInput(string $price): string
    {
        return rtrim(rtrim(number_format((float) $price, 2, '.', ''), '0'), '.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function uploadedFile(Request $request, string $key): ?array
    {
        $files = $request->files();
        $file = $files[$key] ?? null;

        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }

    /**
     * @return array<string, string>
     */
    private function oldInput(Request $request): array
    {
        return [
            'name' => (string) $request->input('name', ''),
            'description' => (string) $request->input('description', ''),
            'price' => (string) $request->input('price', ''),
            'category_id' => (string) $request->input('category_id', ''),
            'availability' => (string) $request->input('availability', 'available'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $request->input('name', '')) ?? '');
        $description = trim((string) $request->input('description', ''));
        $priceRaw = trim((string) $request->input('price', ''));
        $categoryRaw = trim((string) $request->input('category_id', ''));
        $availability = trim((string) $request->input('availability', 'available'));
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Nama produk wajib diisi.';
        } elseif (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors['name'] = 'Nama produk harus 2 sampai 150 karakter.';
        }

        $priceRaw = preg_replace('/^Rp\.?\s*/i', '', $priceRaw) ?? $priceRaw;
        $priceRaw = str_replace(' ', '', $priceRaw);
        $priceNormalized = str_replace(',', '.', $priceRaw);
        $price = 0.0;

        if ($priceRaw === '') {
            $errors['price'] = 'Harga produk wajib diisi.';
        } elseif (preg_match('/^\d{1,13}(?:\.\d{1,2})?$/', $priceNormalized) !== 1) {
            $errors['price'] = 'Harga harus berupa angka yang valid (contoh: 25000).';
        } else {
            $price = (float) $priceNormalized;
        }

        if (mb_strlen($description) > 2000) {
            $errors['description'] = 'Deskripsi produk maksimal 2000 karakter.';
        }

        $categoryId = ctype_digit($categoryRaw) ? (int) $categoryRaw : 0;

        if ($categoryId < 1 || !UmkmCategory::isActiveId($categoryId)) {
            $errors['category_id'] = 'Pilih kategori produk yang tersedia.';
        }

        if (!in_array($availability, ['available', 'unavailable'], true)) {
            $errors['availability'] = 'Status ketersediaan tidak valid.';
        }

        if ($errors !== []) {
            return ['errors' => $errors, 'message' => (string) reset($errors)];
        }

        return [
            'name' => $name,
            'description' => $description,
            'price' => number_format($price, 2, '.', ''),
            'category_id' => $categoryId,
            'availability' => $availability,
        ];
    }

    private function toast(string $type, string $message): void
    {
        Session::flashSet('toast', ['type' => $type, 'message' => $message]);
    }

    /**
     * @param array<string, string> $errors
     */
    private function setErrors(array $errors): void
    {
        Session::flashSet('errors', $errors);
    }

    /**
     * @param array<string, string> $old
     */
    private function setOld(array $old): void
    {
        Session::flashSet('_old', $old);
    }
}
