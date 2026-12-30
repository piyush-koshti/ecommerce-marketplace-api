<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Support\AdminPagination;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    private const CATEGORIES = ['order', 'delivery', 'return', 'payment', 'dispute', 'account', 'other'];

    private const PRIORITIES = ['normal', 'high', 'urgent'];

    private function customer(Request $request): int
    {
        abort_unless($request->user()->hasRole('customer'), 403);

        return $request->user()->id;
    }

    public function mine(Request $request): JsonResponse
    {
        $tickets = DB::table('support_tickets')->where('customer_id', $this->customer($request))->latest('id')
            ->paginate(15, ['id', 'subject', 'category', 'order_id', 'status', 'created_at']);

        return ApiResponse::success(['tickets' => $tickets, 'categories' => self::CATEGORIES])->header('Cache-Control', 'private, no-store');
    }

    public function conversation(Request $request, int $ticket): JsonResponse
    {
        $customer = $this->customer($request);
        DB::table('support_tickets')->where('customer_id', $customer)->where('id', $ticket)->firstOrFail();
        $messages = DB::table('support_messages')->where('support_ticket_id', $ticket)->whereIn('kind', ['customer', 'reply', 'resolved', 'reopened'])
            ->latest('id')->paginate(30, ['id', 'kind', 'body', 'created_at']);

        return ApiResponse::success($messages)->header('Cache-Control', 'private, no-store');
    }

    public function create(Request $request): JsonResponse
    {
        $customer = $this->customer($request);
        $data = $request->validate(['subject' => 'required|string|max:160', 'category' => ['required', Rule::in(self::CATEGORIES)], 'body' => 'required|string|max:4000', 'order_id' => 'nullable|integer|min:1']);
        if (isset($data['order_id'])) {
            Order::where('user_id', $customer)->findOrFail($data['order_id']);
        }
        $id = DB::transaction(function () use ($data, $customer): int {
            $id = DB::table('support_tickets')->insertGetId(['customer_id' => $customer, 'order_id' => $data['order_id'] ?? null, 'category' => $data['category'], 'subject' => $data['subject'], 'priority' => 'normal', 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
            $this->message($id, $customer, 'customer', $data['body']);

            return $id;
        });

        return ApiResponse::success(['id' => $id], 201);
    }

    public function reply(Request $request, int $ticket): JsonResponse
    {
        $customer = $this->customer($request);
        $data = $request->validate(['body' => 'required|string|max:4000', 'last_message' => 'required|integer|min:1']);
        DB::transaction(function () use ($customer, $data, $ticket): void {
            $row = DB::table('support_tickets')->where('customer_id', $customer)->lockForUpdate()->find($ticket);
            abort_unless($row, 404);
            $last = DB::table('support_messages')->where('support_ticket_id', $ticket)->whereIn('kind', ['customer', 'reply', 'resolved', 'reopened'])->max('id');
            abort_unless((int) $data['last_message'] === (int) $last, 409, 'Refresh the conversation before replying.');
            $this->message($ticket, $customer, $row->status === 'resolved' ? 'reopened' : 'customer', $data['body']);
            DB::table('support_tickets')->where('id', $ticket)->update(['status' => 'open', 'version' => $row->version + 1, 'updated_at' => now()]);
        });

        return ApiResponse::success(['status' => 'open']);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate(['status' => 'nullable|in:open,resolved', 'category' => ['nullable', Rule::in(self::CATEGORIES)], 'priority' => ['nullable', Rule::in(self::PRIORITIES)], 'agent_id' => 'nullable|integer|min:1', 'customer_id' => 'nullable|integer|min:1', 'order_id' => 'nullable|integer|min:1', 'ticket' => 'nullable|integer|min:1']);
        $query = DB::table('support_tickets');
        foreach (array_filter($filters) as $key => $value) {
            $query->where($key === 'ticket' ? 'id' : $key, $value);
        }
        $tickets = $query->orderBy('updated_at', AdminPagination::direction())->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size())->withQueryString();
        $messages = null;
        if (isset($filters['ticket']) && $tickets->isNotEmpty()) {
            $messages = DB::table('support_messages')->where('support_ticket_id', $filters['ticket'])->orderBy('id', AdminPagination::direction())->paginate(AdminPagination::size(), ['*'], 'conversation')->withQueryString();
        }

        return view('admin.support', ['tickets' => $tickets, 'messages' => $messages, 'categories' => self::CATEGORIES, 'priorities' => self::PRIORITIES]);
    }

    public function review(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate(['version' => 'required|integer|min:0', 'kind' => 'required|in:reply,note,resolved,reopened,assign,priority', 'body' => 'required|string|max:4000', 'agent_id' => 'required_if:kind,assign|nullable|integer|min:1', 'priority' => ['required_if:kind,priority', 'nullable', Rule::in(self::PRIORITIES)]]);
        DB::transaction(function () use ($request, $ticket, $data): void {
            $row = DB::table('support_tickets')->lockForUpdate()->find($ticket);
            abort_unless($row, 404);
            $actor = $request->user()->id;
            abort_if($row->customer_id === $actor, 403);
            abort_unless($row->version === (int) $data['version'], 409, 'Ticket changed. Refresh the conversation.');
            $kind = $data['kind'];
            $changes = ['updated_at' => now(), 'version' => $row->version + 1];
            $body = $data['body'];
            if ($kind === 'assign') {
                $agent = User::findOrFail($data['agent_id']);
                abort_unless($agent->id !== $row->customer_id && $agent->canEnterAdministration() && ($agent->hasRole('support_agent') || $agent->hasRole('super_admin')) && $agent->hasAdminPermission('support.manage'), 422);
                $changes['agent_id'] = $agent->id;
                $body = 'Agent #'.$agent->id.' · '.$body;
            } elseif ($kind === 'priority') {
                $changes['priority'] = $data['priority'];
                $body = $data['priority'].' · '.$body;
            } elseif ($kind !== 'note') {
                abort_unless(($row->status === 'resolved') === ($kind === 'reopened'), 409);
                $changes['status'] = $kind === 'resolved' ? 'resolved' : 'open';
            }
            DB::table('support_tickets')->where('id', $ticket)->update($changes);
            $this->message($ticket, $actor, $kind, $body);
            DB::table('marketplace_audits')->insert(['action' => 'admin.support.review', 'actor_id' => $actor, 'method' => 'POST', 'entities' => json_encode(['ticket_id' => $ticket], JSON_THROW_ON_ERROR), 'transition' => $kind, 'response_status' => 302, 'created_at' => now()]);
        });

        return back()->with('status', 'Ticket updated.');
    }

    private function message(int $ticket, int $author, string $kind, string $body): void
    {
        DB::table('support_messages')->insert(['support_ticket_id' => $ticket, 'author_id' => $author, 'kind' => $kind, 'body' => $body, 'created_at' => now()]);
    }
}
