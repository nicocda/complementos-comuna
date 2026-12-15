<?php

namespace App\Filament\Concerns;

use App\Exceptions\InvalidProposalTransition;
use App\Models\User;
use App\Services\ProposalWorkflow;
use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/**
 * Runs ProposalWorkflow steps from Filament actions, turning domain errors into notifications.
 */
trait RunsProposalSteps
{
    /**
     * @template TResult
     *
     * @param  Closure(ProposalWorkflow, User): TResult  $step
     * @return TResult
     */
    protected function runStep(Closure $step): mixed
    {
        /** @var User $user */
        $user = auth()->user();

        try {
            return $step(app(ProposalWorkflow::class), $user);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Datos inválidos.';
        } catch (InvalidProposalTransition|AuthorizationException $e) {
            $message = $e->getMessage();
        }

        Notification::make()->title('No se pudo completar la acción')->body($message)->danger()->send();

        throw new Halt;
    }
}
