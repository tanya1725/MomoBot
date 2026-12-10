<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>MomoBot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <style>
        html,
        body {
            height: 100%;
            overflow: hidden;
        }

        body {
            background: #EEE7DE;
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        }

        .msg-user {
            background: #3E2522;
            color: #FFF8ED;
            border-radius: 18px 18px 4px 18px;
        }

        .msg-bot {
            background: #FFF;
            color: #3E2522;
            border: 1px solid #E8DDCF;
            border-radius: 18px 18px 18px 4px;
        }

        .recent-chat.active {
            background: rgba(211, 163, 118, 0.22);
            color: #FFF8ED;
        }

        .recent-chat {
            color: #DCCFC7;
        }

        #messages::-webkit-scrollbar,
        #recent-chats::-webkit-scrollbar {
            width: 6px;
        }

        #messages::-webkit-scrollbar-thumb,
        #recent-chats::-webkit-scrollbar-thumb {
            background: #CDBDB4;
            border-radius: 999px;
        }

        .message-content p {
            margin: 0.25rem 0;
        }

        .message-content pre {
            overflow-x: auto;
            background: #2f2926;
            color: white;
            padding: 0.75rem;
            border-radius: 0.75rem;
        }

        #mobile-menu-button {
            display: none;
        }

        #sidebar-backdrop {
            display: none;
        }

        @media (max-width: 767px) {
            html,
            body {
                height: 100dvh;
                width: 100%;
            }

            #app-sidebar {
                position: fixed;
                inset: 0 auto 0 0;
                z-index: 40;
                width: min(84vw, 18rem);
                height: 100dvh;
                transform: translateX(-100%);
                transition: transform 180ms ease-out;
            }

            #app-sidebar.is-open {
                transform: translateX(0);
            }

            #sidebar-backdrop {
                display: none;
                position: fixed;
                inset: 0;
                z-index: 30;
                background: rgb(24 17 14 / 48%);
            }

            #sidebar-backdrop.is-open {
                display: block;
            }

            #mobile-menu-button {
                display: grid;
            }
        }
    </style>
</head>

