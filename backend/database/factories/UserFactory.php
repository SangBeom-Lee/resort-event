<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * 테스트용 Laravel 기본 User 모델 데이터를 생성합니다.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * 테스트 User들이 공유할 기본 비밀번호 해시입니다.
     */
    protected static ?string $password;

    /**
     * 테스트 User의 기본 필드 값을 정의합니다.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * 이메일 미인증 상태의 테스트 User를 만들 때 사용합니다.
     *
     * @return static
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
