<?php

namespace Database\Factories;

use App\Enums\ProposalArea;
use App\Enums\ProposalPriority;
use App\Enums\ProposalStatus;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Only for tests and demo data; real proposals are created through ProposalWorkflow.
 *
 * @extends Factory<Proposal>
 */
class ProposalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => fn () => ((int) Proposal::query()->max('number')) + 1,
            'status' => ProposalStatus::Submitted,
            'title' => fake()->sentence(4),
            'description' => fake()->sentence(12),
            'area' => ProposalArea::PublicWorks,
            'priority' => ProposalPriority::Medium,
            'created_by' => User::factory(),
        ];
    }

    public function status(ProposalStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
