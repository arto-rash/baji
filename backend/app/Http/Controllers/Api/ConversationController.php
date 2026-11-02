<?php

namespace App\Http\Controllers\Api;

use App\Events\ConversationUpdated;
use App\Models\Consultant;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Support\Plans;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ConversationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Conversation::with(['consultant', 'user'])->latest('last_message_at');

        $user->role === 'consultant'
            ? $query->where('consultant_id', $user->consultant?->id)
            : $query->where('user_id', $user->id);

        return response()->json(['data' => $query->limit(100)->get()->map(fn (Conversation $c) => $this->summary($c))]);
    }

    /** The open chat the floating window resumes, if there is one. */
    public function current(Request $request): JsonResponse
    {
        $user = $request->user();
        $chat = $user->conversations()->where('status', '!=', 'closed')->latest('last_message_at')->first();

        return response()->json(['data' => $chat ? $this->detail($chat, $user) : null]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'consultant_id' => ['nullable', 'exists:consultants,id'],
            'subject' => ['nullable', 'string', 'max:140'],
            'body' => ['required', 'string', 'min:1', 'max:4000'],
            'anonymous' => ['sometimes', 'boolean'],
        ]);

        abort_if($user->role !== 'member', 403, 'members_only');

        $consultant = isset($data['consultant_id']) ? Consultant::findOrFail($data['consultant_id']) : $this->assign();
        $plan = Plans::for($user);

        abort_if($consultant->kind === 'gynecologist' && ! $plan->gynecologist, 402, 'gynecologist_needs_pro');
        abort_if(Plans::chatsLeft($user) === 0, 402, 'chat_limit_reached');

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'consultant_id' => $consultant->id,
            'subject' => $data['subject'] ?? Str::limit($data['body'], 120),
            'anonymous' => $data['anonymous'] ?? false,
            'last_message_at' => now(),
        ]);
        $conversation->messages()->create(['sender_id' => $user->id, 'body' => $data['body']]);
        $this->announce($conversation);

        return response()->json(['data' => $this->detail($conversation, $user)], 201);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($conversation, $request->user());

        return response()->json(['data' => $this->detail($conversation, $request->user())]);
    }

    public function reply(Request $request, Conversation $conversation): JsonResponse
    {
        $user = $request->user();
        $this->authorizeParticipant($conversation, $user);
        abort_if($conversation->status === 'closed', 409, 'conversation_closed');

        $data = $request->validate(['body' => ['required', 'string', 'min:1', 'max:4000']]);
        $conversation->messages()->create(['sender_id' => $user->id, 'body' => $data['body']]);
        $conversation->update([
            'status' => $user->id === $conversation->user_id ? 'waiting' : 'answered',
            'last_message_at' => now(),
        ]);
        $this->announce($conversation);

        return response()->json(['data' => $this->detail($conversation, $user)], 201);
    }

    public function close(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($conversation, $request->user());
        $conversation->update(['status' => 'closed']);
        $this->announce($conversation);

        return response()->json(['data' => $this->detail($conversation, $request->user())]);
    }

    /** Whoever has the fewest open chats. Gynecologists are only reached by choosing them. */
    private function assign(): Consultant
    {
        return Consultant::where('kind', '!=', 'gynecologist')
            ->withCount(['conversations as open_count' => fn ($q) => $q->where('status', '!=', 'closed')])
            ->orderBy('open_count')->orderBy('id')->firstOrFail();
    }

    private function authorizeParticipant(Conversation $conversation, User $user): void
    {
        abort_unless($conversation->isVisibleTo($user), 404);
    }

    /** A websocket outage must never fail a message: clients fall back to polling. */
    private function announce(Conversation $conversation): void
    {
        try {
            broadcast(new ConversationUpdated($conversation));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Consultants only ever get a nickname and an age group, never an email. */
    private function summary(Conversation $c): array
    {
        return [
            'id' => $c->id,
            'subject' => $c->subject,
            'status' => $c->status,
            'last_message_at' => $c->last_message_at?->toIso8601String(),
            'consultant' => ['id' => $c->consultant->id, 'name' => $c->consultant->name, 'kind' => $c->consultant->kind],
            'anonymous' => $c->anonymous,
            'member' => [
                'nickname' => $c->anonymous ? null : $c->user->nickname,
                'age_group' => $c->user->age_group,
                'reader' => $c->anonymous ? null : $c->user->reader,
            ],
        ];
    }

    private function detail(Conversation $c, User $viewer): array
    {
        $c->loadMissing(['consultant', 'user']);

        return $this->summary($c) + [
            'messages' => $c->messages()->get()->map(fn (Message $m) => [
                'id' => $m->id,
                'mine' => $m->sender_id === $viewer->id,
                'body' => $m->body,
                'at' => $m->created_at->toIso8601String(),
            ]),
        ];
    }
}
