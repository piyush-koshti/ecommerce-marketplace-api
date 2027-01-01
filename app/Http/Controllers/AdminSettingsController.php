<?php

namespace App\Http\Controllers;

use App\Services\OperationalChecks;
use App\Services\StorefrontContent;
use App\Support\AdminPagination;
use App\Support\MarketplaceLabels;
use App\Support\ProductMeasurements;
use App\Support\ReturnReasons;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public const DIRECTORY = ['country' => 'Countries', 'region_state' => 'States', 'zone' => 'Zones', 'service_language' => 'Service languages'];

    public function index(StorefrontContent $content): View
    {
        $versions = DB::table('marketplace_preferences')->latest('id')->limit(11)->get();
        $row = $versions->first();
        $history = $versions->take(10)->map(function (object $entry, int $index) use ($versions): array {
            $current = json_decode($entry->settings, true, flags: JSON_THROW_ON_ERROR);
            $previous = json_decode($versions->get($index + 1)?->settings ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            $changed = array_filter(array_unique([...array_keys($current), ...array_keys($previous)]),
                fn (string $key): bool => ($current[$key] ?? null) !== ($previous[$key] ?? null));

            return ['version' => $entry->id, 'actor' => $entry->actor_id, 'time' => $entry->created_at, 'fields' => $changed];
        });

        return view('admin.settings', ['history' => $history, 'settings' => $row ? json_decode($row->settings, true) : [], 'version' => $row->id ?? 0]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate(['current_password' => 'required|current_password:web', 'version' => 'required|integer|min:0',
            'image_limit_mib' => 'sometimes|required|integer|between:5,10',
            'finance_timezone' => 'sometimes|required|timezone',
            'currency_labels' => 'sometimes|nullable|string|max:8000',
            'directory' => ['sometimes', 'array:'.implode(',', array_keys(self::DIRECTORY))],
            'directory.*' => ['nullable', 'string', 'max:25000'],
            'display_labels' => ['sometimes', 'array:'.implode(',', array_keys(MarketplaceLabels::ORDERS + MarketplaceLabels::STOCK + MarketplaceLabels::RETURNS + MarketplaceLabels::ACTIONS))],
            'display_labels.*' => 'array:label,description,position,active',
            'display_labels.*.label' => 'required|string|max:70',
            'display_labels.*.description' => 'nullable|string|max:180',
            'display_labels.*.position' => 'required|integer|min:0|max:999',
            'display_labels.*.active' => 'required|boolean',
            'return_reasons' => ['sometimes', 'array:'.implode(',', array_keys(ReturnReasons::LABELS)), 'size:'.count(ReturnReasons::LABELS)],
            'return_reasons.*' => 'required|in:disabled,optional,required',
            'length_unit' => ['sometimes', 'required', Rule::in(array_keys(ProductMeasurements::LENGTH))],
            'weight_unit' => ['sometimes', 'required', Rule::in(array_keys(ProductMeasurements::WEIGHT))],
            'brand_name' => 'required|string|max:80', 'contact_email' => 'nullable|email|max:180', 'contact_phone' => 'nullable|string|regex:/^[0-9+() -]{6,24}$/D',
            'meta_title' => 'nullable|string|max:160', 'meta_description' => 'nullable|string|max:320', 'maintenance_message' => 'nullable|string|max:300',
            'pause_checkout' => 'required|boolean', 'pause_cod' => 'required|boolean', 'pause_online' => 'required|boolean', 'backup_time' => 'nullable|date_format:H:i',
            'logo' => 'nullable|image|mimes:png,jpeg,webp|max:1024|dimensions:max_width=2048,max_height=2048',
            'favicon' => 'nullable|image|mimes:png|max:256|dimensions:max_width=512,max_height=512']);
        if (array_key_exists('currency_labels', $data)) {
            $labels = [];
            foreach (preg_split('/\R/u', (string) $data['currency_labels']) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                if (! preg_match('/^([A-Z]{3}) +([\pL\pN][\pL\pM\pN .()&-]{0,59})$/uD', trim($line), $match) || isset($labels[$match[1]])) {
                    throw ValidationException::withMessages(['currency_labels' => 'Use each three-letter uppercase code once followed by a display name of up to 60 characters.']);
                }
                $labels[$match[1]] = $match[2];
            }
            $data['currency_labels'] = $labels;
        }
        DB::transaction(function () use ($request, $data): void {
            DB::table('roles')->where('name', 'super_admin')->lockForUpdate()->firstOrFail();
            $row = DB::table('marketplace_preferences')->latest('id')->lockForUpdate()->first();
            abort_unless((int) $data['version'] === ($row->id ?? 0), 409);
            $old = $row ? json_decode($row->settings, true) : [];
            unset($data['version'],$data['current_password']);
            foreach (['image_limit_mib', 'finance_timezone', 'currency_labels', 'contact_email', 'contact_phone', 'meta_title', 'meta_description', 'maintenance_message', 'backup_time'] as $optional) {
                if (! array_key_exists($optional, $data) && array_key_exists($optional, $old)) {
                    $data[$optional] = $old[$optional];
                }
            }
            $directory = $old['directory'] ?? [];
            foreach ($data['directory'] ?? [] as $key => $text) {
                $values = preg_split('/\R/u', (string) $text);
                $values = array_values(array_filter(array_map('trim', $values), fn (string $value): bool => $value !== ''));
                validator([$key => $values], [$key => 'array|max:300', $key.'.*' => ['string', 'max:80', 'distinct:ignore_case', 'regex:/^[\pL\pN][\pL\pM\pN .(),&\x27-]*$/uD']])->validate();
                $directory[$key] = $values;
            }
            $data['directory'] = $directory;
            $data['display_labels'] = array_replace($old['display_labels'] ?? [], $data['display_labels'] ?? []);
            $data['return_reasons'] ??= $old['return_reasons'] ?? [];
            $data['length_unit'] ??= $old['length_unit'] ?? 'cm';
            $data['weight_unit'] ??= $old['weight_unit'] ?? 'kg';
            foreach (['logo', 'favicon'] as $field) {
                $data[$field] = $old[$field] ?? null;
                if ($request->hasFile($field)) {
                    $data[$field] = $request->file($field)->store('identity', 'public');
                    abort_unless($data[$field], 500);
                }
            }
            if (isset($old['order_labels'])) {
                $data['order_labels'] = $old['order_labels'];
            }
            $id = DB::table('marketplace_preferences')->insertGetId(['actor_id' => $request->user()->id, 'settings' => json_encode($data, JSON_THROW_ON_ERROR), 'created_at' => now()]);
            $this->audit($request, ['settings_id' => $id, 'previous_id' => $row->id ?? 0]);
        });

        return back()->with('status', 'Marketplace settings saved.');
    }

    public function locations(Request $request, StorefrontContent $content): View
    {
        $filters = $request->validate(['search' => 'nullable|string|max:120', 'seller' => 'nullable|integer|min:1', 'state' => 'nullable|in:active,inactive']);
        $query = DB::table('store_locations');
        if (isset($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }
        if (isset($filters['seller'])) {
            $query->where('seller_account_id', $filters['seller']);
        }
        if (isset($filters['state'])) {
            $query->where('active', $filters['state'] === 'active');
        }

        return view('admin.locations', ['directory' => $content->settings()['directory'] ?? [], 'locations' => AdminPagination::listing($query->orderBy('name')->orderBy('id'))]);
    }

    public function locationForm(StorefrontContent $content, ?int $location = null): View
    {
        return view('admin.location-form', [
            'directory' => $content->settings()['directory'] ?? [],
            'location' => $location === null ? null : DB::table('store_locations')->where('id', $location)->firstOrFail(),
        ]);
    }

    public function saveLocation(Request $request, ?int $location = null): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        $data = $request->validate([
            'code' => [$location ? 'prohibited' : 'required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', 'max:64', 'unique:store_locations,code'],
            ...array_fill_keys(array_keys(self::DIRECTORY), 'nullable|string|max:80'),
            'seller_account_id' => [$location ? 'prohibited' : 'nullable', 'integer', 'min:1'],
            'name' => 'required|string|max:120', 'address' => 'required|string|max:500', 'contact' => 'required|string|max:180',
            'hours' => 'required|string|max:240', 'active' => 'required|boolean', 'revision' => 'required|integer|min:0',
        ]);
        DB::transaction(function () use ($request, $location, $data): void {
            DB::table('roles')->where('name', 'super_admin')->lockForUpdate()->firstOrFail();
            $settings = DB::table('marketplace_preferences')->latest('id')->value('settings');
            $directory = $settings ? json_decode($settings, true, flags: JSON_THROW_ON_ERROR)['directory'] ?? [] : [];
            $row = $location ? DB::table('store_locations')->where('id', $location)->lockForUpdate()->firstOrFail() : null;
            abort_unless((int) $data['revision'] === ($row->revision ?? 0), 409);
            foreach (self::DIRECTORY as $key => $label) {
                if (isset($data[$key]) && $data[$key] !== ($row?->{$key})) {
                    validator($data, [$key => Rule::in($directory[$key] ?? [])])->validate();
                }
            }
            $seller = $row ? $row->seller_account_id : ($data['seller_account_id'] ?? null);
            if ($seller && (! $row || $data['active'])) {
                DB::table('seller_accounts')->where('status', 'approved')->where('id', $seller)->lockForUpdate()->firstOrFail();
            }
            $data['updated_at'] = now();
            $data['revision']++;
            if ($row) {
                unset($data['code'],$data['seller_account_id']);
                DB::table('store_locations')->where('id', $location)->update($data);
            } else {
                $location = DB::table('store_locations')->insertGetId($data + ['created_at' => now()]);
            }
            $this->audit($request, ['location_id' => $location, 'revision' => $data['revision'], 'active' => (int) $data['active']]);
        });

        return to_route('admin.locations')->with('status', 'Location saved.');
    }

    public function health(Request $request, StorefrontContent $content): View
    {
        $disk = Storage::disk('local');
        $backups = collect($disk->files('backups'))->filter(fn (string $file): bool => (bool) preg_match('/^backups\/(?:application-\d{8}-\d{6}-\d{6}\.zip|marketplace-\d{8}-\d{6}-\d{6}\.sql)$/D', $file))
            ->map(fn (string $file): array => ['kind' => str_ends_with($file, '.sql') ? 'Database' : 'Application', 'time' => $disk->lastModified($file), 'bytes' => $disk->size($file)])
            ->sortByDesc('time')->take(20);
        $failed = DB::table('failed_jobs')->count();
        $timestamp = now()->timestamp;
        $jobs = DB::table('jobs')->selectRaw('COUNT(*) AS total,
            COUNT(CASE WHEN reserved_at IS NOT NULL THEN 1 END) AS reserved,
            COUNT(CASE WHEN reserved_at IS NULL AND available_at > ? THEN 1 END) AS delayed,
            MIN(CASE WHEN reserved_at IS NULL AND available_at <= ? THEN available_at END) AS oldest', [$timestamp, $timestamp])->first();
        $queue = $jobs->total;
        $ready = $queue - $jobs->reserved - $jobs->delayed;
        $oldest = $jobs->oldest === null ? null : $timestamp - $jobs->oldest;
        $processed = rescue(fn () => Cache::get('marketplace.worker.last_processed'), null, false);
        $workerAge = is_int($processed) && $processed <= $timestamp ? $timestamp - $processed : null;
        $lastTick = rescue(fn () => Cache::get('marketplace.scheduler.last_tick'), null, false);
        $tickAge = is_int($lastTick) && $lastTick <= $timestamp ? $timestamp - $lastTick : null;
        $notices = DB::table('notice_deliveries')->whereIn('status', ['failed', 'review'])->count();
        $migrations = DB::table('migrations')->count();
        $space = disk_free_space(storage_path());
        $levels = [];
        $log = storage_path('logs/laravel.log');
        if (is_readable($log) && ($handle = fopen($log, 'rb')) !== false) {
            fseek($handle, max(0, filesize($log) - 262144));
            $tail = stream_get_contents($handle, 262144);
            fclose($handle);
            preg_match_all('/^\[[^\]\r\n]+\] [a-zA-Z0-9_-]+\.(WARNING|ERROR|CRITICAL|ALERT|EMERGENCY):/m', $tail, $matches);
            $levels = array_count_values($matches[1]);
        }
        $time = $content->settings()['backup_time'] ?? null;
        $this->audit($request, []);

        $operations = app(OperationalChecks::class);
        $checks = $operations->configuration() + $operations->reconciliation();

        return view('admin.health', compact('checks', 'workerAge', 'backups', 'failed', 'queue', 'jobs', 'ready', 'oldest', 'tickAge', 'notices', 'space', 'levels', 'migrations', 'time'));
    }

    /** @param array<string,int> $entities */
    private function audit(Request $request, array $entities): void
    {
        DB::table('marketplace_audits')->insert(['action' => $request->route()->getName(), 'actor_id' => $request->user()->id, 'method' => $request->method(), 'entities' => json_encode($entities, JSON_THROW_ON_ERROR), 'response_status' => $request->isMethod('post') ? 302 : 200, 'created_at' => now()]);
    }
}
