<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Admin\Resources;

use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;
use Paymenter\Extensions\Others\BloxentStatus\Names;
use Paymenter\Extensions\Others\BloxentStatus\Probe;
use Paymenter\Extensions\Others\BloxentStatus\Status;

class PartResource extends Resource
{
    public const array WORDS = ['up' => 'Works', 'unknown' => 'Nobody looked for 10 minutes', 'work' => 'Planned work', 'slow' => 'Slow', 'down' => 'Does not work'];

    protected static ?string $model = Part::class;

    protected static string|\BackedEnum|null $navigationIcon = 'ri-server-line';

    protected static string|\UnitEnum|null $navigationGroup = 'Status';

    protected static ?string $modelLabel = 'part';

    protected static ?string $slug = 'bloxent-status-parts';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        $is = fn (string ...$kinds) => fn (Get $get): bool => in_array($get('kind'), $kinds, true);

        return $schema->columns(1)->components([
            TextInput::make('name')->label('Name')->required()->maxLength(80)->placeholder('Vienna 1'),
            TextInput::make('about')->label('In a few words')->maxLength(200),
            TextInput::make('group')->label('Stands under')->maxLength(80)->placeholder('Machines')->datalist(fn (): array => Part::whereNotNull('group')->distinct()->pluck('group')->all()),
            Select::make('kind')->label('How we look')->options(Part::KINDS)->default('http')->required()->live()->afterStateUpdated(fn (string $state, callable $set) => $set('every', ['dns' => 5, 'cert' => 60, 'beat' => 60][$state] ?? 1))->helperText('Two misses in a row are a problem. For a machine of Pterodactyl take the port of Wings, mostly 8080.'),
            TextInput::make('target')->label(fn (Get $get): string => ['tcp' => 'Machine and port', 'ping' => 'Machine', 'dns' => 'Name', 'cert' => 'Name'][$get('kind')] ?? 'Address')->maxLength(500)->visible($is('http', 'tcp', 'ping', 'dns', 'cert'))->required($is('http', 'tcp', 'ping', 'dns', 'cert'))->dehydratedWhenHidden(false)
                ->placeholder(fn (Get $get): string => ['tcp' => 'node1.example.com:8080', 'ping' => 'node1.example.com', 'dns' => 'example.com', 'cert' => 'panel.example.com'][$get('kind')] ?? 'https://panel.example.com')->helperText(fn (Get $get): string => $get('kind') === 'cert' ? 'Another port than 443 comes behind a colon, like mail.example.com:993. Visitors never see it.' : 'Visitors never see it.')
                ->rule(fn (Get $get): string => match ($get('kind')) {
                    'tcp' => 'regex:/^(\[[0-9a-f:]+\]|[a-z0-9.-]+):\d{1,5}$/i', 'ping' => 'regex:/^(\[?[0-9a-f:]+\]?|[a-z0-9][a-z0-9.-]*)$/i', 'dns' => 'regex:/^[a-z0-9_][a-z0-9_.-]*$/i', 'cert' => 'regex:/^[a-z0-9][a-z0-9.-]*(:\d{1,5})?$/i', default => 'url:http,https',
                }),
            Select::make('record')->label('Kind of entry')->options(Names::RECORDS)->default('A')->required($is('dns'))->visible($is('dns'))->selectablePlaceholder(false),
            TextInput::make('word')->label(fn (Get $get): string => $get('kind') === 'dns' ? 'What it must say' : 'Words that must be on the page')->maxLength(100)->visible($is('http', 'dns'))->helperText(fn (Get $get): ?string => $get('kind') === 'dns' ? 'Empty: anything is fine. So you also hear when somebody changes it.' : null),
            Select::make('every')->label(fn (Get $get): string => $get('kind') === 'beat' ? 'It calls every' : 'We look every')->options(fn (Get $get): array => array_filter([1 => 'Minute', 2 => '2 minutes', 5 => '5 minutes', 10 => '10 minutes', 15 => '15 minutes', 30 => '30 minutes', 60 => 'Hour', 360 => '6 hours', 720 => '12 hours', 1440 => 'Day', 10080 => 'Week'], fn (int $one): bool => $one <= 60 || $get('kind') === 'beat', ARRAY_FILTER_USE_KEY))->default(1)->required()->selectablePlaceholder(false)->visible($is('http', 'tcp', 'ping', 'dns', 'cert', 'beat')),
            TextInput::make('warn_days')->label('Tell the team before it ends')->suffix('days')->integer()->minValue(1)->maxValue(90)->default(14)->required($is('cert'))->visible($is('cert'))->helperText('Where your team hears of it stands in the settings of the extension.'),
            Placeholder::make('calls')->label('What it calls')->visible($is('beat'))->content(fn (?Part $record): string => $record?->token ? route('bxstatus.beat', $record->token) : 'Its own address. It stands here as soon as you have saved.')
                ->helperText('At the end of a backup, a timer or a bot: curl -fsS and this address. With /fail behind it, the program says itself that it went wrong. Before the first call nothing counts.'),
            TextInput::make('slow_ms')->label('Slow from')->suffix('ms')->integer()->minValue(1)->maxValue(8000)->visible($is('http', 'tcp', 'ping', 'dns')),
            Select::make('products')->label('Products that need it')->multiple()->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all())->helperText('People who have one see it on their dashboard when something happens here.'),
            Toggle::make('is_on')->label('On the page')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->emptyStateHeading('Nothing to look at yet')->emptyStateDescription('Start with your panel and your shop.')
            ->columns([
                TextColumn::make('name')->label('Part')->description(fn (Part $record): ?string => $record->group)->searchable(),
                TextColumn::make('now')->label('Now')->state(fn (Part $record): string => self::WORDS[Status::part($record, Status::open())])->description(fn (Part $record): ?string => $record->said ?? ($record->kind === 'beat' && ! $record->beat_at ? 'Waits for the first call' : ($record->valid_to ? 'Until '.$record->valid_to->isoFormat('LL') : ($record->ms !== null && $record->isTimed() ? "$record->ms ms" : null)))),
                TextColumn::make('target')->label('Where we look')->description(fn (Part $record): string => Part::KINDS[$record->kind] ?? '')->placeholder(fn (Part $record): string => $record->kind === 'beat' ? 'It calls us' : 'Nowhere')->limit(50),
                TextColumn::make('checked_at')->label('Last look')->since()->placeholder('Never'),
                TextColumn::make('is_on')->label('State')->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off'),
            ])
            ->recordActions([
                Action::make('look')->label('Look now')->visible(fn (Part $record): bool => ! in_array($record->kind, ['hand', 'beat'], true) && $record->is_on)->authorize('update')->action(function (Part $record): void {
                    Probe::look(collect([$record]));
                    $record->refresh();
                    Notification::make()->title($record->said ?? ($record->fails ? 'No answer' : 'Works'))->body($record->ms !== null ? "$record->ms ms" : null)->{$record->fails || $record->said ? 'warning' : 'success'}()->send();
                }),
                EditAction::make(), DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => PartResource\Pages\ManageParts::route('/')];
    }
}
