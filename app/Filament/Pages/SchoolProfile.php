<?php

namespace App\Filament\Pages;

use App\Models\AuditEvent;
use App\Models\SchoolSetting;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SchoolProfile extends Page
{
    use HasPageShield;

    protected string $view = 'filament.pages.school-profile';

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'School profile';

    protected static ?int $navigationSort = 3;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $title = 'School Profile';

    public ?array $data = [];

    public bool $isEditing = false;

    public function mount(): void
    {
        $this->form->fill(SchoolSetting::current()->attributesToArray());

        $this->isEditing = false;
    }

    public function canEdit(): bool
    {
        return auth()->user()?->hasRole('super_admin') ?? false;
    }

    public function startEditing(): void
    {
        abort_unless($this->canEdit(), 403);

        $this->form->fill(SchoolSetting::current()->attributesToArray());

        $this->isEditing = true;
    }

    public function cancelEditing(): void
    {
        abort_unless($this->canEdit(), 403);

        $this->form->fill(SchoolSetting::current()->attributesToArray());

        $this->isEditing = false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('School profile')
                    ->tabs([

                        // 1. General identity
                        Tab::make('General Identity')
                            ->icon(Heroicon::OutlinedBuildingOffice2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Full School Name')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('short_name')
                                    ->label('Short Name')
                                    ->maxLength(255),

                                TextInput::make('school_code')
                                    ->label('School Code')
                                    ->maxLength(50)
                                    ->unique(
                                        table: 'school_settings',
                                        column: 'school_code',
                                        ignoreRecord: true,
                                    ),

                                TextInput::make('motto')
                                    ->label('School Motto')
                                    ->maxLength(255),

                            ])
                            ->columns(2),

                        // 2. About school
                        Tab::make('About School')
                            ->icon(Heroicon::OutlinedInformationCircle)
                            ->schema([
                                Textarea::make('about_school')
                                    ->label('About the School')
                                    ->rows(5)
                                    ->maxLength(10000)
                                    ->columnSpanFull(),

                                Textarea::make('school_history')
                                    ->label('School History')
                                    ->rows(6)
                                    ->maxLength(20000)
                                    ->columnSpanFull(),

                                DatePicker::make('established_on')
                                    ->label('Establishment Date')
                                    ->native(false),
                            ])
                            ->columns(2),

                        // 3. Mission, vision and values
                        Tab::make('Mission & Vision')
                            ->icon(Heroicon::OutlinedLightBulb)
                            ->schema([
                                Textarea::make('mission')
                                    ->label('Mission Statement')
                                    ->rows(5)
                                    ->maxLength(10000)
                                    ->columnSpanFull(),

                                Textarea::make('vision')
                                    ->label('Vision Statement')
                                    ->rows(5)
                                    ->maxLength(10000)
                                    ->columnSpanFull(),

                                Textarea::make('core_values')
                                    ->label('Core Values')
                                    ->helperText('Enter the school values, separated by commas or new lines.')
                                    ->rows(4)
                                    ->maxLength(5000)
                                    ->columnSpanFull(),
                            ]),

                        // 4. Contact information
                        Tab::make('Contact')
                            ->icon(Heroicon::OutlinedPhone)
                            ->schema([
                                TextInput::make('contact_email')
                                    ->label('Official Email')
                                    ->email()
                                    ->maxLength(255),

                                TextInput::make('phone')
                                    ->label('Main Phone Number')
                                    ->tel()
                                    ->maxLength(40),

                                TextInput::make('website')
                                    ->label('Website')
                                    ->url()
                                    ->maxLength(255),

                                TextInput::make('facebook_url')
                                    ->label('Facebook URL')
                                    ->url()
                                    ->maxLength(255),

                                TextInput::make('telegram_url')
                                    ->label('Telegram URL')
                                    ->url()
                                    ->maxLength(255),

                                TextInput::make('instagram_url')
                                    ->label('Instagram URL')
                                    ->url()
                                    ->maxLength(255),
                            ])
                            ->columns(2),

                        // 5. Address
                        Tab::make('Address')
                            ->icon(Heroicon::OutlinedMapPin)
                            ->schema([
                                TextInput::make('country')
                                    ->label('Country')
                                    ->maxLength(255),

                                TextInput::make('region')
                                    ->label('Region')
                                    ->maxLength(255),

                                TextInput::make('zone')
                                    ->label('Zone')
                                    ->maxLength(255),

                                TextInput::make('woreda')
                                    ->label('Woreda')
                                    ->maxLength(255),

                                TextInput::make('kebele')
                                    ->label('Kebele')
                                    ->maxLength(255),

                                TextInput::make('street')
                                    ->label('Street / Location')
                                    ->maxLength(255),

                                Textarea::make('address')
                                    ->label('Full Address')
                                    ->rows(3)
                                    ->maxLength(2000)
                                    ->columnSpanFull(),
                            ])
                            ->columns(2),

                        // 6. Administration
                        Tab::make('Administration')
                            ->icon(Heroicon::OutlinedUser)
                            ->schema([
                                TextInput::make('principal_name')
                                    ->label('Principal / Director Name')
                                    ->maxLength(255),

                                TextInput::make('principal_title')
                                    ->label('Official Title')
                                    ->maxLength(255),

                                TextInput::make('principal_email')
                                    ->label('Principal Email')
                                    ->email()
                                    ->maxLength(255),

                                TextInput::make('principal_phone')
                                    ->label('Principal Phone')
                                    ->tel()
                                    ->maxLength(40),
                            ])
                            ->columns(2),

                        // 7. Legal information
                        Tab::make('Legal Information')
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->schema([
                                TextInput::make('registration_number')
                                    ->label('Registration Number')
                                    ->maxLength(255),

                                TextInput::make('license_number')
                                    ->label('School License Number')
                                    ->maxLength(255),
                            ])
                            ->columns(2),

                        // 8. Branding
                        Tab::make('Branding')
                            ->icon(Heroicon::OutlinedPaintBrush)
                            ->schema([
                                FileUpload::make('logo_path')
                                    ->label('School Logo')
                                    ->image()
                                    ->disk('public')
                                    ->directory('school/branding')
                                    ->visibility('public')
                                    ->maxSize(2048)
                                    ->imageEditor()
                                    ->imagePreviewHeight('80px')
                                    ->panelLayout('compact')
                                    ->panelAspectRatio('1:1')
                                    ->helperText('Upload the school logo. Maximum size: 2 MB.')
                                    ->columnSpanFull(),

                                ColorPicker::make('primary_color')
                                    ->label('Primary Brand Color')
                                    ->required()
                                    ->default('#172b4d'),

                                ColorPicker::make('secondary_color')
                                    ->label('Secondary Brand Color')
                                    ->required()
                                    ->default('#d4af37'),
                            ])
                            ->columns(2),
                    ])
                    ->persistTabInQueryString()
                    ->columnSpanFull(),
            ])
            ->statePath('data')
            ->model(SchoolSetting::class);
    }

    public function save(): void
    {
        abort_unless($this->canEdit(), 403);

        $settings = SchoolSetting::current();

        $before = $settings->getAttributes();

        $settings->update($this->form->getState());

        $this->form->fill($settings->fresh()->attributesToArray());
        $this->isEditing = false;

        AuditEvent::record('school_profile.updated', $settings, [
            'before' => $before,
            'after' => $settings->fresh()->getAttributes(),
        ]);

        Notification::make()
            ->success()
            ->title('School profile saved successfully')
            ->body('Your school information has been updated.')
            ->send();
    }
}
