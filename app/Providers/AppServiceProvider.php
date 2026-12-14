<?php

namespace App\Providers;

use App\Models\Pengaturan;
use App\Support\Kripto;
use App\Support\TautanReset;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Di belakang Cloudflare Tunnel request datang sebagai http; paksa URL absolut ikut APP_URL (https) supaya origin form/fetch sama dengan halaman.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Paginator::defaultView('partials.halaman');

        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim(config('app.url'), '/')
            . route('password.reset', ['token' => TautanReset::buat($user->getEmailForPasswordReset(), $token)], false));

        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Atur ulang kata sandi NESATECH')
            ->view('emails.nesatech', ['nama' => $user->nama, 'url' => rtrim(config('app.url'), '/') . route('password.reset', ['token' => TautanReset::buat($user->getEmailForPasswordReset(), $token)], false)]));

        // @rupiah(150000) -> Rp150.000
        Blade::directive('rupiah', fn ($n) => "<?php echo 'Rp' . number_format((int) ($n), 0, ',', '.'); ?>");

        // @ikon('wa') atau @ikon('wa', 'kelas')
        Blade::directive('ikon', fn ($arg) => "<?php echo \\App\\Support\\Ikon::svg($arg); ?>");

        // Data situs + kunci sesi (base64) untuk AES & signature di browser.
        View::composer('*', function ($view) {
            $view->with('situs', Pengaturan::semua());
            $token = session()->isStarted() ? session()->token() : null;
            $view->with('kunciSesi', $token ? base64_encode(Kripto::kunciSesi($token)) : '');
        });
    }
}
