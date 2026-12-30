<?php

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;

it('applies the same task field rules on creation and update', function () {
    expect((new UpdateTaskRequest)->rules())->toEqual((new StoreTaskRequest)->rules());
});
