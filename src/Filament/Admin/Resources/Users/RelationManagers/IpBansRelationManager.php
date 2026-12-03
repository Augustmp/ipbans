<?php

namespace Custom\IpBans\Filament\Admin\Resources\Users\RelationManagers;

use App\Models\User;
use Custom\IpBans\Filament\Admin\Resources\IpBans\IpBanResource;
use Custom\IpBans\Models\IpBan;
use Custom\IpBans\Services\IpBanService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class IpBansRelationManager extends RelationManager
{
    protected static string $relationship = 'ipBans';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        if (static::shouldSkipAuthorization()) {
            return true;
        }

        return IpBanResource::canViewAny();
    }

    /** @return array<string, string> Internal address value => anonymized label */
    private function banOptions(): array
    {
        /** @var User $user */
        $user = $this->getOwnerRecord();
        $service = app(IpBanService::class);

        $options = [];
        $index = 1;

        foreach ($service->knownIps($user)->reject(fn ($lastSeen, string $ip) => $service->isBanned($ip)) as $ip => $lastSeen) {
            $label = trans('ip-bans::strings.saved_address', ['number' => $index++]);
            if ($lastSeen) {
                $label .= ' · ' . trans('ip-bans::strings.last_seen', ['time' => $lastSeen->diffForHumans()]);
            }
            // Only an app-keyed opaque token reaches the browser; the address is resolved server-side.
            $options[$service->knownIpToken($ip)] = $label;
        }

        return $options;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(trans_choice('ip-bans::strings.ip_ban', 2))
            ->defaultSort('created_at', 'desc')
            ->columns(IpBanResource::getTableColumns(withUser: false))
            ->headerActions([
                Action::make('ban')
                    ->label(trans('ip-bans::strings.ban_user'))
                    ->icon('tabler-ban')
                    ->color('danger')
                    ->visible(fn () => IpBanResource::canCreate())
                    ->modalHeading(trans('ip-bans::strings.modals.ban_heading'))
                    ->modalDescription(trans('ip-bans::strings.modals.ban_description'))
                    ->modalSubmitActionLabel(trans('ip-bans::strings.ban'))
                    ->schema(function () {
                        $options = $this->banOptions();

                        return [
                            Select::make('ips')
                                ->label(trans('ip-bans::strings.known_ips'))
                                ->multiple()
                                ->options($options)
                                ->default(array_keys($options))
                                ->placeholder(trans('ip-bans::strings.no_known_ips'))
                                ->helperText($options === [] ? trans('ip-bans::strings.no_known_ips_hint') : trans('ip-bans::strings.known_ips_hint')),
                            Textarea::make('reason')
                                ->label(trans('ip-bans::strings.reason'))
                                ->maxLength(500)
                                ->rows(3),
                        ];
                    })
                    ->action(function (array $data, Action $action) {
                        $service = app(IpBanService::class);

                        /** @var User $user */
                        $user = $this->getOwnerRecord();

                        $targets = $service->resolveKnownIpTokens($user, $data['ips'] ?? [])
                            ->map(fn ($ip) => IpBanService::normalize((string) $ip))
                            ->filter()
                            ->unique()
                            ->values();

                        if ($targets->isEmpty()) {
                            Notification::make()
                                ->title(trans('ip-bans::strings.notifications.no_ips'))
                                ->warning()
                                ->send();

                            $action->halt();

                            return;
                        }

                        foreach ($targets as $target) {
                            if ($service->wouldLockOut($target, request()->ip())) {
                                Notification::make()
                                    ->title(trans('ip-bans::strings.validation.self_ban'))
                                    ->danger()
                                    ->send();

                                $action->halt();

                                return;
                            }
                        }

                        $bans = $service->banUser($user, $targets->all(), auth()->user(), $data['reason'] ?? null);

                        Notification::make()
                            ->title(trans('ip-bans::strings.notifications.banned', ['count' => $bans->count()]))
                            ->success()
                            ->send();
                    }),
                Action::make('unban_all')
                    ->label(trans('ip-bans::strings.unban_all'))
                    ->icon('tabler-lock-open')
                    ->color('success')
                    ->visible(fn () => IpBanResource::canEdit(new IpBan()) && $this->getOwnerRecord()->ipBans()->active()->exists())
                    ->requiresConfirmation()
                    ->modalHeading(trans('ip-bans::strings.modals.unban_all_heading'))
                    ->modalDescription(trans('ip-bans::strings.modals.unban_all_description'))
                    ->action(function () {
                        /** @var User $user */
                        $user = $this->getOwnerRecord();

                        $count = app(IpBanService::class)->unbanAllForUser($user, auth()->user());

                        Notification::make()
                            ->title(trans('ip-bans::strings.notifications.unbanned_many', ['count' => $count]))
                            ->success()
                            ->send();
                    }),
            ])
            ->recordActions([
                IpBanResource::makeUnbanAction(),
            ])
            ->emptyStateIcon('tabler-shield-check')
            ->emptyStateHeading(trans('ip-bans::strings.empty_user'))
            ->emptyStateDescription('');
    }
}
