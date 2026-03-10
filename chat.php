<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Chat Assistant</title>
    <link rel="icon" href="logo2.jpeg" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        #chat-window { height: 70vh; overflow-y: auto; background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 1rem; }
        .message { margin-bottom: 1rem; padding: 0.75rem 1rem; border-radius: 12px; max-width: 85%; word-wrap: break-word; }
        .user-message { background: #dcfce7; align-self: flex-end; margin-left: auto; }
        .bot-message { background: #f3f4f6; align-self: flex-start; }
        #chat-input { border: 1px solid #d1d5db; border-radius: 8px; padding: 0.75rem; }
        #chat-input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.3); }
    </style>
</head>
<body class="flex flex-col items-center justify-center min-h-screen p-4">
    <div class="w-full max-w-3xl bg-white shadow-2xl rounded-2xl overflow-hidden">
        <div class="bg-blue-600 text-white p-4 text-center font-bold text-xl">
            AI Chat Assistant – College Billing System
        </div>
        <div id="chat-window" class="flex flex-col p-4"></div>
        <div class="p-4 border-t flex gap-2">
            <input id="chat-input" class="flex-1" placeholder="Type a command... (e.g., open invoice 1)" autofocus>
            <button id="send-btn" class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-paper-plane"></i> Send
            </button>
        </div>
    </div>

    <script>
        const chatWindow = document.getElementById('chat-window');
        const chatInput = document.getElementById('chat-input');
        const sendBtn = document.getElementById('send-btn');

        function addMessage(html, isUser = false) {
            const div = document.createElement('div');
            div.className = `message ${isUser ? 'user-message' : 'bot-message'}`;
            div.innerHTML = html.replace(/\n/g, '<br>');
            chatWindow.appendChild(div);
            chatWindow.scrollTop = chatWindow.scrollHeight;
        }

        async function sendMessage() {
            const text = chatInput.value.trim();
            if (!text) return;

            addMessage(text, true);
            chatInput.value = '';

            const response = await fetch('chat_handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `message=${encodeURIComponent(text)}`
            });

            const data = await response.json();
            addMessage(data.reply);

            // Auto-open invoice if URL is provided
            if (data.open_url) {
                window.open(data.open_url, '_blank');
            }
        }

        sendBtn.addEventListener('click', sendMessage);
        chatInput.addEventListener('keypress', e => {
            if (e.key === 'Enter') sendMessage();
        });

        // Welcome message
        addMessage("Hello! I'm your AI assistant.<br>Type <strong>help</strong> to see all commands.<br>Try: <strong>open invoice 1</strong>");
    </script>
</body>
</html>