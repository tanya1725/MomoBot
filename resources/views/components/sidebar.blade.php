<aside id="app-sidebar" class="w-72 shrink-0 h-screen bg-[#302019] text-[#FFF8ED] flex flex-col border-r border-white/10">
    <div class="px-5 py-5 border-b border-white/10">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-[#D3A376] text-[#302019] grid place-items-center text-xl shadow-lg">☕</div>
            <div>
                <h1 class="text-lg font-bold tracking-tight">MomoBot</h1>
                <p class="text-xs text-[#CDBDB4]">Your AI assistant</p>
            </div>
        </div>
    </div>

    <div class="p-4">
        <button type="button" onclick="newChat(); closeSidebar()"
            class="w-full h-11 rounded-xl bg-[#FFF2DF] text-[#3E2522] font-semibold shadow-sm hover:bg-white transition flex items-center justify-center gap-2">
            <span class="text-xl leading-none">+</span>
            <span>New chat</span>
        </button>
    </div>

    <div class="px-4 pb-4">
        <a href="/pricing"
            class="w-full h-11 rounded-xl border border-[#D3A376]/60 text-[#FFF8ED] font-semibold hover:bg-white/10 transition flex items-center justify-center gap-2">
            <span aria-hidden="true">✦</span>
            <span>Pricing</span>
        </a>
    </div>

    <div class="flex-1 min-h-0 px-3 pb-3">
        <p class="px-2 mb-2 text-[11px] uppercase tracking-[0.16em] text-[#A99186]">Recent chats</p>
        <div id="recent-chats" class="space-y-1 overflow-y-auto max-h-full">
            <p id="recent-empty" class="px-3 py-2 text-sm text-[#A99186]">Sign in to see chats</p>
        </div>
    </div>

    <div class="p-4 border-t border-white/10">
        <button type="button" onclick="logoutUser(); closeSidebar()"
            class="w-full px-4 py-2.5 rounded-xl text-sm text-[#DCCFC7] border border-white/10 hover:bg-white/10 transition">
            Log out
        </button>
    </div>
</aside>
