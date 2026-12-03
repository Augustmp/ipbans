<?php

namespace Custom\IpBans\Filament\Admin\Resources\IpBans;

use App\Enums\CustomizationKey;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use Custom\IpBans\Filament\Admin\Resources\IpBans\Pages\ManageIpBans;
use Custom\IpBans\Models\IpBan;
use Custom\IpBans\Services\IpBanService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class IpBanResource extends Resource
{
    protected static ?string $model = IpBan::class;
    protected static string|\BackedEnum|null $navigationIcon = 'tabler-shield-lock';

    public static function getNavigationLabel(): string
    {
        return trans_choice('ip-bans::strings.ip_ban', 2);
    }

    public static function getModelLabel(): string
    {
        return trans_choice('ip-bans::strings.ip_ban', 1);
    }

    public static function getPluralModelLabel(): string
    {
        return trans_choice('ip-bans::strings.ip_ban', 2);
    }

    public static function getNavigationGroup(): ?string
    {
        if (user()?->getCustomization(CustomizationKey::TopNavigation) === 'topbar') {
            return null;
        }

        return trans('admin/dashboard.user');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) IpBan::query()->active()->count() ?: null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    /** @return array<int, TextColumn> */
    public static function getTableColumns(bool $withUser = true): array
    {
        $columns = [];

        if ($withUser) {
            $columns[] = TextColumn::make('user.username')
                ->label(trans_choice('ip-bans::strings.user', 1))
                ->icon('tabler-user')
                ->placeholder(trans('ip-bans::strings.unlinked_user'))
                ->searchable()
                ->url(fn (IpBan $ban) => $ban->user && auth()->user()->can('update', $ban->user)
                    ? EditUser::getUrl(['record' => $ban->user])
                    : null);
        }

        return [
            ...$columns,
            TextColumn::make('unbanned_at')
                ->label(trans('ip-bans::strings.status'))
                ->badge()
                ->sortable()
                ->formatStateUsing(fn ($state) => $state ? trans('ip-bans::strings.lifted') : trans('ip-bans::strings.active'))
                ->color(fn ($state) => $state ? 'success' : 'danger')
                ->icon(fn ($state) => $state ? 'tabler-lock-open' : 'tabler-ban'),
            TextColumn::make('reason')
                ->label(trans('ip-bans::strings.reason'))
                ->limit(50)
                ->tooltip(fn (IpBan $ban) => $ban->reason)
                ->placeholder(trans('ip-bans::strings.no_reason'))
                ->wrap(),
            TextColumn::make('bannedBy.username')
                ->label(trans('ip-bans::strings.banned_by'))
                ->icon('tabler-shield')
                ->placeholder('—')
                ->toggleable(),
            TextColumn::make('created_at')
                ->label(trans('ip-bans::strings.banned_at'))
                ->since()
                ->dateTimeTooltip()
                ->sortable(),
        ];
    }

    public static function makeUnbanAction(): Action
    {
        return Action::make('unban')
            ->label(trans('ip-bans::strings.unban'))
            ->icon('tabler-lock-open')
            ->color('success')
            ->visible(fn (IpBan $record) => $record->isActive() && static::canEdit($record))
            ->requiresConfirmation()
            ->modalHeading(trans('ip-bans::strings.modals.unban_heading'))
            ->modalDescription(trans('ip-bans::strings.modals.unban_description'))
            ->modalSubmitActionLabel(trans('ip-bans::strings.unban'))
            ->action(function (IpBan $record) {
                app(IpBanService::class)->unban($record, auth()->user());

                Notification::make()
                    ->title(trans('ip-bans::strings.notifications.unbanned'))
                    ->success()
                    ->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns(static::getTableColumns())
            ->filters([
                TernaryFilter::make('active')
                    ->label(trans('ip-bans::strings.status'))
                    ->placeholder(trans('ip-bans::strings.all'))
                    ->trueLabel(trans('ip-bans::strings.active'))
                    ->falseLabel(trans('ip-bans::strings.lifted'))
                    ->default(true)
                    ->queries(
                        true: fn (Builder $query) => $query->whereNull('unbanned_at'),
                        false: fn (Builder $query) => $query->whereNotNull('unbanned_at'),
                        blank: fn (Builder $query) => $query,
                    ),
            ])
            ->recordActions([static::makeUnbanAction()])
            ->emptyStateIcon('tabler-shield-check')
            ->emptyStateHeading(trans('ip-bans::strings.empty'))
            ->emptyStateDescription(trans('ip-bans::strings.empty_description'));
    }

    // IP values are intentionally never rendered in the staff UI.
    // Staff issue bans from a customer's user page using anonymized saved-address options.
    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageIpBans::route('/')];
    }
}
