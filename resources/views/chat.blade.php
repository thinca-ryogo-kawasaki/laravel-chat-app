<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Prism チャットサンプル</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "Hiragino Sans", "Noto Sans JP", sans-serif;
            background: #f5f5f7;
            color: #1d1d1f;
        }
        .wrapper {
            display: flex;
            height: 100vh;
        }
        .sidebar {
            width: 250px;
            background: #fff;
            border-right: 1px solid #e5e5ea;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }
        .sidebar-header {
            padding: 16px 20px;
            font-weight: 600;
            font-size: 14px;
            border-bottom: 1px solid #e5e5ea;
        }
        .conversations-list {
            flex: 1;
            overflow-y: auto;
            padding: 8px;
        }
        .conversation-item {
            padding: 12px 16px;
            margin: 4px 0;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.2s;
            display: flex;
            justify-content: space-between;
            align-items: center;
            group: true;
        }
        .conversation-item:hover {
            background: #f5f5f7;
        }
        .conversation-item.active {
            background: #007aff;
            color: #fff;
        }
        .conversation-item .title {
            flex: 1;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .conversation-item .delete-btn {
            background: none;
            border: none;
            color: #999;
            cursor: pointer;
            padding: 4px 8px;
            font-size: 16px;
            display: none;
        }
        .conversation-item:hover .delete-btn {
            display: block;
        }
        .conversation-item.active .delete-btn {
            color: #fff;
        }
        .new-chat-btn {
            padding: 12px 16px;
            margin: 8px;
            background: #007aff;
            color: #fff;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
        }
        .new-chat-btn:hover {
            background: #0051d5;
        }
        .container {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        header {
            padding: 16px 20px;
            background: #fff;
            border-bottom: 1px solid #e5e5ea;
            font-weight: 600;
            font-size: 18px;
        }
        header small { font-weight: 400; color: #8e8e93; margin-left: 8px; font-size: 13px; }
        #messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .msg { max-width: 80%; padding: 10px 14px; border-radius: 16px; line-height: 1.5; white-space: pre-wrap; word-break: break-word; }
        .msg.user { align-self: flex-end; background: #007aff; color: #fff; border-bottom-right-radius: 4px; }
        .msg.assistant { align-self: flex-start; background: #fff; border: 1px solid #e5e5ea; border-bottom-left-radius: 4px; }
        .msg.error { align-self: center; background: #ffe5e5; color: #c00; border: 1px solid #ffb3b3; font-size: 14px; }
        .msg.typing { color: #8e8e93; font-style: italic; }
        form {
            display: flex;
            gap: 8px;
            padding: 12px 20px;
            background: #fff;
            border-top: 1px solid #e5e5ea;
        }
        #input {
            flex: 1;
            padding: 12px 14px;
            border: 1px solid #d1d1d6;
            border-radius: 20px;
            font-size: 15px;
            resize: none;
            outline: none;
            font-family: inherit;
        }
        #input:focus { border-color: #007aff; }
        button {
            padding: 0 20px;
            border: none;
            border-radius: 20px;
            background: #007aff;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }
        button:disabled { background: #b0c4de; cursor: not-allowed; }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="sidebar">
            <button class="new-chat-btn" id="new-chat-btn">新規チャット</button>
            <div class="sidebar-header">会話履歴</div>
            <div class="conversations-list" id="conversations-list"></div>
        </div>
        <div class="container">
            <header>Prism チャットサンプル <small>Anthropic Claude × Laravel</small></header>
            <div id="messages">
                <div class="msg assistant">こんにちは！何でも聞いてください。</div>
            </div>
            <form id="chat-form">
                <textarea id="input" rows="1" placeholder="メッセージを入力..." autocomplete="off"></textarea>
                <button type="submit" id="send-btn">送信</button>
            </form>
        </div>
    </div>

    <script>
        const messagesEl = document.getElementById('messages');
        const form = document.getElementById('chat-form');
        const input = document.getElementById('input');
        const sendBtn = document.getElementById('send-btn');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const conversationsList = document.getElementById('conversations-list');
        const newChatBtn = document.getElementById('new-chat-btn');

        let currentConversationId = null;

        function addMessage(text, type) {
            const div = document.createElement('div');
            div.className = 'msg ' + type;
            div.textContent = text;
            messagesEl.appendChild(div);
            messagesEl.scrollTop = messagesEl.scrollHeight;
            return div;
        }

        async function loadConversations() {
            try {
                const res = await fetch('{{ route('conversations') }}');
                const conversations = await res.json();
                renderConversations(conversations);
            } catch (err) {
                console.error('Failed to load conversations:', err);
            }
        }

        function renderConversations(conversations) {
            conversationsList.innerHTML = '';
            conversations.forEach(conv => {
                const item = document.createElement('div');
                item.className = 'conversation-item' + (currentConversationId === conv.id ? ' active' : '');
                item.innerHTML = `
                    <span class="title">${conv.title || 'Untitled'}</span>
                    <button class="delete-btn" data-id="${conv.id}">×</button>
                `;
                item.querySelector('.title').addEventListener('click', () => loadConversation(conv.id));
                item.querySelector('.delete-btn').addEventListener('click', (e) => {
                    e.stopPropagation();
                    deleteConversation(conv.id);
                });
                conversationsList.appendChild(item);
            });
        }

        async function loadConversation(conversationId) {
            try {
                const res = await fetch(`/api/conversations/${conversationId}`);
                const data = await res.json();
                currentConversationId = conversationId;
                messagesEl.innerHTML = '';

                data.messages.forEach(msg => {
                    addMessage(msg.content, msg.role);
                });

                loadConversations();
            } catch (err) {
                console.error('Failed to load conversation:', err);
            }
        }

        async function deleteConversation(conversationId) {
            if (!confirm('この会話を削除しますか？')) return;

            try {
                const res = await fetch(`/api/conversations/${conversationId}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                });

                if (res.ok) {
                    if (currentConversationId === conversationId) {
                        currentConversationId = null;
                        messagesEl.innerHTML = '<div class="msg assistant">こんにちは！何でも聞いてください。</div>';
                    }
                    loadConversations();
                }
            } catch (err) {
                console.error('Failed to delete conversation:', err);
            }
        }

        newChatBtn.addEventListener('click', () => {
            currentConversationId = null;
            messagesEl.innerHTML = '<div class="msg assistant">こんにちは！何でも聞いてください。</div>';
            loadConversations();
        });

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const message = input.value.trim();
            if (!message) return;

            addMessage(message, 'user');
            input.value = '';
            sendBtn.disabled = true;
            const typing = addMessage('入力中...', 'assistant typing');

            try {
                const res = await fetch('{{ route('chat.send') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        message,
                        conversation_id: currentConversationId,
                    }),
                });
                const data = await res.json();
                typing.remove();

                if (res.ok) {
                    currentConversationId = data.conversation_id;
                    addMessage(data.reply, 'assistant');
                    loadConversations();
                } else {
                    addMessage(data.error || 'エラーが発生しました', 'error');
                }
            } catch (err) {
                typing.remove();
                addMessage('通信エラー: ' + err.message, 'error');
            } finally {
                sendBtn.disabled = false;
                input.focus();
            }
        });

        // Enterで送信、Shift+Enterで改行
        input.addEventListener('keydown', (e) => {
            if (e.isComposing || e.keyCode === 229) {
                return;
            }
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                form.requestSubmit();
            }
        });

        // ページ読み込み時に会話履歴を読み込む
        loadConversations();
    </script>
</body>
</html>