<body class="h-screen w-screen flex text-[#3E2522]">
    @include('components.sidebar')
    <button id="sidebar-backdrop" type="button" aria-label="Close navigation menu" onclick="closeSidebar()"></button>

    <main class="flex-1 min-w-0 h-screen flex flex-col bg-[#F7F4EF]">
        <header class="h-16 md:h-[72px] shrink-0 px-3 sm:px-5 md:px-8 flex items-center justify-between gap-2 border-b border-[#DED4C8] bg-white/80 backdrop-blur">
            <div class="flex min-w-0 items-center gap-2 sm:gap-3">
                <button id="mobile-menu-button" type="button" onclick="openSidebar()" class="h-10 w-10 shrink-0 place-items-center rounded-xl text-[#3E2522] hover:bg-[#F2E4D2]" aria-label="Open navigation menu">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16" /></svg>
                </button>
                <div class="hidden sm:grid w-10 h-10 shrink-0 rounded-full bg-[#F2E4D2] place-items-center text-xl">☕</div>
                <div>
                    <h2 class="truncate font-bold text-sm sm:text-base text-[#3E2522]">MomoBot 5.1</h2>
                    <p class="hidden sm:block text-xs text-[#8C7C72]">Online assistant</p>
                </div>
            </div>

            <div id="login-area">
                <button onclick="googleLogin()"
                    class="px-3 sm:px-4 py-2.5 rounded-xl bg-[#4285F4] text-white text-xs sm:text-sm font-semibold hover:bg-[#3367D6] transition shadow-sm whitespace-nowrap">
                    <span class="sm:hidden">Sign in</span><span class="hidden sm:inline">Sign in with Google</span>
                </button>
            </div>

            <div id="user-info" class="hidden items-center justify-end gap-2 sm:gap-3 min-w-0 sm:min-w-[190px]">
                <div class="text-right leading-tight">
                    <span id="user-name" class="block max-w-[100px] sm:max-w-[150px] truncate text-xs sm:text-sm font-semibold text-[#3E2522]"></span>
                    <span class="hidden sm:block mt-0.5 text-xs text-[#8C7C72]">Signed in</span>
                </div>
                <img id="user-pic" class="w-9 h-9 sm:w-10 sm:h-10 shrink-0 rounded-full object-cover border-2 border-white shadow"
                    alt="Profile">
            </div>
        </header>

        <div id="messages" class="flex-1 overflow-y-auto px-3 sm:px-5 md:px-10 py-4 sm:py-7 space-y-3 sm:space-y-4">
            <div id="welcome-message" class="h-full min-h-52 flex items-center justify-center">
                <div class="text-center max-w-md">
                    <div class="w-16 h-16 mx-auto mb-4 rounded-3xl bg-[#EAD9C4] grid place-items-center text-3xl">☕
                    </div>
                    <h3 class="text-xl font-bold mb-2">How can I help you today?</h3>
                    <p class="text-sm text-[#8C7C72]">Ask a question, start a conversation, or sign in to continue.
                    </p>
                </div>
            </div>
        </div>

        <div class="shrink-0 px-3 sm:px-4 md:px-8 pt-3 sm:py-4 pb-[max(0.75rem,env(safe-area-inset-bottom))] bg-[#F7F4EF] border-t border-[#DED4C8]">
            <div class="max-w-5xl mx-auto flex items-end gap-2 sm:gap-3 rounded-2xl border border-[#D7CBBB] bg-white p-1.5 sm:p-2 shadow-sm focus-within:border-[#B88D67] focus-within:ring-2 focus-within:ring-[#D3A376]/20">
                <textarea id="msg" rows="1" placeholder="Message MomoBot..."
                    class="flex-1 min-w-0 resize-none max-h-32 min-h-10 px-2 sm:px-3 py-2 bg-transparent outline-none text-base sm:text-sm text-[#3E2522] placeholder:text-[#AFA296]"></textarea>
                <button id="send-button" type="button" onclick="sendMessage()"
                    class="shrink-0 w-10 h-10 rounded-xl bg-[#3E2522] text-white hover:bg-[#5A3D38] transition grid place-items-center"
                    aria-label="Send message">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" /></svg>
                </button>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/showdown/dist/showdown.min.js"></script>

    <script>
        function openSidebar() {
            document.getElementById("app-sidebar").classList.add("is-open");
            document.getElementById("sidebar-backdrop").classList.add("is-open");
        }

        function closeSidebar() {
            document.getElementById("app-sidebar").classList.remove("is-open");
            document.getElementById("sidebar-backdrop").classList.remove("is-open");
        }
    </script>


    <!-- FIREBASE AUTH -->
    <script type="module">
        import {
            initializeApp
        } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-app.js";
        import {
            onAuthStateChanged,
            signOut
        } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-auth.js";
        import {
            getAuth,
            GoogleAuthProvider,
            signInWithPopup
        } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-auth.js";

        let firebaseUserId = null;
        let isNewChat = false;
        let activeChatId = null;
        let activeChatMessages = [];

        const firebaseConfig = {
            apiKey: @json(config('services.firebase.web_api_key')),
            authDomain: "momobot-8c9b0.firebaseapp.com",
            projectId: "momobot-8c9b0",
            storageBucket: "momobot-8c9b0.firebasestorage.app",
            messagingSenderId: "593723652090",
            appId: "1:593723652090:web:814a0f39e4c44d644e9643",
            measurementId: "G-Z45D9GMX44"
        };

        const app = initializeApp(firebaseConfig);
        const auth = getAuth(app);
        const provider = new GoogleAuthProvider();

        async function firebaseRequestHeaders(json = false) {
            const user = auth.currentUser;
            if (!user) throw new Error("Please sign in with Google before continuing.");

            const headers = {
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                "Authorization": `Bearer ${await user.getIdToken()}`
            };
            if (json) headers["Content-Type"] = "application/json";
            return headers;
        }

        // -----------------------------------------------------------
        // 🔵 LOGIN FUNCTION
        // -----------------------------------------------------------
        window.googleLogin = function() {
            signInWithPopup(auth, provider)
                .then(result => {
                    const user = result.user;
                    firebaseUserId = user.uid;

                    showLoggedInUI(user);

                    saveUserToDB(user);
                    isNewChat = true;
                    activeChatId = `chat_${Date.now()}`;
                    activeChatMessages = [];
                    updateRecentChats();
                })
                .catch(console.error);
        };

        function showLoggedInUI(user) {
            document.getElementById("login-area").classList.add("hidden");
            document.getElementById("user-info").classList.remove("hidden");
            document.getElementById("user-info").classList.add("flex");
            document.getElementById("user-name").innerText = user.displayName;
            document.getElementById("user-pic").src = user.photoURL;
        }

        function saveUserToDB(user) {
            user.getIdToken().then(idToken => fetch("/save-user", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                    "Authorization": `Bearer ${idToken}`
                },
                body: JSON.stringify({})
            })).then(async response => {
                if (!response.ok) throw new Error("Could not save your verified account.");
            }).catch(error => {
                console.error(error);
            });
        }


        // -----------------------------------------------------------
        // 🔵 LOAD CHAT HISTORY
        // -----------------------------------------------------------
        function loadMessages() {
            if (!firebaseUserId) return;
            updateRecentChats();

            if (isNewChat) return;

            const chats = JSON.parse(localStorage.getItem("momobot_recent_chats") || "[]");
            const chat = chats.find(item => item.id === activeChatId);
            if (!chat) return;

            const box = document.getElementById("messages");
            const converter = new showdown.Converter();
            box.innerHTML = "";

            chat.messages.forEach(m => {
                box.insertAdjacentHTML("beforeend", `
                    <div class="flex ${m.sender === 'user' ? 'justify-end' : 'justify-start'}">
                        <div class="${m.sender === 'user' ? 'msg-user' : 'msg-bot'} px-4 py-3 max-w-[78%] shadow-sm">
                            <div class="message-content text-sm leading-relaxed">${converter.makeHtml(m.message)}</div>
                        </div>
                    </div>
                `);
            });

            box.scrollTop = box.scrollHeight;
        }

        function updateRecentChats() {
            const container = document.getElementById("recent-chats");
            const chats = JSON.parse(localStorage.getItem("momobot_recent_chats") || "[]");

            if (!chats.length) {
                container.innerHTML = '<p class="px-3 py-2 text-sm text-[#A99186]">No recent chats</p>';
                return;
            }

            container.innerHTML = "";
            chats.forEach(chat => {
                container.insertAdjacentHTML("beforeend", `
                    <button type="button" onclick="openRecentChat('${chat.id}'); closeSidebar()" class="recent-chat ${chat.id === activeChatId ? 'active' : ''} w-full text-left px-3 py-2.5 rounded-lg text-sm truncate hover:bg-white/10 transition">
                        ${chat.title.replace(/[<>]/g, '')}
                    </button>
                `);
            });
        }

        window.openRecentChat = function(chatId) {
            isNewChat = false;
            activeChatId = chatId;
            const chats = JSON.parse(localStorage.getItem("momobot_recent_chats") || "[]");
            const chat = chats.find(item => item.id === chatId);
            activeChatMessages = chat?.messages ? [...chat.messages] : [];
            updateRecentChats();
            loadMessages();
        };

        window.newChat = function() {
            isNewChat = true;
            activeChatId = `chat_${Date.now()}`;
            activeChatMessages = [];
            updateRecentChats();
            document.getElementById("messages").innerHTML = `
                <div class="h-full min-h-52 flex items-center justify-center">
                    <div class="text-center max-w-md">
                        <div class="w-16 h-16 mx-auto mb-4 rounded-3xl bg-[#EAD9C4] grid place-items-center text-3xl">☕</div>
                        <h3 class="text-xl font-bold mb-2">New conversation</h3>
                        <p class="text-sm text-[#8C7C72]">Send a message to start chatting.</p>
                    </div>
                </div>`;
            document.getElementById("msg").focus();
        };

        window.logoutUser = function() {
            signOut(auth).catch(console.error);
        };

        onAuthStateChanged(auth, (user) => {
            if (user) {
                firebaseUserId = user.uid;
                showLoggedInUI(user);
                saveUserToDB(user);
                isNewChat = true;
                activeChatId = `chat_${Date.now()}`;
                activeChatMessages = [];
                updateRecentChats();
                document.getElementById("messages").innerHTML = `
                    <div class="h-full min-h-52 flex items-center justify-center">
                        <div class="text-center max-w-md">
                            <div class="w-16 h-16 mx-auto mb-4 rounded-3xl bg-[#EAD9C4] grid place-items-center text-3xl">☕</div>
                            <h3 class="text-xl font-bold mb-2">How can I help you today?</h3>
                            <p class="text-sm text-[#8C7C72]">Send a message to start chatting.</p>
                        </div>
                    </div>`;
            } else {
                firebaseUserId = null;
                document.getElementById("login-area").classList.remove("hidden");
                document.getElementById("user-info").classList.add("hidden");
                document.getElementById("recent-chats").innerHTML = '<p class="px-3 py-2 text-sm text-[#A99186]">Sign in to see chats</p>';
            }
        });

        // -----------------------------------------------------------
        // 🔵 SEND MESSAGE
        // -----------------------------------------------------------
        window.sendMessage = async function() {
            if (!firebaseUserId) {
                alert("Please sign in with Google first!");
                return;
            }

            if (!activeChatId) {
                activeChatId = `chat_${Date.now()}`;
                isNewChat = true;
                activeChatMessages = [];
            }

            const input = document.getElementById("msg");
            const msg = input.value.trim();
            if (!msg) return;

            const box = document.getElementById("messages");
            const converter = new showdown.Converter();

            box.insertAdjacentHTML("beforeend", `
                <div class="flex justify-end">
                    <div class="msg-user px-4 py-3 max-w-[78%] shadow-sm">
                        <div class="message-content text-sm leading-relaxed">${converter.makeHtml(msg)}</div>
                    </div>
                </div>
            `);

            input.value = "";
            input.style.height = "auto";
            box.scrollTop = box.scrollHeight;

            fetch("/chatbot", {
                method: "POST",
                headers: await firebaseRequestHeaders(true),
                body: JSON.stringify({ message: msg })
            })
            .then(async res => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.reply || `Server Error (${res.status})`);
                return data;
            })
            .then(data => {
                const reply = data.reply || "Server Error: No response from MomoBot.";
                box.insertAdjacentHTML("beforeend", `
                    <div class="flex justify-start">
                        <div class="msg-bot px-4 py-3 max-w-[78%] shadow-sm">
                            <div class="message-content text-sm leading-relaxed">${converter.makeHtml(reply)}</div>
                        </div>
                    </div>
                `);
                box.scrollTop = box.scrollHeight;
                saveActiveChat(msg, reply);
            })
            .catch(error => {
                box.insertAdjacentHTML("beforeend", `<div class="flex justify-start"><div class="msg-bot px-4 py-3 max-w-[78%] text-red-700">${converter.makeHtml(error.message || 'Unable to reach MomoBot. Please try again.')}</div></div>`);
            });
        };

        function saveActiveChat(userMessage, botMessage = null) {
            if (userMessage) activeChatMessages.push({ sender: "user", message: userMessage });
            if (botMessage) activeChatMessages.push({ sender: "bot", message: botMessage });

            const chats = JSON.parse(localStorage.getItem("momobot_recent_chats") || "[]");
            const existingIndex = chats.findIndex(chat => chat.id === activeChatId);
            const firstUserMessage = activeChatMessages.find(m => m.sender === "user")?.message || "New chat";
            const chat = {
                id: activeChatId,
                title: firstUserMessage.length > 28 ? firstUserMessage.slice(0, 28) + "..." : firstUserMessage,
                messages: activeChatMessages
            };

            if (existingIndex >= 0) chats[existingIndex] = chat;
            else chats.unshift(chat);

            localStorage.setItem("momobot_recent_chats", JSON.stringify(chats.slice(0, 8)));
            updateRecentChats();
        }

        const messageInput = document.getElementById("msg");
        messageInput.addEventListener("keydown", (event) => {
            if (event.key === "Enter" && !event.shiftKey) {
                event.preventDefault();
                sendMessage();
            }
        });
        messageInput.addEventListener("input", () => {
            messageInput.style.height = "auto";
            messageInput.style.height = Math.min(messageInput.scrollHeight, 128) + "px";
        });
    </script>


</body>

</html>