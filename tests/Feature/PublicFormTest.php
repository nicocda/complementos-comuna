<?php

namespace Tests\Feature;

use App\Enums\SubmissionStatus;
use App\Filament\Resources\FormSubmissions\Pages\ListFormSubmissions;
use App\Filament\Resources\FormSubmissions\Pages\ViewFormSubmission;
use App\Models\FormSubmission;
use App\Notifications\SubmissionApproved;
use App\Notifications\SubmissionRejected;
use App\Services\FormSubmissionExport;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PublicFormTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/formularios/oblea-monopatin';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        Storage::fake('local');
        Notification::fake();
    }

    /**
     * @return array<string, mixed>
     */
    private function answers(array $overrides = []): array
    {
        return [
            'first_name' => 'Ana',
            'last_name' => 'Prueba',
            'document' => '30.123.456',
            'address' => 'Calle Falsa 123',
            'city' => 'Cañada Rosquín',
            'email' => 'ana@example.com',
            'phone' => '+54 9 3401 123456',
            'brand' => 'Marca',
            'model' => 'M1',
            'color' => 'Negro',
            'serial_number' => ' ab 123 ',
            'training_certificate' => UploadedFile::fake()->create('certificado.pdf', 100, 'application/pdf'),
            'consent' => '1',
            ...$overrides,
        ];
    }

    private function submitted(): FormSubmission
    {
        $this->post(self::URL, $this->answers())->assertSessionHasNoErrors();

        return FormSubmission::query()->latest('id')->firstOrFail();
    }

    public function test_anyone_can_open_and_send_the_form(): void
    {
        $this->get(self::URL)->assertOk()->assertSee('Número de serie');

        $this->post(self::URL, $this->answers())->assertRedirect(self::URL.'/enviado');

        $submission = FormSubmission::query()->sole();
        $this->assertSame(SubmissionStatus::Pending, $submission->status);
        $this->assertSame('30123456', $submission->data['document']);
        $this->assertSame('3401123456', $submission->applicant_phone);
        $this->assertSame('AB123', $submission->unique_value);
        $this->assertArrayNotHasKey('consent', $submission->data);
        Storage::disk('local')->assertExists($submission->files['training_certificate']['path']);
    }

    public function test_invalid_answers_are_refused(): void
    {
        $this->post(self::URL, $this->answers([
            'document' => 'abc',
            'consent' => null,
            'training_certificate' => UploadedFile::fake()->create('virus.exe', 10),
        ]))->assertSessionHasErrors(['document', 'consent', 'training_certificate']);

        $this->assertSame(0, FormSubmission::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_serial_number_cannot_be_registered_twice(): void
    {
        $this->submitted();

        $this->post(self::URL, $this->answers(['serial_number' => 'AB123']))->assertSessionHasErrors('serial_number');

        $this->assertSame(1, FormSubmission::query()->count());
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_bots_filling_the_hidden_field_are_ignored(): void
    {
        $this->post(self::URL, $this->answers(['website' => 'http://spam.test']))->assertRedirect(self::URL.'/enviado');

        $this->assertSame(0, FormSubmission::query()->count());
    }

    public function test_unpublished_form_is_not_found(): void
    {
        config(['public_forms.published' => []]);

        $this->get(self::URL)->assertNotFound();
        $this->post(self::URL, $this->answers())->assertNotFound();
    }

    public function test_approval_emails_the_permit_and_revoking_voids_it(): void
    {
        $submission = $this->submitted();
        $permit = '/oblea/'.$submission->token;

        $this->get($permit)->assertNotFound();

        $this->actingAs($this->userWithRole(Permissions::ROLE_ADMIN));
        $page = Livewire::test(ViewFormSubmission::class, ['record' => $submission->getKey()]);
        $page->assertSee('AB123')->callAction('approve')->assertHasNoActionErrors()->assertRedirect();

        $this->assertSame(SubmissionStatus::Approved, $submission->refresh()->status);
        Notification::assertSentOnDemand(SubmissionApproved::class, function (SubmissionApproved $notification, array $channels, AnonymousNotifiable $to) {
            $mail = $notification->toMail($to);

            return $to->routes['mail'] === 'ana@example.com'
                && str_starts_with($mail->rawAttachments[0]['data'], "\x89PNG");
        });

        auth()->logout();
        $this->get($permit)->assertOk()->assertSee('OBLEA VIGENTE')->assertSee('terminado en 456')->assertDontSee('30123456');

        $this->actingAs($this->userWithRole(Permissions::ROLE_ADMIN));
        Livewire::test(ViewFormSubmission::class, ['record' => $submission->getKey()])
            ->callAction('revoke', ['reason' => 'Vehículo vendido']);

        $this->get($permit)->assertOk()->assertSee('OBLEA ANULADA');
    }

    public function test_rejection_emails_the_reason(): void
    {
        $submission = $this->submitted();
        $this->actingAs($this->userWithRole(Permissions::ROLE_ADMIN));

        Livewire::test(ViewFormSubmission::class, ['record' => $submission->getKey()])
            ->callAction('reject', ['reason' => 'Certificado ilegible']);

        $this->assertSame(SubmissionStatus::Rejected, $submission->refresh()->status);
        Notification::assertSentOnDemand(SubmissionRejected::class);
        $this->get('/oblea/'.$submission->token)->assertNotFound();
    }

    public function test_only_authorized_roles_see_submissions_and_files(): void
    {
        $submission = $this->submitted();
        $file = "/inscripciones/{$submission->getKey()}/archivos/training_certificate";

        $this->get($file)->assertRedirect('/admin/login');

        $this->actingAs($this->userWithRole(Permissions::ROLE_SUPERIOR));
        $this->get($file)->assertForbidden();
        $this->get('/admin/inscripciones')->assertForbidden();

        $this->actingAs($this->userWithRole(Permissions::ROLE_ADMIN));
        $this->get($file)->assertOk()->assertDownload('inscripcion-00001-training_certificate.pdf');
        Livewire::test(ListFormSubmissions::class)->assertCanSeeTableRecords([$submission]);
    }

    public function test_export_neutralizes_spreadsheet_formulas(): void
    {
        $this->post(self::URL, $this->answers(['brand' => '=HYPERLINK("x")']))->assertSessionHasNoErrors();
        $this->actingAs($this->userWithRole(Permissions::ROLE_ADMIN));

        Livewire::test(ListFormSubmissions::class)
            ->callAction('export', ['form' => 'oblea-monopatin'])
            ->assertFileDownloaded('oblea-monopatin-'.now()->format('Ymd').'.csv');

        ob_start();
        app(FormSubmissionExport::class)->download('oblea-monopatin')->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}
