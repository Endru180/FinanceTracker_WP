<?php

namespace App\Http\Controllers;

use App\Models\AdvisorConversation;
use App\Services\AdvisorService;
use App\Services\FinanceStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AdvisorController extends Controller
{
    public function history(Request $request): JsonResponse
    {
        $data = $request->validate(['before' => ['nullable', 'integer', 'min:1']]);
        $conversation = AdvisorConversation::where('user_id', $request->user()->getAuthIdentifier())->first();
        if (! $conversation) {
            return response()->json(['messages' => [], 'has_more' => false]);
        }

        $messages = $conversation->messages()
            ->where('status', 'completed')
            ->when($data['before'] ?? null, fn ($query, $before) => $query->where('id', '<', $before))
            ->orderByDesc('id')->limit(51)->get();

        return response()->json([
            'messages' => $messages->take(50)->reverse()->values(),
            'has_more' => $messages->count() > 50,
        ]);
    }

    public function chat(Request $request, FinanceStore $store, AdvisorService $advisor): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'request_id' => ['nullable', 'uuid'],
        ]);

        $data['message'] = trim($data['message']);

        if ($data['message'] === '') {
            return response()->json(['message' => 'Enter a message first.'], 422);
        }

        // Serialize requests for one user's conversation across tabs.
        $lock = Cache::lock('advisor:'.$request->user()->getAuthIdentifier(), 60);
        
        if (! $lock->get()) {
            return response()->json(['message' => 'A reply is already being generated. Please try again shortly.'], 409);
        }

        try {
            $conversation = AdvisorConversation::firstOrCreate(['user_id' => $request->user()->getAuthIdentifier()]);
            $requestId = $data['request_id'] ?? (string) Str::uuid();
            $message = $conversation->messages()->firstOrCreate(
                ['request_id' => $requestId, 'role' => 'user'],
                ['content' => $data['message'], 'status' => 'pending'],
            );

            if ($message->content !== $data['message']) {
                return response()->json(['message' => 'This request belongs to a different message.'], 422);
            }

            $savedReply = $conversation->messages()->where('request_id', $requestId)->where('role', 'assistant')->first();
            if ($savedReply) {
                return response()->json(['reply' => $savedReply->content, 'messages' => [$message, $savedReply]]);
            }

            $history = $conversation->messages()->where('status', 'completed')
                ->where('id', '<', $message->id)->orderByDesc('id')->limit(10)->get()
                ->reverse()->map(fn ($item) => ['role' => $item->role, 'content' => $item->content])->values()->all();
            $message->update(['status' => 'pending']);

            try {
                $reply = $advisor->reply($store->advisorSummary(), $history, $message->content);
            } catch (HttpException $exception) {
                $message->update(['status' => 'failed']);

                return response()->json(['message' => $exception->getMessage(), 'saved_message' => $message], $exception->getStatusCode());
            }

            $savedReply = DB::transaction(function () use ($conversation, $message, $requestId, $reply) {
                $savedReply = $conversation->messages()->create([
                    'request_id' => $requestId, 'role' => 'assistant', 'content' => $reply,
                ]);
                $message->update(['status' => 'completed']);
                $conversation->touch();

                return $savedReply;
            });

            return response()->json(['reply' => $reply, 'messages' => [$message, $savedReply]]);
            
        } finally {
            $lock->release();
        }
    }
}
