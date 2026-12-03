<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Service;
use App\Models\Technician;
use App\Models\User;

class CustomerChatbotService
{
    /**
     * Process a customer message and return a structured reply with live DB context.
     *
     * @return array{reply: string, actions: array<int, array{label: string, url: string}>, suggestions: array<int, string>}
     */
    public function reply(User $user, string $rawMessage): array
    {
        $message = strtolower(trim($rawMessage));

        if ($message === '' || $this->matchesAny($message, ['halo', 'hai', 'hi', 'hello', 'selamat', 'assalam', 'menu', 'bantuan', 'help', 'mulai'])) {
            return $this->greetingReply($user);
        }

        if ($this->matchesAny($message, ['terima kasih', 'makasih', 'thanks', 'thank you', 'makasi', 'tq', 'sip', 'oke', 'ok'])) {
            return [
                'reply' => "Sama-sama, {$user->name}! Senang bisa membantu. Kalau ada yang ingin ditanyakan lagi soal layanan, pesanan, atau pembayaran, silakan chat saya kapan saja.",
                'actions' => [],
                'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Cek Pesanan Saya', 'Cek Tagihan'],
            ];
        }

        // Order / booking status inquiry
        if ($this->matchesAny($message, ['cek pesanan', 'pesanan saya', 'status pesanan', 'booking saya', 'riwayat pesanan', 'order saya', 'status booking'])) {
            return $this->bookingsReply($user);
        }

        // Invoice / unpaid bill inquiry
        if ($this->matchesAny($message, ['tagihan', 'invoice', 'belum lunas', 'tunggakan', 'nota', 'struk'])) {
            return $this->invoicesReply($user);
        }

        // Payment / QRIS guide
        if ($this->matchesAny($message, ['qris', 'bayar', 'pembayaran', 'transfer', 'tunai', 'cash', 'rekening', 'metode bayar'])) {
            return $this->paymentGuideReply();
        }

        // Cancel / edit booking guide
        if ($this->matchesAny($message, ['batal', 'cancel', 'edit pesanan', 'ubah pesanan', 'reschedule', 'ubah jadwal'])) {
            return [
                'reply' => "Anda dapat mengubah layanan, teknisi, atau jadwal selama status pemesanan masih Pending.\n\nCaranya:\n1. Buka menu Pemesanan Saya.\n2. Klik tombol Edit untuk mengubah pesanan, atau Batalkan jika ingin membatalkan.\n3. Jika status sudah Dikonfirmasi/Berlangsung, silakan hubungi admin.",
                'actions' => [
                    ['label' => 'Buka Pemesanan Saya', 'url' => route('customer.bookings.index')],
                ],
                'suggestions' => ['Cek Pesanan Saya', 'Cara Pesan', 'Cara Bayar QRIS'],
            ];
        }

        // Password / forgot password / profile
        if ($this->matchesAny($message, ['password', 'sandi', 'lupa password', 'ubah email', 'profil', 'akun'])) {
            return [
                'reply' => "Untuk keamanan akun, Anda bisa mengganti password kapan saja di menu Ubah Password.\n\nJika lupa password saat ini, klik tombol \"Lupa Password\" lalu ikuti 2 tahap:\n1. Verifikasi kode CAPTCHA.\n2. Masukkan Password Baru dan Konfirmasi Password Baru.",
                'actions' => [
                    ['label' => 'Ubah Password', 'url' => route('profile.editPassword')],
                    ['label' => 'Lupa Password', 'url' => route('profile.forgotPassword')],
                    ['label' => 'Edit Profil', 'url' => route('profile.editProfile')],
                ],
                'suggestions' => ['Layanan Jasa AC', 'Cek Pesanan Saya', 'Cara Bayar QRIS'],
            ];
        }

        // Technician list / specialists
        if ($this->matchesAny($message, ['teknisi', 'spesialis', 'petugas', 'tukang', 'mekanik', 'pilih teknisi'])) {
            return $this->techniciansReply();
        }

