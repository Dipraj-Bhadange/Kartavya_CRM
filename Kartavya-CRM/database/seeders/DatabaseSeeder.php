<?php

namespace Database\Seeders;

use App\Enums\RoleName;
use App\Enums\SubscriptionStatus;
use App\Models\Attendance;
use App\Models\Bureau;
use App\Models\BureauSubscription;
use App\Models\Client;
use App\Models\DemoRequest;
use App\Models\FollowUp;
use App\Models\MembershipPlan;
use App\Models\MessageTemplate;
use App\Models\PaymentMethod;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\SystemSetting;
use App\Models\Task;
use App\Models\User;
use App\Services\AuthService;
use App\Services\BillingService;
use App\Services\MatchmakingService;
use App\Services\MembershipService;
use App\Services\RbacService;
use App\Services\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /** @var TenantContext $tenant */
        $tenant = app(TenantContext::class);

        $tenant->bypass(function () use ($tenant): void {
            // 1. Seed Roles & Permissions
            app(RbacService::class)->seedDefaults();

            // 2. System Settings
            SystemSetting::query()->updateOrCreate(
                ['key' => 'platform_name'],
                ['group' => 'platform', 'value' => 'Kartavya Matrimony CRM', 'type' => 'string', 'is_public' => true],
            );
            SystemSetting::query()->updateOrCreate(
                ['key' => 'support_email'],
                ['group' => 'platform', 'value' => 'support@kartavyacrm.local', 'type' => 'string', 'is_public' => true],
            );

            // 3. SaaS Super Admin
            $superAdmin = User::query()->updateOrCreate(
                ['email' => 'superadmin@kartavyacrm.local'],
                [
                    'bureau_id' => null,
                    'name' => 'Platform Super Admin',
                    'phone' => '+919000000001',
                    'designation' => 'SaaS Super Admin',
                    'password' => Hash::make('Admin@12345'),
                    'is_active' => true,
                    'is_super_admin' => true,
                    'email_verified_at' => now(),
                ],
            );
            $superAdmin->syncRoles([RoleName::SuperAdmin]);

            // 4. SaaS Subscription Plans
            $starter = SubscriptionPlan::query()->updateOrCreate(
                ['slug' => 'starter-monthly'],
                [
                    'name' => 'Starter',
                    'description' => 'For growing local matrimony bureaus.',
                    'billing_interval' => 'monthly',
                    'duration_days' => 30,
                    'price' => 1999.00,
                    'currency' => 'INR',
                    'max_clients' => 250,
                    'max_staff' => 5,
                    'storage_limit_mb' => 2048,
                    'monthly_sms_limit' => 500,
                    'monthly_whatsapp_limit' => 500,
                    'monthly_email_limit' => 2000,
                    'enabled_modules' => ['clients', 'matching', 'tasks', 'attendance', 'membership', 'billing', 'communication'],
                    'features' => ['Up to 250 client profiles', '5 staff accounts', 'Automated matchmaking engine'],
                    'is_active' => true,
                    'sort_order' => 1,
                ],
            );

            $growth = SubscriptionPlan::query()->updateOrCreate(
                ['slug' => 'growth-monthly'],
                [
                    'name' => 'Growth',
                    'description' => 'Multi-staff matrimony bureau operations suite.',
                    'billing_interval' => 'monthly',
                    'duration_days' => 30,
                    'price' => 4999.00,
                    'currency' => 'INR',
                    'max_clients' => 2000,
                    'max_staff' => 25,
                    'storage_limit_mb' => 10240,
                    'monthly_sms_limit' => 3000,
                    'monthly_whatsapp_limit' => 3000,
                    'monthly_email_limit' => 10000,
                    'enabled_modules' => ['*'],
                    'features' => ['Up to 2,000 client profiles', '25 staff accounts', 'WhatsApp, SMS & Email queues'],
                    'is_active' => true,
                    'is_featured' => true,
                    'sort_order' => 2,
                ],
            );

            SubscriptionPlan::query()->updateOrCreate(
                ['slug' => 'enterprise-yearly'],
                [
                    'name' => 'Enterprise',
                    'description' => 'High-volume regional matrimony networks.',
                    'billing_interval' => 'yearly',
                    'duration_days' => 365,
                    'price' => 49999.00,
                    'currency' => 'INR',
                    'max_clients' => 25000,
                    'max_staff' => 200,
                    'storage_limit_mb' => 102400,
                    'monthly_sms_limit' => 25000,
                    'monthly_whatsapp_limit' => 25000,
                    'monthly_email_limit' => 100000,
                    'enabled_modules' => ['*'],
                    'features' => ['25,000 client profiles', '200 staff accounts', 'Priority SLA support'],
                    'is_active' => true,
                    'sort_order' => 3,
                ],
            );

            // 5. Two Demo Bureaus with all roles, clients, plans, matches, tasks, attendance & billing
            $authService = app(AuthService::class);

            $bureau1 = $this->seedBureau(
                name: 'Shubh Vivah Matrimony Bureau',
                slug: 'shubh-vivah',
                code: 'SHUBH',
                city: 'Pune',
                state: 'Maharashtra',
                email: 'owner@shubhvivah.local',
                plan: $growth,
                clientCount: 30,
                prefix: 'sv',
                authService: $authService,
                tenant: $tenant,
            );

            $bureau2 = $this->seedBureau(
                name: 'Anand Milan Matrimony',
                slug: 'anand-milan',
                code: 'ANAND',
                city: 'Ahmedabad',
                state: 'Gujarat',
                email: 'owner@anandmilan.local',
                plan: $starter,
                clientCount: 24,
                prefix: 'am',
                authService: $authService,
                tenant: $tenant,
            );

            // 6. Demo requests (SaaS public intake)
            DemoRequest::query()->updateOrCreate(
                ['email' => 'contact@mangalyabureau.example'],
                [
                    'bureau_name' => 'Mangalya Vivah Kendra',
                    'contact_name' => 'Rajesh Kulkarni',
                    'phone' => '+919822001122',
                    'city' => 'Nashik',
                    'state' => 'Maharashtra',
                    'estimated_clients' => 450,
                    'message' => 'Interested in migrating our spreadsheet database to Kartavya CRM.',
                    'status' => 'new',
                ],
            );
            DemoRequest::query()->updateOrCreate(
                ['email' => 'info@saptapadi.example'],
                [
                    'bureau_name' => 'Saptapadi Matrimonials',
                    'contact_name' => 'Neha Desai',
                    'phone' => '+919825003344',
                    'city' => 'Surat',
                    'state' => 'Gujarat',
                    'estimated_clients' => 800,
                    'message' => 'Would like a demo of WhatsApp alerts and matchmaking scoring.',
                    'status' => 'scheduled',
                    'assigned_to' => $superAdmin->id,
                    'scheduled_at' => now()->addDays(2),
                ],
            );

            // Keep phpstan/lint happy if unused vars
            unset($bureau1, $bureau2);
        });
    }

    private function seedBureau(
        string $name,
        string $slug,
        string $code,
        string $city,
        string $state,
        string $email,
        SubscriptionPlan $plan,
        int $clientCount,
        string $prefix,
        AuthService $authService,
        TenantContext $tenant,
    ): Bureau {
        $bureau = Bureau::query()->updateOrCreate(
            ['slug' => $slug],
            [
                'name' => $name,
                'code' => $code,
                'email' => $email,
                'phone' => '+9198000'.random_int(10000, 99999),
                'address' => "101 Main Road, {$city}",
                'city' => $city,
                'district' => $city,
                'state' => $state,
                'country' => 'India',
                'pincode' => $state === 'Maharashtra' ? '411001' : '380001',
                'timezone' => 'Asia/Kolkata',
                'currency' => 'INR',
                'status' => 'active',
            ],
        );

        $authService->seedBureauDefaults($bureau);

        // SaaS subscription + paid invoice
        $sub = BureauSubscription::query()->withoutGlobalScope('bureau')->updateOrCreate(
            ['bureau_id' => $bureau->id, 'subscription_plan_id' => $plan->id],
            [
                'status' => SubscriptionStatus::Active->value,
                'starts_at' => now()->subDays(10),
                'ends_at' => now()->addDays($plan->duration_days),
                'price_snapshot' => $plan->price,
                'currency' => $plan->currency,
                'limits_snapshot' => $plan->limitsSnapshot(),
            ],
        );

        $inv = SubscriptionInvoice::query()->withoutGlobalScope('bureau')->updateOrCreate(
            ['invoice_number' => "SAAS-{$code}-0001"],
            [
                'bureau_id' => $bureau->id,
                'bureau_subscription_id' => $sub->id,
                'status' => 'paid',
                'currency' => 'INR',
                'subtotal' => $plan->price,
                'tax_rate' => 18.0,
                'tax_amount' => round((float) $plan->price * 0.18, 2),
                'total_amount' => round((float) $plan->price * 1.18, 2),
                'amount_paid' => round((float) $plan->price * 1.18, 2),
                'issue_date' => today()->subDays(10)->toDateString(),
                'due_date' => today()->subDays(3)->toDateString(),
                'paid_at' => now()->subDays(9),
                'line_items' => [['description' => "SaaS {$plan->name} Plan", 'quantity' => 1, 'unit_price' => (float) $plan->price, 'total' => (float) $plan->price]],
            ],
        );

        SubscriptionPayment::query()->withoutGlobalScope('bureau')->updateOrCreate(
            ['payment_reference' => "SPAY-SEED-{$code}-01"],
            [
                'bureau_id' => $bureau->id,
                'bureau_subscription_id' => $sub->id,
                'subscription_invoice_id' => $inv->id,
                'gateway' => 'sandbox',
                'payment_method' => 'upi',
                'amount' => $inv->total_amount,
                'currency' => 'INR',
                'status' => 'succeeded',
                'is_sandbox' => true,
                'paid_at' => now()->subDays(9),
            ],
        );

        // Staff users covering every bureau role
        $staffDefinitions = [
            ['email' => $email, 'name' => "{$code} Owner", 'role' => RoleName::BureauOwner, 'designation' => 'Bureau Owner'],
            ['email' => "admin@{$slug}.local", 'name' => "{$code} Admin", 'role' => RoleName::BureauAdmin, 'designation' => 'Bureau Admin'],
            ['email' => "matchmaker@{$slug}.local", 'name' => "{$code} Matchmaker", 'role' => RoleName::MatchmakingManager, 'designation' => 'Matchmaking Manager'],
            ['email' => "accounts@{$slug}.local", 'name' => "{$code} Accounts", 'role' => RoleName::AccountsManager, 'designation' => 'Accounts Manager'],
            ['email' => "reception@{$slug}.local", 'name' => "{$code} Receptionist", 'role' => RoleName::Receptionist, 'designation' => 'Receptionist'],
            ['email' => "staff@{$slug}.local", 'name' => "{$code} Staff", 'role' => RoleName::BureauStaff, 'designation' => 'Relationship Executive'],
        ];

        $users = [];
        foreach ($staffDefinitions as $def) {
            $u = User::query()->updateOrCreate(
                ['email' => $def['email']],
                [
                    'bureau_id' => $bureau->id,
                    'name' => $def['name'],
                    'phone' => '+9197000'.random_int(10000, 99999),
                    'designation' => $def['designation'],
                    'timezone' => $bureau->timezone,
                    'password' => Hash::make('Password@123'),
                    'is_active' => true,
                    'is_super_admin' => false,
                    'email_verified_at' => now(),
                ],
            );
            $u->syncRoles([$def['role']]);
            $users[$def['role']->value] = $u;
        }

        $owner = $users[RoleName::BureauOwner->value];
        $matchmaker = $users[RoleName::MatchmakingManager->value];
        $staff = $users[RoleName::BureauStaff->value];
        $bureau->update(['owner_id' => $owner->id]);

        // Run bureau operational seeds strictly scoped to this bureau!
        $tenant->runForBureau($bureau->id, function () use ($bureau, $owner, $matchmaker, $staff, $clientCount, $code, $city, $state, $prefix): void {
            // Payment methods
            foreach ([
                ['name' => 'Cash', 'code' => 'cash', 'type' => 'offline'],
                ['name' => 'UPI / QR', 'code' => 'upi', 'type' => 'offline'],
                ['name' => 'Bank Transfer', 'code' => 'bank_transfer', 'type' => 'offline'],
                ['name' => 'Sandbox Gateway', 'code' => 'sandbox', 'type' => 'gateway', 'gateway' => 'sandbox'],
            ] as $pm) {
                PaymentMethod::query()->updateOrCreate(['bureau_id' => $bureau->id, 'code' => $pm['code']], $pm + ['bureau_id' => $bureau->id]);
            }

            // Membership Plans (client-side, separate from SaaS)
            $silver = MembershipPlan::query()->updateOrCreate(
                ['bureau_id' => $bureau->id, 'code' => 'SILVER'],
                ['bureau_id' => $bureau->id, 'name' => 'Silver 3 Months', 'duration_days' => 90, 'price' => 3500, 'max_proposals' => 15, 'max_contact_views' => 25, 'max_meetings' => 5, 'sort_order' => 1],
            );
            $gold = MembershipPlan::query()->updateOrCreate(
                ['bureau_id' => $bureau->id, 'code' => 'GOLD'],
                ['bureau_id' => $bureau->id, 'name' => 'Gold 6 Months', 'duration_days' => 180, 'price' => 6500, 'max_proposals' => 40, 'max_contact_views' => 75, 'max_meetings' => 15, 'sort_order' => 2],
            );
            MembershipPlan::query()->updateOrCreate(
                ['bureau_id' => $bureau->id, 'code' => 'VIP'],
                ['bureau_id' => $bureau->id, 'name' => 'VIP Assisted 1 Year', 'duration_days' => 365, 'price' => 15000, 'max_proposals' => 120, 'max_contact_views' => 200, 'max_meetings' => 40, 'sort_order' => 3],
            );

            // Message Templates
            MessageTemplate::query()->updateOrCreate(
                ['bureau_id' => $bureau->id, 'slug' => 'welcome_client', 'channel' => 'whatsapp'],
                [
                    'bureau_id' => $bureau->id,
                    'name' => 'Welcome Client',
                    'category' => 'onboarding',
                    'language' => 'en',
                    'body' => 'Namaste {{name}}, welcome to {{bureau_name}}. Your profile ID is {{client_code}}.',
                    'variables' => ['name', 'bureau_name', 'client_code'],
                    'approval_status' => 'approved',
                    'created_by' => $owner->id,
                ],
            );
            MessageTemplate::query()->updateOrCreate(
                ['bureau_id' => $bureau->id, 'slug' => 'match_suggestion', 'channel' => 'email'],
                [
                    'bureau_id' => $bureau->id,
                    'name' => 'Match Suggestion',
                    'category' => 'matching',
                    'subject' => 'New Match Suggestion — {{client_code}}',
                    'body' => 'Hello {{name}}, we found a new {{score}}% compatible match for your profile.',
                    'variables' => ['name', 'score', 'client_code'],
                    'approval_status' => 'approved',
                    'created_by' => $owner->id,
                ],
            );

            // Clients (fictional Indian matrimony data)
            $existingClients = Client::query()->where('bureau_id', $bureau->id)->count();
            if ($existingClients === 0) {
                $maleNames = ['Aarav Kulkarni', 'Rohan Deshmukh', 'Siddharth Joshi', 'Vikram Patil', 'Aditya Shah', 'Karan Mehta', 'Nikhil Patwardhan', 'Pranav Gokhale', 'Harsh Patel', 'Devansh Trivedi', 'Omkar Pawar', 'Manish Agarwal', 'Varun Nair', 'Tejas Shinde', 'Yashwant Bhosale'];
                $femaleNames = ['Ananya Kulkarni', 'Priya Deshmukh', 'Sneha Joshi', 'Pooja Patil', 'Meera Shah', 'Riya Mehta', 'Kavita Patwardhan', 'Tanvi Gokhale', 'Diya Patel', 'Isha Trivedi', 'Neha Pawar', 'Shreya Agarwal', 'Aishwarya Nair', 'Aditi Shinde', 'Rutuja Bhosale'];
                $religions = ['Hindu', 'Hindu', 'Hindu', 'Jain'];
                $castes = $state === 'Maharashtra' ? ['Brahmin', 'Maratha', 'Deshastha', 'Bania'] : ['Patel', 'Brahmin', 'Bania', 'Lohana'];
                $rashis = ['Mesh', 'Vrishabh', 'Mithun', 'Kark', 'Singh', 'Kanya', 'Tula', 'Vrishchik', 'Dhanu', 'Makar', 'Kumbh', 'Meen'];
                $educations = [
                    ['education_level' => 'bachelor', 'degree' => 'B.E. Computer Engineering', 'college' => 'COEP'],
                    ['education_level' => 'master', 'degree' => 'M.Tech Data Science', 'college' => 'IIT Bombay'],
                    ['education_level' => 'master', 'degree' => 'MBA Finance', 'college' => 'Symbiosis'],
                    ['education_level' => 'professional', 'degree' => 'MBBS', 'college' => 'BJ Medical College'],
                    ['education_level' => 'bachelor', 'degree' => 'B.Com / CA', 'college' => 'ICAI'],
                ];
                $occupations = [
                    ['occupation' => 'Software Engineer', 'occupation_category' => 'IT', 'company' => 'Infosys Technologies', 'annual_income' => 1800000],
                    ['occupation' => 'Product Manager', 'occupation_category' => 'IT', 'company' => 'TechCorp India', 'annual_income' => 2400000],
                    ['occupation' => 'Chartered Accountant', 'occupation_category' => 'Finance', 'company' => 'Deshmukh & Co.', 'annual_income' => 1500000],
                    ['occupation' => 'Doctor', 'occupation_category' => 'Healthcare', 'company' => 'City Care Hospital', 'annual_income' => 2200000],
                    ['occupation' => 'Business Owner', 'occupation_category' => 'Business', 'company' => 'Family Enterprise', 'annual_income' => 3000000],
                ];

                $createdClients = [];
                for ($i = 0; $i < $clientCount; $i++) {
                    $isMale = $i % 2 === 0;
                    $nameIdx = intdiv($i, 2) % count($maleNames);
                    $fullName = $isMale ? $maleNames[$nameIdx] : $femaleNames[$nameIdx];
                    $age = $isMale ? (26 + ($i % 8)) : (24 + ($i % 7));
                    $religion = $religions[$i % count($religions)];
                    $caste = $castes[$i % count($castes)];
                    $edu = $educations[$i % count($educations)];
                    $occ = $occupations[$i % count($occupations)];

                    $client = Client::query()->create([
                        'bureau_id' => $bureau->id,
                        'client_code' => sprintf('%s-%s-%04d', $code, now()->format('Y'), $i + 1),
                        'assigned_staff_id' => $i % 2 === 0 ? $matchmaker->id : $staff->id,
                        'created_by' => $owner->id,
                        'full_name' => $fullName,
                        'gender' => $isMale ? 'male' : 'female',
                        'date_of_birth' => now()->subYears($age)->subMonths($i % 12)->format('Y-m-d'),
                        'height_cm' => $isMale ? (168 + ($i % 16)) : (154 + ($i % 14)),
                        'weight_kg' => $isMale ? (66 + ($i % 15)) : (50 + ($i % 12)),
                        'marital_status' => $i % 9 === 0 ? 'divorced' : 'never_married',
                        'religion' => $religion,
                        'caste' => $caste,
                        'sub_caste' => $caste.' Sub',
                        'gotra' => ['Kashyap', 'Bharadwaj', 'Atri', 'Vashishtha'][$i % 4],
                        'manglik_status' => $i % 5 === 0 ? 'manglik' : 'non_manglik',
                        'rashi' => $rashis[$i % count($rashis)],
                        'nakshatra' => ['Rohini', 'Ashwini', 'Swati', 'Pushya'][$i % 4],
                        'mother_tongue' => $state === 'Maharashtra' ? 'Marathi' : 'Gujarati',
                        'diet' => $i % 3 === 0 ? 'veg' : 'jain_veg',
                        'mobile' => '+9198'.sprintf('%s%06d', $isMale ? '1' : '2', random_int(100000, 999999)),
                        'email' => sprintf('%s.client%d@demo.local', $prefix, $i + 1),
                        'address' => ($i + 1)." Heritage Park, {$city}",
                        'state' => $state,
                        'district' => $city,
                        'taluka' => $city,
                        'village' => 'Central Ward',
                        'status' => 'active',
                        'is_verified' => true,
                    ]);

                    $client->educations()->create($edu + ['bureau_id' => $bureau->id, 'passing_year' => 2016 + ($i % 7), 'is_highest' => true]);
                    $client->occupations()->create($occ + ['bureau_id' => $bureau->id, 'job_location' => $city, 'employment_type' => 'full_time', 'is_current' => true]);
                    $client->family()->create([
                        'bureau_id' => $bureau->id,
                        'father_name' => 'Mr. '.explode(' ', $fullName)[1].' Sr.',
                        'father_occupation' => 'Retired Government Officer',
                        'mother_name' => 'Mrs. '.explode(' ', $fullName)[1],
                        'mother_occupation' => 'Homemaker',
                        'brothers_count' => $i % 2,
                        'sisters_count' => ($i + 1) % 2,
                        'family_type' => $i % 2 === 0 ? 'nuclear' : 'joint',
                        'family_status' => 'upper_middle',
                        'native_place' => $city,
                    ]);
                    $client->partnerPreference()->create([
                        'bureau_id' => $bureau->id,
                        'min_age' => $isMale ? max(21, $age - 6) : $age,
                        'max_age' => $isMale ? $age : $age + 6,
                        'min_height_cm' => $isMale ? 150 : 165,
                        'max_height_cm' => $isMale ? 175 : 190,
                        'preferred_marital_statuses' => [$client->marital_status],
                        'preferred_religions' => [$religion],
                        'preferred_states' => [$state],
                        'min_annual_income' => $isMale ? 0 : 1000000,
                    ]);

                    $createdClients[] = $client;
                }

                // Memberships, Invoices & Payments for first 8 clients
                $membershipService = app(MembershipService::class);
                $billingService = app(BillingService::class);
                foreach (array_slice($createdClients, 0, 8) as $idx => $client) {
                    $chosenPlan = $idx % 2 === 0 ? $gold : $silver;
                    $membership = $membershipService->assign([
                        'client_id' => $client->id,
                        'membership_plan_id' => $chosenPlan->id,
                        'start_date' => today()->subDays($idx * 10)->toDateString(),
                        'generate_invoice' => true,
                    ], $owner);

                    $invModel = $membership->invoices()->first();
                    if ($invModel && $idx < 5) {
                        $billingService->recordPayment([
                            'client_id' => $client->id,
                            'invoice_id' => $invModel->id,
                            'membership_id' => $membership->id,
                            'gateway' => 'offline',
                            'method_label' => 'upi',
                            'amount' => (float) $invModel->total_amount,
                            'status' => 'succeeded',
                        ], $owner);
                    }
                }

                // Run real matchmaking engine for first 4 clients
                $matcher = app(MatchmakingService::class);
                $firstMatches = null;
                foreach (array_slice($createdClients, 0, 4) as $client) {
                    $generated = $matcher->findAutomaticMatches($client, $matchmaker, 40.0, 5);
                    if (! $firstMatches && $generated->isNotEmpty()) {
                        $firstMatches = $generated;
                    }
                }

                if ($firstMatches && $firstMatches->isNotEmpty()) {
                    $topMatch = $firstMatches->first();
                    $proposal = $matcher->createProposal($topMatch, ['message' => 'Family expressed strong interest after reviewing biodata.'], $matchmaker);
                    $matcher->respondToProposal($proposal, ['client_id' => $topMatch->candidate_client_id, 'response' => 'accepted', 'remarks' => 'Happy to proceed with a family meeting.'], $matchmaker);
                    $matcher->scheduleMeeting($topMatch, [
                        'match_proposal_id' => $proposal->id,
                        'title' => 'Introductory Family Meeting',
                        'scheduled_at' => now()->addDays(3)->setTime(11, 0),
                        'mode' => 'in_person',
                        'location' => "{$bureau->name} Office, {$city}",
                    ], $matchmaker);
                }

                // Tasks & Follow-ups
                foreach (array_slice($createdClients, 0, 6) as $idx => $client) {
                    Task::query()->create([
                        'bureau_id' => $bureau->id,
                        'client_id' => $client->id,
                        'assigned_to' => $idx % 2 === 0 ? $matchmaker->id : $staff->id,
                        'created_by' => $owner->id,
                        'title' => "Verify biodata & documents for {$client->full_name}",
                        'priority' => $idx === 0 ? 'high' : 'medium',
                        'status' => $idx < 2 ? 'completed' : 'pending',
                        'due_at' => $idx === 2 ? now()->subDay() : now()->addDays($idx + 1),
                        'completed_at' => $idx < 2 ? now()->subHours(4) : null,
                    ]);

                    FollowUp::query()->create([
                        'bureau_id' => $bureau->id,
                        'client_id' => $client->id,
                        'assigned_to' => $staff->id,
                        'created_by' => $owner->id,
                        'channel' => $idx % 2 === 0 ? 'call' : 'whatsapp',
                        'subject' => "Follow up on profile preferences — {$client->client_code}",
                        'status' => 'pending',
                        'scheduled_at' => $idx === 0 ? now()->addHours(2) : now()->addDays($idx + 1),
                    ]);
                }

                // Attendance records for last 5 days
                for ($d = 0; $d < 5; $d++) {
                    $day = today()->subDays($d);
                    foreach ([$matchmaker, $staff] as $u) {
                        Attendance::query()->updateOrCreate(
                            ['bureau_id' => $bureau->id, 'user_id' => $u->id, 'attendance_date' => $day->toDateString()],
                            [
                                'check_in_at' => $day->copy()->setTime(9, $d === 2 ? 55 : 25),
                                'check_out_at' => $d === 0 ? null : $day->copy()->setTime(18, 35),
                                'working_minutes' => $d === 0 ? 0 : 530,
                                'late_minutes' => $d === 2 ? 10 : 0,
                                'status' => $d === 2 ? 'late' : 'present',
                            ],
                        );
                    }
                }
            }
        });

        return $bureau;
    }
}
