<!doctype html>
<html lang="id">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>DOKU Checkout Simulator — {{ $order->invoice_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css" />
    <style>
      body { background: #f4f6f9; font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; min-height: 100vh; display: flex; align-items: center; padding: 2rem 0; }
      .doku-box { background: #fff; border-radius: 18px; box-shadow: 0 20px 50px rgba(0,0,0,0.08); overflow: hidden; border: 1px solid rgba(0,0,0,0.08); }
      .doku-head { background: #e1251b; color: #fff; padding: 1.25rem 1.5rem; }
      .btn-doku { background: #e1251b; color: #fff; border: 0; font-weight: 600; border-radius: 10px; }
      .btn-doku:hover { background: #c31d14; color: #fff; }
    </style>
  </head>
  <body>
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
          <div class="doku-box">
            <div class="doku-head d-flex justify-content-between align-items-center">
              <div>
                <div class="fw-bold fs-5">DOKU Checkout</div>
                <div style="font-size:0.75rem; opacity:0.85;">Sandbox Simulator Lokal</div>
              </div>
              <span class="badge bg-white text-danger">TEST MODE</span>
            </div>

            <div class="p-4">
              <div class="alert alert-warning small py-2 mb-3">
                <i class="bi bi-info-circle me-1"></i>
                <code>DOKU_CLIENT_ID</code> &amp; <code>DOKU_SECRET_KEY</code> di <code>.env</code> belum diisi, sehingga halaman simulator ini tampil untuk menguji alur pembayaran, aktivasi undangan &amp; komisi affiliate 10%.
              </div>

              <div class="p-3 rounded-3 bg-light border mb-3">
                <div class="d-flex justify-content-between small text-muted mb-1">
                  <span>Invoice</span>
                  <span class="font-monospace fw-semibold text-dark">{{ $order->invoice_number }}</span>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-1">
                  <span>Pasangan</span>
                  <span class="text-dark">{{ $order->invitation ? "{$order->invitation->groom_nickname} & {$order->invitation->bride_nickname}" : '-' }}</span>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-2">
                  <span>Paket</span>
                  <span class="text-dark">{{ $order->package?->name }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                  <span class="fw-semibold">Total Pembayaran</span>
                  <span class="fs-4 fw-bold text-danger">Rp {{ number_format($order->final_amount, 0, ',', '.') }}</span>
                </div>
              </div>

              <form method="POST" action="{{ route('payment.doku.simulator.complete', $order->invoice_number) }}">
                @csrf
                <div class="mb-3">
                  <label class="form-label small fw-semibold">Pilih Metode Pembayaran DOKU</label>
                  <select name="channel" class="form-select">
                    <option value="QRIS">QRIS (Semua E-Wallet &amp; M-Banking)</option>
                    <option value="VIRTUAL_ACCOUNT_BCA">BCA Virtual Account</option>
                    <option value="VIRTUAL_ACCOUNT_BANK_MANDIRI">Mandiri Virtual Account</option>
                    <option value="VIRTUAL_ACCOUNT_BNI">BNI Virtual Account</option>
                    <option value="VIRTUAL_ACCOUNT_BRI">BRI Virtual Account</option>
                    <option value="EMONEY_OVO">OVO / E-Wallet</option>
                  </select>
                </div>

                <div class="d-grid gap-2">
                  <button type="submit" name="action" value="success" class="btn btn-doku py-2">
                    <i class="bi bi-check-circle me-1"></i> Simulasikan Bayar Berhasil (LUNAS)
                  </button>
                  <button type="submit" name="action" value="cancel" class="btn btn-outline-secondary btn-sm">
                    Batalkan Transaksi
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </body>
</html>
