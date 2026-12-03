<?php

namespace Tests\Feature;

use App\Models\Scholar;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\Provider\ScholarshipCombinations;
use App\Support\Spreadsheet;
use Database\Seeders\ProviderAccountSeeder;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * One person, several scholarships (owner, 2026-12-03): strict. A person who holds a scholarship (Active or
 * Inactive) cannot be added to, reinstated in, or joined by student number / e-mail to another one, unless the
 * official rules allow the two together (ScholarshipCombinations: only BPMSP explicitly allows a private grant).
 */
class ScholarshipCombinationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        foreach (array_keys(config('providers.accounts')) as $key) {
            config([
                "providers.accounts.{$key}.email" => "{$key}@provider.test",
                "providers.accounts.{$key}.password" => 'Provider-Test-Pass-2026',
            ]);
        }
        $this->seed(ScholarshipSeeder::class);
        $this->seed(ProviderAccountSeeder::class);
    }

    private function provider(string $key): User
    {
        return User::where('email', "{$key}@provider.test")->firstOrFail();
    }

    private function scholarship(string $slug): Scholarship
    {
        return Scholarship::where('slug', $slug)->firstOrFail();
    }

    /** Adds Maria (or someone else with $over) to $slug as the provider $provider. */
    private function add(string $provider, string $slug, array $over = []): TestResponse
    {
        return $this->actingAs($this->provider($provider))->post('/provider/scholars', $over + [
            'scholarship_id' => $this->scholarship($slug)->id,
            'scholar_code' => 'SCID-0001', 'first_name' => 'Maria', 'last_name' => 'Santos', 'student_number' => '2023-0001', 'email' => 'maria@example.test',
            'campus' => 'Main (Panabo Campus)', 'program' => 'BS Information Technology', 'year_level' => '3',
            'birthdate' => '2005-03-14', 'gender' => 'female', 'mobile' => '0917 123 4567', 'address_street' => 'Purok 3, Gredu', 'address_city' => 'Panabo City', 'address_province' => 'Davao del Norte',
        ]);
    }

    private function xlsx(array $rows): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'combo');
        file_put_contents($path, Spreadsheet::xlsx($rows));

        return new UploadedFile($path, 'roster.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    /** The same roster file every provider might upload. */
    private function rosterFile(): UploadedFile
    {
        $head = ['Scholar ID', 'First name', 'Surname', 'Student number', 'Email', 'Mobile number', 'Street', 'City / Municipality', 'Province', 'Birthday', 'Gender', 'Campus', 'Program', 'Year level'];
        $row = fn ($id, $first, $no, $email) => [$id, $first, 'Cruz', $no, $email, '09171234567', 'Purok 1', 'Panabo City', 'Davao del Norte', '2005-03-14', 'F', 'Main', 'BS Information Technology', '3'];

        return $this->xlsx([$head, $row('A-1', 'Ana', '2023-0101', 'ana@example.test'), $row('A-2', 'Ben', '2023-0102', 'ben@example.test')]);
    }

    public function test_only_pairs_the_official_rules_allow_can_be_combined(): void
    {
        $all = Scholarship::orderBy('slug')->get();
        $allowed = [];
        foreach ($all as $a) {
            foreach ($all as $b) {
                if (ScholarshipCombinations::canCombine($a, $b)) {
                    $allowed[] = $a->slug.'+'.$b->slug;
                }
            }
        }

        // BPMSP (JMC Sec. 3.7) allows private grants; GrabScholar bans any other scholarship, CLFI says nothing.
        $this->assertSame(['bpmsp+cebuana-clfi', 'cebuana-clfi+bpmsp'], $allowed);
        $this->assertFalse(ScholarshipCombinations::canCombine($this->scholarship('bpmsp'), $this->scholarship('bpmsp')));
    }

    public function test_a_scholar_of_one_scholarship_cannot_be_added_to_another_that_forbids_it(): void
    {
        $this->add('ched', 'ched-tdp')->assertSessionHasNoErrors();

        // Same e-mail, another provider.
        $this->add('landbank', 'landbank-ilp', ['program' => 'BS Food Technology'])
            ->assertSessionHasErrors(['student_number' => 'Maria Santos already holds TDP, which cannot be held together with ILP: ILP does not allow any other scholarship. If the student chooses yours, the other scholarship has to be terminated in BAKR first.']);
        // Same student number under another e-mail, same provider.
        $this->add('ched', 'ched-tes', ['email' => 'maria.other@example.test', 'grant_type' => 'listahanan'])
            ->assertSessionHasErrors(['student_number' => 'Maria Santos already holds TDP, which cannot be held together with TES: TES does not allow another national government scholarship. If the student chooses yours, the other scholarship has to be terminated in BAKR first.']);

        $this->assertSame(1, Scholar::count());
        $this->assertSame(1, User::where('role', 'scholar')->count());   // no account was made for the refused e-mail
    }

    public function test_an_allowed_pair_still_works(): void
    {
        $this->add('ched', 'bpmsp')->assertSessionHasNoErrors();
        $this->add('cebuana', 'cebuana-clfi', ['scholar_code' => 'CL-1'])->assertSessionHasNoErrors();

        $user = User::where('email', 'maria@example.test')->firstOrFail();
        $this->assertSame([$user->id, $user->id], Scholar::orderBy('id')->pluck('user_id')->all());

        // A third one is checked against BOTH: GrabScholar bans any other scholarship.
        $this->add('grab', 'grabscholar', ['scholar_code' => 'G-1'])->assertSessionHasErrors('student_number');
        $this->assertSame(2, Scholar::count());
    }

    public function test_a_terminated_scholarship_does_not_count_but_reinstating_it_is_checked(): void
    {
        $this->add('ched', 'ched-tes', ['grant_type' => 'listahanan'])->assertSessionHasNoErrors();
        $tes = Scholar::firstOrFail();
        $this->patch("/provider/scholars/{$tes->id}/status", ['status' => 'terminated'])->assertSessionHasNoErrors();

        $this->add('ched', 'ched-cmsp', ['grant_type' => 'full'])->assertSessionHasNoErrors();   // TES is terminated: allowed

        $this->from("/provider/scholars/{$tes->id}")->patch("/provider/scholars/{$tes->id}/status", ['status' => 'active'])
            ->assertSessionHasErrors(['status' => 'Maria Santos already holds CMSP, which cannot be held together with TES: TES does not allow another national government scholarship. If the student chooses yours, the other scholarship has to be terminated in BAKR first.']);
        $this->assertSame('terminated', $tes->fresh()->status);

        // Terminating CMSP frees the reinstatement.
        $cmsp = Scholar::where('scholarship_id', $this->scholarship('ched-cmsp')->id)->firstOrFail();
        $this->patch("/provider/scholars/{$cmsp->id}/status", ['status' => 'terminated'])->assertSessionHasNoErrors();
        $this->patch("/provider/scholars/{$tes->id}/status", ['status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame('active', $tes->fresh()->status);
    }

    public function test_an_inactive_scholar_still_holds_the_scholarship(): void
    {
        $this->add('dnsc', 'dnsc-academic')->assertSessionHasNoErrors();
        $dnsc = Scholar::firstOrFail();
        $this->patch("/provider/scholars/{$dnsc->id}/status", ['status' => 'inactive'])->assertSessionHasNoErrors();   // DNSC sets Inactive by hand

        $this->add('dost', 'dost-sei', ['scholar_code' => 'D-1'])->assertSessionHasErrors('student_number');
        $this->assertSame(1, Scholar::count());
    }

    public function test_the_same_file_imported_by_two_providers_adds_nobody_twice(): void
    {
        $this->actingAs($this->provider('ched'))
            ->post('/provider/scholars/import', ['scholarship_id' => $this->scholarship('ched-tdp')->id, 'file' => $this->rosterFile()])
            ->assertSessionHas('import_report', fn ($r) => $r['added'] === 2 && $r['skipped'] === []);

        $this->actingAs($this->provider('landbank'))
            ->post('/provider/scholars/import', ['scholarship_id' => $this->scholarship('landbank-ilp')->id, 'file' => $this->rosterFile()])
            ->assertSessionHas('import_report', fn ($r) => $r['added'] === 0 && count($r['skipped']) === 2
                && str_starts_with($r['skipped'][0], 'Row 2: Ana Cruz already holds TDP, which cannot be held together with ILP'));

        $this->assertSame(2, Scholar::count());
        $this->assertSame(0, Scholar::where('scholarship_id', $this->scholarship('landbank-ilp')->id)->count());
    }

    public function test_an_import_adds_the_rows_that_are_allowed(): void
    {
        $this->add('ched', 'bpmsp', ['email' => 'ana@example.test', 'student_number' => '2023-0101', 'first_name' => 'Ana'])->assertSessionHasNoErrors();
        $this->add('dnsc', 'dnsc-gia-a', ['email' => 'ben@example.test', 'student_number' => '2023-0102', 'first_name' => 'Ben', 'scholar_code' => 'B-1'])->assertSessionHasNoErrors();

        // Ana holds BPMSP (allowed with CLFI); Ben holds a DNSC grant (CLFI and DNSC say nothing: refused).
        $this->actingAs($this->provider('cebuana'))
            ->post('/provider/scholars/import', ['scholarship_id' => $this->scholarship('cebuana-clfi')->id, 'file' => $this->rosterFile()])
            ->assertSessionHas('import_report', fn ($r) => $r['added'] === 1 && count($r['skipped']) === 1
                && str_contains($r['skipped'][0], 'Row 3: Ben Cruz already holds DNSC A')
                && str_contains($r['skipped'][0], 'the official rules of neither scholarship allow holding both'));

        $this->assertSame(1, Scholar::where('scholarship_id', $this->scholarship('cebuana-clfi')->id)->count());
    }

    public function test_a_new_student_number_or_email_cannot_join_a_conflicting_scholar(): void
    {
        $this->add('ched', 'ched-tdp')->assertSessionHasNoErrors();
        $this->add('dost', 'dost-sei', ['email' => 'pedro@example.test', 'student_number' => '2023-0500', 'first_name' => 'Pedro', 'scholar_code' => 'D-1'])->assertSessionHasNoErrors();
        $pedro = Scholar::where('email', 'pedro@example.test')->firstOrFail();

        $school = ['section' => 'school', 'scholar_code' => 'D-1', 'year_level' => '3', 'campus' => 'Main (Panabo Campus)', 'program' => 'BS Information Technology'];
        $this->patch("/provider/scholars/{$pedro->id}", $school + ['student_number' => '2023-0001'])->assertSessionHasErrors('student_number');
        $this->assertSame('2023-0500', $pedro->fresh()->student_number);
        // An unchanged number still saves.
        $this->patch("/provider/scholars/{$pedro->id}", $school + ['student_number' => '2023-0500'])->assertSessionHasNoErrors();

        // An older roster row (no account) of TDP uses this e-mail: it would make Pedro the same person.
        Scholar::create(['full_name' => 'Old Roster', 'email' => 'old.roster@example.test', 'student_number' => '2019-0001', 'scholarship_id' => $this->scholarship('ched-tdp')->id, 'status' => 'active']);
        $this->post("/provider/scholars/{$pedro->id}/email", ['new_email' => 'Old.Roster@example.test'])
            ->assertSessionHasErrors(['new_email' => 'Pedro Santos already holds TDP, which cannot be held together with DOST-SEI: TDP does not allow another national government scholarship. If the student chooses yours, the other scholarship has to be terminated in BAKR first.']);
        $this->assertNull($pedro->fresh()->pending_email);
    }
}
