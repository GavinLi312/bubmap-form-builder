<?php

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * The host account the workbench suite acts as.
 *
 * The host decides what an account may do, so the fixture keeps its abilities
 * on the instance and answers `can()` from them instead of pulling in a
 * permission package.
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Workbench\Database\Factories\UserFactory> */
    use HasFactory;

    use Notifiable;

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    /**
     * The abilities the account holds in memory.
     *
     * @var array<int, string>
     */
    public array $permissions = [];

    public function can($abilities, $arguments = [])
    {
        foreach ((array) $abilities as $ability) {
            if (in_array($ability, $this->permissions, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Grant the account one or more abilities.
     */
    public function grant(string ...$permissions): static
    {
        $this->permissions = array_values(array_unique([...$this->permissions, ...$permissions]));

        return $this;
    }
}
