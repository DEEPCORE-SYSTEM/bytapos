<?php

namespace App\Listeners;

use App\Models\AccountTransaction;
use App\Utils\ModuleUtil;

class UpdateAccountTransaction
{
    protected $moduleUtil;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    public function handle($event)
    {
        if (! $this->moduleUtil->isModuleEnabled('account')) {
            return true;
        }

        AccountTransaction::updateAccountTransaction($event->transactionPayment, $event->transactionType);
    }
}