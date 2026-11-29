<?php

namespace App\Filament;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Database\Eloquent\Model;

class EmailInitialAvatarProvider implements AvatarProvider
{
    public function get(Model $record): string
    {
        $email = trim((string) $record->getAttribute('email'));
        $initial = $email === '' ? '?' : mb_strtoupper(mb_substr($email, 0, 1));
        $descenderOffset = $initial === 'Q' ? '-.045em' : '0';
        $initial = htmlspecialchars($initial, ENT_QUOTES | ENT_XML1, 'UTF-8');

        // Spread consecutive user IDs around the hue wheel, including users with the same initial.
        $identity = $record->getKey() ?? crc32(mb_strtolower($email));
        $hue = ((($identity % 36000) * 13751) % 36000) / 100;
        $svg = <<<SVG
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">
                <rect width="64" height="64" fill="hsl({$hue}, 64%, 27%)"/>
                <text x="32" y="32" dy="{$descenderOffset}" text-anchor="middle"
                    style="transform: translateY(.35em); transform: translateY(.5cap)"
                    font-family="system-ui, sans-serif" font-size="34" font-weight="700" fill="#fff">{$initial}</text>
            </svg>
            SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
