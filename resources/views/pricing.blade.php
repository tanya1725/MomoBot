<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Plans and Pricing · MomoBot</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
</head>

<body class="min-h-screen bg-[#EEE7DE] font-sans text-[#3E2522]">
    <header class="border-b border-[#DED4C8] bg-white/90">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <a href="/chat" class="flex items-center gap-3" aria-label="MomoBot home">
                <span class="grid h-10 w-10 place-items-center rounded-2xl bg-[#D3A376] text-xl">☕</span>
                <span class="font-bold">MomoBot</span>
            </a>
            <div class="flex items-center gap-3">
                <span id="account-name" class="hidden max-w-40 truncate text-sm text-[#76675E]"></span>
                <button id="login-button" type="button" onclick="pricingLogin()"
                    class="rounded-xl bg-[#3E2522] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#5A3D38]">
                    Sign in with Google
                </button>
                <button id="logout-button" type="button" onclick="pricingLogout()"
                    class="hidden rounded-xl border border-[#D7CBBB] px-4 py-2.5 text-sm font-semibold hover:bg-[#F7F4EF]">
                    Sign out
                </button>
                <a href="/chat" class="hidden text-sm font-semibold text-[#6F5748] hover:underline sm:inline">
                    Back to chat
                </a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
        <div class="mx-auto mb-9 max-w-2xl text-center">
            <p class="mb-2 text-sm font-bold uppercase tracking-[0.18em] text-[#A87955]">Simple plans</p>
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Choose the plan that fits you</h1>
            <p class="mt-3 text-[#76675E]">Sign in before subscribing. Paid plans renew automatically; you can cancel renewal any time.</p>
            <p id="account-status" class="mt-4 min-h-6 text-sm font-medium text-[#6F5748]" role="status" aria-live="polite">
                Sign in to view your current plan and question usage.
            </p>
        </div>

        <section class="grid gap-5 md:grid-cols-3" aria-label="Available MomoBot plans">
            <article class="flex flex-col rounded-3xl border border-[#DED4C8] bg-white p-6 shadow-sm">
                <div>
                    <h2 class="text-xl font-bold">Basic</h2>
                    <p class="mt-2 text-sm text-[#76675E]">For everyday questions</p>
                    <p class="mt-6 text-4xl font-bold">₹0 <span class="text-base font-medium text-[#8C7C72]">/ forever</span></p>
                    <ul class="mt-6 space-y-3 text-sm text-[#5E514A]">
                        <li>✓ Up to 10 questions per day</li>
                        <li>✓ Sign in with Google</li>
                    </ul>
                </div>
                <button type="button" onclick="useBasicPlan()"
                    class="mt-8 w-full rounded-xl border border-[#D7CBBB] px-4 py-3 font-semibold hover:bg-[#F7F4EF]">
                    Continue with Basic
                </button>
            </article>

            <article class="relative flex flex-col rounded-3xl border-2 border-[#B88D67] bg-white p-6 shadow-md">
                <span class="absolute -top-3 left-6 rounded-full bg-[#B88D67] px-3 py-1 text-xs font-bold text-white">POPULAR</span>
                <div>
                    <h2 class="text-xl font-bold">Advanced</h2>
                    <p class="mt-2 text-sm text-[#76675E]">For regular use</p>
                    <p class="mt-6 text-4xl font-bold">₹49 <span class="text-base font-medium text-[#8C7C72]">/ year</span></p>
                    <ul class="mt-6 space-y-3 text-sm text-[#5E514A]">
                        <li>✓ Up to 50 questions per day</li>
                        <li>✓ Renews yearly for up to 5 years</li>
                        <li>✓ Re-authorize after 5 years to continue</li>
                        <li>✓ Cancel renewal any time</li>
                    </ul>
                </div>
                <button id="advanced-button" type="button" onclick="subscribeToPlan('advanced')"
                    class="mt-8 w-full rounded-xl bg-[#3E2522] px-4 py-3 font-semibold text-white hover:bg-[#5A3D38] disabled:cursor-not-allowed disabled:opacity-50">
                    Get Advanced
                </button>
            </article>

            <article class="flex flex-col rounded-3xl border border-[#DED4C8] bg-white p-6 shadow-sm">
                <div>
                    <h2 class="text-xl font-bold">Enterprise</h2>
                    <p class="mt-2 text-sm text-[#76675E]">For unlimited daily questions</p>
                    <p class="mt-6 text-4xl font-bold">₹199 <span class="text-base font-medium text-[#8C7C72]">/ year</span></p>
                    <ul class="mt-6 space-y-3 text-sm text-[#5E514A]">
                        <li>✓ Unlimited questions per day</li>
                        <li>✓ Renews yearly for up to 5 years</li>
                        <li>✓ Re-authorize after 5 years to continue</li>
                        <li>✓ Cancel renewal any time</li>
                    </ul>
                </div>
                <button id="enterprise-button" type="button" onclick="subscribeToPlan('enterprise')"
                    class="mt-8 w-full rounded-xl border border-[#D7CBBB] px-4 py-3 font-semibold hover:bg-[#F7F4EF] disabled:cursor-not-allowed disabled:opacity-50">
                    Get Enterprise
                </button>
            </article>
        </section>

        <div class="mx-auto mt-7 max-w-2xl text-center">
            <button id="cancel-plan-button" type="button" onclick="cancelSubscription()"
                class="hidden rounded-xl border border-[#B88D67] px-4 py-2.5 text-sm font-semibold hover:bg-white">
                Cancel auto-renewal
            </button>
            <p id="payment-status" class="mt-3 min-h-6 text-sm text-[#6F5748]" role="status" aria-live="polite"></p>
            <p class="mt-4 text-xs text-[#8C7C72]">Payments are securely processed by Razorpay. Your account is upgraded after Razorpay confirms the subscription.</p>
        </div>
    </main>

    <script type="module">
        import { initializeApp } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-app.js";
        import {
            getAuth,
            GoogleAuthProvider,
            onAuthStateChanged,
            signInWithPopup,
            signOut
        } from "https://www.gstatic.com/firebasejs/10.12.0/firebase-auth.js";

        const firebaseConfig = {
            apiKey: @json(config('services.firebase.web_api_key')),
            authDomain: "momobot-8c9b0.firebaseapp.com",
            projectId: "momobot-8c9b0",
            storageBucket: "momobot-8c9b0.firebasestorage.app",
            messagingSenderId: "593723652090",
            appId: "1:593723652090:web:814a0f39e4c44d644e9643",
            measurementId: "G-Z45D9GMX44"
        };
        const auth = getAuth(initializeApp(firebaseConfig));
        const provider = new GoogleAuthProvider();

        async function authHeaders(json = false) {
            if (!auth.currentUser) throw new Error("Please sign in before continuing.");

            const headers = {
                "Accept": "application/json",
                "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content,
                "Authorization": `Bearer ${await auth.currentUser.getIdToken()}`
            };
            if (json) headers["Content-Type"] = "application/json";
            return headers;
        }

        function setPaymentStatus(message) {
            document.getElementById("payment-status").textContent = message;
        }

        async function syncUser(user) {
            const response = await fetch("/save-user", {
                method: "POST",
                headers: await authHeaders(true),
                body: JSON.stringify({})
            });
            if (!response.ok) throw new Error("Could not verify your account with MomoBot.");
            document.getElementById("account-name").textContent = user.displayName || user.email || "Signed in";
            document.getElementById("account-name").classList.remove("hidden");
            document.getElementById("login-button").classList.add("hidden");
            document.getElementById("logout-button").classList.remove("hidden");
            await refreshAccount();
        }

        async function refreshAccount() {
            const response = await fetch("/api/account", { headers: await authHeaders() });
            const account = await response.json().catch(() => ({}));
            if (!response.ok) throw new Error(account.error || "Unable to load your plan.");

            const limit = account.daily_limit === null
                ? "Unlimited questions/day"
                : `${account.questions_used_today}/${account.daily_limit} questions used today`;
            const renewal = account.subscription?.cancel_at_cycle_end ? " · Auto-renewal off" : "";
            document.getElementById("account-status").textContent =
                `Current plan: ${account.plan_name} · ${limit}${renewal}`;

            const hasOpenSubscription = account.subscription
                && ["created", "authenticated", "active", "pending", "halted", "paused"].includes(account.subscription.status);
            for (const plan of ["advanced", "enterprise"]) {
                const button = document.getElementById(`${plan}-button`);
                const canResumeCheckout = account.subscription?.status === "created"
                    && account.subscription.plan_key === plan;
                button.textContent = `Get ${plan === "advanced" ? "Advanced" : "Enterprise"}`;
                button.disabled = Boolean(hasOpenSubscription && !canResumeCheckout);
                if (canResumeCheckout) button.textContent = `Continue ${plan === "advanced" ? "Advanced" : "Enterprise"} checkout`;
            }

            const cancelButton = document.getElementById("cancel-plan-button");
            cancelButton.dataset.pendingCheckout = String(account.subscription?.status === "created");
            cancelButton.textContent = account.subscription?.status === "created"
                ? "Cancel pending checkout"
                : "Cancel auto-renewal";
            cancelButton.classList.toggle(
                "hidden",
                !hasOpenSubscription || account.subscription.cancel_at_cycle_end
            );
        }

        window.pricingLogin = function() {
            signInWithPopup(auth, provider)
                .catch(error => setPaymentStatus(error.message || "Google sign-in failed."));
        };

        window.pricingLogout = function() {
            signOut(auth).catch(error => setPaymentStatus(error.message || "Could not sign out."));
        };

        window.useBasicPlan = function() {
            if (!auth.currentUser) {
                setPaymentStatus("Please sign in first to use the Basic plan.");
                return;
            }
            window.location.href = "/chat";
        };

        window.subscribeToPlan = async function(plan) {
            setPaymentStatus("Starting secure checkout...");

            try {
                if (!auth.currentUser) throw new Error("Please sign in before subscribing.");
                if (typeof window.Razorpay !== "function") {
                    throw new Error("Razorpay Checkout did not load. Refresh the page and try again.");
                }

                const response = await fetch("/api/create-subscription", {
                    method: "POST",
                    headers: await authHeaders(true),
                    body: JSON.stringify({ plan })
                });
                const subscription = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(subscription.error || "Unable to start checkout.");

                const checkout = new window.Razorpay({
                    key: subscription.key_id,
                    subscription_id: subscription.subscription_id,
                    name: "MomoBot",
                    description: subscription.description,
                    prefill: { email: subscription.email || auth.currentUser.email || "" },
                    handler: async function(payment) {
                        setPaymentStatus("Verifying payment and activating your plan...");

                        try {
                            const verifyResponse = await fetch("/api/verify-subscription", {
                                method: "POST",
                                headers: await authHeaders(true),
                                body: JSON.stringify({
                                    razorpay_payment_id: payment.razorpay_payment_id,
                                    razorpay_subscription_id: payment.razorpay_subscription_id,
                                    razorpay_signature: payment.razorpay_signature
                                })
                            });
                            const result = await verifyResponse.json().catch(() => ({}));
                            if (!verifyResponse.ok || !result.success) {
                                throw new Error(result.error || "Payment verification failed.");
                            }
                            setPaymentStatus(result.message);
                            await refreshAccount();
                        } catch (error) {
                            setPaymentStatus(error.message || "Unable to verify payment.");
                        }
                    },
                    modal: {
                        ondismiss: function() {
                            setPaymentStatus("Checkout was cancelled.");
                        }
                    },
                    theme: { color: "#3E2522" }
                });
                checkout.on("payment.failed", response => {
                    const error = response.error || {};
                    const details = [error.description, error.reason, error.code].filter(Boolean).join(" · ");
                    setPaymentStatus(details || "Payment failed. Please try again.");
                });
                checkout.open();
            } catch (error) {
                setPaymentStatus(error.message || "Unable to start checkout.");
            }
        };

        window.cancelSubscription = async function() {
            const isPendingCheckout = document.getElementById("cancel-plan-button").dataset.pendingCheckout === "true";
            const confirmation = isPendingCheckout
                ? "Cancel this pending checkout? You can start a new one afterward."
                : "Cancel auto-renewal? Your current paid access will continue until the end of this billing period.";
            if (!window.confirm(confirmation)) {
                return;
            }

            try {
                const response = await fetch("/api/cancel-subscription", {
                    method: "POST",
                    headers: await authHeaders(true),
                    body: JSON.stringify({})
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error(result.error || "Unable to cancel auto-renewal.");
                setPaymentStatus(result.message);
                await refreshAccount();
            } catch (error) {
                setPaymentStatus(error.message || "Unable to cancel auto-renewal.");
            }
        };

        onAuthStateChanged(auth, user => {
            if (!user) {
                document.getElementById("account-name").classList.add("hidden");
                document.getElementById("logout-button").classList.add("hidden");
                document.getElementById("login-button").classList.remove("hidden");
                document.getElementById("account-status").textContent = "Sign in to view your current plan and question usage.";
                return;
            }

            syncUser(user).catch(error => {
                document.getElementById("account-status").textContent = error.message || "Unable to load your account.";
            });
        });
    </script>
</body>

</html>
