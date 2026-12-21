<?php

namespace Tests\Feature;

use App\Models\LodgeOfficer;
use App\Models\MemberProfile;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class OfficerPhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_portrait_stays_with_the_assignment_until_vacated(): void
    {
        $disk = Storage::fake('public');
        $this->withoutMiddleware(\App\Http\Middleware\HandleInertiaRequests::class);
        $this->withoutVite();
        Gate::before(fn () => true);
        $this->actingAs(User::factory()->create());
        $person = Person::create(['first_name' => 'Sam', 'last_name' => 'Smith']);
        MemberProfile::create(['person_id' => $person->id, 'member_number' => 'M1234', 'status' => 'active']);
        $officer = LodgeOfficer::orderBy('display_order')->firstOrFail();
        $url = route('manage.member-directory.officers.update');
        $row = ['id' => $officer->id, 'person_id' => (string) $person->id];
        $photo = UploadedFile::fake()->create('portrait.jpg', 100, 'image/jpeg');
        $this->post($url, ['_method' => 'put', 'assignments' => [$row + ['photo' => $photo]]])
            ->assertSessionHasNoErrors()->assertRedirect();
        $path = $officer->refresh()->photo_path;
        $this->assertNotNull($path);
        $disk->assertExists($path);

        $this->put($url, ['assignments' => [$row]])->assertSessionHasNoErrors();
        $this->get(route('officers'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('officers.0.photo_url', $disk->url($path)));

        $this->put($url, ['assignments' => [['id' => $officer->id, 'person_id' => null]]])
            ->assertSessionHasNoErrors();
        $this->assertNull($officer->refresh()->photo_path);
        $disk->assertMissing($path);
    }
}
