export default function advisorChat({ authenticated, historyUrl, chatUrl }) {

    return {

        messages: [],
        input: '',
        loading: false,
        historyLoading: false,
        historyReady: false,
        hasMore: false,
        error: '',

        async init() {
            if (!authenticated) return;
            
            await this.loadHistory();
        },


        // Scroll to the latest message
        // Referenced in loadHistory() and send()
        scroll() {
            // Top of VisibleContentContainer = Total Height of content - Height of Visible Content Container
            this.$nextTick(() => { this.$refs.list.scrollTop = this.$refs.list.scrollHeight - this.$refs.list.clientHeight; });
        },



        // Function to change the size of the input box based on amount of text is in it
        // Called whenever the user enters a character to the input box. Referenced in the advisor chat blade file
        resizeInput() {
            const field = this.$refs.composer;

            field.style.height = 'auto';
            field.style.height = field.offsetHeight + (field.scrollHeight - field.clientHeight) + 'px';
            // Note: Offset height is the height of the current input box including the borders
        },



        // Loads the history of messages from previous session
        // Those past messages are stored in the AdvisorConversation and AdvisorMessage models
        async loadHistory(older = false) {

            // Make sure that only one occurance of loadHistory can happen at once
            if (this.historyLoading) return;

            this.historyLoading = true;
            this.error = '';

            const list = this.$refs.list;
            const previousHeight = list.scrollHeight;

            try {
                // historyUrl points to the advisor.history route handled by AdvisorController::history().
                const url = new URL(historyUrl);

                // If older is true, then we search for older messages that have not been loaded yet
                if (older) {
                    url.searchParams.set('before', this.messages[0].id);
                }
                
                // Get an HTTP response for the messages in json format
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    throw new Error('Could not load chat history. Please try again.');
                }
                
                // Read the actual data from the response
                const data = await response.json();

                this.messages = older ? [...data.messages, ...this.messages] : data.messages;
                this.hasMore = data.has_more;
                this.historyReady = true;
                
                // Update the position of the visible messages container.
                // Top of VisibleMessageContainer += Difference between new total height and old total height
                if (older) {
                    this.$nextTick(() => { list.scrollTop += list.scrollHeight - previousHeight; });
                } else {
                    this.scroll();
                }

            } catch (error) {
                this.error = error.message;
            } 
            finally {
                this.historyLoading = false;
            }
        },

        
        // Sends message to the advisor, and receive the response
        async send() {
            const text = this.input.trim();

            if (!text || this.loading || !this.historyReady) return;

            this.error = '';
            this.loading = true;

            // Create a unique identifier for the message sent
            const requestId = crypto.randomUUID();
            this.messages.push({ 
                id: requestId, 
                request_id: requestId, 
                role: 'user', 
                content: text, 
                status: 'pending' 
            });

            // Just to clear the input box after the message is sent
            this.input = '';

            const outgoing = this.messages.find(message => message.request_id === requestId);
            this.scroll();

            try {

                // Sends the message to the advisor
                const response = await fetch(chatUrl, {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },

                    body: JSON.stringify({ 
                        message: text, 
                        request_id: requestId 
                    }),

                });

                // Gets the response and convert it to json
                const data = await response.json().catch(() => ({}));


                // error handling if the response is not ok
                if (!response.ok) {
                    if (data.saved_message) Object.assign(outgoing, data.saved_message);

                    const fallback = response.status === 401 ? 'Sign in to use the advisor.'
                        : response.status === 419 ? 'Your session expired. Refresh the page and sign in again.'
                        : response.status === 429 ? 'Too many messages. Please wait a minute.'
                        : 'The advisor is unavailable. Please try again.';

                    throw new Error(data.message || fallback);
                }

                if (!data.messages) throw new Error('No reply received. Please try again.');

                this.messages = this.messages.filter(message => message.request_id !== requestId);
                this.messages.push(...data.messages);
                this.messages.sort((a, b) => a.id - b.id);

            } 
            catch (error) {
                outgoing.status = 'failed';
                this.error = error instanceof TypeError ? 'Connection failed. Please try again.' : error.message;
            } 
            finally {
                this.loading = false;
                this.scroll();

            }


        }
    };
}
