<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Cashier</title>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation" aria-label="Page navigation">
        <a class="page-home-link" href="{{ route('home') }}">Back to home</a>
    </nav>
    <header class="page-heading cashier-heading">
        <h1>Cashier</h1>
        <p>{{ $isAuthenticated ? 'View active bookings and manage table availability.' : 'Sign in to view and manage bookings.' }}</p>
    </header>

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    @if ($notice !== '')
        <p class="notice cashier-notice" role="status">{{ $notice }}</p>
    @endif

    @if (!$isAuthenticated)
        <form method="POST" action="{{ route('cashier.action') }}" class="cashier-login">
            @csrf
            <input type="hidden" name="action" value="login">
            <label class="form-field">
                <span>Cashier password</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>
            <button class="button" type="submit">Sign in</button>
        </form>
    @else
        <form method="POST" action="{{ route('cashier.action') }}" class="cashier-logout">
            @csrf
            <input type="hidden" name="action" value="logout">
            <button class="button button-secondary" type="button" id="enable-cashier-sound">Enable sound</button>
            <button class="button" type="submit">Sign out</button>
        </form>

        @if ($bookings->isEmpty())
            <section class="area-section">
                <p class="cashier-empty">There are no active bookings.</p>
            </section>
        @else
            <section class="area-section cashier-delete-section">
                <h2>Delete bookings</h2>
                <p>Select any booking cards you want to delete. You can select multiple bookings, then verify your cashier password once.</p>
            </section>

            <form method="POST" action="{{ route('cashier.action') }}" class="cashier-booking-selection" id="cashier-booking-selection">
                @csrf
                <input type="hidden" name="action" value="delete">
                <div class="cashier-cards-grid">
                    @foreach ($bookings as $booking)
                        <article class="booking-card">
                            <div>
                                <div class="card-header">
                                    <label class="booking-card-choice">
                                        <input
                                            type="checkbox"
                                            name="reservation_ids[]"
                                            value="{{ $booking->id }}"
                                            data-customer="{{ $booking->customer_name ?: 'Name not provided' }}"
                                            data-table="{{ $booking->table_number }}"
                                        >
                                        <span class="card-title">{{ $booking->customer_name ?: 'Name not provided' }}</span>
                                    </label>
                                    <span class="card-table-badge">Table {{ $booking->table_number }}</span>
                                </div>
                                <div class="card-body">
                                    <p><span class="card-label">Phone:</span> {{ $booking->customer_phone ?: 'Not provided' }}</p>
                                    <p><span class="card-label">Date:</span> {{ \Carbon\Carbon::parse($booking->reservation_date)->format('M j, Y') }}</p>
                                    <p><span class="card-label">Time:</span> {{ \Carbon\Carbon::parse($booking->reservation_time)->format('g:i A') }}</p>
                                    <p><span class="card-label">Guests:</span> {{ $booking->party_size }}</p>
                                    <p><span class="card-label">Status:</span> {{ str_replace('_', ' ', ucfirst($booking->status)) }}</p>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <button class="button button-delete cashier-delete-floating" type="button" id="open-delete-dialog">Delete selected</button>

                <dialog class="cashier-delete-confirmation" id="delete-confirmation-dialog">
                    <button class="cashier-dialog-close" type="button" aria-label="Close">×</button>
                    <h3>Confirm booking deletion</h3>
                    <p id="delete-confirmation-summary">No bookings selected.</p>
                    <ul class="cashier-delete-list" id="delete-confirmation-list"></ul>
                    <label class="form-field">
                        <span>Enter cashier password to verify deletion</span>
                        <input type="password" name="verification_password" id="verification-password" autocomplete="current-password" required>
                    </label>
                    <div class="cashier-dialog-actions">
                        <button class="button button-secondary" type="button" id="cancel-delete">Cancel</button>
                        <button class="button button-delete" type="submit">Verify and delete selected bookings</button>
                    </div>
                </dialog>
            </form>

            <script>
                (() => {
                    const form = document.getElementById('cashier-booking-selection');
                    const openButton = document.getElementById('open-delete-dialog');
                    const dialog = document.getElementById('delete-confirmation-dialog');
                    const passwordInput = document.getElementById('verification-password');
                    const summary = document.getElementById('delete-confirmation-summary');
                    const list = document.getElementById('delete-confirmation-list');
                    const cancelButton = document.getElementById('cancel-delete');
                    const closeButton = dialog.querySelector('.cashier-dialog-close');

                    const updateConfirmation = () => {
                        const selected = form.querySelectorAll('input[name="reservation_ids[]"]:checked');
                        summary.textContent = `You are about to permanently delete ${selected.length} booking(s). Their tables will become available.`;
                        list.replaceChildren(...Array.from(selected, (checkbox) => {
                            const item = document.createElement('li');
                            item.textContent = `#${checkbox.value} — ${checkbox.dataset.customer} — Table ${checkbox.dataset.table}`;
                            return item;
                        }));
                    };

                    form.addEventListener('change', (event) => {
                        if (event.target.matches('input[name="reservation_ids[]"]')) {
                            updateConfirmation();
                        }
                    });

                    openButton.addEventListener('click', () => {
                        updateConfirmation();
                        passwordInput.value = '';
                        dialog.showModal();
                        passwordInput.focus();
                    });

                    cancelButton.addEventListener('click', () => dialog.close());
                    closeButton.addEventListener('click', () => dialog.close());
                    dialog.addEventListener('click', (event) => {
                        if (event.target === dialog) {
                            dialog.close();
                        }
                    });
                })();
            </script>
        @endif

        <p class="cashier-notification-status" id="cashier-notification-status" role="status" aria-live="polite">
            Booking data refreshes automatically when there are updates. Checks run every 10 seconds. Enable sound to hear alerts.
        </p>

        <!-- Script Type JSON untuk menampung Data PHP secara murni agar Linter tidak Error -->
        <script type="application/json" id="booking-snapshot-data">
            {!! json_encode($bookingUpdatesSnapshot) !!}
        </script>

        <script>
            (() => {
                const soundButton = document.getElementById('enable-cashier-sound');
                const notificationStatus = document.getElementById('cashier-notification-status');
                
                // Parse JSON dari DOM Element tanpa bentrok dengan linter
                const rawJsonData = document.getElementById('booking-snapshot-data').textContent;
                const snapshotData = JSON.parse(rawJsonData);
                
                const bookingSnapshot = new Map(
                    snapshotData.map((b) => [b.id, `${b.status}|${b.updated_at}`])
                );
                
                let audioContext = null;
                let soundEnabled = false;

                soundButton.addEventListener('click', async () => {
                    const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                    if (!AudioContextClass) return;
                    try {
                        audioContext ??= new AudioContextClass();
                        await audioContext.resume();
                        soundEnabled = true;
                        soundButton.textContent = 'Sound enabled';
                    } catch (error) {
                        console.error('Audio error:', error);
                    }
                });

                const playNotificationSound = () => {
                    if (!soundEnabled || !audioContext) return;
                    const osc = audioContext.createOscillator();
                    const gain = audioContext.createGain();
                    osc.frequency.setValueAtTime(880, audioContext.currentTime);
                    osc.frequency.setValueAtTime(660, audioContext.currentTime + 0.16);
                    gain.gain.setValueAtTime(0.0001, audioContext.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.2, audioContext.currentTime + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, audioContext.currentTime + 0.45);
                    osc.connect(gain);
                    gain.connect(audioContext.destination);
                    osc.start();
                    osc.stop(audioContext.currentTime + 0.45);
                };

                const checkBookingUpdates = async () => {
                    try {
                        const response = await fetch("{{ route('cashier.updates') }}", {
                            headers: { Accept: 'application/json' },
                        });
                        const result = await response.json();
                        
                        const currentBookings = new Map();
                        result.bookings.forEach(b => currentBookings.set(String(b.id), `${b.status}|${b.updated_at}`));

                        const hasUpdate = currentBookings.size !== bookingSnapshot.size
                            || [...currentBookings].some(([id, state]) => bookingSnapshot.get(id) !== state);

                        if (hasUpdate) {
                            playNotificationSound();
                            
                            // Cek apakah ada checkbox yang dicentang atau dialog konfirmasi sedang terbuka
                            const selectionForm = document.getElementById('cashier-booking-selection');
                            const deletionDialog = document.getElementById('delete-confirmation-dialog');
                            
                            const hasSelection = selectionForm && selectionForm.querySelector('input[name="reservation_ids[]"]:checked');
                            const isDialogOpen = deletionDialog && deletionDialog.open;

                            // Tunda reload JIKA kasir sedang melakukan aksi
                            if (!hasSelection && !isDialogOpen) {
                                notificationStatus.textContent = 'Booking data updated. Refreshing the list...';
                                setTimeout(() => window.location.reload(), 1500);
                            } else {
                                notificationStatus.textContent = 'Booking updates are ready. The list will refresh when you finish your current selection.';
                            }
                        }
                    } catch (error) {
                        console.error('Update check failed:', error);
                    }
                };

                setInterval(checkBookingUpdates, 10000);
            })();
        </script>
    @endif
</main>
</body>
</html>