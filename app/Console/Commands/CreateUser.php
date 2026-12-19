<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateUser extends Command
{
    protected $signature = 'wms:create-user
                            {email : อีเมลของผู้ใช้}
                            {name : ชื่อที่แสดง}
                            {--role=viewer : admin, warehouse หรือ viewer}';

    protected $description = 'สร้างผู้ใช้ WMS (ไม่มีรหัสผ่าน ใช้ล็อกอินด้วย OTP หรือ Google)';

    private const ROLES = ['admin', 'warehouse', 'viewer'];

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));
        $role = $this->option('role');

        if (! in_array($role, self::ROLES, true)) {
            $this->error('role ต้องเป็นหนึ่งใน: '.implode(', ', self::ROLES));

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['email' => $email, 'name' => $this->argument('name')],
            ['email' => ['required', 'email', 'unique:users,email'], 'name' => ['required', 'string', 'max:255']]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = new User(['name' => $this->argument('name'), 'email' => $email]);
        $user->role = $role;
        $user->save();

        $this->info("สร้างผู้ใช้ {$email} (role: {$role}) เรียบร้อย");

        return self::SUCCESS;
    }
}