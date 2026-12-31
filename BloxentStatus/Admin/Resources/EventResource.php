<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Admin\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentStatus\Models\Event;
use Paymenter\Extensions\Others\BloxentStatus\Status;

class EventResource extends Resource
{
    public const array CLOSES = ['nothing' => 'Stays open', 'orders' => 'Takes no orders', 'all' => 'Is closed'];

    private const array NOW = Event::STATES + ['planned' => 'Planned', 'running' => 'Goes on now', 'done' => 'Done'];

    protected static ?string $model = Event::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-pulse-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Status';

    protected static ?string $modelLabel = 'problem or work';

    protected static ?string $navigationLabel = 'Problems and work';

    protected static ?string $pluralModelLabel = 'problems and work';

    protected static ?string $slug = 'bloxent-status-events';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        return (string) (Event::open()->count() ?: '') ?: null;
    }

    public static function form(Schema $schema): Schema
    {
        $work = fn (Get $get): bool => $get('kind') === 'work';

        return $schema->columns(1)->components([
            Select::make('kind')->label('What is it')->options(['problem' => 'Something does not work', 'work' => 'Planned work'])->default('problem')->required()->live()->disabledOn('edit'),
            TextInput::make('title')->label('Title')->maxLength(150)->required(fn (?Event $record): bool => ! $record?->is_auto),
            Select::make('parts')->label('What it is about')->relationship('parts', 'name')->multiple()->preload()->helperText('Nothing chosen: everything.'),
            Select::make('level')->label('How bad')->options(['down' => 'Does not work', 'slow' => 'Works, but slowly or in part'])->default('down')->required()->hidden($work),
            DateTimePicker::make('starts_at')->label('From')->seconds(false)->default(fn () => now())->required()->timezone(config('app.timezone')),
            DateTimePicker::make('ends_at')->label('Until')->seconds(false)->after('starts_at')->visible($work)->required($work)->timezone(config('app.timezone')),
            Select::make('closes')->label('Your shop meanwhile')->options(self::CLOSES)->default('nothing')->required()->helperText('Your team gets in, payments arrive, and bills can always be paid.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('starts_at', 'desc')->modifyQueryUsing(fn ($query) => $query->with(['parts', 'updates']))->emptyStateHeading('Nothing happened yet')
            ->columns([
                TextColumn::make('title')->label('What')->state(fn (Event $record): string => $record->said())->wrap()->description(fn (Event $record): string => ($record->is_auto ? 'Noticed by itself. ' : '').($record->updates->first()?->text ?? 'Nothing written yet')),
                TextColumn::make('now')->label('State')->state(fn (Event $record): string => self::NOW[$record->now()] ?? $record->now())->wrap()->description(fn (Event $record): ?string => $record->closes !== 'nothing' && ! $record->isOver() ? 'Your shop: '.self::CLOSES[$record->closes] : null),
                TextColumn::make('parts.name')->label('About')->placeholder('Everything'),
                TextColumn::make('starts_at')->label('From')->dateTime()->sortable()->description(fn (Event $record): ?string => $record->ends_at ? 'until '.$record->ends_at->toDayDateTimeString() : null),
            ])
            ->filters([SelectFilter::make('kind')->label('What')->options(['problem' => 'Problems', 'work' => 'Planned work'])])
            ->recordActions([
                Action::make('say')->label('Write')->authorize('update')->schema([
                    Select::make('state')->label('How it stands')->options(Event::STATES)->default(fn (Event $record): string => $record->state)->required()->hidden(fn (Event $record): bool => $record->kind === 'work'),
                    Textarea::make('text')->label('What people read')->required()->rows(4)->maxLength(3000),
                ])->action(fn (Event $record, array $data) => Status::say($record, $data['state'] ?? null, $data['text'])),
                Action::make('tell')->label('Send letters')->authorize('update')->visible(fn (Event $record): bool => $record->told !== $record->now())->requiresConfirmation()
                    ->modalDescription(fn (Event $record): string => 'To everybody with an active service there: '.Status::concerned($record)->count().'. They read what you wrote last.')->action(fn (Event $record) => Notification::make()->title('Letters: '.Status::tell($record))->success()->send()),
                Action::make('end')->label('Is over')->color('success')->authorize('update')->visible(fn (Event $record): bool => in_array($record->now(), ['running', 'looking', 'found', 'watching'], true))->requiresConfirmation()->action(fn (Event $record) => $record->update(['ends_at' => now(), 'state' => 'solved'])),
                EditAction::make(), DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => EventResource\Pages\ManageEvents::route('/')];
    }
}
