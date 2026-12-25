<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\Community;
use App\Models\District;
use App\Models\Event;
use App\Models\EventContact;
use App\Models\EventModerationLog;
use App\Models\Registration;
use App\Models\SavedEvent;
use App\Models\Village;
use App\Services\CilegonGeoService;
use App\Services\EventContactService;
use App\Services\EventLocationService;
use App\Services\EventManagementService;
use App\Services\EventPassService;
use App\Services\EventService;
use Throwable;

/**
 * Pengelolaan event: formulir, CRUD, pembatalan, detail, dan validasi lokasi.
 */
final class EventController extends UserController
{
    public function create(Request $request): Response
    {
        return $this->renderForm(null, $request);
    }

    public function store(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $input = $this->formInput($request);
        $submit = $this->isSubmit($request);
        $communityId = null;
        $communitySlug = '';
        $rawCommunityId = trim((string) $request->input('community_id', ''));

        if ($rawCommunityId !== '') {
            $candidate = ctype_digit($rawCommunityId) ? Community::find((int) $rawCommunityId) : null;

            if ($candidate === null || !Community::isManager((int) $candidate['id'], (int) $user['id'])) {
                abort(403, 'Anda bukan pengelola komunitas ini.');
            }

            if ((string) $candidate['status'] !== 'active') {
                Session::flashSet('toast', ['type' => 'error', 'message' => 'Komunitas sedang tidak aktif.']);

                return redirect('/komunitas', 302);
            }

            $communityId = (int) $candidate['id'];
            $communitySlug = (string) $candidate['slug'];
        }

        $service = new EventManagementService();
        $result = $service->create((int) $user['id'], $input, $this->posterFile($request), $submit, $communityId);

        if (!$result['ok']) {
            Session::flashSet('errors', $result['errors']);
            Session::flashSet('_old', $input);

            if (!empty($result['slug']) && !empty($result['id'])) {
                Session::flashSet('toast', [
                    'type' => 'error',
                    'message' => (string) ($result['errors']['moderation'] ?? 'Event ditolak karena mengandung konten yang tidak sesuai kebijakan.'),
                ]);

                return redirect('/event/' . rawurlencode((string) $result['slug']) . '/edit', 302);
            }

            return redirect('/event/buat' . ($communitySlug !== '' ? '?komunitas=' . rawurlencode($communitySlug) : ''), 302);
        }

        Session::flashSet('toast', [
            'type' => 'success',
            'message' => $result['status'] === 'approved'
                ? 'Event lolos moderasi konten dan berhasil diterbitkan.'
                : 'Draf event berhasil disimpan.',
        ]);

        return redirect('/event/' . rawurlencode((string) $result['slug']), 302);
    }

    public function mine(Request $request): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        EventManagementService::syncLifecycle();

        $statusFilter = trim((string) $request->query('status', ''));

        if (!in_array($statusFilter, EventManagementService::EVENT_STATUSES, true)) {
            $statusFilter = '';
        }

        $allEvents = Event::listByOwner((int) $user['id']);
        $statusCounts = ['total' => count($allEvents)];

        foreach (EventManagementService::EVENT_STATUSES as $statusKey) {
            $statusCounts[$statusKey] = 0;
        }

        foreach ($allEvents as $eventItem) {
            $itemStatus = (string) ($eventItem['event_status'] ?? 'draft');

            if (isset($statusCounts[$itemStatus])) {
                $statusCounts[$itemStatus]++;
            }
        }

        $events = $statusFilter === ''
            ? $allEvents
            : array_values(array_filter(
                $allEvents,
                static fn (array $eventItem): bool => (string) ($eventItem['event_status'] ?? 'draft') === $statusFilter,
            ));

