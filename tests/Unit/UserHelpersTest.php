<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Unit tests: small helpers of the User model (no database). */
class UserHelpersTest extends TestCase
{
    public static function names(): array
    {
        return [
            'three names'      => ['Jesse Andrew Mina', 'JA', 'Jesse M.'],
            'two names'        => ['Maria Santos', 'MS', 'Maria S.'],
            'extra spaces'     => ['  Juan   Dela Cruz ', 'JD', 'Juan C.'],
            'one name'         => ['Aron', 'A', 'Aron'],
            'lower case'       => ['ana reyes', 'AR', 'ana R.'],
            'empty'            => ['', '?', 'User'],
        ];
    }

    #[DataProvider('names')]
    public function test_initials_and_short_name(string $name, string $initials, string $short): void
    {
        $user = new User(['name' => $name]);

        $this->assertSame($initials, $user->initials());   // shown when there is no photo
        $this->assertSame($short, $user->shortName());     // shown to other customers in public reviews
    }

    public function test_new_user_gets_the_same_defaults_as_the_database(): void
    {
        $user = new User(['name' => 'Test']);

        $this->assertSame('customer', $user->role);
        $this->assertTrue($user->is_active);              // without this a fresh user looked deactivated
    }

    public function test_role_helpers(): void
    {
        $this->assertTrue((new User(['role' => 'admin']))->isAdmin());
        $this->assertTrue((new User(['role' => 'worker']))->isWorker());
        $this->assertTrue((new User(['role' => 'customer']))->isCustomer());
        $this->assertFalse((new User(['role' => 'worker']))->isAdmin());
    }

    public function test_photo_marker(): void
    {
        $user = new User(['name' => 'Test']);
        $this->assertFalse($user->hasPhoto());
        $this->assertNull($user->photoUrl());

        $user->forceFill(['photo_updated_at' => now()]);
        $this->assertTrue($user->hasPhoto());
    }

    public function test_role_cannot_be_mass_assigned_through_unknown_fields(): void
    {
        $user = new User(['name' => 'Test', 'photo_updated_at' => now(), 'remember_token' => 'x']);

        $this->assertNull($user->photo_updated_at);       // not in $fillable
        $this->assertNull($user->remember_token);
    }
}
