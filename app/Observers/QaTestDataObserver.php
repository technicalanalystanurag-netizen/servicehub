<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;

class QaTestDataObserver
{
    public function creating(Model $model): void
    {
        if (app()->environment('qa') && in_array('is_test', $model->getFillable(), true)) {
            $model->setAttribute('is_test', true);
        }
    }
}
