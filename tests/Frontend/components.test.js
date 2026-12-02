import assert from 'node:assert/strict';
import { test } from 'node:test';
import advisorChat from '../../resources/js/components/advisor-chat.js';
import themeToggle from '../../resources/js/components/theme-toggle.js';
import transactionsPage from '../../resources/js/components/transactions-page.js';

function mockGlobal(t, name, value) {
    const descriptor = Object.getOwnPropertyDescriptor(globalThis, name);
    Object.defineProperty(globalThis, name, { configurable: true, writable: true, value });
    t.after(() => {
        if (descriptor) Object.defineProperty(globalThis, name, descriptor);
        else delete globalThis[name];
    });
}

function chat(authenticated = true) {
    return Object.assign(advisorChat({
        authenticated,
        historyUrl: 'https://example.test/advisor/history',
        chatUrl: 'https://example.test/advisor/chat',
    }), {
        $nextTick: callback => callback(),
        $refs: { list: { scrollTop: 0, scrollHeight: 100, clientHeight: 0 } },
    });
}

test('guests do not request chat history', async (t) => {
    t.mock.method(globalThis, 'fetch', () => assert.fail('Guest requested history'));
    const state = chat(false);
    await state.init();
    assert.equal(state.historyReady, false);
});

test('chat initializes history and prepends older messages using the first message ID', async (t) => {
    const responses = [
        { messages: [{ id: 3, content: 'Recent' }], has_more: true },
        { messages: [{ id: 1, content: 'Older' }], has_more: false },
    ];
    const urls = [];
    t.mock.method(globalThis, 'fetch', async (url) => {
        urls.push(String(url));
        return { ok: true, json: async () => responses.shift() };
    });
    const state = chat();
    await state.init();
    assert.equal(state.historyReady, true);
    assert.equal(state.hasMore, true);
    assert.equal(state.$refs.list.scrollTop, 100);
    await state.loadHistory(true);
    assert.equal(new URL(urls[1]).searchParams.get('before'), '3');
    assert.deepEqual(state.messages.map(message => message.id), [1, 3]);
    assert.equal(state.hasMore, false);
    assert.equal(state.historyLoading, false);
});

test('chat sends replace the pending message with the saved conversation messages', async (t) => {
    mockGlobal(t, 'document', {
        querySelector: () => ({ content: 'csrf-test' }),
    });
    const requests = [];
    t.mock.method(globalThis, 'fetch', async (url, options) => {
        const body = JSON.parse(options.body);
        requests.push({ url, body, headers: options.headers });
        return {
            ok: true,
            json: async () => ({ messages: [
                { id: 1, request_id: body.request_id, role: 'user', content: body.message, status: 'completed' },
                { id: 2, role: 'assistant', content: 'Reply', status: 'completed' },
            ] }),
        };
    });
    const state = chat();
    state.historyReady = true;
    state.input = '  Help me save  ';
    await state.send();
    assert.equal(state.input, '');
    assert.equal(requests[0].url, 'https://example.test/advisor/chat');
    assert.equal(requests[0].headers['X-CSRF-TOKEN'], 'csrf-test');
    assert.equal(requests[0].body.message, 'Help me save');
    assert.equal(requests.length, 1);
    assert.deepEqual(state.messages.map(message => message.id), [1, 2]);
    assert.equal(state.error, '');
    assert.equal(state.loading, false);
});

test('failed chat sends display an error and release the composer', async (t) => {
    mockGlobal(t, 'document', {
        querySelector: () => ({ content: 'csrf-test' }),
    });
    t.mock.method(globalThis, 'fetch', async () => { throw new TypeError('Offline'); });
    const state = chat();
    state.historyReady = true;
    state.input = 'Help me save';
    await state.send();
    assert.equal(state.messages.length, 1);
    assert.equal(state.messages[0].status, 'failed');
    assert.equal(state.error, 'Connection failed. Please try again.');
    assert.equal(state.loading, false);
});

test('theme switching updates the page even when local storage is unavailable', (t) => {
    const dataset = { theme: 'dark' };
    mockGlobal(t, 'document', { documentElement: { dataset } });
    const saved = [];
    mockGlobal(t, 'localStorage', {
        setItem: (key, value) => saved.push([key, value]),
    });
    const state = themeToggle();
    state.toggle();
    assert.equal(dataset.theme, 'light');
    assert.deepEqual(saved, [['finance-theme', 'light']]);
    globalThis.localStorage.setItem = () => { throw new Error('Storage blocked'); };
    state.toggle();
    assert.equal(dataset.theme, 'dark');
});

test('transaction details open with mouse and keyboard positioning', () => {
    const state = transactionsPage();
    const currentTarget = { getBoundingClientRect: () => ({ left: 10, bottom: 50 }) };
    state.openPop({ currentTarget, detail: 1, clientX: 100, clientY: 200 }, 42);
    assert.deepEqual([state.activePopupId, state.px, state.py], [42, 100, 200]);
    state.openPop({ currentTarget, detail: 0 }, 43);
    assert.deepEqual([state.activePopupId, state.px, state.py], [43, 34, 38]);
});
