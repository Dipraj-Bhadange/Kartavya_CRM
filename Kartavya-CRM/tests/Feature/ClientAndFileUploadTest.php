<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Bureau;
use App\Models\BureauSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\RbacService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClientAndFileUploadTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        app(TenantContext::class)->bypass(function (): void {
            app(RbacService::class)->seedDefaults();
            $plan = SubscriptionPlan::query()->create([
                'name' => 'Growth', 'slug' => 'growth', 'billing_interval' => 'monthly',
                'duration_days' => 30, 'price' => 4999, 'currency' => 'INR',
                'max_clients' => 100, 'max_staff' => 10, 'storage_limit_mb' => 100,
                'monthly_sms_limit' => 500, 'monthly_whatsapp_limit' => 500, 'monthly_email_limit' => 500,
                'enabled_modules' => ['*'], 'is_active' => true,
            ]);
            $bureau = Bureau::factory()->create();
            BureauSubscription::query()->create([
                'bureau_id' => $bureau->id, 'subscription_plan_id' => $plan->id,
                'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(29),
                'price_snapshot' => 4999, 'currency' => 'INR', 'limits_snapshot' => $plan->limitsSnapshot(),
            ]);
            $this->owner = User::query()->create([
                'bureau_id' => $bureau->id, 'name' => 'Owner', 'email' => 'owner@files.test',
                'password' => Hash::make('Password@123'), 'is_active' => true,
            ]);
            $this->owner->assignRole(RoleName::BureauOwner);
        });
    }

    public function test_full_client_crud_filters_history_and_csv_export(): void
    {
        $token = $this->owner->createToken('test')->plainTextToken;

        $create = $this->withToken($token)->postJson('/api/v1/clients', [
            'full_name' => '=SUM(1,2) Aarav Deshmukh',
            'gender' => 'male',
            'date_of_birth' => '1994-03-15',
            'height_cm' => 178,
            'marital_status' => 'never_married',
            'religion' => 'Hindu',
            'caste' => 'Brahmin',
            'manglik_status' => 'non_manglik',
            'rashi' => 'Mesh',
            'mobile' => '+919822334455',
            'state' => 'Maharashtra',
            'district' => 'Pune',
            'education' => ['education_level' => 'master', 'degree' => 'M.Tech', 'college' => 'COEP'],
            'occupation' => ['occupation' => 'Software Engineer', 'company' => 'Infosys', 'annual_income' => 1800000],
            'family' => ['father_name' => 'Mr. Deshmukh', 'mother_name' => 'Mrs. Deshmukh', 'brothers_count' => 1],
            'partner_preference' => ['min_age' => 25, 'max_age' => 30, 'preferred_religions' => ['Hindu']],
            'references' => [['name' => 'Uncle Joshi', 'relationship' => 'Uncle', 'phone' => '+919811112222']],
        ])->assertCreated();

        $clientId = $create->json('data.id');

        $this->withToken($token)->getJson('/api/v1/clients?religion=Hindu&min_income=1000000&per_page=10')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta', 'message'])
            ->assertJsonCount(1, 'data');

        $this->withToken($token)->patchJson("/api/v1/clients/{$clientId}", [
            'status' => 'matched',
            'status_reason' => 'Family finalized meeting',
        ])->assertOk()->assertJsonPath('data.status', 'matched');

        $this->withToken($token)->getJson("/api/v1/clients/{$clientId}/history")
            ->assertOk()
            ->assertJsonCount(2, 'data.data');

        $csv = $this->withToken($token)->get('/api/v1/clients/export');
        $csv->assertOk();
        $content = $csv->streamedContent();
        // Verify CSV formula injection prefix escaping!
        $this->assertStringContainsString("'=SUM(1,2) Aarav Deshmukh", $content);
    }

    public function test_secure_photo_and_document_uploads_with_signed_urls_and_mime_check(): void
    {
        $token = $this->owner->createToken('test')->plainTextToken;

        $client = $this->withToken($token)->postJson('/api/v1/clients', [
            'full_name' => 'Priya Sharma',
            'gender' => 'female',
            'date_of_birth' => '1997-08-10',
            'mobile' => '+919833445566',
        ])->assertCreated();
        $clientId = $client->json('data.id');

        // Reject spoofed file with fake .jpg extension containing PHP script
        $fakePhp = UploadedFile::fake()->createWithContent('evil.jpg', '<?php system($_GET["c"]); ?>');
        $this->withToken($token)->postJson("/api/v1/clients/{$clientId}/photos", [
            'file' => $fakePhp,
        ])->assertStatus(422);

        // Valid image upload stored privately with randomized path
        $image = UploadedFile::fake()->image('profile.jpg', 400, 400);
        $uploadRes = $this->withToken($token)->postJson("/api/v1/clients/{$clientId}/photos", [
            'file' => $image,
            'is_primary' => true,
        ])->assertCreated();

        $photoId = $uploadRes->json('data.id');
        $signedUrl = $uploadRes->json('data.signed_url');

        // Unsigned direct URL must be forbidden!
        $this->get("/api/v1/files/photos/{$photoId}")->assertForbidden();

        // Signed URL streams successfully
        $this->get($signedUrl)->assertOk();

        // Valid PDF upload
        $pdf = UploadedFile::fake()->createWithContent('biodata.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
        $this->withToken($token)->postJson("/api/v1/clients/{$clientId}/documents", [
            'file' => $pdf,
            'document_type' => 'biodata',
            'title' => 'Client Biodata',
        ])->assertCreated();
    }
}
