<?php

namespace Custom\IpBans;

use App\Contracts\Plugins\HasPluginSettings;
use App\Traits\EnvironmentWriterTrait;
use Custom\IpBans\Rules\IpTargetRule;
use Filament\Contracts\Plugin;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Panel;
use Filament\Schemas\Components\Section;

class IpBansPlugin implements HasPluginSettings, Plugin
{
    use EnvironmentWriterTrait;

    public function getId(): string
    {
        return 'ip-bans';
    }

    public function register(Panel $panel): void
    {
        if ($panel->getId() !== 'admin') {
            return;
        }

        $panel->discoverResources(plugin_path($this->getId(), 'src/Filament/Admin/Resources'), 'Custom\\IpBans\\Filament\\Admin\\Resources');
    }

    public function boot(Panel $panel): void {}

    public function getSettingsFormData(): array
    {
        return [
            'whitelist' => array_filter(explode(',', (string) config('ip-bans.whitelist', ''))),
            'email_enabled' => (bool) config('ip-bans.email_enabled', true),
            'discord_webhook' => (string) config('ip-bans.discord_webhook', ''),
        ];
    }

    public function getSettingsForm(): array
    {
        return [
            Section::make(trans('ip-bans::strings.settings.safety'))
                ->schema([
                    TagsInput::make('whitelist')
                        ->label(trans('ip-bans::strings.settings.whitelist'))
                        ->placeholder(trans('ip-bans::strings.settings.whitelist_placeholder'))
                        ->hintIcon('tabler-question-mark')
                        ->hintIconTooltip(trans('ip-bans::strings.settings.whitelist_hint'))
                        ->nestedRecursiveRules([new IpTargetRule(checkBanState: false)])
                        ->default(fn () => array_filter(explode(',', (string) config('ip-bans.whitelist', '')))),
                ]),
            Section::make(trans('ip-bans::strings.settings.notifications'))
                ->schema([
                    Toggle::make('email_enabled')
                        ->label(trans('ip-bans::strings.settings.email_enabled'))
                        ->default(true),
                    TextInput::make('discord_webhook')
                        ->label(trans('ip-bans::strings.settings.discord_webhook'))
                        ->url()
                        ->maxLength(500)
                        ->helperText(trans('ip-bans::strings.settings.discord_hint')),
                ]),
        ];
    }

    public function saveSettings(array $data): void
    {
        $this->writeToEnvironment([
            'IPBANS_WHITELIST' => implode(',', $data['whitelist'] ?? []),
            'IPBANS_EMAIL_ENABLED' => !empty($data['email_enabled']) ? 'true' : 'false',
            'IPBANS_DISCORD_WEBHOOK' => trim((string) ($data['discord_webhook'] ?? '')),
        ]);

        Notification::make()
            ->title(trans('ip-bans::strings.settings.saved'))
            ->success()
            ->send();
    }
}
