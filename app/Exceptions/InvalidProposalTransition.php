<?php

namespace App\Exceptions;

use App\Enums\ProposalStatus;
use DomainException;

class InvalidProposalTransition extends DomainException
{
    public static function between(ProposalStatus $from, ProposalStatus $to): self
    {
        return new self("No se puede pasar una propuesta de \"{$from->getLabel()}\" a \"{$to->getLabel()}\".");
    }
}