        // How to order
        if ($this->matchesAny($message, ['cara pesan', 'cara booking', 'cara order', 'mau pesan', 'ingin pesan', 'gimana pesan', 'pesan sekarang'])) {
            return [
                'reply' => "Cara memesan layanan di JASAKU sangat mudah:\n1. Klik tombol Buat Pemesanan Baru.\n2. Pilih Kategori Jasa (Jasa AC atau Jasa Gadget).\n3. Pilih jenis layanan yang dibutuhkan.\n4. Pilih teknisi spesialis sesuai kategori (atau biarkan admin menugaskan).\n5. Tentukan tanggal & jam jadwal, lalu klik Buat Pemesanan.",
                'actions' => [
                    ['label' => 'Buat Pemesanan Sekarang', 'url' => route('customer.bookings.create')],
                    ['label' => 'Lihat Semua Layanan', 'url' => route('customer.services')],
                ],
                'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Daftar Teknisi', 'Cara Bayar QRIS'],
            ];
        }

        // Specific category: Gadget
        if ($this->matchesAny($message, ['gadget', 'hp', 'smartphone', 'handphone', 'laptop', 'layar', 'lcd', 'baterai', 'instal ulang', 'software'])) {
            return $this->servicesByCategoryReply('Gadget');
        }

        // Specific category: AC
        if ($this->matchesAny($message, ['jasa ac', 'layanan ac', 'servis ac', 'service ac', 'freon', 'cuci ac', 'instalasi ac', 'ac split', 'ac window']) || preg_match('/\bac\b/i', $message)) {
            return $this->servicesByCategoryReply('AC');
        }

        // General services / pricing catalog
        if ($this->matchesAny($message, ['layanan', 'harga', 'tarif', 'biaya', 'katalog', 'daftar jasa', 'jasa', 'servis', 'service'])) {
            return $this->allServicesSummaryReply();
        }

        // Fallback: check generic "pesanan" / "booking" / "status"
        if ($this->matchesAny($message, ['pesanan', 'booking', 'order', 'status', 'jadwal'])) {
            return $this->bookingsReply($user);
        }

        // Smart fallback: search directly in services table by keyword
        $matchedService = $this->findMatchingService($message);
        if ($matchedService) {
            $price = 'Rp ' . number_format((float) $matchedService->price, 0, ',', '.');
            $category = $matchedService->category ?? 'AC';

            return [
                'reply' => "Saya menemukan layanan yang sesuai:\n• {$matchedService->name} (Kategori: Jasa {$category})\n• Harga: {$price}\n• Estimasi durasi: {$matchedService->duration_minutes} menit\n• Deskripsi: {$matchedService->description}",
                'actions' => [
                    ['label' => 'Pesan Layanan Ini', 'url' => route('customer.bookings.create', ['service_id' => $matchedService->id])],
                ],
                'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Daftar Teknisi'],
            ];
        }

        return [
            'reply' => "Maaf, saya belum sepenuhnya memahami pertanyaan Anda.\n\nSaya bisa membantu Anda untuk:\n• Melihat daftar layanan & harga (Jasa AC / Jasa Gadget)\n• Melihat daftar teknisi spesialis yang tersedia\n• Mengecek status pesanan & tagihan/invoice Anda\n• Panduan cara memesan, bayar QRIS, atau lupa password\n\nSilakan pilih topik cepat di bawah atau ketik pertanyaan singkat ya!",
            'actions' => [
                ['label' => 'Lihat Layanan', 'url' => route('customer.services')],
                ['label' => 'Buat Pemesanan', 'url' => route('customer.bookings.create')],
            ],
            'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Cek Pesanan Saya', 'Cek Tagihan', 'Cara Bayar QRIS'],
        ];
    }

    private function greetingReply(User $user): array
    {
        return [
            'reply' => "Halo, {$user->name}! Saya JASAKU Assistant.\nAda yang bisa saya bantu hari ini? Anda bisa menanyakan daftar layanan AC & Gadget, harga, teknisi tersedia, cek status pesanan, tagihan, hingga cara bayar QRIS.",
            'actions' => [],
            'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Daftar Teknisi', 'Cek Pesanan Saya', 'Cek Tagihan', 'Cara Bayar QRIS'],
        ];
    }

    private function servicesByCategoryReply(string $category): array
    {
        $query = Service::query();

        if ($category === 'AC') {
            $query->where(function ($q) {
                $q->where('category', 'AC')->orWhereNull('category');
            });
        } else {
            $query->where('category', $category);
        }

        $services = $query->orderBy('price')->get();

        if ($services->isEmpty()) {
            return [
                'reply' => "Saat ini belum ada layanan pada kategori Jasa {$category}.",
                'actions' => [
                    ['label' => 'Lihat Semua Layanan', 'url' => route('customer.services')],
                ],
                'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Daftar Teknisi'],
            ];
        }

        $lines = ["Daftar Layanan Jasa {$category} ({$services->count()} layanan):"];
        foreach ($services as $service) {
            $price = 'Rp ' . number_format((float) $service->price, 0, ',', '.');
            $lines[] = "• {$service->name} — {$price} ({$service->duration_minutes} mnt)";
        }

        return [
            'reply' => implode("\n", $lines),
            'actions' => [
                ['label' => "Lihat Katalog {$category}", 'url' => route('customer.services', ['category' => $category])],
                ['label' => "Pesan Jasa {$category}", 'url' => route('customer.bookings.create', ['category' => $category])],
            ],
            'suggestions' => [
                $category === 'AC' ? 'Layanan Jasa Gadget' : 'Layanan Jasa AC',
                'Daftar Teknisi',
                'Cara Pesan',
            ],
        ];
    }

    private function allServicesSummaryReply(): array
    {
        $acServices = Service::where(function ($q) {
            $q->where('category', 'AC')->orWhereNull('category');
        })->get();
        $gadgetServices = Service::where('category', 'Gadget')->get();

        $acRange = $acServices->isNotEmpty()
            ? 'mulai Rp ' . number_format((float) $acServices->min('price'), 0, ',', '.')
            : 'belum tersedia';
        $gadgetRange = $gadgetServices->isNotEmpty()
            ? 'mulai Rp ' . number_format((float) $gadgetServices->min('price'), 0, ',', '.')
            : 'belum tersedia';

        return [
            'reply' => "JASAKU menyediakan 2 kategori layanan utama:\n• Jasa AC ({$acServices->count()} layanan, {$acRange})\n• Jasa Gadget ({$gadgetServices->count()} layanan, {$gadgetRange})\n\nMau lihat detail layanan AC atau Gadget?",
            'actions' => [
                ['label' => 'Buka Katalog Layanan', 'url' => route('customer.services')],
                ['label' => 'Pesan Sekarang', 'url' => route('customer.bookings.create')],
            ],
            'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Daftar Teknisi', 'Cara Pesan'],
        ];
    }

    private function techniciansReply(): array
    {
        $technicians = Technician::where('status', '!=', 'inactive')
            ->orderBy('specialization')
            ->orderBy('name')
            ->get();

        if ($technicians->isEmpty()) {
            return [
                'reply' => 'Saat ini belum ada teknisi aktif yang terdaftar. Anda tetap bisa membuat pesanan dan admin akan menugaskan teknisi terbaik untuk Anda.',
                'actions' => [
                    ['label' => 'Buat Pemesanan', 'url' => route('customer.bookings.create')],
                ],
                'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Cara Pesan'],
            ];
        }

        $lines = ["Daftar Teknisi Spesialis JASAKU ({$technicians->count()} teknisi):"];
        foreach ($technicians as $tech) {
            $statusLabel = $tech->status === 'available' ? 'Tersedia' : 'Sedang bertugas';
            $lines[] = "• {$tech->name} — Spesialis {$tech->specialization} ({$statusLabel})";
        }
        $lines[] = "\nAnda dapat langsung memilih teknisi saat mengisi form Buat Pemesanan sesuai kategori jasa.";

        return [
            'reply' => implode("\n", $lines),
            'actions' => [
                ['label' => 'Pesan & Pilih Teknisi', 'url' => route('customer.bookings.create')],
            ],
            'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Cara Pesan'],
        ];
    }

    private function bookingsReply(User $user): array
    {
        $customer = Customer::where('email', $user->email)->first();

        if (!$customer) {
            return [
                'reply' => 'Anda belum memiliki pemesanan di JASAKU. Yuk mulai pesan layanan AC atau Gadget sesuai kebutuhan Anda!',
                'actions' => [
                    ['label' => 'Buat Pemesanan Baru', 'url' => route('customer.bookings.create')],
                ],
                'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Cara Pesan'],
            ];
        }

        $bookings = Booking::where('customer_id', $customer->id)
            ->with(['service', 'technician'])
            ->latest('id')
            ->take(3)
            ->get();

        if ($bookings->isEmpty()) {
            return [
                'reply' => 'Anda belum memiliki pemesanan saat ini. Klik tombol di bawah untuk membuat pemesanan pertama Anda.',
                'actions' => [
                    ['label' => 'Buat Pemesanan Baru', 'url' => route('customer.bookings.create')],
                ],
                'suggestions' => ['Layanan Jasa AC', 'Layanan Jasa Gadget', 'Daftar Teknisi'],
            ];
        }

        $statusLabels = [
            'pending' => 'Menunggu Konfirmasi',
            'confirmed' => 'Dikonfirmasi',
            'in_progress' => 'Sedang Dikerjakan',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        $lines = ['Pemesanan terakhir Anda:'];
        foreach ($bookings as $booking) {
            $serviceName = $booking->service?->name ?? 'Layanan';
            $techName = $booking->technician?->name ?? 'Belum ditugaskan';
            $date = $booking->scheduled_date?->format('d/m/Y H:i') ?? '-';
            $status = $statusLabels[$booking->status] ?? ucfirst($booking->status);
            $lines[] = "• #{$booking->id} {$serviceName} ({$date}) — {$status} | Teknisi: {$techName}";
        }

        return [
            'reply' => implode("\n", $lines),
            'actions' => [
                ['label' => 'Lihat Semua Pemesanan', 'url' => route('customer.bookings.index')],
                ['label' => 'Buat Pesanan Baru', 'url' => route('customer.bookings.create')],
            ],
            'suggestions' => ['Cek Tagihan', 'Cara Bayar QRIS', 'Edit / Batal Pesanan'],
        ];
    }

    private function invoicesReply(User $user): array
    {
        $customer = Customer::where('email', $user->email)->first();

        if (!$customer) {
            return [
                'reply' => 'Belum ada tagihan atau invoice untuk akun Anda saat ini.',
                'actions' => [
                    ['label' => 'Buka Invoice Saya', 'url' => route('customer.invoice.index')],
                ],
                'suggestions' => ['Cek Pesanan Saya', 'Cara Bayar QRIS'],
            ];
        }

        $bookingIds = Booking::where('customer_id', $customer->id)->pluck('id');
        $unpaidInvoices = Invoice::whereIn('booking_id', $bookingIds)
            ->where('status', '!=', 'paid')
            ->with('booking.service')
            ->latest('id')
            ->take(3)
            ->get();

        if ($unpaidInvoices->isEmpty()) {
            return [
                'reply' => 'Kabar baik! Anda tidak memiliki tagihan yang belum lunas saat ini.',
                'actions' => [
                    ['label' => 'Lihat Riwayat Invoice', 'url' => route('customer.invoice.index')],
                ],
                'suggestions' => ['Cek Pesanan Saya', 'Layanan Jasa AC', 'Layanan Jasa Gadget'],
            ];
        }

        $lines = ["Anda memiliki {$unpaidInvoices->count()} tagihan belum lunas:"];
        foreach ($unpaidInvoices as $invoice) {
            $serviceName = $invoice->booking?->service?->name ?? 'Layanan';
            $total = 'Rp ' . number_format((float) $invoice->total, 0, ',', '.');
            $due = $invoice->due_date?->format('d/m/Y') ?? '-';
            $lines[] = "• {$invoice->invoice_number} ({$serviceName}) — {$total} | Jatuh tempo: {$due}";
        }

        $firstInvoice = $unpaidInvoices->first();

        return [
            'reply' => implode("\n", $lines),
            'actions' => [
                ['label' => 'Bayar Sekarang', 'url' => route('customer.payment.checkout', $firstInvoice)],
                ['label' => 'Lihat Semua Invoice', 'url' => route('customer.invoice.index')],
            ],
            'suggestions' => ['Cara Bayar QRIS', 'Cek Pesanan Saya'],
        ];
    }

    private function paymentGuideReply(): array
    {
        return [
            'reply' => "JASAKU mendukung beberapa metode pembayaran:\n1. QRIS: Scan kode QRIS JASAKU pakai GoPay, OVO, DANA, ShopeePay, atau m-Banking, lalu unggah screenshot bukti bayar.\n2. Transfer Bank: Transfer ke rekening BCA / Mandiri / BNI yang tertera, masukkan nomor referensi & unggah bukti transfer.\n3. Tunai ke Teknisi: Bayar langsung saat teknisi selesai mengerjakan layanan.\n\nUntuk membayar, buka menu Invoice Saya lalu klik Bayar pada invoice yang aktif.",
            'actions' => [
                ['label' => 'Buka Invoice Saya', 'url' => route('customer.invoice.index')],
            ],
            'suggestions' => ['Cek Tagihan', 'Cek Pesanan Saya', 'Cara Pesan'],
        ];
    }

    private function findMatchingService(string $message): ?Service
    {
        $words = array_values(array_filter(
            preg_split('/\s+/', preg_replace('/[^a-z0-9\s]/i', ' ', $message)),
            fn (string $word) => strlen($word) >= 4
        ));

        if (empty($words)) {
            return null;
        }

        return Service::where(function ($query) use ($words) {
            foreach ($words as $word) {
                $query->orWhere('name', 'like', '%' . $word . '%')
                    ->orWhere('description', 'like', '%' . $word . '%');
            }
        })->first();
    }

    private function matchesAny(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_contains($text, $keyword)) {
                return true;
            }
        }

        return false;
    }
}
