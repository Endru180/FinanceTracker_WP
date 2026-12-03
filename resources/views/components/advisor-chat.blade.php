<section
    aria-label="Advisor chat"
    x-data="advisorChat({
        authenticated: @js(auth()->check()),
        historyUrl: @js(route('advisor.history')),
        chatUrl: @js(route('advisor.chat'))
    })"
    class="flex h-full flex-col rounded-md border border-border bg-surface"
>

    <header class="border-b border-border px-5 py-4">
        <h2 class="font-display text-base font-semibold text-accent">
            Advisor
        </h2>

        <p class="mt-0.5 text-xs text-muted">
            Ask about your spending.
        </p>
    </header>


    <!-- Chat Messages  -->
    <div x-ref="list" aria-live="polite" class="flex-1 space-y-3 overflow-y-auto px-5 py-5">
        <button
            type="button"
            x-show="hasMore"
            @click="loadHistory(true)"
            :disabled="historyLoading || loading"
            class="text-sm text-accent disabled:opacity-50"
        >
            Load older messages
        </button>


        <p x-show="historyLoading" role="status" class="text-sm text-muted">
            Loading chat history...
        </p>


        <button
            type="button"
            x-show="!historyReady && !historyLoading && @js(auth()->check())"
            @click="loadHistory()"
            class="text-sm text-accent"
        >
            Retry loading history
        </button>


        <p x-show="messages.length === 0 && !historyLoading" class="text-sm text-muted">
            @auth
                Ask how your spending compares with your budget, or where you could save this month.
            @else
                <a href="{{ route('login') }}" class="text-accent hover:underline">Log in or create an account</a> to chat about your spending and budget.
            @endauth
        </p>


        <template x-for="m in messages" :key="m.id">
            <div class="flex" :class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                <div class="max-w-[85%] rounded-md border border-border bg-surface-raised px-3 py-2 text-sm text-ink">
                    <p class="mb-1 text-xs text-muted" x-text="m.role === 'user' ? 'You' : 'Advisor'"></p>
                    <p class="whitespace-pre-wrap break-words" x-text="m.content"></p>
                </div>
            </div>
        </template>


        <p x-show="loading" role="status" class="text-sm text-muted">
            Advisor is thinking...
        </p>
    </div>


    <p x-show="error" x-text="error" role="alert" class="px-4 py-2 text-sm text-ink"></p>


    <form @submit.prevent="send()" class="flex items-end gap-2 border-t border-border p-4">
        <textarea
            x-ref="composer"
            x-model="input"
            rows="1"
            maxlength="2000"
            x-effect="input; $nextTick(() => resizeInput())"
            @keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); send(); }"
            :disabled="loading || !historyReady"
            placeholder="Ask the advisor..."
            aria-label="Message the advisor"
            class="max-h-48 min-w-0 flex-1 resize-none overflow-y-auto rounded-md border border-border bg-bg px-3 py-2.5 text-sm text-ink placeholder:text-muted transition-colors focus:border-accent focus:outline-none"
        >
        </textarea>
        <button
            type="submit"
            :disabled="loading || !historyReady || !input.trim()"
            class="shrink-0 rounded-md bg-accent px-4 py-2.5 text-sm font-medium text-bg transition-opacity hover:opacity-90 disabled:opacity-50"
        >
            Send
        </button>
    </form>

    
</section>
