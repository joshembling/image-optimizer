<?php

namespace Joshembling\ImageOptimizer\Tests;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Livewire;

class FileUploadTest extends TestCase
{
    public function test_stored_name_does_not_keep_the_client_extension(): void
    {
        Storage::fake('public');

        $path = $this->upload(
            FileUpload::make('document')->disk('public')->directory('documents'),
            // Fake files guess their MIME type from the name; real uploads detect it from the content.
            UploadedFile::fake()->createWithContent('shell.php', "<?php echo 'x';\n")->mimeType('text/x-php'),
        );

        $this->assertStringStartsWith('documents/', $path);
        $this->assertStringNotContainsString('.', basename($path));
        Storage::disk('public')->assertExists($path);
    }

    public function test_optimized_image_is_stored_with_the_output_format_extension(): void
    {
        Storage::fake('public');

        $path = $this->upload(
            FileUpload::make('document')->disk('public')->directory('images')->image()->optimize('webp'),
            UploadedFile::fake()->image('photo.png', 20, 10),
        );

        $this->assertMatchesRegularExpression('#^images/[A-Za-z0-9]{40}\.webp$#', $path);
        $this->assertSame('image/webp', Storage::disk('public')->mimeType($path));
    }

    private function upload(FileUpload $field, UploadedFile $file): string
    {
        $component = new class extends Component implements HasForms
        {
            use InteractsWithForms;

            public static FileUpload $field;

            public ?array $data = [];

            public ?string $saved = null;

            public function mount(): void
            {
                $this->form->fill();
            }

            public function form(Form $form): Form
            {
                return $form->schema([self::$field])->statePath('data');
            }

            public function save(): void
            {
                $this->saved = $this->form->getState()['document'];
            }

            public function render(): string
            {
                return '<div></div>';
            }
        };

        $component::$field = $field;

        return Livewire::test($component::class)
            ->set('data.document', $file)
            ->call('save')
            ->assertHasNoErrors()
            ->get('saved');
    }
}
