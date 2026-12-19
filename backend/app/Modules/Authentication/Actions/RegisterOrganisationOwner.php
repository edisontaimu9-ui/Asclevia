<?php

declare(strict_types=1);

namespace App\Modules\Authentication\Actions;

use App\Models\User;
use App\Modules\Tenants\Models\Organisation;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class RegisterOrganisationOwner
{
    /**
     * Creates an organisation and its first (owner) user atomically.
     * Role assignment arrives in Phase 1f.
     *
     * @param array{organisation_name:string,name:string,email:string,password:string,phone?:?string,device_name?:?string} $data
     * @return array{user:User,organisation:Organisation,token:string}
     */
    public function handle(array $data): array
    {
        [$user, $organisation] = DB::transaction(function () use ($data): array {
            $organisation = Organisation::create([
                'name' => $data['organisation_name'],
                'slug' => $this->uniqueSlug($data['organisation_name']),
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            $user = new User();
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'organisation_id' => $organisation->id,
            ])->save();

            return [$user, $organisation];
        });

        event(new Registered($user));

        $token = $user->createToken($data['device_name'] ?? 'api')->plainTextToken;

        return ['user' => $user, 'organisation' => $organisation, 'token' => $token];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'practice';
        $slug = $base;

        while (Organisation::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.Str::lower(Str::random(5));
        }

        return $slug;
    }
}
