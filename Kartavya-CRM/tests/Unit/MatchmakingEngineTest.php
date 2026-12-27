<?php

namespace Tests\Unit;

use App\Models\Bureau;
use App\Models\Client;
use App\Models\MatchCriterion;
use App\Services\MatchmakingService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatchmakingEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_compatibility_engine_scores_aligned_vs_mismatched_profiles_accurately(): void
    {
        app(TenantContext::class)->bypass(function (): void {
            $bureau = Bureau::factory()->create();

            $primary = Client::factory()->create([
                'bureau_id' => $bureau->id,
                'gender' => 'male',
                'date_of_birth' => now()->subYears(29)->format('Y-m-d'),
                'height_cm' => 178,
                'marital_status' => 'never_married',
                'religion' => 'Hindu',
                'caste' => 'Brahmin',
                'sub_caste' => 'Deshastha',
                'manglik_status' => 'non_manglik',
                'rashi' => 'Mesh',
                'state' => 'Maharashtra',
                'district' => 'Pune',
            ]);
            $primary->educations()->create(['bureau_id' => $bureau->id, 'education_level' => 'master', 'degree' => 'M.Tech', 'is_highest' => true]);
            $primary->occupations()->create(['bureau_id' => $bureau->id, 'occupation' => 'Software Engineer', 'occupation_category' => 'IT', 'annual_income' => 2000000, 'is_current' => true]);
            $primary->partnerPreference()->create([
                'bureau_id' => $bureau->id,
                'min_age' => 24,
                'max_age' => 29,
                'min_height_cm' => 155,
                'max_height_cm' => 172,
                'preferred_religions' => ['Hindu'],
                'preferred_castes' => ['Brahmin'],
                'preferred_marital_statuses' => ['never_married'],
                'preferred_states' => ['Maharashtra'],
                'preferred_manglik_statuses' => ['non_manglik'],
                'min_annual_income' => 800000,
            ]);

            $strongCandidate = Client::factory()->create([
                'bureau_id' => $bureau->id,
                'gender' => 'female',
                'date_of_birth' => now()->subYears(26)->format('Y-m-d'),
                'height_cm' => 162,
                'marital_status' => 'never_married',
                'religion' => 'Hindu',
                'caste' => 'Brahmin',
                'sub_caste' => 'Deshastha',
                'manglik_status' => 'non_manglik',
                'rashi' => 'Singh',
                'state' => 'Maharashtra',
                'district' => 'Pune',
            ]);
            $strongCandidate->educations()->create(['bureau_id' => $bureau->id, 'education_level' => 'master', 'degree' => 'MBA', 'is_highest' => true]);
            $strongCandidate->occupations()->create(['bureau_id' => $bureau->id, 'occupation' => 'Product Analyst', 'occupation_category' => 'IT', 'annual_income' => 1200000, 'is_current' => true]);

            $weakCandidate = Client::factory()->create([
                'bureau_id' => $bureau->id,
                'gender' => 'female',
                'date_of_birth' => now()->subYears(39)->format('Y-m-d'),
                'height_cm' => 140,
                'marital_status' => 'divorced',
                'religion' => 'Christian',
                'caste' => 'Other',
                'sub_caste' => 'Other',
                'manglik_status' => 'manglik',
                'rashi' => 'Makar',
                'state' => 'Kerala',
                'district' => 'Kochi',
            ]);
            $weakCandidate->educations()->create(['bureau_id' => $bureau->id, 'education_level' => 'high_school', 'degree' => 'HSC', 'is_highest' => true]);
            $weakCandidate->occupations()->create(['bureau_id' => $bureau->id, 'occupation' => 'Artist', 'occupation_category' => 'Arts', 'annual_income' => 200000, 'is_current' => true]);

            $engine = app(MatchmakingService::class);
            $strongEval = $engine->evaluateCompatibility($primary, $strongCandidate);
            $weakEval = $engine->evaluateCompatibility($primary, $weakCandidate);

            $this->assertGreaterThanOrEqual(85.0, $strongEval['compatibility_score']);
            $this->assertTrue($strongEval['mandatory_passed']);
            $this->assertNotEmpty($strongEval['matched_criteria']);
            $this->assertStringContainsString('Compatibility is', $strongEval['explanation']);

            $this->assertLessThan(35.0, $weakEval['compatibility_score']);
            $this->assertFalse($weakEval['mandatory_passed']);
            $this->assertNotEmpty($weakEval['unmatched_criteria']);

            // Verify custom criteria weights dynamically change the computed score
            MatchCriterion::query()->create(['bureau_id' => $bureau->id, 'criterion_key' => 'religion', 'label' => 'Religion', 'weight' => 100, 'is_enabled' => true, 'is_mandatory' => true]);
            MatchCriterion::query()->create(['bureau_id' => $bureau->id, 'criterion_key' => 'age', 'label' => 'Age', 'weight' => 0, 'is_enabled' => false]);
            $weightedWeak = $engine->evaluateCompatibility($primary, $weakCandidate);
            $this->assertSame(0.0, $weightedWeak['compatibility_score']);
        });
    }
}
