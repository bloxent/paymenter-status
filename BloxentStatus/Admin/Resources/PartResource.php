<?php

namespace Paymenter\Extensions\Others\BloxentStatus\Admin\Resources;

use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;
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
            Select::make('kind')->label('How we look')->options(Part::KINDS)->default('http')->required()->live()->helperText('Once a minute. Two misses in a row are a problem. For a machine of Pterodactyl take the port of Wings, mostly 8080.'),
            TextInput::make('target')->label(fn (Get $get): string => $get('kind') === 'tcp' ? 'Machine and port' : 'Address')->maxLength(500)->visible($is('http', 'tcp'))->required($is('http', 'tcp'))
                ->placeholder(fn (Get $get): string => $get('kind') === 'tcp' ? 'node1.example.com:8080' : 'https://panel.example.com')->helperText('Visitors never see it.')
                ->rule(fn (Get $get): string => $get('kind') === 'tcp' ? 'regex:/^(\[[0-9a-f:]+\]|[a-z0-9.-]+):\d{1,5}$/i' : 'url:http,https'),
            TextInput::make('word')->label('Words that must be on the page')->maxLength(100)->visible($is('http')),
            TextInput::make('slow_ms')->label('Slow from')->suffix('ms')->integer()->minValue(1)->maxValue(8000)->visible($is('http', 'tcp')),
            Select::make('products')->label('Products that need it')->multiple()->options(fn (): array => Product::orderBy('name')->pluck('name', 'id')->all())->helperText('People who have one see it on their dashboard when something happens here.'),
            Toggle::make('is_on')->label('On the page')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('sort')->reorderable('sort')->emptyStateHeading('Nothing to look at yet')->emptyStateDescription('Start with your panel and your shop.')
            ->columns([
                TextColumn::make('name')->label('Part')->description(fn (Part $record): ?string => $record->group)->searchable(),
                TextColumn::make('now')->label('Now')->state(fn (Part $record): string => self::WORDS[Status::part($record, Status::open())])->description(fn (Part $record): ?string => $record->said ?? ($record->ms !== null ? "$record->ms ms" : null)),
                TextColumn::make('target')->label('Where we look')->placeholder('By hand')->limit(50),
                TextColumn::make('checked_at')->label('Last look')->since()->placeholder('Never'),
                TextColumn::make('is_on')->label('State')->formatStateUsing(fn (bool $state): string => $state ? 'On' : 'Off'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => PartResource\Pages\ManageParts::route('/')];
    }
}
