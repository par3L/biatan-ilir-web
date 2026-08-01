<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SubmissionChannel;
use App\Enums\SubmissionStatus;
use App\Models\LetterType;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    protected $model = Submission::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ticket_no' => Submission::generateTicketNo(),
            'applicant_id' => User::factory()->citizen(),
            'letter_type_id' => LetterType::factory(),
            'form_data' => ['name' => fake()->name()],
            'purpose' => fake()->sentence(6),
            'status' => SubmissionStatus::Draft,
            'channel' => SubmissionChannel::Online,
        ];
    }

    public function withStatus(SubmissionStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            'submitted_at' => $status === SubmissionStatus::Draft ? null : now()->subDay(),
        ]);
    }

    public function submitted(): static
    {
        return $this->withStatus(SubmissionStatus::Submitted);
    }
}
