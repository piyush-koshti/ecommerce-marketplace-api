<?php

namespace App\Http\Controllers;

use App\Jobs\DeliverOrderNotice;
use App\Services\CampaignPreview;
use App\Services\CampaignProvider;
use App\Services\NoticeEmail;
use App\Services\OrderNotices;
use App\Services\ReportFilters;
use App\Support\AdminPagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminNoticeController extends Controller
{
    private const CHANNELS = ['in_app', 'email', 'sms', 'whatsapp'];

    private const EVENTS = [
        'order' => ['confirmed-', 'history-'],
        'seller' => ['new-', 'seller-adjustment-'],
        'stock' => ['stock-'],
        'adjustment' => ['adjustment-'],
        'account' => ['profile-'],
        'invitation' => ['invitation-'],
        'registration' => ['welcome-'],
        'payment_confirmation' => ['paid-'],
        'seller_registration' => ['seller-registration-'],
        'payout' => ['payout-'],
    ];

    private const DRAFTS = [
        'gift_voucher' => 'A gift voucher is available for :name.',
        'abandoned_cart' => 'Your cart is available at :link.',
        'marketing' => 'Hello :name. Manage marketing preferences at :link.',
    ];

    /** @return array<string, string> */
    private function topics(): array
    {
        $topics = config('marketplace.notices.templates') + OrderNotices::EMAIL_EVENTS + NoticeEmail::SECURITY + self::DRAFTS;
        foreach (OrderNotices::EVENT_FAMILIES as $event => $family) {
            $topics[$event] = $topics[$family];
        }

        return $topics;
    }

    public function templates(Request $request): View
    {
        $request->validate(['search' => 'nullable|string|max:100']);
        $topics = $this->topics();
        $keys = array_keys($topics);
        $rows = DB::table('notice_templates')->where('channel', 'email')
            ->whereIn('topic', array_merge($keys, array_map(fn (string $key): string => 'draft_'.$key, $keys)))
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($match) => $match->where('topic', 'like', '%'.$request->input('search').'%')->orWhere('template_name', 'like', '%'.$request->input('search').'%')))
            ->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size())->withQueryString();

        return view('admin.email-templates', compact('rows', 'topics'));
    }

    public function editor(Request $request, ?string $event = null): View
    {
        $topics = $this->topics();
        $topic = $event ?? $request->query('topic', 'order_confirmation');
        abort_unless(is_string($topic) && isset($topics[$topic]), 404);
        $query = DB::table('notice_templates')->where('channel', 'email')->where('topic', $topic);
        $published = (clone $query)->latest('id')->first();
        $lastDraft = DB::table('notice_templates')->where('topic', 'draft_'.$topic)->where('channel', 'email')->latest('id')->first();
        $current = $event && ($lastDraft->id ?? 0) > ($published->id ?? 0) ? $lastDraft : $published;
        $channel = 'email';
        $body = $current->body ?? $topics[$topic];
        $samples = CampaignPreview::SAMPLES;
        $draft = isset(self::DRAFTS[$topic]);
        $family = OrderNotices::EVENT_FAMILIES[$topic] ?? $topic;
        $emailOnly = isset((OrderNotices::EMAIL_EVENTS + NoticeEmail::SECURITY)[$topic]);
        $preview = strtr($body, $samples);
        $revision = $published->id ?? 0;
        $history = (clone $query)->latest('id')->limit(10)->get();
        $role = in_array($topic, ['seller', 'new_seller_order', 'seller_invoice', 'seller_registration', 'seller_approval', 'payout'], true) ? 'Seller' : 'Account holder';
        preg_match_all('/:[a-zA-Z_][a-zA-Z0-9_]*/', $topics[$topic], $tokens);
        $allowed = array_unique($tokens[0]);
        $attach = DB::table('notice_templates')->where('topic', 'pdf_'.$topic)->latest('id')->value('active') ?? true;

        return view('admin.email-editor', compact('event', 'topics', 'topic', 'channel', 'body', 'current', 'samples', 'draft', 'family', 'emailOnly', 'preview', 'revision', 'history', 'role', 'allowed', 'attach'));
    }

    public function index(Request $request): View
    {
        $topics = $this->topics();
        $channels = self::CHANNELS;
        $filters = $request->validate(['topic' => ['sometimes', Rule::in(array_keys($topics))], 'channel' => ['sometimes', Rule::in($channels)], 'status' => 'nullable|string|max:24']);
        $topic = $filters['topic'] ?? 'order';
        $family = OrderNotices::EVENT_FAMILIES[$topic] ?? $topic;
        $draft = isset(self::DRAFTS[$topic]);
        $emailOnly = isset((OrderNotices::EMAIL_EVENTS + NoticeEmail::SECURITY)[$topic]);
        $channel = $draft || $emailOnly ? 'email' : $filters['channel'] ?? 'in_app';
        $history = DB::table('notice_templates')->where(compact('topic', 'channel'))->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size(), ['*'], 'history')->withQueryString();
        $current = DB::table('notice_templates')->where(compact('topic', 'channel'))->latest('id')->first();
        $body = $current->body ?? $topics[$topic];
        $samples = CampaignPreview::SAMPLES;
        $preview = strtr($body, $samples);
        $request->validate(['event_only' => 'sometimes|boolean']);
        $eventOnly = $request->boolean('event_only');
        $query = DB::table('notice_deliveries')->where('channel', $eventOnly && $topic === 'marketing' ? CampaignPreview::CHANNEL : $channel);
        if ($eventOnly && $topic !== 'marketing') {
            if (isset(self::EVENTS[$family])) {
                $query->where(function ($events) use ($family): void {
                    foreach (self::EVENTS[$family] as $prefix) {
                        $events->orWhere('event_key', 'like', $prefix.'%');
                    }
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }
        $outcomes = (clone $query)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $deliveries = $query->when($request->filled('status'), fn ($query) => $query->where('status', $filters['status']))->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size(), ['id', 'status', 'attempts', 'created_at', 'updated_at'])->withQueryString();

        return view('admin.notices', compact('emailOnly', 'draft', 'topics', 'topic', 'family', 'channel', 'channels', 'current', 'body', 'preview', 'history', 'deliveries', 'samples', 'outcomes', 'eventOnly'));
    }

    public function save(Request $request): RedirectResponse
    {
        $topics = $this->topics();
        $data = $request->validate(['current_password' => 'required|current_password:web', 'topic' => ['required', Rule::in(array_keys($topics))], 'channel' => ['required', Rule::in(self::CHANNELS)], 'body' => 'required|string|max:500', 'active' => 'required|boolean', 'revision' => 'required|integer|min:0']);
        if (isset((OrderNotices::EMAIL_EVENTS + NoticeEmail::SECURITY)[$data['topic']]) && $data['channel'] !== 'email') {
            throw ValidationException::withMessages(['channel' => 'This event supports email only.']);
        }
        if (isset(self::DRAFTS[$data['topic']]) && ($data['active'] || $data['channel'] !== 'email')) {
            throw ValidationException::withMessages(['active' => 'These drafts are email previews only.']);
        }
        if ($data['channel'] === 'email') {
            $data += $request->validate(['template_name' => ['nullable', 'string', 'max:100', 'not_regex:/[\x00-\x1f<>{}]/'], 'subject' => ['nullable', 'string', 'max:160', 'not_regex:/[\x00-\x1f<>{}]/'], 'html_body' => 'nullable|string|max:3000']);
        }
        preg_match_all('/:[a-zA-Z_][a-zA-Z0-9_]*/', $topics[$data['topic']], $allowed);
        preg_match_all('/:[a-zA-Z_][a-zA-Z0-9_]*/', $data['body'], $used);
        if (array_diff($used[0], $allowed[0]) || array_diff($allowed[0], $used[0]) || preg_match('/[<>{}]/', $data['body'])) {
            throw ValidationException::withMessages(['body' => 'Use plain text and the variables from the configured template.']);
        }
        $html = $data['html_body'] ?? '';
        $plain = preg_replace('~</?(?:p|strong|em)>|<br>~', '', $html);
        preg_match_all('/:[a-zA-Z_][a-zA-Z0-9_]*/', $plain, $htmlTokens);
        preg_match_all('/:[a-zA-Z_][a-zA-Z0-9_]*/', $data['subject'] ?? '', $subjectTokens);
        if (isset(NoticeEmail::SECURITY[$data['topic']])) {
            if ($subjectTokens[0]) {
                throw ValidationException::withMessages(['subject' => 'Keep security links out of subjects.']);
            }
            foreach (['body' => $data['body'], 'html_body' => $html] as $field => $value) {
                if ($value !== '' && (substr_count($value, ':link') !== 1 || ! preg_match('/(?:^|\s):link(?:\s|$)/', strip_tags($value)))) {
                    throw ValidationException::withMessages([$field => 'Include :link once, separated by spaces or line breaks.']);
                }
            }
        }
        if (array_diff($subjectTokens[0], $allowed[0])) {
            throw ValidationException::withMessages(['subject' => 'Unsupported subject variable.']);
        }
        if ($html !== '' && (preg_match('/[<>{}\x00]/', $plain) || array_diff($allowed[0], $htmlTokens[0]) || array_diff($htmlTokens[0], $allowed[0]))) {
            throw ValidationException::withMessages(['html_body' => 'Use the same variables and only p, strong, em and br tags without attributes.']);
        }
        $data += $request->validate(['save_draft' => 'sometimes|boolean', 'attach_invoice' => 'sometimes|boolean']);
        if ($request->boolean('save_draft')) {
            abort_unless($data['channel'] === 'email', 422);
            $data['active'] = false;
        }
        DB::transaction(function () use ($data, $request): void {
            DB::table('roles')->where('name', 'super_admin')->lockForUpdate()->firstOrFail();
            $latest = DB::table('notice_templates')->where('topic', $data['topic'])->where('channel', $data['channel'])->latest('id')->lockForUpdate()->first();
            abort_unless((int) ($latest->id ?? 0) === (int) $data['revision'], 409);
            if ($request->boolean('save_draft')) {
                $data['topic'] = 'draft_'.$data['topic'];
            } elseif ($data['channel'] === 'email' && in_array($data['topic'], ['invoice_issued', 'seller_invoice'], true) && isset($data['attach_invoice'])) {
                DB::table('notice_templates')->insert(['channel' => 'email', 'topic' => 'pdf_'.$data['topic'], 'body' => 'Attach issued invoice', 'active' => $data['attach_invoice'], 'actor_id' => $request->user()->id, 'created_at' => now()]);
            }
            $id = DB::table('notice_templates')->insertGetId(['template_name' => $data['template_name'] ?? null, 'subject' => $data['subject'] ?? null, 'html_body' => $data['html_body'] ?? null, 'topic' => $data['topic'], 'channel' => $data['channel'], 'body' => $data['body'], 'active' => $data['active'], 'actor_id' => $request->user()->id, 'created_at' => now()]);
            $this->audit($request, 'template_id', $id);
        });

        return back()->with('status', 'Template version saved. No message sent.');
    }

    public function preview(Request $request, int $version, CampaignPreview $preview): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        $preview->captureVersion($version);
        $this->audit($request, 'template_preview_id', $version);

        return back()->with('status', "Email revision #{$version} captured in memory. No external message sent.");
    }

    public function campaigns(Request $request): View
    {
        $filters = $request->validate([...ReportFilters::dates($request), 'group' => 'nullable|integer|min:1|exists:customer_groups,id']);
        $templates = DB::table('notice_templates')->where('channel', 'email')->whereIn('topic', ['marketing', 'abandoned_cart'])->whereNotNull('subject')->whereNotNull('template_name')->latest('id')->limit(100)->get();
        $groups = DB::table('customer_groups')->where('active', true)->orderBy('name')->get();
        $campaigns = DB::table('marketing_campaigns as c')->join('notice_templates as t', 'c.template_id', '=', 't.id')->leftJoin('customer_groups as g', 'g.id', '=', 'c.group_id')
            ->when(isset($filters['group']), fn ($query) => $query->where('c.group_id', $filters['group']))
            ->orderBy('c.id', AdminPagination::direction())->paginate(AdminPagination::size(), ['c.*', 't.subject', 't.body', 't.topic', 'g.name as audience'])->withQueryString();
        $samples = CampaignPreview::SAMPLES;

        $attempts = DB::table('notice_deliveries')->where('channel', CampaignPreview::CHANNEL)->whereIn('event_key', $campaigns->pluck('id')->map(fn ($id) => (string) $id));
        ReportFilters::period($attempts, $request);
        $reviews = (clone $attempts)->where('status', 'review')->orderBy('id')->get(['event_key', 'id'])->groupBy('event_key');
        $results = (clone $attempts)->selectRaw('event_key, status, COUNT(*) as total, SUM(attempts) as attempts, MIN(available_at) as earliest')->groupBy('event_key', 'status')->get()->groupBy('event_key');

        $providerReady = app(CampaignProvider::class)->ready();
        $events = DB::table('campaign_provider_events as e')
            ->join('campaign_simulation_receipts as r', 'r.id', '=', 'e.receipt_id')
            ->join('notice_deliveries as d', 'd.id', '=', 'r.delivery_id')
            ->whereIn('d.id', (clone $attempts)->select('id'))
            ->selectRaw('d.event_key, e.outcome, count(*) as total')->groupBy('d.event_key', 'e.outcome')->get()->groupBy('event_key');

        return view('admin.campaigns', compact('providerReady', 'events', 'reviews', 'results', 'templates', 'groups', 'campaigns', 'samples'));
    }

    public function reconcileCampaign(Request $request, int $delivery, CampaignPreview $preview): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        DB::transaction(function () use ($request, $delivery, $preview): void {
            $preview->reconcile($delivery);
            $this->audit($request, 'campaign_delivery_id', $delivery);
        });

        return back()->with('status', 'Simulation confirmed from the capture receipt. No message was resubmitted.');
    }

    public function campaign(Request $request, ?int $campaign = null): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        if ($campaign === null) {
            $fields = $request->validate(['name' => 'required|string|max:100|unique:marketing_campaigns,name', 'template_id' => 'required|integer|min:1', 'group_id' => 'nullable|integer|min:1']);
            DB::transaction(function () use ($fields, $request): void {
                DB::table('notice_templates')->where('channel', 'email')->whereIn('topic', ['marketing', 'abandoned_cart'])->whereNotNull('template_name')->whereNotNull('subject')->where('id', $fields['template_id'])->lockForUpdate()->firstOrFail();
                if (isset($fields['group_id'])) {
                    DB::table('customer_groups')->where('active', true)->where('id', $fields['group_id'])->lockForUpdate()->firstOrFail();
                }
                $id = DB::table('marketing_campaigns')->insertGetId($fields + ['actor_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
                $this->audit($request, 'campaign_id', $id);
            });

            return to_route('admin.campaigns')->with('status', 'Campaign draft saved.');
        }
        $mode = $request->validate(['mode' => 'required|in:archive,preview,queue'])['mode'];
        $preview = app(CampaignPreview::class);
        DB::transaction(function () use ($campaign, $mode, $request, $preview): void {
            $row = DB::table('marketing_campaigns')->where('id', $campaign)->lockForUpdate()->firstOrFail();
            abort_if($row->archived_at, 409);
            if ($mode === 'archive') {
                DB::table('marketing_campaigns')->where('id', $campaign)->update(['archived_at' => now(), 'updated_at' => now()]);
            } elseif ($mode === 'queue') {
                $validated = $request->validate(['customer_id' => 'required|integer|min:1', 'available_at' => 'nullable|date_format:Y-m-d\TH:i|after:now']);
                $customer = (int) $validated['customer_id'];
                $due = $request->date('available_at', '!Y-m-d\TH:i');
                $cartId = $preview->eligibleCart($row, $customer);
                if ($cartId === false) {
                    throw ValidationException::withMessages(['customer_id' => 'Choose an eligible subscriber in this audience. For cart reminders, check the inactivity cutoff and checkout status.']);
                }
                $key = ['user_id' => $customer, 'event_key' => (string) $campaign, 'channel' => CampaignPreview::CHANNEL];
                abort_if(DB::table('notice_deliveries')->where($key)->exists(), 409);
                $id = DB::table('notice_deliveries')->insertGetId($key + ['reminder_cart_id' => $cartId, 'marketing' => true, 'mandatory' => false, 'message' => 'Internal campaign simulation', 'email_snapshot' => json_encode(['revision' => $row->template_id, 'approved_by' => $request->user()->id], JSON_THROW_ON_ERROR), 'available_at' => $due, 'status' => $due ? 'scheduled' : 'queued', 'created_at' => now(), 'updated_at' => now()]);
                if (! $due) {
                    DeliverOrderNotice::dispatch($id)->afterCommit();
                }
                $this->audit($request, 'campaign_delivery_id', $id);
            } else {
                $preview->capture($row);
            }
            $this->audit($request, 'campaign_'.$mode.'_id', $campaign);
        });

        if ($mode === 'queue') {
            return back()->with('status', $request->filled('available_at') ? 'Simulation scheduled. External delivery disabled.' : 'Simulation queued. External delivery disabled.');
        }

        return back()->with('status', $mode === 'archive' ? 'Campaign archived.' : 'Test captured in memory. No external message sent.');
    }

    public function retry(Request $request, int $delivery): RedirectResponse
    {
        $request->validate(['current_password' => 'required|current_password:web']);
        DB::transaction(function () use ($request, $delivery): void {
            abort_unless(DB::table('notice_deliveries')->where('id', $delivery)->where('channel', 'in_app')->where('status', 'failed')->update(['status' => 'queued', 'updated_at' => now()]), 409);
            $this->audit($request, 'delivery_id', $delivery);
            DeliverOrderNotice::dispatch($delivery)->afterCommit();
        });

        return back()->with('status', 'In-app retry queued.');
    }

    private function audit(Request $request, string $key, int $id): void
    {
        DB::table('marketplace_audits')->insert(['actor_id' => $request->user()->id, 'action' => $request->route()->getName(), 'method' => 'POST', 'entities' => json_encode([$key => $id], JSON_THROW_ON_ERROR), 'response_status' => 302, 'created_at' => now()]);
    }
}
