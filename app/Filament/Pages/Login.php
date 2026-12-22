<?php

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Forms\Form;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Validation\ValidationException;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use DiogoGPinto\AuthUIEnhancer\Pages\Auth\Concerns\HasCustomLayout;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Illuminate\Support\Facades\Hash;

class Login extends BaseLogin
{
    use HasCustomLayout;

    protected static string $view = 'vendor.filament-panels.pages.auth.login';

    public function mount(): void
    {
        parent::mount();

        // If SSO is enabled, redirect to SSO login route immediately
        // This prevents any custom login form from being rendered
        $ssoEnabled = config('nexaid.enabled', false) || config('iam.enabled', false) || env('USE_SSO', false);
        if ($ssoEnabled) {
            $loginRoute = \Illuminate\Support\Facades\Route::has('nexaid.login') ? 'nexaid.login' : 'sso.login';
            $this->redirect(route($loginRoute), navigate: false);
            return;
        }

        // Auto-fill credentials in local environment for development
        if (app()->isLocal()) {
            $this->form->fill([
                'nip' => '0000.00000',
                'password' => 'adminpassword',
                'remember' => true,
            ]);
        }
    }

    public function authenticate(): ?LoginResponse
    {
        // Prevent custom login if SSO is enabled
        // This is a safeguard in case form submission happens despite redirect
        $ssoEnabled = config('nexaid.enabled', false) || config('iam.enabled', false) || env('USE_SSO', false);
        if ($ssoEnabled) {
            $loginRoute = \Illuminate\Support\Facades\Route::has('nexaid.login') ? 'nexaid.login' : 'sso.login';
            return $this->redirect(route($loginRoute), navigate: false);
        }

        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        // build credentials once for reuse
        $credentials = $this->getCredentialsFromFormData($data);

        // lookup user by NIP so we can check status before attempting auth
        $user = User::where('nip', $data['nip'])->first();

        if ($user && in_array($user->status, ['inactive', 'suspended'])) {
            $statusMessage = match ($user->status) {
                'inactive' => 'Akun Anda belum diaktifkan. Silakan hubungi administrator.',
                'suspended' => 'Akun Anda sedang ditangguhkan karena pelanggaran atau alasan lain.',
            };

            $notificationType = match ($user->status) {
                'inactive' => 'warning',
                'suspended' => 'danger',
            };

            Notification::make()
                ->title('Akses Ditolak')
                ->body($statusMessage)
                ->$notificationType()
                ->persistent()
                ->send();

            throw ValidationException::withMessages([
                'data.nip' => $statusMessage,
            ]);
        }

        // attempt login once, password is verified internally by the guard
        if (!Filament::auth()->attempt($credentials, $data['remember'] ?? false)) {
            // Determine whether the problem is a non-existent NIP or a wrong password
            if (! $user) {
                $message = 'NIP tidak ditemukan. Silakan periksa kembali.';
                $field = 'data.nip';
            } else {
                $message = 'Password salah. Silakan coba lagi.';
                $field = 'data.password';
            }

            Notification::make()
                ->title('Login Gagal')
                ->body($message)
                ->danger()
                ->persistent()
                ->send();

            throw ValidationException::withMessages([
                $field => $message,
            ]);
        }

        $user = Filament::auth()->user();

        if (
            ($user instanceof FilamentUser) &&
            (!$user->canAccessPanel(Filament::getCurrentPanel()))
        ) {
            Filament::auth()->logout();

            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }

    /**
     * @return array<int | string, string | Form>
     */
    protected function getForms(): array
    {
        return [
            'form' => $this->form(
                $this->makeForm()
                    ->schema([
                        $this->getNIPFormComponent(),
                        $this->getPasswordFormComponent(),
                        $this->getRememberFormComponent(),
                    ])
                    ->statePath('data'),
            ),
        ];
    }

    protected function getNIPFormComponent(): Component
    {
        return TextInput::make('nip')
            ->label(__('nip'))
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'nip' => $data['nip'],
            'password' => $data['password'],
        ];
    }
}
