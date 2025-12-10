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
            /* page scroll band */
        }

        body {
            background: linear-gradient(to bottom, #FFF2DF, #D3A376, #8C6E63);
            font-family: 'Inter', sans-serif;
        }


        .glass {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.4);
        }

        .msg-user {
            background: #D3A376;
            color: #3E2522;
        }


        .msg-bot {
            background: #FFE0B2;
            color: #3E2522;
        }


        .blue-btn {
            background: rgba(0, 140, 255, 0.6);
            border: 1px solid rgba(0, 140, 255, 0.9);
        }
        
    </style>
</head>

<body class="min-h-screen flex text-white">

    <!-- SEPARATE SIDEBAR -->
    @include('components.sidebar')

    <!-- MAIN CHAT -->
    <div class="flex-1 flex flex-col bg-[#FFF2DF] m-3 rounded-3xl shadow-xl overflow-hidden">


        <!-- HEADER -->
        <div class="p-1 flex justify-between items-center bg-[#FFF2DF] border-b border-[#D3A376]">
            <div class="flex items-center gap-3">
                <img src="https://cdn-icons-png.flaticon.com/512/4712/4712105.png" class="w-10 h-10">
                <h2 class="text-xl font-bold text-[#3E2522]">MomoBot 5.1</h2>
            </div>


            <!-- LOGIN AREA -->
            <div id="login-area">
                <button onclick="googleLogin()"
                    class="blue-btn px-4 py-2 rounded-xl hover:bg-blue-400/80 transition">
                    Sign in with Google
                </button>
            </div>

            <!-- LOGGED-IN USER -->
            <div id="user-info" class="hidden items-center gap-6">
                <img id="user-pic" class="w-10 h-10 rounded-full border border-white">
                <span id="user-name" class="font-semibold"></span>
            </div>
        </div>

        <!-- CHAT MESSAGES -->
        <div id="messages"
            class="flex-1 overflow-y-auto p-4 space-y-4 pb-32">
        </div>

        <!-- FIXED INPUT -->
        <div class="p-4 flex gap-3 bg-[#FFF2DF] border-t border-[#D3A376]">
            <input id="msg" placeholder="Type a message..."
                class="flex-1 px-4 py-3 rounded-xl bg-[#FFE0B2] text-[#3E2522] border border-[#D3A376] outline-none">

            <button onclick="sendMessage()" class="px-5 py-3 bg-[#D3A376] rounded-xl text-white hover:bg-[#c39168]">
                Send
            </button>
        </div>


    </div>
    <script src="https://cdn.jsdelivr.net/npm/showdown/dist/showdown.min.js"></script>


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

        const firebaseConfig = {
            apiKey: "AIzaSyDuPtRaZNU-MXvRUqTJzkkQKH-h2UqxLfQ",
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
                    loadMessages();
                })
                .catch(console.error);
        };

        function showLoggedInUI(user) {
            document.getElementById("login-area").classList.add("hidden");
            document.getElementById("user-info").classList.remove("hidden");
            document.getElementById("user-name").innerText = user.displayName;
            document.getElementById("user-pic").src = user.photoURL;
        }

        function saveUserToDB(user) {
            fetch("/save-user", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    firebase_uid: user.uid,
                    name: user.displayName,
                    email: user.email,
                    photo: user.photoURL
                })
            });
        }


        // -----------------------------------------------------------
        // 🔵 LOAD CHAT HISTORY
        // -----------------------------------------------------------
        function loadMessages() {
            fetch(`/messages/${firebaseUserId}`)
                .then(res => res.json())
                .then(messages => {
                    let box = document.getElementById("messages");
                    let converter = new showdown.Converter();
                    box.innerHTML = "";

                    messages.forEach(m => {
                        box.innerHTML += `
                    <div class="${m.sender === 'user' ? 'msg-user ml-auto text-right' : 'msg-bot mr-auto text-left'} p-3 rounded-xl max-w-[80%]">
                        ${converter.makeHtml(m.message)}
                    </div>
                `;
                    });

                    box.scrollTop = box.scrollHeight;
                });
        }


        // -----------------------------------------------------------
        // 🔵 AUTH STATE PERSISTENCE (refresh → stays logged in)
        // -----------------------------------------------------------
        onAuthStateChanged(auth, (user) => {
            if (user) {
                firebaseUserId = user.uid;
                showLoggedInUI(user);
                saveUserToDB(user);
                loadMessages();
            } else {
                firebaseUserId = null;
                document.getElementById("login-area").classList.remove("hidden");
                document.getElementById("user-info").classList.add("hidden");
            }
        });


        // -----------------------------------------------------------
        // 🔵 SEND MESSAGE
        // -----------------------------------------------------------
        window.sendMessage = function() {
            if (!firebaseUserId) {
                alert("Please sign in with Google first!");
                return;
            }

            let msg = document.getElementById("msg").value;
            if (!msg) return;

            let box = document.getElementById("messages");
            let converter = new showdown.Converter();

            // Show user message
            box.innerHTML += `
        <div class="msg-user p-3 rounded-xl ml-auto max-w-[80%]">
            ${converter.makeHtml(msg)}
        </div>
    `;
            box.scrollTop = box.scrollHeight;

            document.getElementById("msg").value = "";

            // Send to backend
            fetch("/chatbot", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        message: msg,
                        user_id: firebaseUserId
                    })
                })
                .then(res => res.json())
                .then(data => {
                    let htmlReply = converter.makeHtml(data.reply);

                    box.innerHTML += `
                <div class="msg-bot p-3 rounded-xl mr-auto max-w-[80%]">
                    ${htmlReply}
                </div>
            `;
                    box.scrollTop = box.scrollHeight;
                });
        };
    </script>


</body>

</html>