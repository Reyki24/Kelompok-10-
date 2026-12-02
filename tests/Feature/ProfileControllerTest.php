<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_shell_loads_only_skeleton_until_async_content_is_requested(): void
    {
        $customer = User::factory()->create(['username' => 'profile-shell']);

        $this->actingAs($customer)
            ->get(route('nasabah.profile'))
            ->assertOk()
            ->assertSee('data-async-region')
            ->assertSee('skeleton-screen--profile')
            ->assertDontSee('name="profile_photo"', false);

        $this->withHeader('X-Async-Component', 'true')
            ->get(route('nasabah.profile'))
            ->assertOk()
            ->assertSee('name="profile_photo"', false)
            ->assertSee($customer->name);

        $this->get(route('nasabah.profile', ['server_render' => 1]))
            ->assertOk()
            ->assertSee('name="profile_photo"', false);
    }

    public function test_nasabah_can_upload_and_view_profile_photo(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['username' => 'profile-customer']);

        $response = $this->actingAs($customer)
            ->put(route('nasabah.profile.update'), [
                'name' => $customer->name,
                'username' => $customer->username,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'profile_photo' => UploadedFile::fake()->image('profile.png'),
            ]);

        $response->assertRedirect(route('nasabah.profile'))
            ->assertSessionHas('success');

        $customer->refresh();

        $this->assertNotNull($customer->profile_photo);
        Storage::disk('public')->assertExists($customer->profile_photo);
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'profile_photo' => $customer->profile_photo,
        ]);

        $this->actingAs($customer)
            ->withHeader('X-Async-Component', 'true')
            ->get(route('nasabah.profile'))
            ->assertOk()
            ->assertSee('data-profile-photo-preview', false)
            ->assertSee('data-profile-photo-input', false)
            ->assertSee('multipart/form-data', false)
            ->assertSee('storage/'.$customer->profile_photo, false);
    }

    public function test_replacing_profile_photo_keeps_new_file_and_removes_old_file(): void
    {
        Storage::fake('public');
        $oldPhotoPath = 'profiles/current-photo.png';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $customer = User::factory()->create([
            'username' => 'profile-customer',
            'profile_photo' => $oldPhotoPath,
        ]);

        $this->actingAs($customer)
            ->put(route('nasabah.profile.update'), [
                'name' => $customer->name,
                'username' => $customer->username,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'profile_photo' => UploadedFile::fake()->image('replacement.jpg'),
            ])
            ->assertRedirect(route('nasabah.profile'))
            ->assertSessionHas('success');

        $customer->refresh();

        $this->assertNotSame($oldPhotoPath, $customer->profile_photo);
        Storage::disk('public')->assertExists($customer->profile_photo);
        Storage::disk('public')->assertMissing($oldPhotoPath);
    }

    public function test_invalid_profile_photo_does_not_replace_existing_photo(): void
    {
        Storage::fake('public');
        $oldPhotoPath = 'profiles/current-photo.png';
        Storage::disk('public')->put($oldPhotoPath, 'old photo');
        $customer = User::factory()->create([
            'username' => 'profile-customer',
            'profile_photo' => $oldPhotoPath,
        ]);

        $this->from(route('nasabah.profile'))
            ->followingRedirects()
            ->actingAs($customer)
            ->put(route('nasabah.profile.update'), [
                'name' => $customer->name,
                'username' => $customer->username,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'profile_photo' => UploadedFile::fake()->create('not-an-image.pdf', 100, 'application/pdf'),
            ])
            ->assertOk()
            ->assertSee('The profile photo field must be an image.');

        $this->assertSame($oldPhotoPath, $customer->fresh()->profile_photo);
        Storage::disk('public')->assertExists($oldPhotoPath);
    }

    public function test_profile_photo_with_unapproved_extension_is_rejected(): void
    {
        Storage::fake('public');
        $customer = User::factory()->create(['username' => 'profile-customer']);

        $this->from(route('nasabah.profile'))
            ->followingRedirects()
            ->actingAs($customer)
            ->put(route('nasabah.profile.update'), [
                'name' => $customer->name,
                'username' => $customer->username,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'profile_photo' => UploadedFile::fake()->image('profile.txt')->mimeType('image/jpeg'),
            ])
            ->assertOk()
            ->assertSee('The profile photo field must have one of the following extensions: jpg, jpeg, png, webp.');

        $this->assertNull($customer->fresh()->profile_photo);
        Storage::disk('public')->assertDirectoryEmpty('profiles');
    }
}
