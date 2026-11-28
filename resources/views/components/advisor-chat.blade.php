<section aria-label="Advisor chat"
         x-data="{
             messages: [],
             input: '',
             loading: false,
             historyLoading: false,
             historyReady: false,
             hasMore: false,
             error: '',
             async init() {
                 if (!@js(auth()->check())) return;
                 await this.loadHistory();
             },
             scroll() {
                 this.$nextTick(() => { this.$refs.list.scrollTop = this.$refs.list.scrollHeight; });
             },
             resizeInput() {
                 const field = this.$refs.composer;
                 field.style.height = 'auto';
                 field.style.height = (field.scrollHeight + field.offsetHeight - field.clientHeight) + 'px';
             },
             async loadHistory(older = false) {
                 if (this.historyLoading) return;
                 this.historyLoading = true;
                 this.error = '';
                 const list = this.$refs.list;
                 const previousHeight = list.scrollHeight;
                 try {
                     const url = new URL('{{ route('advisor.history') }}');
                     if (older) url.searchParams.set('before', this.messages[0].id);
                     const response = await fetch(url, { headers: { Accept: 'application/json' } });
                     if (!response.ok) throw new Error('Could not load chat history. Please try again.');
                     const data = await response.json();
                     this.messages = older ? [...data.messages, ...this.messages] : data.messages;
                     this.hasMore = data.has_more;
                     this.historyReady = true;
                     if (older) {
                         this.$nextTick(() => { list.scrollTop += list.scrollHeight - previousHeight; });
                     } else {
                         this.scroll();
                     }
                 } catch (error) {
                     this.error = error.message;
                 } finally {
                     this.historyLoading = false;
                 }
             },
             async send(retry = null) {
                 const text = retry ? retry.content : this.input.trim();
                 if (!text || this.loading || !this.historyReady) return;
                 this.error = '';
                 this.loading = true;
                 const requestId = retry ? retry.request_id : crypto.randomUUID();
                 let outgoing = retry || { id: requestId, request_id: requestId, role: 'user', content: text, status: 'pending' };
                 outgoing.status = 'pending';
                 if (!retry) {
                     this.messages.push(outgoing);
                     this.input = '';
                 }
                 outgoing = this.messages.find(m => m.request_id === requestId);
                 this.scroll();
                 try {
                     const response = await fetch('{{ route('advisor.chat') }}', {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                         },
                         body: JSON.stringify({ message: text, request_id: requestId }),
                     });
                     const data = await response.json().catch(() => ({}));
                     if (!response.ok) {
                         if (data.saved_message) Object.assign(outgoing, data.saved_message);
                         const fallback = response.status === 401 ? 'Sign in to use the advisor.'
                             : response.status === 419 ? 'Your session expired. Refresh the page and sign in again.'
                             : response.status === 429 ? 'Too many messages. Please wait a minute.'
                             : 'The advisor is unavailable. Please try again.';
                         throw new Error(data.message || fallback);
                     }
                     if (!data.messages) throw new Error('No reply received. Please try again.');
                     this.messages = this.messages.filter(m => m.request_id !== requestId);
                     this.messages.push(...data.messages);
                     this.messages.sort((a, b) => a.id - b.id);
                 } catch (error) {
                     outgoing.status = 'failed';
                     this.error = error instanceof TypeError ? 'Connection failed. Please try again.' : error.message;
                 } finally {
                     this.loading = false;
                     this.scroll();
                 }
             }
         }"
         class="flex h-full flex-col rounded-md border border-border bg-surface">
    <header class="border-b border-border px-5 py-4">
        <h2 class="font-display text-base font-semibold text-accent">Advisor</h2>
        <p class="mt-0.5 text-xs text-muted">Ask about your spending.</p>
    </header>
    

    <div x-ref="list" aria-live="polite" class="flex-1 space-y-3 overflow-y-auto px-5 py-5">
        <button type="button" x-show="hasMore" @click="loadHistory(true)" :disabled="historyLoading || loading" class="text-sm text-accent disabled:opacity-50">Load older messages</button>
        <p x-show="historyLoading" role="status" class="text-sm text-muted">Loading chat history...</p>
        <button type="button" x-show="!historyReady && !historyLoading && @js(auth()->check())" @click="loadHistory()" class="text-sm text-accent">Retry loading history</button>
        <p x-show="messages.length === 0 && !historyLoading" class="text-sm text-muted">
            Ask how your spending compares with your budget, or where you could save this month. Sign in to chat.
        </p>
        <template x-for="m in messages" :key="m.id">
            <div class="flex" :class="m.role === 'user' ? 'justify-end' : 'justify-start'">
                <div class="max-w-[85%] rounded-md border border-border bg-surface-raised px-3 py-2 text-sm text-ink">
                    <p class="mb-1 text-xs text-muted" x-text="m.role === 'user' ? 'You' : 'Advisor'"></p>
                    <p class="whitespace-pre-wrap break-words" x-text="m.content"></p>
                    <button type="button" x-show="m.role === 'user' && m.status !== 'completed'" @click="send(m)" :disabled="loading || !historyReady" class="mt-2 text-xs text-accent disabled:opacity-50">Retry reply</button>
                </div>
            </div>
        </template>
        <p x-show="loading" role="status" class="text-sm text-muted">Advisor is thinking...</p>
    </div>

    <p x-show="error" x-text="error" role="alert" class="px-4 py-2 text-sm text-ink"></p>

    <form @submit.prevent="send()" class="flex items-end gap-2 border-t border-border p-4">
        <textarea x-ref="composer" x-model="input" rows="1" maxlength="2000"
                  x-effect="input; $nextTick(() => resizeInput())"
                  @keydown.enter="if (!$event.shiftKey && !$event.isComposing) { $event.preventDefault(); send(); }"
                  :disabled="loading || !historyReady" placeholder="Ask the advisor..." aria-label="Message the advisor"
                  class="max-h-48 min-w-0 flex-1 resize-none overflow-y-auto rounded-md border border-border bg-bg px-3 py-2.5 text-sm text-ink placeholder:text-muted transition-colors focus:border-accent focus:outline-none"></textarea>
        <button type="submit" :disabled="loading || !historyReady || !input.trim()" class="shrink-0 rounded-md bg-accent px-4 py-2.5 text-sm font-medium text-bg transition-opacity hover:opacity-90 disabled:opacity-50">Send</button>
    </form>
</section>
