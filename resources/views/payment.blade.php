<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>MomoBot - Test Payment</title>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#f8f3ed] flex items-center justify-center p-5 text-[#3E2522]">
    <main class="w-full max-w-md rounded-3xl bg-white p-8 shadow-xl">
        <a href="/chat" class="text-sm text-[#8a6a5b] hover:underline">&larr; Back to MomoBot</a>
        <div class="mt-6 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#f2e4d2] text-2xl">M</div>
            <h1 class="mt-4 text-2xl font-semibold">Test payment</h1>
            <p class="mt-2 text-sm text-[#8a6a5b]">Try Razorpay Standard Checkout in test mode. No real money will be charged.</p>
        </div>

        <label for="amount" class="mt-8 block text-sm font-medium">Amount (INR)</label>
        <div class="mt-2 flex items-center rounded-xl border border-[#e8ddd2] px-4">
            <span class="text-lg">₹</span>
            <input id="amount" type="number" min="1" step="0.01" value="10.00"
                class="w-full border-0 px-3 py-3 outline-none focus:ring-0" />
        </div>

        <button id="pay-button" type="button"
            class="mt-5 w-full rounded-xl bg-[#6f4438] px-5 py-3 font-semibold text-white transition hover:bg-[#563329] disabled:cursor-not-allowed disabled:opacity-60">
            Pay with Razorpay
        </button>
        <p id="payment-status" role="status" aria-live="polite" class="mt-4 min-h-6 text-center text-sm text-[#8a6a5b]"></p>
        <p class="mt-6 text-center text-xs text-[#a18c80]">Secure checkout powered by Razorpay</p>
    </main>

    <script>
        const payButton = document.getElementById('pay-button');
        const statusText = document.getElementById('payment-status');

        function showStatus(message, isError = false) {
            statusText.textContent = message;
            statusText.className = 'mt-4 min-h-6 text-center text-sm ' + (isError ? 'text-red-600' : 'text-[#8a6a5b]');
        }

        payButton.addEventListener('click', async () => {
            const rupees = Number(document.getElementById('amount').value);
            const paise = Math.round(rupees * 100);

            if (!Number.isFinite(rupees) || paise < 100) {
                showStatus('Enter an amount of at least ₹1.00.', true);
                return;
            }

            payButton.disabled = true;
            showStatus('Creating your secure payment order...');

            try {
                const orderResponse = await fetch('/api/create-order', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ amount: paise })
                });
                const order = await orderResponse.json();

                if (!orderResponse.ok) {
                    throw new Error(order.message || 'Unable to start payment.');
                }

                const options = {
                    key: order.key,
                    amount: order.amount,
                    currency: order.currency,
                    name: 'MomoBot',
                    description: 'Test transaction',
                    order_id: order.order_id,
                    handler: async function (paymentResponse) {
                        showStatus('Verifying payment...');
                        try {
                            const verifyResponse = await fetch('/api/verify-payment', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                body: JSON.stringify(paymentResponse)
                            });
                            const result = await verifyResponse.json();

                            if (!verifyResponse.ok || !result.success) {
                                throw new Error(result.message || 'Payment verification failed.');
                            }

                            showStatus('Payment signature verified successfully.');
                        } catch (error) {
                            showStatus(error.message || 'Unable to verify payment.', true);
                        } finally {
                            payButton.disabled = false;
                        }
                    },
                    modal: {
                        ondismiss: function () {
                            showStatus('Payment was cancelled. You can try again.');
                            payButton.disabled = false;
                        }
                    },
                    theme: { color: '#6f4438' }
                };

                const checkout = new Razorpay(options);
                checkout.on('payment.failed', function (event) {
                    showStatus(event.error?.description || 'Payment failed. Please try again.', true);
                    payButton.disabled = false;
                });
                checkout.open();
            } catch (error) {
                showStatus(error.message || 'Something went wrong. Please try again.', true);
                payButton.disabled = false;
            }
        });
    </script>
</body>
</html>