        return $this->page('user.event-saya', 'saya', [
            'title' => 'Event Saya — ' . config('app.name'),
            'events' => $events,
            'statusCounts' => $statusCounts,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function edit(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $event = Event::findRawBySlug($slug);

        if ($event === null) {
            abort(404);
        }

        if ((int) $event['user_id'] !== (int) $user['id']) {
            abort(403);
        }

        if (in_array((string) $event['event_status'], ['cancelled', 'completed'], true)) {
            Session::flashSet('toast', [
                'type' => 'warning',
                'message' => 'Event yang sudah dibatalkan atau selesai tidak dapat diubah.',
            ]);

            return redirect('/event/' . rawurlencode($slug), 302);
        }

        return $this->renderForm($event);
    }

    public function update(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $event = Event::findRawBySlug($slug);

        if ($event === null) {
            abort(404);
        }

        if ((int) $event['user_id'] !== (int) $user['id']) {
            abort(403);
        }

        $input = $this->formInput($request);
        $submit = $this->isSubmit($request);
        $removePoster = (string) $request->input('remove_poster', '') === '1';
        $service = new EventManagementService();
        $result = $service->update($event, $input, $this->posterFile($request), $removePoster, $submit);

        if (!$result['ok']) {
            Session::flashSet('errors', $result['errors']);
            Session::flashSet('_old', $input);
            Session::flashSet('_old_remove_poster', $removePoster);

            return redirect('/event/' . rawurlencode($slug) . '/edit', 302);
        }

        Session::flashSet('toast', [
            'type' => 'success',
            'message' => $result['status'] === 'approved'
                ? 'Perubahan event lolos moderasi konten dan telah diterbitkan.'
                : 'Draf event berhasil disimpan.',
        ]);

        return redirect('/event/' . rawurlencode((string) $result['slug']), 302);
    }

    public function cancel(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $event = Event::findRawBySlug($slug);

        if ($event === null) {
            abort(404);
        }

        if ((int) $event['user_id'] !== (int) $user['id']) {
            abort(403);
        }

        $service = new EventManagementService();
        $result = $service->cancel($event);

        Session::flashSet('toast', [
            'type' => $result['ok'] ? 'success' : 'warning',
            'message' => $result['message'],
        ]);

        return redirect('/event/' . rawurlencode($slug), 302);
    }

    public function destroy(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $event = Event::findRawBySlug($slug);

        if ($event === null) {
            abort(404);
        }

        if ((int) $event['user_id'] !== (int) $user['id']) {
            abort(403);
        }

        $service = new EventManagementService();
        $result = $service->delete($event);

        Session::flashSet('toast', [
            'type' => $result['ok'] ? 'success' : 'warning',
            'message' => $result['message'],
        ]);

        return redirect($result['ok'] ? '/event/saya' : '/event/' . rawurlencode($slug), 302);
    }

    public function show(Request $request, string $slug): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        EventManagementService::syncLifecycle();

        $event = Event::findBySlugDetailed($slug);

        if ($event === null) {
            abort(404);
        }

        $isOwner = (int) $event['user_id'] === (int) $user['id'];
        $isAdmin = Auth::userIsAdmin($user);
        $status = (string) $event['event_status'];

        if ($status !== 'approved' && !$isOwner && !$isAdmin) {
            abort(404);
        }

        $presenter = new EventService();
        $isSaved = SavedEvent::isSaved((int) $user['id'], (int) $event['id']);
        $presented = $presenter->present($event, $isSaved);
        $myRegistration = Registration::findForUserEvent((int) $event['id'], (int) $user['id']);
        $moderationLog = $status === 'rejected'
            ? EventModerationLog::latestForEvent((int) $event['id'], 'rejected')
            : null;
        $eventContacts = EventContact::forEvent((int) $event['id']);

        return $this->page('user.event-detail', 'jelajahi', [
            'title' => (string) $event['title'] . ' — ' . config('app.name'),
            'metaDescription' => mb_strimwidth(trim((string) ($event['description'] ?? '')), 0, 160, '…', 'UTF-8'),
            'event' => $event,
            'eventContacts' => $eventContacts,
            'presented' => $presented,
            'myRegistration' => $myRegistration,
            'moderationLog' => $moderationLog,
            'isOwner' => $isOwner,
            'isAdmin' => $isAdmin,
            'isSaved' => $isSaved,
            'canSave' => $status === 'approved',
            'canEdit' => $isOwner && !in_array($status, ['cancelled', 'completed'], true),
            'canCancel' => $isOwner && in_array($status, ['pending', 'approved'], true),
            'canDelete' => $isOwner && in_array($status, ['draft', 'rejected', 'cancelled', 'completed'], true),
            'useLeaflet' => true,
            'includeEventFormScript' => true,
        ]);
    }

    /**
     * GET /api/events — data marker dan pencarian event (JSON).
     */
    public function discover(Request $request): Response
    {
        EventManagementService::syncLifecycle();

        $service = new EventService();
        $user = Auth::user();

        return Response::json($service->mapData([
            'q' => $request->query('q', ''),
            'category' => $request->query('category', ''),
            'district' => $request->query('district', ''),
            'village' => $request->query('village', ''),
        ], $user !== null ? (int) $user['id'] : null))->withHeader('Cache-Control', 'no-store');
    }

    /**
     * POST /api/event/validasi-lokasi - validasi lokasi event di server.
     *
     * Titik harus berada di dalam GeoJSON Kota Cilegon dan kecamatan serta
     * kelurahannya harus sesuai dengan district_id dan village_id yang dipilih.
     */
    public function validateLocation(Request $request): Response
    {
        $service = new EventLocationService();
        $result = $service->validate(
            $request->input('latitude'),
            $request->input('longitude'),
            $request->input('district_id'),
            $request->input('village_id'),
        );

        return Response::json($result, $result['valid'] ? 200 : 422)
            ->withHeader('Cache-Control', 'no-store');
    }

    /**
     * POST /api/event/deteksi-kecamatan - deteksi kecamatan dan kelurahan dari koordinat peta.
     */
    public function detectDistrict(Request $request): Response
    {
        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');

        if (!is_numeric($latitude) || !is_numeric($longitude)) {
            return Response::json([
                'valid' => false,
                'errors' => ['location' => 'Koordinat lokasi tidak valid.'],
            ], 422)->withHeader('Cache-Control', 'no-store');
        }

        try {
            $geo = new CilegonGeoService();
            $detected = $geo->villageForPoint((float) $latitude, (float) $longitude);
            $insideDistrict = $detected === null
                ? $geo->districtForPoint((float) $latitude, (float) $longitude) !== null
                : false;
        } catch (Throwable $exception) {
            Logger::error('Deteksi wilayah gagal.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return Response::json([
                'valid' => false,
                'errors' => ['location' => 'Batas wilayah Kota Cilegon tidak dapat dibaca.'],
            ], 500)->withHeader('Cache-Control', 'no-store');
        }

        if ($detected === null) {
            return Response::json([
                'valid' => false,
                'errors' => [
                    'location' => $insideDistrict
                        ? 'Lokasi event tidak berada di dalam batas kelurahan yang tersedia.'
                        : 'Lokasi event harus berada di dalam wilayah Kota Cilegon.',
                ],
            ], 422)->withHeader('Cache-Control', 'no-store');
        }

        $district = District::findBy('slug', $detected['district_slug']);
        $village = Village::findBy('slug', $detected['slug']);

        if ($district === null || $village === null || (int) $village['district_id'] !== (int) $district['id']) {
            return Response::json([
                'valid' => false,
                'errors' => ['location' => 'Wilayah hasil deteksi belum tersedia di database.'],
            ], 422)->withHeader('Cache-Control', 'no-store');
        }

        return Response::json([
            'valid' => true,
            'district' => [
                'id' => (int) $district['id'],
                'name' => (string) $district['name'],
                'slug' => (string) $district['slug'],
            ],
            'village' => [
                'id' => (int) $village['id'],
                'name' => (string) $village['name'],
                'slug' => (string) $village['slug'],
                'district_id' => (int) $village['district_id'],
            ],
        ])->withHeader('Cache-Control', 'no-store');
    }

