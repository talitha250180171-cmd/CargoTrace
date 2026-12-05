CARGOTRACE - EXCEPTION MANAGEMENT PACKAGE

Isi paket:
- ExceptionService: membuat exception, transisi status, notifikasi customer, dan audit log.
- Web/API controllers.
- Form Requests.
- Halaman daftar dan pengelolaan exception.

PENTING:
1. Buat backup folder project terlebih dahulu.
2. Ekstrak isi ZIP ke root project: C:\laragon\www\CargoTrace
3. File yang ada di dalam ZIP akan menggantikan ExceptionService.php yang lama.
   File lain di paket ini adalah file baru.
4. Route TIDAK ditimpa otomatis. Tambahkan potongan di bawah secara manual.

ROUTES WEB:
Tambahkan import di bagian atas routes/web.php:
use App\Http\Controllers\Web\ShipmentExceptionController;

Di dalam group middleware('auth'), tambahkan:
Route::get('/shipments/{shipmentId}/exceptions', [ShipmentExceptionController::class, 'index'])
    ->whereNumber('shipmentId')
    ->name('shipments.exceptions.index');
Route::post('/shipments/{shipmentId}/exceptions', [ShipmentExceptionController::class, 'store'])
    ->whereNumber('shipmentId')
    ->name('shipments.exceptions.store');
Route::patch('/exceptions/{exceptionId}', [ShipmentExceptionController::class, 'update'])
    ->whereNumber('exceptionId')
    ->name('shipments.exceptions.update');

ROUTES API:
Tambahkan import di bagian atas routes/api.php:
use App\Http\Controllers\Api\ShipmentExceptionController;

Di dalam group middleware('auth:sanctum'), tambahkan:
Route::get('/shipments/{shipmentId}/exceptions', [ShipmentExceptionController::class, 'index'])
    ->whereNumber('shipmentId');
Route::post('/shipments/{shipmentId}/exceptions', [ShipmentExceptionController::class, 'store'])
    ->whereNumber('shipmentId');
Route::patch('/exceptions/{exceptionId}', [ShipmentExceptionController::class, 'update'])
    ->whereNumber('exceptionId');

LINK DARI HALAMAN DETAIL SHIPMENT:
Di resources/views/shipments/show.blade.php, pada bagian Shipment Exceptions,
tambahkan link:
<a href="{{ route('shipments.exceptions.index', $shipment->id) }}"
   class="inline-block bg-blue-600 text-white px-4 py-2 rounded mt-3">
    Kelola Exceptions
</a>

Setelah ekstrak dan menambahkan route, jalankan:
php artisan optimize:clear
php artisan route:list --path=exceptions
php artisan test

JANGAN menjalankan migrate:fresh, migrate:refresh, db:wipe, rollback, DROP, atau TRUNCATE.
Migration tabel exception, notifications, dan audit_logs sudah ada di project sesuai konteks yang diberikan.
Jika muncul error, hentikan dulu dan kirim seluruh pesan error. Jangan lanjut menebak.
