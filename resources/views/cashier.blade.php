<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Cashier Dashboard</title>
    <!-- Library JsBarcode untuk pemindaian barcode kasir -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <style>
        html, body {
            color-scheme: light only;
            background-color: #ffffff !important;
        }

        /* Styling Interaksi Kartu Kasir */
        .cashier-card {
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .cashier-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.1);
        }

        .card-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .barcode-card-container {
            text-align: center;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px dashed #e1e4dc;
        }

        .barcode-card-container svg {
            width: 100%;
            max-height: 45px;
        }

        /* Styling Pop-Up Modal */
        .modal-overlay {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            background: rgba(0, 0, 0, 0.65) !important;
            display: flex !important;
            justify-content: center !important;
            align-items: center !important;
            z-index: 999999 !important;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.25s ease, visibility 0.25s ease;
        }
        .modal-overlay.active {
            opacity: 1 !important;
            visibility: visible !important;
        }
        .modal-content {
            background: #fff !important;
            width: 90% !important;
            max-width: 440px !important;
            border-radius: 12px !important;
            padding: 24px !important;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3) !important;
            position: relative !important;
            max-height: 85vh !important;
            overflow-y: auto !important;
            margin: auto !important;
        }
        .modal-close-btn {
            position: absolute;
            top: 15px;
            right: 18px;
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #666;
        }
        .modal-close-btn:hover {
            color: #000;
        }

        /* Detail Struk dalam Modal */
        .modal-receipt-header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .modal-receipt-header h3 {
            margin: 0;
            font-size: 18px;
        }
        .modal-receipt-header p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #666;
        }
        .receipt-detail-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            margin-bottom: 8px;
        }
        .receipt-detail-row span:first-child {
            color: #555;
        }
        .receipt-detail-row span:last-child {
            font-weight: bold;
            color: #000;
        }
        .receipt-divider {
            border-top: 1px dashed #ccc;
            margin: 12px 0;
        }
        .modal-barcode-container {
            text-align: center;
            margin-top: 15px;
        }
        .modal-actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
        }
    </style>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation no-print">
        <a class="page-home-link" href="{{ route('home') }}">Back to home</a>
    </nav>

    @if (!$isAuthenticated)
        <!-- Form Login Kasir -->
        <div class="history-card" style="max-width: 400px; margin: 40px auto; padding: 24px;">
            <h2 style="margin-bottom: 12px;">Cashier Login</h2>
            <p style="font-size: 13px; color: #666; margin-bottom: 18px;">Please enter the cashier password to view and manage active bookings.</p>
            
            @if ($errors->any())
                <div style="margin-bottom: 14px;">
                    @foreach ($errors->all() as $error)
                        <p class="notice notice-error" role="alert" style="margin: 0 0 6px;">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('cashier.action') }}">
                @csrf
                <input type="hidden" name="action" value="login">
                <div class="form-field" style="margin-bottom: 16px;">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required placeholder="Enter password">
                </div>
                <button type="submit" class="button button-primary" style="width: 100%;">Login</button>
            </form>
        </div>
    @else
        <header class="page-heading no-print" style="display: flex; justify-content: space-between; align-items: flex-start;">
            <div>
                <h1>Cashier</h1>
                <p>View active bookings and manage table availability.</p>
            </div>
            <div style="display: flex; gap: 8px;">
                <button class="button button-secondary" type="button" onclick="enableAudioAlerts()">Enable sound</button>
                <form method="POST" action="{{ route('cashier.action') }}" style="margin: 0;">
                    @csrf
                    <input type="hidden" name="action" value="logout">
                    <button class="button button-secondary" type="submit">Sign out</button>
                </form>
            </div>
        </header>

        @if (!empty($notice))
            <p class="notice cashier-notice no-print" role="status" style="margin-bottom: 18px;">{{ $notice }}</p>
        @endif

        @if ($errors->any())
            <div class="no-print" style="margin-bottom: 18px;">
                @foreach ($errors->all() as $error)
                    <p class="notice notice-error" role="alert">{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form id="cashier-delete-form" method="POST" action="{{ route('cashier.action') }}">
            @csrf
            <input type="hidden" name="action" value="delete">

            <div class="history-card no-print" style="margin-bottom: 24px;">
                <h3>Delete bookings</h3>
                <p style="font-size: 13px; color: #666; margin-top: 4px;">
                    Select any booking cards you want to delete. You can select multiple bookings, then verify your cashier password once.
                </p>
            </div>

            <!-- Grid Kartu Pesanan Kasir -->
            @if (isset($reservations) && $reservations->count() > 0)
                <div class="history-list" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px;">
                    @foreach ($reservations as $reservation)
                        @php
                            $reservationDate = \Carbon\Carbon::parse($reservation->reservation_date);
                            $reservationTime = \Carbon\Carbon::parse($reservation->reservation_time);
                            $barcodeCode = 'BK-' . $reservation->id . '-' . ($reservation->customer_phone ?: '000');
                        @endphp

                        <article class="history-card cashier-card" 
                                 data-booking="{{ json_encode($reservation) }}" 
                                 onclick="openBookingDetail(this)">
                            
                            <div class="card-top-bar">
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <input type="checkbox" name="reservation_ids[]" value="{{ $reservation->id }}" onclick="event.stopPropagation()">
                                    <span class="eyebrow" style="margin: 0;">RESERVATION RECEIPT #{{ $reservation->id }}</span>
                                </div>
                                <span class="history-status history-status-success">{{ ucfirst($reservation->status ?: 'Confirmed') }}</span>
                            </div>

                            <h2 style="font-size: 22px; margin-bottom: 16px;">Table {{ $reservation->table_number }}</h2>

                            <dl class="history-details" style="font-size: 13px;">
                                <div>
                                    <dt>Date</dt>
                                    <dd>{{ $reservationDate->format('d M Y') }}</dd>
                                </div>
                                <div>
                                    <dt>Time</dt>
                                    <dd>{{ $reservationTime->format('H:i') }}</dd>
                                </div>
                                <div>
                                    <dt>Area</dt>
                                    <dd>{{ $reservation->area_preference ?: 'Regular' }}</dd>
                                </div>
                                <div>
                                    <dt>Guests</dt>
                                    <dd>{{ $reservation->party_size }}</dd>
                                </div>
                                <div>
                                    <dt>Name</dt>
                                    <dd>{{ $reservation->customer_name ?: 'Guest' }}</dd>
                                </div>
                                <div>
                                    <dt>Phone</dt>
                                    <dd>{{ $reservation->customer_phone ?: '-' }}</dd>
                                </div>
                                <div class="history-payment-reference">
                                    <dt>Email</dt>
                                    <dd>{{ $reservation->customer_email ?: '-' }}</dd>
                                </div>
                                <div>
                                    <dt>Deposit status</dt>
                                    <dd>{{ ucfirst($reservation->deposit_status ?: 'Pending') }}</dd>
                                </div>
                                <div>
                                    <dt>Deposit amount</dt>
                                    <dd>IDR {{ number_format($reservation->deposit_amount ?: 100000, 0, ',', '.') }}</dd>
                                </div>
                                <div class="history-special-requests">
                                    <dt>Special requests</dt>
                                    <dd>{{ $reservation->special_requests ?: '-' }}</dd>
                                </div>
                            </dl>

                            <!-- Barcode Scannable Kartu -->
                            <div class="barcode-card-container">
                                <svg class="card-barcode-item" data-barcode="{{ $barcodeCode }}"></svg>
                                <p style="font-size: 9px; color: #888; margin-top: 2px; font-family: monospace;">testingapp.great-site.net</p>
                            </div>
                        </article>
                    @endforeach
                </div>

                <button type="button" class="button cashier-delete-floating no-print" onclick="openDeleteModal()">
                    Delete selected bookings
                </button>
            @else
                <div class="history-card" style="text-align: center; padding: 32px 16px;">
                    <p style="margin: 0; color: #666; font-size: 14px;">No active bookings found at the moment.</p>
                </div>
            @endif

            <!-- Modal Dialog Verifikasi Hapus -->
            <dialog id="delete-confirmation-dialog" class="cashier-delete-confirmation no-print">
                <button type="button" class="cashier-dialog-close" onclick="closeDeleteModal()">&times;</button>
                <h3>Delete Selected Bookings</h3>
                <p>You are about to delete the selected bookings. Please enter the cashier password to verify:</p>
                <div class="form-field">
                    <label for="verification_password">Cashier Password</label>
                    <input type="password" id="verification_password" name="verification_password" placeholder="Enter password">
                </div>
                <div class="cashier-dialog-actions" style="margin-top: 16px;">
                    <button type="button" class="button button-secondary" onclick="closeDeleteModal()">Cancel</button>
                    <button type="submit" class="button button-primary">Confirm Delete</button>
                </div>
            </dialog>
        </form>

        <p class="no-print" style="font-size: 11px; color: #888; margin-top: 20px;">
            Booking data refreshes automatically when there are updates. Checks run every 10 seconds. Enable sound to hear alerts.
        </p>
    @endif
</main>

<!-- POP-UP MODAL DETAIL RESERVASI & STRUK CETAK -->
<div id="bookingModal" class="modal-overlay" onclick="closeBookingModal(event)">
    <div class="modal-content" onclick="event.stopPropagation()">
        <button class="modal-close-btn" onclick="closeBookingModal()">&times;</button>
        
        <!-- Area Konten Struk yang dicetak -->
        <div id="print-area">
            <div class="modal-receipt-header">
                <h3>RESERVATION RECEIPT</h3>
                <p id="modalReceiptId">#000</p>
                <p id="modalCreatedDate" style="font-size: 10px; color: #888;"></p>
            </div>

            <div class="receipt-detail-row">
                <span>Customer Name:</span>
                <span id="modalName">-</span>
            </div>
            <div class="receipt-detail-row">
                <span>Phone:</span>
                <span id="modalPhone">-</span>
            </div>
            <div class="receipt-detail-row">
                <span>Email:</span>
                <span id="modalEmail">-</span>
            </div>

            <div class="receipt-divider"></div>

            <div class="receipt-detail-row">
                <span>Reserved Table:</span>
                <span id="modalTable" style="font-size: 15px;">Table -</span>
            </div>
            <div class="receipt-detail-row">
                <span>Area Preference:</span>
                <span id="modalArea">-</span>
            </div>
            <div class="receipt-detail-row">
                <span>Date & Time:</span>
                <span id="modalDateTime">-</span>
            </div>
            <div class="receipt-detail-row">
                <span>Number of Guests:</span>
                <span id="modalGuests">- Person(s)</span>
            </div>

            <div class="receipt-divider"></div>

            <div class="receipt-detail-row">
                <span>Deposit Status:</span>
                <span id="modalDepositStatus">-</span>
            </div>
            <div class="receipt-detail-row" style="font-size: 15px; margin-top: 6px;">
                <span>Deposit Amount:</span>
                <span id="modalDepositAmount">IDR 0</span>
            </div>

            <div id="modalSpecialRequestBox" style="display: none;" class="receipt-divider">
                <span style="font-size: 11px; color: #666;">Special Requests:</span>
                <p id="modalSpecialRequests" style="font-size: 12px; margin: 4px 0 0; color: #333;"></p>
            </div>

            <!-- Barcode Modal -->
            <div class="modal-barcode-container">
                <svg id="modalBarcode"></svg>
                <p style="font-size: 9px; color: #888; margin-top: 4px; font-family: monospace;">testingapp.great-site.net</p>
            </div>
        </div>

        <!-- Tombol Aksi Modal -->
        <div class="modal-actions no-print">
            <button class="button button-primary" style="flex: 1;" onclick="window.print()">Print Receipt</button>
            <button class="button button-secondary" style="flex: 1;" onclick="closeBookingModal()">Close</button>
        </div>
    </div>
</div>

<script>
    // Inisialisasi Barcode di semua kartu kasir saat halaman dimuat
    document.addEventListener("DOMContentLoaded", function () {
        generateCardBarcodes();
    });

    function generateCardBarcodes() {
        document.querySelectorAll('.card-barcode-item').forEach(function (svgElem) {
            const code = svgElem.getAttribute('data-barcode');
            if (code) {
                JsBarcode(svgElem, code, {
                    format: "CODE128",
                    lineColor: "#000",
                    width: 1.4,
                    height: 38,
                    displayValue: true,
                    fontSize: 10,
                    font: "monospace"
                });
            }
        });
    }

    // Membuka Modal Pop-Up
    function openBookingDetail(input) {
    let data;

    if (input instanceof HTMLElement) {
        data = JSON.parse(input.getAttribute('data-booking'));
    } else if (typeof input === 'string') {
        data = JSON.parse(input);
    } else {
        data = input;
    }

    // Isi Data Modal
    document.getElementById('modalReceiptId').textContent = 'ORDER #' + data.id;
    document.getElementById('modalName').textContent = data.customer_name || 'Guest';
    document.getElementById('modalPhone').textContent = data.customer_phone || '-';
    document.getElementById('modalEmail').textContent = data.customer_email || '-';
    document.getElementById('modalTable').textContent = 'Table ' + data.table_number;
    document.getElementById('modalArea').textContent = data.area_preference || 'Regular';
    document.getElementById('modalDateTime').textContent = data.reservation_date + ' | ' + data.reservation_time;
    document.getElementById('modalGuests').textContent = data.party_size + ' Person(s)';
    document.getElementById('modalDepositStatus').textContent = (data.deposit_status || 'Pending').toUpperCase();
    
    const depositAmount = data.deposit_amount ? 'IDR ' + parseInt(data.deposit_amount).toLocaleString('id-ID') : 'IDR 100.000';
    document.getElementById('modalDepositAmount').textContent = depositAmount;

    const reqBox = document.getElementById('modalSpecialRequestBox');
    if (data.special_requests) {
        document.getElementById('modalSpecialRequests').textContent = data.special_requests;
        reqBox.style.display = 'block';
    } else {
        reqBox.style.display = 'none';
    }

    // Generate Barcode
    JsBarcode("#modalBarcode", "BK-" + data.id + "-" + (data.customer_phone || '000'), {
        format: "CODE128",
        lineColor: "#000",
        width: 1.5,
        height: 40,
        displayValue: true,
        fontSize: 10,
        font: "monospace"
    });

    const modalElem = document.getElementById('bookingModal');
    document.body.appendChild(modalElem);

    modalElem.classList.add('active');
    document.body.classList.add('modal-open');
}

    // Menutup Modal & Membebaskan Kuncian Scroll
    function closeBookingModal(event) {
        if (!event || event.target.id === 'bookingModal' || event.target.classList.contains('modal-close-btn') || event.target.tagName === 'BUTTON') {
            const modalElem = document.getElementById('bookingModal');
            if (modalElem) {
                modalElem.classList.remove('active');
            }
            // Mesti sentiasa buang kelas modal-open dari body
            document.body.classList.remove('modal-open');
        }
    }

    // Modal Pemadaman Pukal
    function openDeleteModal() {
        const dialog = document.getElementById('delete-confirmation-dialog');
        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else if (dialog) {
            dialog.setAttribute('open', 'true');
        }
    }

    function closeDeleteModal() {
        const dialog = document.getElementById('delete-confirmation-dialog');
        if (dialog && typeof dialog.close === 'function') {
            dialog.close();
        } else if (dialog) {
            dialog.removeAttribute('open');
        }
    }

    function enableAudioAlerts() {
        alert('Audio alerts enabled.');
    }
</script>
</body>
</html>