    /**
     * @param array<string, mixed>|null $event
     */
    private function renderForm(?array $event, ?Request $request = null): Response
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect('/', 302);
        }

        $eventService = new EventService();
        $options = $eventService->options();
        $errors = flash('errors', []);
        $errors = is_array($errors) ? $errors : [];
        $isEdit = $event !== null;
        $communityContext = null;

        if (!$isEdit && $request !== null) {
            $communitySlug = trim((string) $request->query('komunitas', ''));

            if ($communitySlug !== '') {
                $community = Community::findBySlugDetailed($communitySlug);

                if ($community === null || (string) $community['status'] !== 'active') {
                    abort(404, 'Komunitas tidak ditemukan.');
                }

                if (!Community::isManager((int) $community['id'], (int) $user['id'])) {
                    abort(403, 'Hanya pengelola komunitas yang dapat membuat event komunitas.');
                }

                $communityContext = [
                    'id' => (int) $community['id'],
                    'name' => (string) $community['name'],
                    'slug' => (string) $community['slug'],
                ];
            }
        }

        if ($isEdit) {
            $price = (float) ($event['price'] ?? 0);
            $values = [
                'title' => (string) ($event['title'] ?? ''),
                'category_id' => (string) ($event['category_id'] ?? ''),
                'description' => (string) ($event['description'] ?? ''),
                'location_name' => (string) ($event['location_name'] ?? ''),
                'address' => (string) ($event['address'] ?? ''),
                'district_id' => (string) ($event['district_id'] ?? ''),
                'village_id' => (string) ($event['village_id'] ?? ''),
                'latitude' => (string) ($event['latitude'] ?? ''),
                'longitude' => (string) ($event['longitude'] ?? ''),
                'start_at' => EventManagementService::toLocalInput($event['start_at'] ?? null),
                'end_at' => EventManagementService::toLocalInput($event['end_at'] ?? null),
                'registration_deadline' => EventManagementService::toLocalInput($event['registration_deadline'] ?? null),
                'price_type' => (string) ($event['price_type'] ?? 'free'),
                'price' => $price > 0 ? rtrim(rtrim(number_format($price, 2, '.', ''), '0'), '.') : '',
                'quota' => isset($event['quota']) && $event['quota'] !== null ? (string) $event['quota'] : '',
                'checkin_method' => EventPassService::normalizeMethod($event['checkin_method'] ?? EventPassService::METHOD_QR),
                'contact' => (string) ($event['contact'] ?? ''),
                'participant_terms' => (string) ($event['participant_terms'] ?? ''),
                'additional_info' => (string) ($event['additional_info'] ?? ''),
            ];
        } else {
            $values = [
                'title' => '',
                'category_id' => '',
                'description' => '',
                'location_name' => '',
                'address' => '',
                'district_id' => isset($user['district_id']) && $user['district_id'] !== null ? (string) $user['district_id'] : '',
                'village_id' => '',
                'latitude' => '',
                'longitude' => '',
                'start_at' => '',
                'end_at' => '',
                'registration_deadline' => '',
                'price_type' => 'free',
                'price' => '',
                'quota' => '',
                'checkin_method' => EventPassService::METHOD_QR,
                'contact' => (string) ($user['email'] ?? ''),
                'participant_terms' => '',
                'additional_info' => '',
            ];
        }

        $old = flash('_old', null);
        $contactRows = [];

        if (is_array($old)) {
            foreach ($old as $key => $value) {
                if (is_scalar($value)) {
                    $values[(string) $key] = (string) $value;
                }
            }

            if (isset($old['contacts']) && is_array($old['contacts'])) {
                foreach ($old['contacts'] as $oldContact) {
                    if (!is_array($oldContact)) {
                        continue;
                    }

                    $contactRows[] = [
                        'type' => isset($oldContact['type']) && is_scalar($oldContact['type']) ? (string) $oldContact['type'] : '',
                        'value' => isset($oldContact['value']) && is_scalar($oldContact['value']) ? (string) $oldContact['value'] : '',
                    ];
                }
            }
        } elseif ($isEdit) {
            foreach (EventContact::forEvent((int) ($event['id'] ?? 0)) as $storedContact) {
                $contactRows[] = [
                    'type' => (string) ($storedContact['contact_type'] ?? ''),
                    'value' => (string) ($storedContact['contact_value'] ?? ''),
                ];
            }
        }

        $oldRemovePoster = (bool) flash('_old_remove_poster', false);

        $geo = new CilegonGeoService();

        $mapConfig = [
            'geojsonUrl' => url('geojson/cilegon-kecamatan.geojson'),
            'villageGeojsonUrl' => url('geojson/cilegon-kelurahan.geojson'),
            'bounds' => $geo->leafletBounds(),
            'detectDistrictUrl' => url('/api/event/deteksi-kecamatan'),
            'validateLocationUrl' => url('/api/event/validasi-lokasi'),
            'csrfToken' => csrf_token(),
            'initial' => [
                'latitude' => $values['latitude'],
                'longitude' => $values['longitude'],
                'districtId' => $values['district_id'],
                'villageId' => $values['village_id'],
            ],
        ];

        $moderationLog = $isEdit ? EventModerationLog::latestForEvent((int) ($event['id'] ?? 0), 'rejected') : null;

        return $this->page('user.event-form', 'buat', [
            'title' => ($isEdit ? 'Edit Event' : 'Buat Event') . ' — ' . config('app.name'),
            'event' => $event,
            'isEdit' => $isEdit,
            'values' => $values,
            'contacts' => $contactRows,
            'contactTypes' => EventContactService::types(),
            'errors' => $errors,
            'moderationLog' => $moderationLog,
            'oldRemovePoster' => $oldRemovePoster,
            'categories' => $options['categories'],
            'districts' => $options['districts'],
            'villages' => $options['villages'],
            'mapConfig' => $mapConfig,
            'eventStatusMeta' => EventManagementService::eventStatusMeta(),
            'checkinMethodMeta' => EventPassService::methodMeta(),
            'communityContext' => $communityContext,
            'useLeaflet' => true,
            'includeEventFormScript' => true,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function formInput(Request $request): array
    {
        $fields = [
            'title',
            'category_id',
            'description',
            'location_name',
            'address',
            'district_id',
            'village_id',
            'latitude',
            'longitude',
            'start_date',
            'start_time',
            'end_date',
            'end_time',
            'deadline_date',
            'deadline_time',
            'price_type',
            'price',
            'quota',
            'checkin_method',
            'participant_terms',
            'additional_info',
        ];

        $input = [];

        foreach ($fields as $field) {
            $value = $request->input($field, '');
            $input[$field] = is_scalar($value) ? trim((string) $value) : '';
        }

        $rawContacts = $request->input('contacts', []);
        $contacts = [];

        if (is_array($rawContacts)) {
            foreach ($rawContacts as $row) {
                if (!is_array($row)) {
                    continue;
                }

                $type = isset($row['type']) && is_scalar($row['type']) ? trim((string) $row['type']) : '';
                $value = isset($row['value']) && is_scalar($row['value']) ? trim((string) $row['value']) : '';
                $contacts[] = ['type' => $type, 'value' => $value];
            }
        }

        $input['contacts'] = $contacts;

        // Gabungkan tanggal + waktu 24 jam WIB menjadi format server.
        foreach ([
            'start' => 'start_at',
            'end' => 'end_at',
            'deadline' => 'registration_deadline',
        ] as $prefix => $target) {
            $combined = $this->combineDateTime(
                (string) ($input[$prefix . '_date'] ?? ''),
                (string) ($input[$prefix . '_time'] ?? ''),
            );
            $legacy = $request->input($target, '');
            $input[$target] = $combined !== '' ? $combined : (is_scalar($legacy) ? trim((string) $legacy) : '');
        }

        return $input;
    }

    /**
     * Gabungkan tanggal (YYYY-MM-DD) dan waktu 24 jam (HH:MM) WIB.
     * Validasi format tanggal/jam dilakukan di EventManagementService.
     */
    private function combineDateTime(string $date, string $time): string
    {
        $date = trim($date);
        $time = trim($time);

        if ($date === '' || $time === '') {
            return '';
        }

        return $date . ' ' . $time;
    }

    private function isSubmit(Request $request): bool
    {
        return (string) $request->input('action', 'submit') !== 'draft';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function posterFile(Request $request): ?array
    {
        $files = $request->files();
        $file = $files['poster'] ?? null;

        if (!is_array($file)) {
            return null;
        }

        if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $file;
    }
}
