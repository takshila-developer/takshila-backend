<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('admins')) {
            return;
        }

        $adminModel = 'App\\Models\\Admin';
        $userModel = 'App\\Models\\User';
        $adminIdToUserId = [];

        $admins = DB::table('admins')->orderBy('id')->get();

        foreach ($admins as $admin) {
            $existingUser = DB::table('users')->where('email', $admin->email)->first();

            if ($existingUser) {
                $updates = [
                    'active' => (bool) $admin->is_active,
                    'updated_at' => now(),
                ];

                if (empty($existingUser->email_verified_at)) {
                    $updates['email_verified_at'] = now();
                }

                DB::table('users')->where('id', $existingUser->id)->update($updates);
                $adminIdToUserId[(int) $admin->id] = (int) $existingUser->id;
                continue;
            }

            $username = $this->uniqueUsernameFromEmail($admin->email, $admin->name);

            $userId = DB::table('users')->insertGetId([
                'name' => $admin->name,
                'username' => $username,
                'email' => $admin->email,
                'email_verified_at' => now(),
                'password' => $admin->password,
                'remember_token' => $admin->remember_token,
                'active' => (bool) $admin->is_active,
                'is_onboarded' => false,
                'created_at' => $admin->created_at ?? now(),
                'updated_at' => $admin->updated_at ?? now(),
            ]);

            $adminIdToUserId[(int) $admin->id] = (int) $userId;
        }

        $this->remapModelHasRoles($adminModel, $userModel, $adminIdToUserId);
        $this->remapModelHasPermissions($adminModel, $userModel, $adminIdToUserId);

        Schema::drop('admins');
    }

    public function down(): void
    {
        if (Schema::hasTable('admins')) {
            return;
        }

        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->rememberToken();
        });
    }

    /**
     * @param  array<int, int>  $adminIdToUserId
     */
    private function remapModelHasRoles(string $adminModel, string $userModel, array $adminIdToUserId): void
    {
        if (! Schema::hasTable('model_has_roles') || $adminIdToUserId === []) {
            return;
        }

        $rows = DB::table('model_has_roles')
            ->where('model_type', $adminModel)
            ->get();

        foreach ($rows as $row) {
            $adminId = (int) $row->model_id;

            if (! isset($adminIdToUserId[$adminId])) {
                DB::table('model_has_roles')
                    ->where('role_id', $row->role_id)
                    ->where('model_id', $adminId)
                    ->where('model_type', $adminModel)
                    ->delete();
                continue;
            }

            $userId = $adminIdToUserId[$adminId];

            $exists = DB::table('model_has_roles')
                ->where('role_id', $row->role_id)
                ->where('model_type', $userModel)
                ->where('model_id', $userId)
                ->exists();

            if ($exists) {
                DB::table('model_has_roles')
                    ->where('role_id', $row->role_id)
                    ->where('model_id', $adminId)
                    ->where('model_type', $adminModel)
                    ->delete();
                continue;
            }

            DB::table('model_has_roles')
                ->where('role_id', $row->role_id)
                ->where('model_id', $adminId)
                ->where('model_type', $adminModel)
                ->update([
                    'model_type' => $userModel,
                    'model_id' => $userId,
                ]);
        }
    }

    /**
     * @param  array<int, int>  $adminIdToUserId
     */
    private function remapModelHasPermissions(string $adminModel, string $userModel, array $adminIdToUserId): void
    {
        if (! Schema::hasTable('model_has_permissions') || $adminIdToUserId === []) {
            return;
        }

        $rows = DB::table('model_has_permissions')
            ->where('model_type', $adminModel)
            ->get();

        foreach ($rows as $row) {
            $adminId = (int) $row->model_id;

            if (! isset($adminIdToUserId[$adminId])) {
                DB::table('model_has_permissions')
                    ->where('permission_id', $row->permission_id)
                    ->where('model_id', $adminId)
                    ->where('model_type', $adminModel)
                    ->delete();
                continue;
            }

            $userId = $adminIdToUserId[$adminId];

            $exists = DB::table('model_has_permissions')
                ->where('permission_id', $row->permission_id)
                ->where('model_type', $userModel)
                ->where('model_id', $userId)
                ->exists();

            if ($exists) {
                DB::table('model_has_permissions')
                    ->where('permission_id', $row->permission_id)
                    ->where('model_id', $adminId)
                    ->where('model_type', $adminModel)
                    ->delete();
                continue;
            }

            DB::table('model_has_permissions')
                ->where('permission_id', $row->permission_id)
                ->where('model_id', $adminId)
                ->where('model_type', $adminModel)
                ->update([
                    'model_type' => $userModel,
                    'model_id' => $userId,
                ]);
        }
    }

    private function uniqueUsernameFromEmail(string $email, string $name): string
    {
        $local = Str::before($email, '@');
        $base = Str::slug($local) ?: Str::slug($name) ?: 'admin';

        $username = $base;
        $counter = 0;

        while (DB::table('users')->where('username', $username)->exists()) {
            $counter++;
            $username = $base.'_'.$counter;

            if ($counter > 100) {
                $username = $base.'_'.Str::random(6);
                break;
            }
        }

        return $username;
    }
};
