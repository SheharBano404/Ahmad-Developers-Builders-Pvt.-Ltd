<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Support\Enums\TextSize;
use Illuminate\Validation\ValidationException;

class Login extends FilamentLogin
{
    protected array $extraBodyAttributes = ['class' => 'adb-admin-login'];

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            $this->getEmailFormComponent(),
            $this->getPasswordFormComponent(),
            Text::make(fn (): string => $this->getErrorBag()->first('data.credentials'))
                ->visible(fn (): bool => $this->getErrorBag()->has('data.credentials'))
                ->color('danger')
                ->size(TextSize::Small)
                ->extraAttributes(['role' => 'alert']),
            $this->getRememberFormComponent(),
        ]);
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.credentials' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }
}
