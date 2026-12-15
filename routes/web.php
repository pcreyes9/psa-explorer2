<?php

use Illuminate\Support\Facades\Route;
use App\Models\Member;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CashVoucherController;
use App\Exports\CMERegistrationExport;
use App\Models\CMEProgram;
use App\Http\Controllers\StatementOfAccountController;
use Maatwebsite\Excel\Facades\Excel;

Route::get(
    '/cash-vouchers/{cashVoucher}/pdf',
    [CashVoucherController::class, 'voucherPdf']
)->name('cash-voucher.pdf');

Route::get(
    '/cash-vouchers/{cashVoucher}/check',
    [CashVoucherController::class, 'checkPdf']
)->name('cash-voucher.check');

Route::get(
    '/certificate/good-standing/{member}',
    [CertificateController::class, 'cogs']
)->name('certificate.cogs');

Route::get('/debug-php', function () {
    return [
        'php_version' => PHP_VERSION,
        'openssl_loaded' => extension_loaded('openssl'),
        'openssl_function' => function_exists('openssl_cipher_iv_length'),
        'ini' => php_ini_loaded_file(),
    ];
});

Route::get('/', function () {
    return redirect('/admin');
});

Route::get('/member-photo/{member}', function (string $memberId) {
    $image = Member::query()
        ->whereKey($memberId)
        ->value('mem_pic');

    if (blank($image)) {
        abort(404);
    }

    if (is_string($image) && str_starts_with($image, '0x')) {
        $image = hex2bin(substr($image, 2));
    }

    return response($image)
        ->header('Content-Type', 'image/jpeg')
        ->header('Cache-Control', 'private, max-age=31536000, immutable');
})->name('member.photo');

Route::get('/admin/cme-programs/{cmeProgram}/registrations/export', function (CMEProgram $cmeProgram) {

    return Excel::download(
        new CMERegistrationExport($cmeProgram),
        'CME-Registrations-' .
        $cmeProgram->cme_program_code .
        '.xlsx'
    );

})->name('cme-program.registrations.export');

Route::get(
    '/admin/members/{member}/statement-of-account',
    [StatementOfAccountController::class, 'generate']
)
    ->middleware('auth')
    ->name('members.statement-of-account');
